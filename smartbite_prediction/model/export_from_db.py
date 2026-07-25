"""Offline script that exports real consumption history from the DB to a CSV for training."""

import os
from pathlib import Path

import pandas as pd
import psycopg2
from dotenv import load_dotenv

# Loads DB credentials from smartbite_prediction/.env.
load_dotenv(Path(__file__).parent.parent / ".env")

OUTPUT_PATH = Path(__file__).parent / "data" / "consumption_history.csv"


def fetch_consumption() -> pd.DataFrame:
    """Reconstructs each ingredient's daily consumption from stock and waste logs."""
    conn = psycopg2.connect(
        host=os.environ["DB_HOST"],
        port=os.environ["DB_PORT"],
        dbname=os.environ["DB_NAME"],
        user=os.environ["DB_USER"],
        password=os.environ["DB_PASSWORD"],
    )

    stock_sql = """
        SELECT "Ingredient_ID", "LogDate", "LogType", "Quantity"
        FROM "StockHistoryLog"
        ORDER BY "Ingredient_ID", "LogDate"
    """
    # Waste is logged separately; sum per ingredient/day and merge in below.
    waste_sql = """
        SELECT "Ingredient_ID", "LogDate", SUM("QuantityWaste") AS waste
        FROM "WasteLog"
        GROUP BY "Ingredient_ID", "LogDate"
    """

    stock_df = pd.read_sql(stock_sql, conn)
    waste_df = pd.read_sql(waste_sql, conn)
    conn.close()

    if stock_df.empty:
        return pd.DataFrame(columns=["ingredient_id", "date", "quantity"])

    # Pivot into one row per ingredient/day with Opening, Closing, Restock columns.
    pivot = stock_df.pivot_table(
        index=["Ingredient_ID", "LogDate"], columns="LogType", values="Quantity", aggfunc="sum"
    ).reset_index()
    # Ensure all three columns exist even if a log type never occurs.
    for col in ["Opening", "Closing", "Restock"]:
        if col not in pivot.columns:
            pivot[col] = pd.NA

    # Track real Closing entries before filling NaN with 0, so a missing
    # log isn't mistaken for a genuine zero-stock day.
    has_closing = pivot["Closing"].notna()
    pivot[["Opening", "Closing", "Restock"]] = pivot[["Opening", "Closing", "Restock"]].fillna(0.0)

    merged = pivot.merge(waste_df, on=["Ingredient_ID", "LogDate"], how="left")
    merged["waste"] = merged["waste"].fillna(0.0)
    merged = merged[has_closing].copy()  # drop days without a real Closing log

    # Consumption = Opening + Restock - Closing - Waste, floored at 0.
    merged["quantity"] = (merged["Opening"] + merged["Restock"] - merged["Closing"] - merged["waste"]).clip(lower=0)
    merged = merged.rename(columns={"Ingredient_ID": "ingredient_id", "LogDate": "date"})

    return merged[["ingredient_id", "date", "quantity"]].sort_values(["ingredient_id", "date"])


def main():
    df = fetch_consumption()

    if df.empty:
        print("No closed stock days found in the database — nothing to export.")
        return

    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    df.to_csv(OUTPUT_PATH, index=False)
    print(f"Exported {len(df)} consumption record(s) across {df['ingredient_id'].nunique()} ingredient(s) to {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
