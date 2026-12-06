from pathlib import Path
import joblib
from fastapi import FastAPI
from pydantic import BaseModel

app = FastAPI()

MODEL_PATH = Path(__file__).resolve().parent / "model_svm.joblib"  # sesuaikan nama filenya
artifact = joblib.load(MODEL_PATH)

# Kasus A: artifact langsung berupa sklearn Pipeline([('tfidf', ...), ('svm', ...)])
# Kasus B: artifact berupa dict {'vectorizer': vec, 'model': clf} atau tuple (vec, clf)
if isinstance(artifact, dict):
    vectorizer = artifact["vectorizer"]
    model = artifact["model"]
    use_pipeline = False
elif isinstance(artifact, (tuple, list)) and len(artifact) >= 2:
    vectorizer, model = artifact[0], artifact[1]
    use_pipeline = False
else:
    pipeline = artifact
    use_pipeline = True


class ReviewInput(BaseModel):
    text: str


@app.post("/predict")
def predict_sentiment(payload: ReviewInput):
    # Jika punya fungsi preprocessing teks khusus, panggil dulu di sini agar sama dengan saat training
    clean_text = payload.text

    if use_pipeline:
        pred = pipeline.predict([clean_text])[0]
        estimator = pipeline.steps[-1][1] if hasattr(pipeline, "steps") else pipeline
        X_for_prob = pipeline[:-1].transform([clean_text]) if hasattr(pipeline, "steps") else None
    else:
        X_for_prob = vectorizer.transform([clean_text])
        pred = model.predict(X_for_prob)[0]
        estimator = model

    confidence = None
    if X_for_prob is not None and hasattr(estimator, "predict_proba"):
        confidence = float(max(estimator.predict_proba(X_for_prob)[0]))

    return {
        "label": str(pred),
        "confidence": confidence,
    }
