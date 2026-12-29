"""Step 2: train XGBoost and measure its error (XGBoost only).

The usage comes only from SmartBite_Consumption_Data.xlsx, not from the database.
Normalization: z-score. The average and the standard deviation of each test round come only from
the days before that round, so there is no data leakage. The MAPE is measured in kg, L and pcs.
Run:  venv\\Scripts\\python model\\train_model.py
The trained model is saved in model/xgboost_model.pkl.
"""

from pathlib import Path

import joblib
import pandas as pd
from sklearn.model_selection import GridSearchCV, TimeSeriesSplit
from xgboost import XGBRegressor

from features import FEATURES, MIN_DAYS, add_calendar, add_features, predict_usage, public_holidays

FOLDER = Path(__file__).parent
EXCEL_PATH = FOLDER.parents[1] / "SmartBite_Consumption_Data.xlsx"
MODEL_PATH = FOLDER / "xgboost_model.pkl"

TEST_DAYS = 42  # the newest working days, used to measure the error
RETRAIN_EVERY = 7  # working days
OPERATIONS = 7  # the longer prediction on the manager's page
REGULAR_DAYS = 90  # the newest working days, used to find the rarely used ingredients
REGULAR_SHARE = 0.5  # used on at least half of those days; the rest are "rarely used"

SETTINGS_TO_TRY = {
    "max_depth": [2, 3],
    "n_estimators": [50, 100, 200],
    "learning_rate": [0.03, 0.05],
    "min_child_weight": [5, 20],
}


def load_data() -> pd.DataFrame:
    """Reads the Excel file and returns the usage, one row per ingredient and working day, oldest first."""
    # One row per ingredient, one column per working date.
    usage = pd.read_excel(EXCEL_PATH).drop(columns=["Ingredient", "Unit"])
    usage = usage.melt("Ingredient_ID", var_name="date", value_name="quantity").rename(columns={"Ingredient_ID": "ingredient_id"})
    usage["date"] = pd.to_datetime(usage["date"])
    for year in usage["date"].dt.year.unique():
        if not public_holidays(year):
            raise SystemExit("Training stopped: the holiday calendar could not be reached. Try again later.")
    if usage["date"].nunique() <= MIN_DAYS + TEST_DAYS + RETRAIN_EVERY:
        raise SystemExit(f"Training stopped: not enough working days in {EXCEL_PATH.name}.")
    return usage.sort_values(["date", "ingredient_id"], ignore_index=True)


def prepare(usage: pd.DataFrame, before=None) -> pd.DataFrame:
    """Adds the 7 inputs and the z-score. The first 14 working days have no "14 days ago", so they are only history."""
    df = add_features(usage, before).dropna(subset=FEATURES)
    return df.sort_values(["date", "ingredient_id"], ignore_index=True)


def new_model(**settings) -> XGBRegressor:
    # "absoluteerror" makes a few extreme days count less.
    return XGBRegressor(objective="reg:absoluteerror", subsample=0.8, random_state=42, **settings)


def only_regular(df: pd.DataFrame) -> pd.DataFrame:
    """Leaves out rarely used ingredients: their usage is mostly 0, so there is no pattern to learn."""
    newest = df[df["date"].isin(sorted(df["date"].unique())[-REGULAR_DAYS:])]
    used_share = (newest["quantity"] > 0).groupby(newest["ingredient_id"]).mean()
    return df[df["ingredient_id"].isin(used_share[used_share >= REGULAR_SHARE].index)]


def find_best_settings(usage: pd.DataFrame) -> dict:
    """Tries each combination of settings, always testing on later rows than it learned from."""
    search = GridSearchCV(new_model(), SETTINGS_TO_TRY, cv=TimeSeriesSplit(3), scoring="neg_mean_absolute_error")
    df = only_regular(prepare(usage))
    search.fit(df[FEATURES], df["zscore"])
    return search.best_params_


def predict_test_days(usage: pd.DataFrame, test_dates: list, settings: dict) -> tuple[pd.DataFrame, pd.DataFrame]:
    """Walk-forward validation: predicts from every test day, learning only from the days before its group of 7.

    Returns the results for one operation, and for the total of 7 operations.
    """
    one, seven = [], []
    for group in range(0, len(test_dates), RETRAIN_EVERY):
        df = prepare(usage, before=test_dates[group])  # the z-score of this round
        past = only_regular(df[df["date"] < test_dates[group]])
        model = new_model(**settings).fit(past[FEATURES], past["zscore"])
        for start in range(group, group + RETRAIN_EVERY):
            known = df[df["date"] == test_dates[start]].set_index("ingredient_id")
            days = []
            for date in test_dates[start : start + OPERATIONS]:
                # The calendar of that date, with only the usage that was known at the start.
                rows = add_calendar(known.assign(date=date))
                days.append(pd.DataFrame({
                    "start": start,
                    "quantity": df[df["date"] == date].set_index("ingredient_id")["quantity"],
                    "XGBoost": predict_usage(model, rows),  # the same function as the manager's page
                }))
            one.append(days[0])
            if len(days) == OPERATIONS:
                seven.append(pd.concat(days).groupby(["ingredient_id", "start"]).sum().reset_index("start"))
    return pd.concat(one), pd.concat(seven)


def mape(tested: pd.DataFrame, name: str) -> float:
    """Mean Absolute Percentage Error: the average of missed / used over every prediction.

    Days when nothing was used are skipped, because a percentage of 0 is impossible.
    """
    used = tested[tested["quantity"] > 0]
    return ((used[name] - used["quantity"]).abs() / used["quantity"]).mean()


def show_mape(usage: pd.DataFrame, one: pd.DataFrame, seven: pd.DataFrame):
    """Prints the MAPE of XGBoost."""
    regular = only_regular(prepare(usage))["ingredient_id"].unique()
    print(f"{len(regular)} of {usage['ingredient_id'].nunique()} ingredients are used regularly and counted in the MAPE")
    results = {
        "Next operation": one[one.index.isin(regular)],
        f"Next {OPERATIONS} operations": seven[seven.index.isin(regular)],
    }

    print("\n" + " " * 16 + "".join(f"{title:>24}" for title in results))
    print(f"{'XGBoost MAPE':16}" + "".join(f"{mape(tested, 'XGBoost'):>24.1%}" for tested in results.values()))


def main():
    usage = load_data()
    dates = sorted(usage["date"].unique())
    test_dates = dates[-TEST_DAYS:]
    print(f"Data: {EXCEL_PATH.name}, {len(usage)} rows, {dates[0]:%d %b %Y} to {dates[-1]:%d %b %Y}")
    print(f"Tested on the newest {TEST_DAYS} working days, from {test_dates[0]:%d %b %Y}")

    settings = find_best_settings(usage[usage["date"] < test_dates[0]])
    print(f"Settings: {settings}")
    show_mape(usage, *predict_test_days(usage, test_dates, settings))

    # The saved model learns from every day, including the test days.
    learn = only_regular(prepare(usage))
    model = new_model(**settings).fit(learn[FEATURES], learn["zscore"])
    joblib.dump(model, MODEL_PATH)

    print(f"\nSaved {MODEL_PATH.name}")


if __name__ == "__main__":
    main()
