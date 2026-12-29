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

    def test_days_ago_skip_closed_days_and_use_the_zscore(self):
        rows = usage(range(1, 16))
        rows[-1]["date"] += timedelta(days=5)  # closed for 5 days before the last day
        last = features.add_features(pd.DataFrame(rows), before=rows[-1]["date"]).iloc[-1]
        deviation = 17.5**0.5  # standard deviation of 1 to 14
        self.assertEqual(7.5, last["average"])  # average of 1 to 14, without the last day
        self.assertAlmostEqual(deviation, last["deviation"])
        self.assertAlmostEqual((14 - 7.5) / deviation, last["usage_1_day_ago"])
        self.assertAlmostEqual((8 - 7.5) / deviation, last["usage_7_days_ago"])
        self.assertAlmostEqual((1 - 7.5) / deviation, last["usage_14_days_ago"])
        self.assertAlmostEqual((11 - 7.5) / deviation, last["average_last_7_days"])  # average of 8 to 14

    def test_later_usage_does_not_change_the_zscore_of_earlier_days(self):
        round_start = START + timedelta(days=20)
        first, second = (
            features.add_features(pd.DataFrame(usage(list(range(1, 21)) + later)), before=round_start).head(20)
            for later in ([5.0] * 7, [999.0] * 7)
        )
        pd.testing.assert_frame_equal(first, second)

    def test_only_usage_before_the_target_date_is_used(self):
        rows = usage([5.0] * 19 + [6.5] + [999.0] * 3)
        # The newest usage before the target date is 6.5. The 999s are on or after it.
        self.assertEqual({"ING001": 6.5}, self.predict(START + timedelta(days=20), rows))

    def test_seven_operations_use_the_calendar_of_each_date(self):
        class MoreOnHolidays:
            def predict(self, rows):
                return rows["is_public_holiday"].to_numpy()  # z-score 0 = the average, 1 = one deviation more

        # 25 to 31 August: the average is 3 and the deviation is 1. Six days of 3, and the 31st is a holiday: 3 + 1 = 4.
        quantities = [3.0 - (23 / 24) ** 0.5, 3.0 + (23 / 24) ** 0.5] * 12
        with patch.object(main, "model", MoreOnHolidays()):
            self.assertEqual({"ING001": 22.0}, self.predict(date(2026, 8, 25), usage(quantities), operations=7))

    def test_ingredients_are_kept_apart(self):
        rows = usage([2.0] * 20) + usage([30.0] * 20, "ING002") + usage([0.0] * 20, "ING003") + usage([4.0] * 5, "ING004")
        # Never used, or fewer than 14 working days: there is no prediction.
        expected = {"ING001": 2.0, "ING002": 30.0, "ING003": None, "ING004": None}
        self.assertEqual(expected, self.predict(START + timedelta(days=20), rows))

    def test_mape(self):
        tested = pd.DataFrame({
            "ingredient_id": ["ING001", "ING001", "ING001", "ING002", "ING003"],
            "quantity": [5.0, 10.0, 0.0, 1.0, 2.0],
            "XGBoost": [6.0, 8.0, 3.0, 1.5, 4.0],
        }).set_index("ingredient_id")
        # 1/5, 2/10, 0.5/1 and 2/2. The day with no usage is skipped.
        self.assertAlmostEqual(1.90 / 4, train_model.mape(tested, "XGBoost"))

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
