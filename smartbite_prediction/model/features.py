"""Step 1: prepare the data for XGBoost (weekday, holiday, recent usage).

Training and prediction both use these functions, so XGBoost always sees the data prepared the same way.
The usage is normalized with z-score = (usage - average) / standard deviation, for each ingredient.
"""

import json
import os
import urllib.parse
import urllib.request
from contextlib import suppress
from pathlib import Path

import pandas as pd
from dotenv import load_dotenv

load_dotenv(Path(__file__).parent.parent / ".env")

STATE = "Kelantan"
WEEKEND = [4, 5]  # Friday and Saturday (Monday is 0)

MIN_DAYS = 14  # working days needed before the features can be calculated

# What XGBoost looks at.
FEATURES = [
    "day_of_week",
    "is_weekend",
    "is_public_holiday",
    # Recent usage as a z-score (0 = the ingredient's average, above 0 = more than average).
    "usage_1_day_ago",
    "usage_7_days_ago",
    "usage_14_days_ago",
    "average_last_7_days",
]

HOLIDAY_FOLDER = Path(__file__).parent  # holidays_2026.json and so on, used when the online calendar is down

_holidays: dict[int, set[str]] = {}  # remembered per year, so the calendar is asked only once


def public_holidays(year: int) -> set[str]:
    """Returns the public holidays in our state for one year, as "YYYY-MM-DD"."""
    if year not in _holidays:
        saved = HOLIDAY_FOLDER / f"holidays_{year}.json"
        query = urllib.parse.urlencode({"api_key": os.environ.get("CALENDARIFIC_API_KEY", ""), "country": "MY", "year": year})
        request = urllib.request.Request(
            f"https://calendarific.com/api/v2/holidays?{query}", headers={"User-Agent": "Mozilla/5.0"}
        )
        try:
            with urllib.request.urlopen(request, timeout=10) as response:
                days = json.load(response)["response"]["holidays"]
            holidays = {day["date"]["iso"][:10] for day in days if _is_our_holiday(day)}
            if not holidays:
                raise ValueError("empty calendar")
        except (OSError, ValueError, KeyError, TypeError) as error:
            # The error text is not printed: it can contain the key.
            if not saved.exists():
                # Not remembered, so the next call tries again.
                print(f"WARNING: no holiday calendar for {year} ({type(error).__name__}), so no day counts as a holiday.")
                return set()
            print(f"Holiday calendar is down ({type(error).__name__}). Using the saved {saved.name}.")
            holidays = set(json.loads(saved.read_text()))
        else:
            with suppress(OSError):  # a file that cannot be saved must not stop the prediction
                saved.write_text(json.dumps(sorted(holidays), indent=2))
        _holidays[year] = holidays
    return _holidays[year]


def _is_our_holiday(day: dict) -> bool:
    is_day_off = any("holiday" in kind.lower() for kind in day["type"])
    states = day["states"]
    return is_day_off and (states == "All" or any(state["name"] == STATE for state in states))


def add_calendar(df: pd.DataFrame) -> pd.DataFrame:
    """Adds the weekday, weekend and public holiday of each row's date."""
    df = df.copy()
    df["day_of_week"] = df["date"].dt.dayofweek
    df["is_weekend"] = df["day_of_week"].isin(WEEKEND).astype(int)
    holidays = set().union(*(public_holidays(year) for year in df["date"].dt.year.unique()))
    df["is_public_holiday"] = df["date"].dt.strftime("%Y-%m-%d").isin(holidays).astype(int)
    return df


def predict_usage(model, rows: pd.DataFrame) -> pd.Series:
    """XGBoost only: it predicts a z-score, which is changed back to kg, L or pcs."""
    return (model.predict(rows[FEATURES]) * rows["deviation"] + rows["average"]).clip(lower=0)


def predict_operations(model, rows: pd.DataFrame, operations: int) -> pd.Series:
    """Total usage of the next operations. Each row holds one ingredient on the first date.

    Later dates use their own calendar, but the same recent usage, because nothing newer is known yet.
    """
    days = [rows.assign(date=rows["date"] + pd.Timedelta(days=day)) for day in range(operations)]
    return sum(predict_usage(model, add_calendar(day)) for day in days)


def add_features(usage: pd.DataFrame, before=None) -> pd.DataFrame:
    """Adds the FEATURES, zscore, average and deviation to rows of ingredient_id, date and quantity.

    To prevent data leakage, the average and the standard deviation come only from the days before
    the date in "before". Without it they come from every row, so give only usage that is already known.
    "Days ago" means working days, so closed days are skipped.
    To prepare a day that has not happened yet, add it with an empty (NaN) quantity.
    """
    df = usage.copy()
    df["date"] = pd.to_datetime(df["date"])
    df["quantity"] = df["quantity"].astype(float)
    df = df.sort_values(["ingredient_id", "date"], ignore_index=True)

    df = add_calendar(df)

    known = df if before is None else df[df["date"] < pd.Timestamp(before)]
    past = known.groupby("ingredient_id")["quantity"].agg(["count", "mean", "std"])
    past = past[(past["count"] >= MIN_DAYS) & (past["mean"] > 0)]  # too few days or never used = no prediction
    df["average"] = df["ingredient_id"].map(past["mean"])
    df["deviation"] = df["ingredient_id"].map(past["std"].replace(0, 1))  # the same usage every day
    df["zscore"] = (df["quantity"] - df["average"]) / df["deviation"]

    zscore = df.groupby("ingredient_id")["zscore"]
    df["usage_1_day_ago"] = zscore.shift(1)
    df["usage_7_days_ago"] = zscore.shift(7)
    df["usage_14_days_ago"] = zscore.shift(14)
    df["average_last_7_days"] = zscore.transform(lambda z: z.shift(1).rolling(7).mean())
    return df
