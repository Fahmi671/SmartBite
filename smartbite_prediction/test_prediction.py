"""Checks the prediction rules. Run from this folder:  venv\\Scripts\\python -m unittest

It uses made-up numbers and no internet or database.
"""

import io
import json
import sys
import tempfile
import unittest
from datetime import date, timedelta
from pathlib import Path
from unittest.mock import patch

import pandas as pd
from fastapi import HTTPException

import main
from model import features

sys.path.insert(0, str(Path(__file__).parent / "model"))  # train_model.py is run from that folder
import train_model  # noqa: E402

START = date(2026, 8, 1)


def usage(quantities, ingredient_id="ING001"):
    return [
        {"ingredient_id": ingredient_id, "date": START + timedelta(days=i), "quantity": quantity}
        for i, quantity in enumerate(quantities)
    ]


class SameAsLastTime:
    """Stands in for XGBoost: predicts the usage of 1 working day ago."""

    def predict(self, rows):
        return rows["usage_1_day_ago"].to_numpy()


class PredictionTest(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        for target in (
            patch.object(features, "HOLIDAY_FOLDER", Path(folder.name)),  # never the real holiday files
            patch.dict(features._holidays, {2026: {"2026-08-31"}}, clear=True),
            patch.object(main, "model", SameAsLastTime()),
        ):
            target.start()
            self.addCleanup(target.stop)

    def predict(self, target_date, rows, operations=1):
        return main.predict(main.PredictionRequest(target_date=target_date, operations=operations, usage=rows)).predictions

    def test_calendar_comes_from_each_date(self):
        rows = features.add_features(pd.DataFrame(usage([1] * 40))).set_index("date")
        monday = rows.loc["2026-08-31"]
        self.assertEqual([0, 0, 1], list(monday[features.FEATURES[:3]]))  # Monday, not weekend, holiday
        friday = rows.loc["2026-08-07"]
        self.assertEqual([4, 1, 0], list(friday[features.FEATURES[:3]]))  # Friday, weekend
        self.assertNotIn("is_salary_day", rows.columns)

    def test_days_ago_skip_closed_days_and_compare_with_normal(self):
        rows = usage(range(1, 16))
        rows[-1]["date"] += timedelta(days=5)  # closed for 5 days before the last day
        last = features.add_features(pd.DataFrame(rows)).iloc[-1]
        self.assertEqual(7.5, last["normal_usage"])  # average of 1 to 14
        self.assertAlmostEqual(14 / 7.5, last["usage_1_day_ago"])
        self.assertAlmostEqual(8 / 7.5, last["usage_7_days_ago"])
        self.assertAlmostEqual(1 / 7.5, last["usage_14_days_ago"])

    def test_usual_weekday(self):
        # 4 weeks: 8 on Fridays and 1 on other days, so normal is 2. Friday 28 August is the last day.
        rows = usage([8.0 if day % 7 == 6 else 1.0 for day in range(28)] + [float("nan")])
        saturday = features.add_features(pd.DataFrame(rows)).tail(1)
        self.assertEqual([0.75], list(features.usual_weekday(saturday) / 2))
        friday = saturday.assign(day_of_week=4)
        self.assertEqual([2.5], list(features.usual_weekday(friday) / 2))  # halfway between 8 / 2 and 1

    def test_only_usage_before_the_target_date_is_used(self):
        rows = usage([5.0] * 19 + [6.5] + [999.0] * 3)
        # The average of 1 day ago (6.5), normal (101.5 / 20 = 5.075) and the last 7 days (36.5 / 7) is 5.596.
        # The usual Friday is 5.05: two Fridays of 5, pulled 4/6 of the way to normal. The mix is halfway.
        self.assertEqual({"ING001": 5.323}, self.predict(START + timedelta(days=20), rows))

    def test_seven_operations_use_the_calendar_of_each_date(self):
        class DoubleOnHolidays:
            def predict(self, rows):
                return 1 + rows["is_public_holiday"].to_numpy()

        # 25 to 31 August: six normal days of 3, and the 31st is a holiday: (2 x 3 + 3 + 3) / 3 = 4.
        # The usual weekday is always 3, so the holiday becomes (4 + 3) / 2 = 3.5.
        with patch.object(main, "model", DoubleOnHolidays()):
            self.assertEqual({"ING001": 21.5}, self.predict(date(2026, 8, 25), usage([3.0] * 24), operations=7))

    def test_ingredients_are_kept_apart(self):
        rows = usage([2.0] * 20) + usage([30.0] * 20, "ING002") + usage([0.0] * 20, "ING003") + usage([4.0] * 5, "ING004")
        # Never used, or fewer than 14 working days: no comparison with normal is possible.
        expected = {"ING001": 2.0, "ING002": 30.0, "ING003": None, "ING004": None}
        self.assertEqual(expected, self.predict(START + timedelta(days=20), rows))

    def test_error_and_mape(self):
        tested = pd.DataFrame({
            "ingredient_id": ["ING001", "ING001", "ING001", "ING002", "ING003"],
            "quantity": [5.0, 10.0, 0.0, 1.0, 2.0],
            "Mix": [6.0, 8.0, 3.0, 1.5, 4.0],
        }).set_index("ingredient_id")
        # ING001 missed 1 + 2 + 3 of 15 = 40%, ING002 0.5 of 1 = 50% and ING003 2 of 2 = 100%.
        self.assertAlmostEqual(0.50, train_model.typical_error(tested, "Mix"))  # the middle
        # 1/5, 2/10, 0.5/1 and 2/2. The day with no usage is skipped.
        self.assertAlmostEqual(1.90 / 4, train_model.mape(tested, "Mix"))

    def test_untrained_model_is_refused(self):
        with patch.object(main, "model", None), self.assertRaises(HTTPException) as error:
            self.predict(START + timedelta(days=20), usage([1.0] * 20))
        self.assertEqual(503, error.exception.status_code)

    def test_offline_calendar_is_asked_once_and_not_remembered(self):
        features._holidays.clear()
        with patch("urllib.request.urlopen", side_effect=OSError) as calendar, patch("builtins.print"):
            rows = features.add_features(pd.DataFrame(usage([1] * 40)))
        self.assertEqual((0, 1, {}), (rows["is_public_holiday"].sum(), calendar.call_count, features._holidays))

    def test_saved_holidays_are_used_when_the_calendar_is_down(self):
        day = {"date": {"iso": "2026-08-31"}, "type": ["National holiday"], "states": "All"}
        answer = io.StringIO(json.dumps({"response": {"holidays": [day]}}))
        for calendar in ({"return_value": answer}, {"side_effect": OSError}):  # online first, then down
            features._holidays.clear()
            with patch("urllib.request.urlopen", **calendar), patch("builtins.print"):
                self.assertEqual({"2026-08-31"}, features.public_holidays(2026))


if __name__ == "__main__":
    unittest.main()
