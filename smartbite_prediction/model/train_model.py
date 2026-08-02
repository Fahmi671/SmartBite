"""Offline script that trains the XGBoost demand model and saves it to model/xgboost_model.pkl."""

import sys
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.metrics import mean_absolute_error, mean_absolute_percentage_error, mean_squared_error
from sklearn.model_selection import GridSearchCV, TimeSeriesSplit
from xgboost import XGBRegressor

# Allow importing features.py when run directly as a script.
sys.path.insert(0, str(Path(__file__).parent))
from features import FEATURE_COLUMNS, KELANTAN_WEEKEND_DAYS, engineer_features  # noqa: E402

# Small grid, shallow trees — deep trees overfit fast on a small restaurant's
# tabular data. Searched with GridSearchCV/TimeSeriesSplit rather than fixed
# values, so each fold's validation rows are always chronologically after its
# training rows (ordinary k-fold CV would leak future rows into training).
_PARAM_GRID = {
    "max_depth": [2, 3, 4],
    "n_estimators": [100, 200],
    "learning_rate": [0.05, 0.1],
}

DATA_PATH = Path(__file__).parent / "data" / "consumption_history.csv"
MODEL_PATH = Path(__file__).parent / "xgboost_model.pkl"


def generate_synthetic_data(days: int = 120, ingredients=None) -> pd.DataFrame:
    """Generates fake daily consumption data for testing the pipeline without real data."""
    ingredients = ingredients or [f"ING{i:03d}" for i in range(1, 6)]
    rng = np.random.default_rng(42)  # fixed seed for reproducibility

    start = pd.Timestamp.today().normalize() - pd.Timedelta(days=days)
    dates = pd.date_range(start, periods=days, freq="D")

    rows = []
    for idx, ingredient_id in enumerate(ingredients):
        base_usage = 3.0 + idx * 1.5  # each ingredient has a different baseline usage rate
        for current_date in dates:
            weekend_bump = 1.4 if current_date.dayofweek in KELANTAN_WEEKEND_DAYS else 1.0
            random_noise = rng.normal(0, base_usage * 0.15)
            quantity = max(round(base_usage * weekend_bump + random_noise, 2), 0.0)
            rows.append({
                "ingredient_id": ingredient_id,
                "date": current_date.strftime("%Y-%m-%d"),
                "quantity": quantity,
            })

    return pd.DataFrame(rows)


def load_data() -> pd.DataFrame:
    """Loads real consumption history if present, else generates synthetic data."""
    if DATA_PATH.exists():
        print(f"Loading historical data from {DATA_PATH}")
        return pd.read_csv(DATA_PATH)

    print(f"{DATA_PATH} not found — generating synthetic training data instead.")
    df = generate_synthetic_data()
    DATA_PATH.parent.mkdir(parents=True, exist_ok=True)
    df.to_csv(DATA_PATH, index=False)
    print(f"Synthetic data saved to {DATA_PATH}")
    return df


def split_by_date(df: pd.DataFrame):
    """
    Splits into train/test by date (not randomly), so evaluation reflects
    real forecasting — the model never sees test-period data during training.
    """
    cutoff = df["date"].quantile(0.8, interpolation="lower")
    train_df = df[df["date"] <= cutoff]
    test_df = df[df["date"] > cutoff]

    if test_df.empty:
        print("Not enough date range to hold out a test split — training on everything, skipping evaluation.")
        return df, df

    return train_df, test_df


def choose_and_train_model(X_train, y_train) -> XGBRegressor:
    """
    Searches a small grid of hyperparameters using time-aware cross-validation,
    and returns the best model found. Falls back to one fixed configuration
    if there isn't enough data to cross-validate meaningfully.
    """
    # Need enough rows for at least 2 CV folds with a sane amount per fold.
    n_splits = min(3, len(X_train) // 30)

    if n_splits < 2:
        print(f"Only {len(X_train)} training rows — too few to cross-validate, using default hyperparameters.")
        model = XGBRegressor(n_estimators=200, max_depth=3, learning_rate=0.1, random_state=42)
        model.fit(X_train, y_train)
        return model

    search = GridSearchCV(
        XGBRegressor(random_state=42),
        _PARAM_GRID,
        cv=TimeSeriesSplit(n_splits=n_splits),
        scoring="neg_mean_absolute_error",
    )
    search.fit(X_train, y_train)
    print(f"Best hyperparameters ({n_splits}-fold time series CV): {search.best_params_}")
    return search.best_estimator_


def evaluate_model(model, X_test, y_test):
    """Prints MAE, RMSE, and MAPE for the model on the held-out test set."""
    predictions = model.predict(X_test)

    mae = mean_absolute_error(y_test, predictions)
    rmse = np.sqrt(mean_squared_error(y_test, predictions))
    print(f"Test MAE:  {mae:.3f}")
    print(f"Test RMSE: {rmse:.3f}")

    # MAPE is undefined when the actual value is 0, so those rows are excluded.
    has_nonzero_actual = y_test != 0
    excluded_count = (~has_nonzero_actual).sum()

    if has_nonzero_actual.any():
        mape = mean_absolute_percentage_error(y_test[has_nonzero_actual], predictions[has_nonzero_actual]) * 100
        note = f" ({excluded_count} zero-actual row(s) excluded)" if excluded_count else ""
        verdict = "PASS" if mape < 20 else "FAIL"
        print(f"Test MAPE: {mape:.1f}%{note}  ({verdict} - target < 20%)")
    else:
        print("Test MAPE: undefined — all test rows have a zero actual value")


def main():
    df = load_data()
    df = engineer_features(df)
    # Drop rows with incomplete lag features (each ingredient's first 7 days).
    df = df.dropna(subset=FEATURE_COLUMNS + ["quantity"])

    if df.empty:
        print("No usable rows after dropping NaN lag features — need at least 8 days of history per ingredient.")
        return

    train_df, test_df = split_by_date(df)
    X_train, y_train = train_df[FEATURE_COLUMNS], train_df["quantity"]
    X_test, y_test = test_df[FEATURE_COLUMNS], test_df["quantity"]

    model = choose_and_train_model(X_train, y_train)
    evaluate_model(model, X_test, y_test)

    joblib.dump(model, MODEL_PATH)
    print(f"Model saved to {MODEL_PATH}")


if __name__ == "__main__":
    main()
