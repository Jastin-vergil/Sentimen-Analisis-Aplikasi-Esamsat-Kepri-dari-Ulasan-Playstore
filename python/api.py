from pathlib import Path

import joblib
from flask import Flask, jsonify, request

from preprocess import clean

app = Flask(__name__)
model = joblib.load(Path(__file__).parent / "model_svm1.joblib")


def predict_many(texts):
    proba = model.predict_proba([clean(t) for t in texts])
    out = []
    for p in proba:
        i = int(p.argmax())
        out.append({"label": str(model.classes_[i]).lower(),
                    "confidence": round(float(p[i]) * 100, 2)})
    return out


@app.post("/predict_batch")
def predict_batch():
    texts = (request.get_json(silent=True) or {}).get("texts", [])
    if not isinstance(texts, list) or not texts:
        return jsonify({"message": "texts kosong"}), 422
    return jsonify({"results": predict_many([str(t) for t in texts])})


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5001)
