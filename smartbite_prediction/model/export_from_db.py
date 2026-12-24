"""Step 1: calculate daily usage from the database and save it for training.

Run from the smartbite_prediction folder:  venv\\Scripts\\python model\\export_from_db.py
It only reads the database. The result is saved in model/data/consumption_history.csv.
"""

import csv
import os
from pathlib import Path

import psycopg2
from dotenv import load_dotenv

FOLDER = Path(__file__).parent
CSV_PATH = FOLDER / "data" / "consumption_history.csv"

# Daily usage = opening + restock - closing - waste, for days that have a closing count.
# A count before 2 AM belongs to the working day before. Laravel uses the same rules in
# app/Support/IngredientStock.php, so change both together.
DAILY_USAGE_SQL = """
    WITH stock AS (
        SELECT "Ingredient_ID" AS ingredient_id,
               CASE WHEN "LogTime" < '02:00:00' THEN "LogDate" - 1 ELSE "LogDate" END AS date,
               "LogType" AS type,
               "Quantity" AS quantity
        FROM "StockHistoryLog"
    ),
    days AS (
        SELECT ingredient_id, date,
               COALESCE(MAX(quantity) FILTER (WHERE type = 'Opening'), 0) AS opening,
               COALESCE(SUM(quantity) FILTER (WHERE type = 'Restock'), 0) AS restock,
               MAX(quantity) FILTER (WHERE type = 'Closing') AS closing
        FROM stock
        GROUP BY ingredient_id, date
    ),
    waste AS (
        SELECT "Ingredient_ID" AS ingredient_id, "LogDate" AS date, SUM("QuantityWaste") AS quantity
        FROM "WasteLog"
        GROUP BY "Ingredient_ID", "LogDate"
    )
    SELECT ingredient_id, date,
           GREATEST(opening + restock - closing - COALESCE(waste.quantity, 0), 0) AS quantity
    FROM days
    LEFT JOIN waste USING (ingredient_id, date)
    WHERE closing IS NOT NULL
    ORDER BY ingredient_id, date
"""


def fetch_daily_usage() -> list[tuple]:
    """Returns one (ingredient_id, date, quantity) row per ingredient per working day."""
    load_dotenv(FOLDER.parent / ".env")
    connection = psycopg2.connect(
        host=os.environ["DB_HOST"],
        port=os.environ["DB_PORT"],
        dbname=os.environ["DB_NAME"],
        user=os.environ["DB_USER"],
        password=os.environ["DB_PASSWORD"],
    )
    try:
        connection.set_session(readonly=True)
        with connection.cursor() as cursor:
            cursor.execute(DAILY_USAGE_SQL)
            return cursor.fetchall()
    finally:
        connection.close()


def main():
    rows = fetch_daily_usage()
    if not rows:
        print("No closing counts found, so there is nothing to export.")
        return

    CSV_PATH.parent.mkdir(exist_ok=True)
    with open(CSV_PATH, "w", newline="", encoding="utf-8") as file:
        writer = csv.writer(file)
        writer.writerow(["ingredient_id", "date", "quantity"])
        writer.writerows(rows)

    ingredients = {row[0] for row in rows}
    dates = {row[1] for row in rows}
    print(f"Saved {len(rows)} rows: {len(ingredients)} ingredients, {len(dates)} working days, {min(dates)} to {max(dates)}")


if __name__ == "__main__":
    main()
