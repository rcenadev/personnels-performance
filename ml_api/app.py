from fastapi import FastAPI
from pydantic import BaseModel

app = FastAPI(title="Faculty Evaluation ML API")

class PredictInput(BaseModel):
    avg_score: float
    response_count: int
    previous_score: float = 0.0
    improvement_rate: float = 0.0

@app.get("/")
def root():
    return {"message": "ML API is running"}

@app.get("/train-current-term")
def train_current_term():
    return {"status": "placeholder", "message": "Connect this endpoint to your Random Forest training pipeline."}

@app.post("/predict")
def predict(data: PredictInput):
    score = data.avg_score
    if score >= 4.5:
        label = "Excellent"
    elif score >= 3.5:
        label = "Very Good"
    elif score >= 2.5:
        label = "Good"
    elif score >= 2.0:
        label = "Needs Improvement"
    else:
        label = "At Risk"
    return {"predicted_performance": label}
