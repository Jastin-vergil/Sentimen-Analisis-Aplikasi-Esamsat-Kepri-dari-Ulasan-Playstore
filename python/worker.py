import math
from pathlib import Path
import time
import joblib
import mysql.connector

MODEL_PATH = Path(__file__).resolve().parent / "model_svm1.joblib"
artifact = joblib.load(MODEL_PATH)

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

VALID_LABELS = {"positif", "netral", "negatif"}


def get_db_connection():
    return mysql.connector.connect(
        host="127.0.0.1",
        user="root",
        password="Rickyarian228",
        database="sentimen_analisis_esamsat",
    )


def _normalize_label(raw_label: str) -> str:
    cleaned = str(raw_label or "").strip().lower()
    mapping = {
        "positive": "positif",
        "neutral": "netral",
        "negative": "negatif",
        "pos": "positif",
        "neu": "netral",
        "neg": "negatif",
    }
    normalized = mapping.get(cleaned, cleaned)
    return normalized if normalized in VALID_LABELS else "netral"


def _confidence_from_estimator(estimator, X_feat) -> float:
    prob_max = 0.5
    if hasattr(estimator, "predict_proba"):
        probs = estimator.predict_proba(X_feat)[0]
        prob_max = float(max(probs))
    elif hasattr(estimator, "decision_function"):
        scores = estimator.decision_function(X_feat)[0]
        if isinstance(scores, (int, float)):
            prob_max = 1.0 / (1.0 + math.exp(-abs(float(scores))))
        else:
            max_s = max(scores)
            exps = [math.exp(float(s - max_s)) for s in scores]
            total = sum(exps)
            prob_max = float(max(exps) / total) if total > 0 else 0.5

    # Sesuai kolom decimal(5,2): simpan dalam rentang 0.00 - 100.00 (atau ubah ke round(prob_max, 2) jika ingin 0.00 - 1.00)
    return round(min(max(prob_max * 100.0, 0.0), 999.99), 2)


def predict_row(text: str):
    clean_text = "" if text is None else str(text).strip()
    if not clean_text:
        return "netral", 0.0

    if use_pipeline:
        raw_label = pipeline.predict([clean_text])[0]
        if hasattr(pipeline, "steps") and len(pipeline.steps) >= 2:
            X_feat = pipeline[:-1].transform([clean_text])
            estimator = pipeline.steps[-1][1]
        else:
            X_feat = [clean_text]
            estimator = pipeline
        confidence = _confidence_from_estimator(estimator, X_feat)
    else:
        X_feat = vectorizer.transform([clean_text])
        raw_label = model.predict(X_feat)[0]
        confidence = _confidence_from_estimator(model, X_feat)

    return _normalize_label(raw_label), confidence


def run_worker():
    conn = get_db_connection()
    print("Worker SVM berjalan...")
    while True:
        try:
            if not conn.is_connected():
                conn = get_db_connection()

            cursor = conn.cursor(dictionary=True)
            cursor.execute(
                """
                SELECT *
                FROM reviews
                WHERE status = 'pending'
                   OR (model = 'svm' AND (label IS NULL OR label = ''))
                ORDER BY id ASC
                LIMIT 20
                """
            )
            rows = cursor.fetchall()

            for row in rows:
                raw_text = row.get("text") or ""
                try:
                    label, confidence = predict_row(raw_text)
                    cursor.execute(
                        """
                        UPDATE reviews
                        SET label = %s, confidence = %s, status = 'done', updated_at = NOW()
                        WHERE id = %s
                        """,
                        (label, confidence, row["id"]),
                    )
                    print(f"[OK] id={row['id']} -> label={label}, conf={confidence}")
                except Exception as row_err:
                    print(f"[ERR] id={row.get('id')}: {row_err}")

            conn.commit()
            cursor.close()
        except Exception as e:
            print("Worker error:", e)
            try:
                conn.close()
            except Exception:
                pass

        time.sleep(2)


if __name__ == "__main__":
    run_worker()
