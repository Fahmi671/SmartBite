"""Shared feature engineering used by both training and inference."""

from pathlib import Path

import pandas as pd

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

# National holiday dates, refreshed via fetch_holidays.py.
HOLIDAYS_PATH = Path(__file__).parent / "malaysia_holidays.csv"


def _load_holidays_by_category() -> dict:
    """Loads holiday dates grouped by category from the CSV."""
    if not HOLIDAYS_PATH.exists():
        return {}
    df = pd.read_csv(HOLIDAYS_PATH)
    return {category: set(rows["date"]) for category, rows in df.groupby("category")}


_HOLIDAYS_BY_CATEGORY = _load_holidays_by_category()  # loaded once at import


def engineer_features(df: pd.DataFrame) -> pd.DataFrame:
    """Adds calendar and lag/rolling-average features to a consumption dataframe."""
    df = df.copy()
    df["date"] = pd.to_datetime(df["date"])
    df = df.sort_values(["ingredient_id", "date"]).reset_index(drop=True)

    df["day_of_week"] = df["date"].dt.dayofweek
    df["is_weekend"] = df["day_of_week"].isin(KELANTAN_WEEKEND_DAYS).astype(int)

    date_str = df["date"].dt.strftime("%Y-%m-%d")
    df["is_public_holiday"] = date_str.isin(_HOLIDAYS_BY_CATEGORY.get("public_holiday", set())).astype(int)
    df["is_commercial_observance"] = date_str.isin(_HOLIDAYS_BY_CATEGORY.get("commercial_observance", set())).astype(int)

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
