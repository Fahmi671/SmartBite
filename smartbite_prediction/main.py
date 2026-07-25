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


@app.post("/predict", response_model=PredictionResponse)
def predict(request: PredictionRequest):
    if not request.history:
        return PredictionResponse(ingredient_id=request.ingredient_id, predicted_quantity=0.0)

    records = [r.model_dump() for r in request.history]

    # Append a placeholder row for the day after the history so
    # engineer_features() computes that day's own features to predict on.
    target_date = max(pd.to_datetime(r["date"]) for r in records) + pd.Timedelta(days=1)
    records.append({
        "ingredient_id": request.ingredient_id,
        "date": target_date.strftime("%Y-%m-%d"),
        "quantity": float("nan"),
    })

    df = pd.DataFrame(records)
    df = engineer_features(df)
    latest = df.sort_values("date").iloc[-1]

    # Not enough history for lag features: fall back to a plain average.
    if model is None or pd.isna(latest[FEATURE_COLUMNS]).any():
        avg = sum(r.quantity for r in request.history) / len(request.history)
        return PredictionResponse(ingredient_id=request.ingredient_id, predicted_quantity=round(avg, 2))

    features = latest[FEATURE_COLUMNS].to_frame().T.astype(float)
    predicted = float(model.predict(features)[0])

    # Clamp to 0 since consumption can't be negative.
    return PredictionResponse(
        ingredient_id=request.ingredient_id,
        predicted_quantity=round(max(predicted, 0.0), 2),
    )
