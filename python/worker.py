from pathlib import Path
import time
import joblib
import mysql.connector

MODEL_PATH = Path(__file__).resolve().parent / "model_svm.joblib"
artifact = joblib.load(MODEL_PATH)

# Sesuaikan ekstraksi jika artifact berupa Pipeline, dict, atau tuple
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


def get_db_connection():
    return mysql.connector.connect(
        host="127.0.0.1",
        user="root",
        password="Rickyarian228",
        database="sentimen_analisis_esamsat",
    )


def predict_row(text: str):
    if use_pipeline:
        label = str(pipeline.predict([text])[0])
        estimator = pipeline.steps[-1][1] if hasattr(pipeline, "steps") else pipeline
        X_trans = pipeline[:-1].transform([text]) if hasattr(pipeline, "steps") else None
    else:
        X_trans = vectorizer.transform([text])
        label = str(model.predict(X_trans)[0])
        estimator = model

    confidence = None
    if X_trans is not None and hasattr(estimator, "predict_proba"):
        confidence = float(max(estimator.predict_proba(X_trans)[0]))

    return label, confidence


def run_worker():
    conn = get_db_connection()
    while True:
        try:
            if not conn.is_connected():
                conn = get_db_connection()

            cursor = conn.cursor(dictionary=True)
            cursor.execute(
                "SELECT id, text FROM reviews WHERE status = 'pending' ORDER BY id ASC LIMIT 20"
            )
            rows = cursor.fetchall()

            for row in rows:
                label, confidence = predict_row(row["text"])
                cursor.execute(
                    """
                    UPDATE reviews
                    SET label = %s, confidence = %s, status = 'done', updated_at = NOW()
                    WHERE id = %s
                    """,
                    (label, confidence, row["id"]),
                )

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
