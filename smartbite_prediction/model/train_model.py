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
        base = 3.0 + idx * 1.5  # each ingredient has a different baseline usage rate
        for current_date in dates:
            weekend_bump = 1.4 if current_date.dayofweek in KELANTAN_WEEKEND_DAYS else 1.0
            noise = rng.normal(0, base * 0.15)
            quantity = max(round(base * weekend_bump + noise, 2), 0.0)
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


def main():
    df = load_data()
    df = engineer_features(df)
    # Drop rows with incomplete lag features (each ingredient's first 7 days).
    df = df.dropna(subset=FEATURE_COLUMNS + ["quantity"])

    if df.empty:
        print("No usable rows after dropping NaN lag features — need at least 8 days of history per ingredient.")
        return

    # Split by date (not randomly) so evaluation reflects real forecasting.
    cutoff = df["date"].quantile(0.8, interpolation="lower")
    train_df = df[df["date"] <= cutoff]
    test_df = df[df["date"] > cutoff]

    if test_df.empty:
        print("Not enough date range to hold out a test split — training on everything, skipping evaluation.")
        train_df = df
        test_df = df

    X_train, y_train = train_df[FEATURE_COLUMNS], train_df["quantity"]
    X_test, y_test = test_df[FEATURE_COLUMNS], test_df["quantity"]

    # Need enough rows for at least 2 CV folds with a sane amount per fold;
    # too little training data to cross-validate meaningfully falls back to
    # one reasonable fixed configuration instead of erroring out.
    n_splits = min(3, len(train_df) // 30)
    if n_splits >= 2:
        search = GridSearchCV(
            XGBRegressor(),
            _PARAM_GRID,
            cv=TimeSeriesSplit(n_splits=n_splits),
            scoring="neg_mean_absolute_error",
        )
        search.fit(X_train, y_train)
        model = search.best_estimator_
        print(f"Best hyperparameters ({n_splits}-fold time series CV): {search.best_params_}")
    else:
        print(f"Only {len(train_df)} training rows — too few to cross-validate, using default hyperparameters.")
        model = XGBRegressor(n_estimators=200, max_depth=3, learning_rate=0.1)
        model.fit(X_train, y_train)

    # Evaluate on the held-out test set.
    predictions = model.predict(X_test)
    mae = mean_absolute_error(y_test, predictions)
    rmse = np.sqrt(mean_squared_error(y_test, predictions))
    print(f"Test MAE:  {mae:.3f}")
    print(f"Test RMSE: {rmse:.3f}")

    # MAPE is undefined at 0 actuals, so exclude those rows.
    nonzero = y_test != 0
    excluded = (~nonzero).sum()
    if nonzero.any():
        mape = mean_absolute_percentage_error(y_test[nonzero], predictions[nonzero]) * 100
        note = f" ({excluded} zero-actual row(s) excluded)" if excluded else ""
        print(f"Test MAPE: {mape:.1f}%{note}  ({'PASS' if mape < 20 else 'FAIL'} - target < 20%)")
    else:
        print("Test MAPE: undefined — all test rows have a zero actual value")

    joblib.dump(model, MODEL_PATH)
    print(f"Model saved to {MODEL_PATH}")


if __name__ == "__main__":
    main()
