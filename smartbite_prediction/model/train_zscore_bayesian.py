"""Extra test: Bayesian Regression in the place of XGBoost.

Only the model is different. The data (SmartBite_Consumption_Data.xlsx), the 7 inputs, the z-score
and the walk-forward validation all come from train_model.py. No model is saved.
Run:  venv\\Scripts\\python model\\train_zscore_bayesian.py
"""

from sklearn.linear_model import BayesianRidge
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler

import train_model


def bayesian_regression(**settings):
    """The settings are only for XGBoost, so they are not used here."""
    # StandardScaler puts the 7 inputs on the same scale, which this model needs.
    return make_pipeline(StandardScaler(), BayesianRidge())


def main():
    train_model.new_model = bayesian_regression  # only while this file runs

    usage = train_model.load_data()
    test_dates = sorted(usage["date"].unique())[-train_model.TEST_DAYS :]
    regular = train_model.only_regular(train_model.prepare(usage))["ingredient_id"].unique()
    print(f"Tested on the newest {len(test_dates)} working days, from {test_dates[0]:%d %b %Y}, with {len(regular)} ingredients")

    # train_model.py names its prediction column "XGBoost", whichever model made it.
    results = train_model.predict_test_days(usage, test_dates, settings={})
    one, seven = (train_model.mape(tested[tested.index.isin(regular)], "XGBoost") for tested in results)
    print("\n" + " " * 26 + f"{'Next operation':>16}{f'Next {train_model.OPERATIONS} operations':>20}")
    print(f"{'Bayesian Regression MAPE':26}{one:>16.1%}{seven:>20.1%}")


if __name__ == "__main__":
    main()
