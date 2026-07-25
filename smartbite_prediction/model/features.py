"""Shared feature engineering used by both training and inference."""

import json
import os
import urllib.error
import urllib.request
from pathlib import Path

import pandas as pd
from dotenv import load_dotenv

load_dotenv(Path(__file__).parent.parent / ".env")

# Columns the model is trained/predicted on.
FEATURE_COLUMNS = [
    "day_of_week",
    "is_weekend",
    "is_public_holiday",
    "is_commercial_observance",
    "is_payday_period",
    "lag_1",
    "lag_7",
    "rolling_mean_7",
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
            for h in data["response"]["holidays"]:
                category = next((_TYPE_TO_CATEGORY[t] for t in h.get("type", []) if t in _TYPE_TO_CATEGORY), None)
                if category:
                    result[category].add(h["date"]["iso"])
        except (urllib.error.URLError, urllib.error.HTTPError, KeyError, TimeoutError):
            pass  # API unreachable/rate-limited — treat the year as having no known holidays.

    _holidays_by_year[year] = result
    return result


def engineer_features(df: pd.DataFrame) -> pd.DataFrame:
    """Adds calendar and lag/rolling-average features to a consumption dataframe."""
    df = df.copy()
    df["date"] = pd.to_datetime(df["date"])
    df = df.sort_values(["ingredient_id", "date"]).reset_index(drop=True)

    df["day_of_week"] = df["date"].dt.dayofweek
    df["is_weekend"] = df["day_of_week"].isin(KELANTAN_WEEKEND_DAYS).astype(int)

    date_str = df["date"].dt.strftime("%Y-%m-%d")
    df["is_public_holiday"] = [
        d in _fetch_holidays_for_year(y)["public_holiday"] for d, y in zip(date_str, df["date"].dt.year)
    ]
    df["is_public_holiday"] = df["is_public_holiday"].astype(int)
    df["is_commercial_observance"] = [
        d in _fetch_holidays_for_year(y)["commercial_observance"] for d, y in zip(date_str, df["date"].dt.year)
    ]
    df["is_commercial_observance"] = df["is_commercial_observance"].astype(int)

    # Flags dates in the payday-adjacent window (25th to 5th of next month).
    df["is_payday_period"] = df["date"].dt.day.isin(list(range(25, 32)) + list(range(1, 6))).astype(int)

    # Lag features per ingredient, so groups don't bleed into each other.
    grouped = df.groupby("ingredient_id")["quantity"]
    df["lag_1"] = grouped.shift(1)
    df["lag_7"] = grouped.shift(7)

    # 7-day rolling average of past consumption (excludes today).
    df["rolling_mean_7"] = df.groupby("ingredient_id")["quantity"].transform(
        lambda s: s.shift(1).rolling(7).mean()
    )

    return df
