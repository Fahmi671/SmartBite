"""Step 3: train XGBoost and measure its error.

Run export_from_db.py first, then:  venv\\Scripts\\python model\\train_model.py
The trained model is saved in model/xgboost_model.pkl.
"""

from pathlib import Path

import joblib
import pandas as pd
from sklearn.model_selection import GridSearchCV, TimeSeriesSplit
from xgboost import XGBRegressor

from features import FEATURES, NORMAL_DAYS, add_calendar, add_features, predict_usage, public_holidays, usual_weekday

FOLDER = Path(__file__).parent
CSV_PATH = FOLDER / "data" / "consumption_history.csv"
MODEL_PATH = FOLDER / "xgboost_model.pkl"

TEST_DAYS = 42  # the newest working days, used to measure the error
RETRAIN_EVERY = 7  # working days
OPERATIONS = 7  # the longer prediction on the manager's page
TARGET_MAPE = 0.20
MAX_TARGET = 3  # one extreme day counts as at most 3x normal while learning
REGULAR_SHARE = 0.5  # used on at least half of the working days; the rest are "rarely used"

SETTINGS_TO_TRY = {
    "max_depth": [2, 3],
    "n_estimators": [50, 100, 200],
    "learning_rate": [0.03, 0.05],
    "min_child_weight": [5, 20],
}


def load_data() -> pd.DataFrame:
    """Reads the exported usage and returns the rows XGBoost can learn from, oldest first."""
    df = add_features(pd.read_csv(CSV_PATH))
    for year in df["date"].dt.year.unique():
        if not public_holidays(year):
            raise SystemExit("Training stopped: the holiday calendar could not be reached. Try again later.")
    df = df.dropna(subset=FEATURES)
    if df["date"].nunique() <= TEST_DAYS + RETRAIN_EVERY:
        raise SystemExit("Training stopped: not enough working days in consumption_history.csv.")
    return df.sort_values(["date", "ingredient_id"], ignore_index=True)


def new_model(**settings) -> XGBRegressor:
    # "absoluteerror" makes a few extreme days count less.
    return XGBRegressor(objective="reg:absoluteerror", subsample=0.8, random_state=42, **settings)


def only_regular(df: pd.DataFrame) -> pd.DataFrame:
    """Leaves out rarely used ingredients: their usage is mostly 0, so there is no pattern to learn."""
    newest = df[df["date"].isin(sorted(df["date"].unique())[-NORMAL_DAYS:])]
    used_share = (newest["quantity"] > 0).groupby(newest["ingredient_id"]).mean()
    return df[df["ingredient_id"].isin(used_share[used_share >= REGULAR_SHARE].index)]


def target(df: pd.DataFrame) -> pd.Series:
    """XGBoost learns usage compared with normal, the same scale as its features."""
    return (df["quantity"] / df["normal_usage"]).clip(upper=MAX_TARGET)


def find_best_settings(df: pd.DataFrame) -> dict:
    """Tries each combination of settings, always testing on later rows than it learned from."""
    search = GridSearchCV(new_model(), SETTINGS_TO_TRY, cv=TimeSeriesSplit(3), scoring="neg_mean_absolute_error")
    df = only_regular(df)
    search.fit(df[FEATURES], target(df))
    return search.best_params_


def predict_test_days(df: pd.DataFrame, test_dates: list, settings: dict) -> tuple[pd.DataFrame, pd.DataFrame]:
    """Predicts from every test day, learning only from the days before its group of 7.

    Returns the results for one operation, and for the total of 7 operations.
    """
    one, seven = [], []
    for group in range(0, len(test_dates), RETRAIN_EVERY):
        past = only_regular(df[df["date"] < test_dates[group]])
        model = new_model(**settings).fit(past[FEATURES], target(past))
        for start in range(group, group + RETRAIN_EVERY):
            known = df[df["date"] == test_dates[start]].set_index("ingredient_id")
            days = []
            for date in test_dates[start : start + OPERATIONS]:
                # The calendar of that date, with only the usage that was known at the start.
                rows = add_calendar(known.assign(date=date))
                normal = rows["normal_usage"]
                days.append(pd.DataFrame({
                    "start": start,
                    "quantity": df[df["date"] == date].set_index("ingredient_id")["quantity"],
                    "Mix (used)": predict_usage(model, rows),
                    "XGBoost alone": model.predict(rows[FEATURES]).clip(min=0) * normal,
                    "Usual weekday": usual_weekday(rows),
                    "7-day average": rows["average_last_7_days"] * normal,
                }))
            one.append(days[0])
            if len(days) == OPERATIONS:
                seven.append(pd.concat(days).groupby(["ingredient_id", "start"]).sum().reset_index("start"))
    return pd.concat(one), pd.concat(seven)


def missed_share(tested: pd.DataFrame, name: str) -> pd.Series:
    """Total missed / total used, for each ingredient."""
    missed = (tested[name] - tested["quantity"]).abs().groupby(level="ingredient_id").sum()
    return missed / tested["quantity"].groupby(level="ingredient_id").sum()


def typical_error(tested: pd.DataFrame, name: str) -> float:
    """The missed share of the middle ingredient."""
    return missed_share(tested, name).median()


def wape(tested: pd.DataFrame, name: str) -> float:
    """Weighted Absolute Percentage Error, averaged over the ingredients.

    kg, L and pcs cannot be added together, so it is calculated for each ingredient first.
    """
    return missed_share(tested, name).mean()


def mape(tested: pd.DataFrame, name: str) -> float:
    """Mean Absolute Percentage Error: the average of missed / used over every prediction.

    Days when nothing was used are skipped, because a percentage of 0 is impossible.
    """
    used = tested[tested["quantity"] > 0]
    return ((used[name] - used["quantity"]).abs() / used["quantity"]).mean()


def show_errors(df: pd.DataFrame, one: pd.DataFrame, seven: pd.DataFrame):
    """Prints the error of the mix next to XGBoost alone and the simple average."""
    regular = only_regular(df)["ingredient_id"].unique()
    results = {
        "Next operation": one[one.index.isin(regular)],
        f"Next {OPERATIONS} operations": seven[seven.index.isin(regular)],
    }

    print(f"\nAccuracy for {len(regular)} regularly used ingredients (lower is better)\n")
    print(" " * 16 + "".join(f"{title:>32}" for title in results))
    print(" " * 16 + f"{'Error':>14}{'WAPE':>9}{'MAPE':>9}" * len(results))
    for name in ["Mix (used)", "XGBoost alone", "Usual weekday", "7-day average"]:
        numbers = "".join(
            f"{typical_error(tested, name):>14.1%}{wape(tested, name):>9.1%}{mape(tested, name):>9.1%}"
            for tested in results.values()
        )
        print(f"{name:16}{numbers}")

    print(f"\nTarget: MAPE below {TARGET_MAPE:.0%}")
    for title, tested in results.items():
        result = mape(tested, "Mix (used)")
        print(f"  {title}: {result:.1%} - {'MET' if result < TARGET_MAPE else 'NOT MET'}")
    print("\nError = total missed / total used for each ingredient, then the middle ingredient.")
    print("WAPE  = the same, but the average of all the ingredients.")
    print("MAPE  = average % missed of all predictions. Very small quantities push it up.")


def main():
    df = load_data()
    dates = sorted(df["date"].unique())
    test_dates = dates[-TEST_DAYS:]
    print(f"Data: {len(df)} rows, {dates[0]:%d %b %Y} to {dates[-1]:%d %b %Y}")
    print(f"Tested on the newest {TEST_DAYS} working days, from {test_dates[0]:%d %b %Y}")

    settings = find_best_settings(df[df["date"] < test_dates[0]])
    print(f"Best settings: {settings}")
    show_errors(df, *predict_test_days(df, test_dates, settings))

    # The saved model learns from every day, including the test days.
    learn = only_regular(df)
    model = new_model(**settings).fit(learn[FEATURES], target(learn))
    joblib.dump(model, MODEL_PATH)

    print("\nWhat XGBoost looked at most:")
    importance = pd.Series(model.feature_importances_, FEATURES).sort_values(ascending=False)
    print(importance.map("{:.0%}".format).to_string())
    print(f"\nSaved {MODEL_PATH.name}")


if __name__ == "__main__":
    main()
