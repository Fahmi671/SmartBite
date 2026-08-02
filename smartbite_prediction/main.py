"""FastAPI service that predicts next-day ingredient consumption from recent history."""

from pathlib import Path
from typing import List

import joblib
import pandas as pd
from fastapi import FastAPI
from pydantic import BaseModel

# Must match the feature engineering used at training time.
from model.features import FEATURE_COLUMNS, engineer_features

app = FastAPI(title="SmartBite Demand Prediction Service")

MODEL_PATH = Path(__file__).parent / "model" / "xgboost_model.pkl"

# Loaded once at startup; None if train_model.py hasn't produced a model yet.
model = joblib.load(MODEL_PATH) if MODEL_PATH.exists() else None


class ConsumptionRecord(BaseModel):
    """One day's actual consumption for one ingredient."""
    ingredient_id: str
    date: str
    quantity: float


class PredictionRequest(BaseModel):
    """Body of POST /predict: ingredient plus its recent consumption history."""
    ingredient_id: str
    history: List[ConsumptionRecord]


class PredictionResponse(BaseModel):
    """What /predict sends back."""
    ingredient_id: str
    predicted_quantity: float


@app.get("/health")
def health():
    """Liveness check; reports whether the trained model loaded."""
    return {"status": "ok", "model_loaded": model is not None}


def append_tomorrow_placeholder(records: list, ingredient_id: str) -> list:
    """Adds an empty row for the day after the given history, so engineer_features()
    computes tomorrow's own calendar/lag features — that's the row we predict on."""
    latest_known_date = max(pd.to_datetime(r["date"]) for r in records)
    tomorrow = latest_known_date + pd.Timedelta(days=1)
    records.append({
        "ingredient_id": ingredient_id,
        "date": tomorrow.strftime("%Y-%m-%d"),
        "quantity": float("nan"),
    })
    return records


def average_of_history(history: List[ConsumptionRecord]) -> float:
    return sum(r.quantity for r in history) / len(history)


@app.post("/predict", response_model=PredictionResponse)
def predict(request: PredictionRequest):
    if not request.history:
        return PredictionResponse(ingredient_id=request.ingredient_id, predicted_quantity=0.0)

    records = [r.model_dump() for r in request.history]
    records = append_tomorrow_placeholder(records, request.ingredient_id)

    df = pd.DataFrame(records)
    df = engineer_features(df)
    tomorrow_row = df.sort_values("date").iloc[-1]

    # Not enough history for lag features, or no trained model yet: fall back to a plain average.
    if model is None or pd.isna(tomorrow_row[FEATURE_COLUMNS]).any():
        avg = average_of_history(request.history)
        return PredictionResponse(ingredient_id=request.ingredient_id, predicted_quantity=round(avg, 2))

    features = tomorrow_row[FEATURE_COLUMNS].to_frame().T.astype(float)
    predicted = float(model.predict(features)[0])

    # Clamp to 0 since consumption can't be negative.
    return PredictionResponse(
        ingredient_id=request.ingredient_id,
        predicted_quantity=round(max(predicted, 0.0), 2),
    )
