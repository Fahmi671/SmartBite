"""Offline script that exports real consumption history from the DB to a CSV for training."""

import os
from pathlib import Path

import pandas as pd
import psycopg2
from dotenv import load_dotenv

# Loads DB credentials from smartbite_prediction/.env.
load_dotenv(Path(__file__).parent.parent / ".env")

OUTPUT_PATH = Path(__file__).parent / "data" / "consumption_history.csv"


def connect_to_database():
    return psycopg2.connect(
        host=os.environ["DB_HOST"],
        port=os.environ["DB_PORT"],
        dbname=os.environ["DB_NAME"],
        user=os.environ["DB_USER"],
        password=os.environ["DB_PASSWORD"],
    )


def fetch_stock_logs(conn) -> pd.DataFrame:
    sql = """
        SELECT "Ingredient_ID", "LogDate", "LogType", "Quantity"
        FROM "StockHistoryLog"
        ORDER BY "Ingredient_ID", "LogDate"
    """
    return pd.read_sql(sql, conn)


def fetch_waste_logs(conn) -> pd.DataFrame:
    # Waste is logged separately; sum per ingredient/day and merge in below.
    sql = """
        SELECT "Ingredient_ID", "LogDate", SUM("QuantityWaste") AS waste
        FROM "WasteLog"
        GROUP BY "Ingredient_ID", "LogDate"
    """
    return pd.read_sql(sql, conn)


def reshape_stock_logs_to_wide_format(stock_df: pd.DataFrame) -> pd.DataFrame:
    """Turns one row per (ingredient, day, log type) into one row per (ingredient, day)
    with separate Opening/Closing/Restock columns."""
    wide_df = stock_df.pivot_table(
        index=["Ingredient_ID", "LogDate"], columns="LogType", values="Quantity", aggfunc="sum"
    ).reset_index()

    # Ensure all three columns exist even if a log type never occurs.
    for column in ["Opening", "Closing", "Restock"]:
        if column not in wide_df.columns:
            wide_df[column] = pd.NA

    return wide_df


def compute_daily_consumption(wide_stock_df: pd.DataFrame, waste_df: pd.DataFrame) -> pd.DataFrame:
    """Consumption = Opening + Restock − Closing − Waste, for days that have a real Closing entry."""
    # Remember which rows had a real Closing log BEFORE filling missing values with 0 —
    # otherwise a missing log looks identical to a genuine zero-stock day.
    has_real_closing = wide_stock_df["Closing"].notna()

    wide_stock_df = wide_stock_df.copy()
    wide_stock_df[["Opening", "Closing", "Restock"]] = wide_stock_df[["Opening", "Closing", "Restock"]].fillna(0.0)

    merged = wide_stock_df.merge(waste_df, on=["Ingredient_ID", "LogDate"], how="left")
    merged["waste"] = merged["waste"].fillna(0.0)
    merged = merged[has_real_closing].copy()  # drop days without a real Closing log

    # Consumption can't be negative — clip any data-entry inconsistencies at 0.
    merged["quantity"] = (merged["Opening"] + merged["Restock"] - merged["Closing"] - merged["waste"]).clip(lower=0)

    merged = merged.rename(columns={"Ingredient_ID": "ingredient_id", "LogDate": "date"})
    return merged[["ingredient_id", "date", "quantity"]].sort_values(["ingredient_id", "date"])


def fetch_consumption() -> pd.DataFrame:
    """Reconstructs each ingredient's daily consumption from stock and waste logs."""
    conn = connect_to_database()
    stock_df = fetch_stock_logs(conn)
    waste_df = fetch_waste_logs(conn)
    conn.close()

    if stock_df.empty:
        return pd.DataFrame(columns=["ingredient_id", "date", "quantity"])

    wide_stock_df = reshape_stock_logs_to_wide_format(stock_df)
    return compute_daily_consumption(wide_stock_df, waste_df)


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
