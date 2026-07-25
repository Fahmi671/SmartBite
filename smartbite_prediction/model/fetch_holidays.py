"""Offline script that refreshes model/malaysia_holidays.csv from the Calendarific API."""

import csv
import json
import os
import sys
import urllib.error
import urllib.request
from pathlib import Path

from dotenv import load_dotenv

load_dotenv(Path(__file__).parent.parent / ".env")

OUTPUT_PATH = Path(__file__).parent / "malaysia_holidays.csv"

# Maps Calendarific's holiday "type" to our category column.
TYPE_TO_CATEGORY = {
    "National holiday": "public_holiday",
    "Observance": "commercial_observance",
}


def fetch_year(api_key: str, year: int) -> list[dict]:
    url = f"https://calendarific.com/api/v2/holidays?api_key={api_key}&country=MY&year={year}"
    # Calendarific returns 403 without a browser-like User-Agent.
    request = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})

    with urllib.request.urlopen(request, timeout=15) as response:
        data = json.loads(response.read())

    return data["response"]["holidays"]


def main():
    api_key = os.environ.get("CALENDARIFIC_API_KEY")
    if not api_key:
        print("CALENDARIFIC_API_KEY not set in smartbite_prediction/.env")
        return

    years = [int(y) for y in sys.argv[1:]] or [2026]

    rows = []
    for year in years:
        try:
            holidays = fetch_year(api_key, year)
        except urllib.error.HTTPError as e:
            print(f"{year}: HTTP {e.code} — {e.read().decode()}")
            continue

        year_rows = []
        for h in holidays:
            category = next((TYPE_TO_CATEGORY[t] for t in h.get("type", []) if t in TYPE_TO_CATEGORY), None)
            if category is None:
                continue
            year_rows.append({"date": h["date"]["iso"], "name": h["name"], "category": category})

        rows.extend(year_rows)
        counts = {c: sum(1 for r in year_rows if r["category"] == c) for c in set(TYPE_TO_CATEGORY.values())}
        print(f"{year}: {counts}")

    if not rows:
        print("Nothing fetched — leaving the existing CSV untouched.")
        return

    rows.sort(key=lambda r: r["date"])
    with open(OUTPUT_PATH, "w", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=["date", "name", "category"])
        writer.writeheader()
        writer.writerows(rows)

    print(f"Wrote {len(rows)} rows to {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
