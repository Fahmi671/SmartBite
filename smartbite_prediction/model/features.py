"""Step 2: prepare the data for XGBoost (weekday, holiday, recent usage).

Training and prediction both use these functions, so XGBoost always sees the data prepared the same way.
"""

import json
import os
import urllib.parse
import urllib.request
from contextlib import suppress
from pathlib import Path

import numpy as np
import pandas as pd
from dotenv import load_dotenv

load_dotenv(Path(__file__).parent.parent / ".env")

STATE = "Kelantan"
WEEKEND = [4, 5]  # Friday and Saturday (Monday is 0)

NORMAL_DAYS = 90  # normal usage = average of up to this many previous working days
MIN_DAYS = 14  # working days needed before the features can be calculated
WEEKDAY_CAUTION = 4  # with 4 earlier Fridays, "usual Friday" is half those Fridays and half the normal usage
WEEKDAY_COLUMNS = [f"usual_weekday_{day}" for day in range(7)]  # 0 is Monday

# What XGBoost looks at.
FEATURES = [
    "day_of_week",
    "is_weekend",
    "is_public_holiday",
    # Recent usage, compared with the ingredient's normal usage (1.0 = normal, 2.0 = double).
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
    """The mix: half is the average of XGBoost, the normal usage and the 7-day average. Half is the usual weekday."""
    xgboost = model.predict(rows[FEATURES]).clip(min=0)
    recent = (xgboost + 1 + rows["average_last_7_days"]) / 3 * rows["normal_usage"]  # 1 = the normal usage
    return (recent + usual_weekday(rows)) / 2


def usual_weekday(rows: pd.DataFrame) -> pd.Series:
    """What is usually used on the weekday of each row's date."""
    ratio = rows[WEEKDAY_COLUMNS].to_numpy()[np.arange(len(rows)), rows["day_of_week"]]
    return ratio * rows["normal_usage"]


def predict_operations(model, rows: pd.DataFrame, operations: int) -> pd.Series:
    """Total usage of the next operations. Each row holds one ingredient on the first date.

    Later dates use their own calendar, but the same recent usage, because nothing newer is known yet.
    """
    days = [rows.assign(date=rows["date"] + pd.Timedelta(days=day)) for day in range(operations)]
    return sum(predict_usage(model, add_calendar(day)) for day in days)


def add_features(usage: pd.DataFrame) -> pd.DataFrame:
    """Adds the FEATURES, WEEKDAY_COLUMNS and normal_usage to rows of ingredient_id, date and quantity.

    "Days ago" means working days, so closed days are skipped. Every usage number comes only from
    earlier rows. To prepare a day that has not happened yet, add it with an empty (NaN) quantity.
    """
    df = usage.copy()
    df["date"] = pd.to_datetime(df["date"])
    df["quantity"] = df["quantity"].astype(float)
    df = df.sort_values(["ingredient_id", "date"], ignore_index=True)

    df = add_calendar(df)

    quantity = df.groupby("ingredient_id")["quantity"]

    def previous_average(days: int, minimum: int) -> pd.Series:
        return quantity.transform(lambda q: q.shift(1).rolling(days, min_periods=minimum).mean())

    df["normal_usage"] = previous_average(NORMAL_DAYS, MIN_DAYS)
    normal = df["normal_usage"].where(df["normal_usage"] > 0)  # never used = no comparison possible
    df["usage_1_day_ago"] = quantity.shift(1) / normal
    df["usage_7_days_ago"] = quantity.shift(7) / normal
    df["usage_14_days_ago"] = quantity.shift(14) / normal
    df["average_last_7_days"] = previous_average(7, 7) / normal

    # The middle usage of each weekday, pulled towards normal (1) while there are only a few of that weekday.
    for day, column in enumerate(WEEKDAY_COLUMNS):
        same_day = df["quantity"].where(df["day_of_week"] == day).groupby(df["ingredient_id"])
        middle = same_day.transform(lambda q: q.shift(1).rolling(NORMAL_DAYS, min_periods=1).median())
        count = same_day.transform(lambda q: q.shift(1).rolling(NORMAL_DAYS, min_periods=0).count())
        df[column] = (1 + count / (count + WEEKDAY_CAUTION) * (middle / normal - 1)).where(count > 0, 1.0)
    return df
