"""The prediction service: receives usage from Laravel and sends back the prediction.

Run from the smartbite_prediction folder:  venv\\Scripts\\python -m uvicorn main:app --port 8001
Restart it after training again, because the model is loaded only once, when the service starts.
"""

from datetime import date
from pathlib import Path

import joblib
import pandas as pd
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from model.features import add_features, predict_operations

MODEL_PATH = Path(__file__).parent / "model" / "xgboost_model.pkl"

app = FastAPI(title="SmartBite Demand Prediction")
model = joblib.load(MODEL_PATH) if MODEL_PATH.exists() else None


class DailyUsage(BaseModel):
    """How much of one ingredient was used on one working day."""

    ingredient_id: str
    date: date
    quantity: float = Field(ge=0)


class PredictionRequest(BaseModel):
    """What Laravel sends: the first date to predict, how many operations, and the usage before that date."""

    target_date: date
    operations: int = Field(default=1, ge=1, le=7)
    usage: list[DailyUsage] = Field(min_length=1)


class PredictionResponse(BaseModel):
    """Predicted quantity per ingredient, for all the operations together. Null means there are too few working days to predict."""

    predictions: dict[str, float | None]


@app.get("/health")
def health():
    """Shows whether the service is running and the trained model is loaded."""
    return {"status": "ok", "model_loaded": model is not None}


@app.post("/predict", response_model=PredictionResponse)
def predict(request: PredictionRequest):
    if model is None:
        raise HTTPException(503, "The model is not trained yet. Run model/train_model.py, then restart the service.")

    # Never learn from the target date itself or anything after it.
    past = [row.model_dump() for row in request.usage if row.date < request.target_date]
    ingredients = {row.ingredient_id for row in request.usage}
    target_day = [{"ingredient_id": i, "date": request.target_date, "quantity": float("nan")} for i in ingredients]

    df = add_features(pd.DataFrame(past + target_day))
    rows = df[df["date"] == pd.Timestamp(request.target_date)].set_index("ingredient_id")
    predicted = predict_operations(model, rows, request.operations)

    return PredictionResponse(predictions={i: None if pd.isna(q) else round(float(q), 3) for i, q in predicted.items()})
