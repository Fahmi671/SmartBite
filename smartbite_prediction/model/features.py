"""Shared feature engineering used by both training and inference."""

import json
import os
import urllib.error
import urllib.request
from pathlib import Path

import pandas as pd
from dotenv import load_dotenv

load_dotenv(Path(__file__).parent.parent / ".env")

# Columns the model is trained/predicted on. lag_1/lag_7/lag_14 and the two
# rolling stats are the standard autoregressive feature set for gradient-
# boosted demand forecasting: short-term persistence, weekly and ~2-week
# seasonality, plus a volatility signal.
FEATURE_COLUMNS = [
    "day_of_week",
    "is_weekend",
    "is_public_holiday",
    "is_commercial_observance",
    "is_payday_period",
    "lag_1",
    "lag_7",
    "lag_14",
    "rolling_mean_7",
    "rolling_std_7",
]

# This restaurant's weekend is Friday-Saturday (Kelantan), not Saturday-Sunday.
KELANTAN_WEEKEND_DAYS = [4, 5]  # Friday, Saturday

# Maps Calendarific's holiday "type" to our category column.
_TYPE_TO_CATEGORY = {
    "National holiday": "public_holiday",
    "Observance": "commercial_observance",
}

# One API call per calendar year, cached in memory for the process's lifetime.
_holidays_by_year: dict[int, dict] = {}


def _fetch_holidays_for_year(year: int) -> dict:
    """Fetches one year's Malaysia holidays from the Calendarific API, grouped by category."""
    if year in _holidays_by_year:
        return _holidays_by_year[year]

    result = {"public_holiday": set(), "commercial_observance": set()}
    api_key = os.environ.get("CALENDARIFIC_API_KEY")

    if api_key:
        url = f"https://calendarific.com/api/v2/holidays?api_key={api_key}&country=MY&year={year}"
        request = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
        try:
            with urllib.request.urlopen(request, timeout=10) as response:
                data = json.loads(response.read())
            for holiday in data["response"]["holidays"]:
                # A holiday can list multiple types; the first one we recognize wins.
                category = _category_for_holiday(holiday.get("type", []))
                if category:
                    result[category].add(holiday["date"]["iso"])
        except (urllib.error.URLError, urllib.error.HTTPError, KeyError, TimeoutError):
            pass  # API unreachable/rate-limited — treat the year as having no known holidays.

    _holidays_by_year[year] = result
    return result


def _category_for_holiday(types: list[str]) -> str | None:
    """Returns 'public_holiday'/'commercial_observance' for the first recognized type, else None."""
    for holiday_type in types:
        if holiday_type in _TYPE_TO_CATEGORY:
            return _TYPE_TO_CATEGORY[holiday_type]
    return None


def _is_public_holiday(date: pd.Timestamp) -> bool:
    return date.strftime("%Y-%m-%d") in _fetch_holidays_for_year(date.year)["public_holiday"]


def _is_commercial_observance(date: pd.Timestamp) -> bool:
    return date.strftime("%Y-%m-%d") in _fetch_holidays_for_year(date.year)["commercial_observance"]


def _is_payday_period(day_of_month: int) -> bool:
    # Malaysian salaries typically pay around the 25th — people tend to
    # dine out more in the days just before and after payday.
    return day_of_month >= 25 or day_of_month <= 5


def _fill_calendar_gaps(one_ingredient_rows: pd.DataFrame) -> pd.DataFrame:
    """Inserts a NaN-quantity row for any date with no log at all, within one ingredient's own date range."""
    full_range = pd.date_range(one_ingredient_rows["date"].min(), one_ingredient_rows["date"].max(), freq="D")
    filled = one_ingredient_rows.set_index("date").reindex(full_range)
    filled.index.name = "date"
    filled["ingredient_id"] = filled["ingredient_id"].ffill().bfill()
    return filled.reset_index()


def _rolling_mean_last_7_days(quantities: pd.Series) -> pd.Series:
    # shift(1) excludes today, so this feature never "sees" the answer it's predicting.
    # min_periods=4 (rather than the default, which requires all 7 days present) means
    # a day or two with no logged quantity within the window doesn't blank out the
    # whole feature — it's still computed over whatever real days are known.
    return quantities.shift(1).rolling(window=7, min_periods=4).mean()


def _rolling_std_last_7_days(quantities: pd.Series) -> pd.Series:
    return quantities.shift(1).rolling(window=7, min_periods=4).std()


def engineer_features(df: pd.DataFrame) -> pd.DataFrame:
    """Adds calendar and lag/rolling-average features to a consumption dataframe."""
    df = df.copy()
    df["date"] = pd.to_datetime(df["date"])
    df = df.sort_values(["ingredient_id", "date"]).reset_index(drop=True)

    # Step 1: fill in any missing days so lag/rolling features stay calendar-accurate.
    # A day with no logged Closing entry at all would otherwise just be absent as a
    # row — but lag_7/rolling_mean_7 below are computed by row position, so a missing
    # row quietly makes "7 rows back" drift away from "7 calendar days back" as gaps
    # accumulate. Filling the gap explicitly (as an unknown quantity, not a guessed
    # one) keeps every lag/rolling feature calendar-accurate regardless of how
    # logging was skipped.
    df = df.groupby("ingredient_id", group_keys=False).apply(_fill_calendar_gaps)
    df = df.reset_index(drop=True)

    # Step 2: calendar features.
    df["day_of_week"] = df["date"].dt.dayofweek
    df["is_weekend"] = df["day_of_week"].isin(KELANTAN_WEEKEND_DAYS).astype(int)
    df["is_public_holiday"] = df["date"].apply(_is_public_holiday).astype(int)
    df["is_commercial_observance"] = df["date"].apply(_is_commercial_observance).astype(int)
    df["is_payday_period"] = df["date"].dt.day.apply(_is_payday_period).astype(int)

    # Step 3: lag features — this ingredient's own quantity from 1/7/14 days ago.
    # Grouped per ingredient so groups don't bleed into each other.
    quantities_by_ingredient = df.groupby("ingredient_id")["quantity"]
    df["lag_1"] = quantities_by_ingredient.shift(1)
    df["lag_7"] = quantities_by_ingredient.shift(7)
    df["lag_14"] = quantities_by_ingredient.shift(14)

    # Step 4: rolling mean/std of the past 7 days — std captures how
    # volatile/predictable this ingredient's recent demand has been.
    df["rolling_mean_7"] = df.groupby("ingredient_id")["quantity"].transform(_rolling_mean_last_7_days)
    df["rolling_std_7"] = df.groupby("ingredient_id")["quantity"].transform(_rolling_std_last_7_days).fillna(0.0)

    return df
