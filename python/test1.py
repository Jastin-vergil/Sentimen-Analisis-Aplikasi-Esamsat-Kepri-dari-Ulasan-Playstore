from pathlib import Path
import joblib
import mysql.connector

BASE_DIR = Path(__file__).resolve().parent
model_path = BASE_DIR / "model_svm.joblib"
print("Model path:", model_path, "Exists:", model_path.exists())

artifact = joblib.load(model_path)
print("Artifact type:", type(artifact))

conn = mysql.connector.connect(
    host="127.0.0.1",
    user="root",
    password="Rickyarian228",
    database="sentimen_analisis_esamsat",
)
cursor = conn.cursor(dictionary=True)
cursor.execute("SELECT * FROM reviews WHERE id = 1432")
row = cursor.fetchone()
print("Row:", row)

if isinstance(artifact, dict):
    vec = artifact["vectorizer"]
    clf = artifact["model"]
    pred = clf.predict(vec.transform([row["text"]]))[0]
elif isinstance(artifact, (tuple, list)):
    vec, clf = artifact[0], artifact[1]
    pred = clf.predict(vec.transform([row["text"]]))[0]
else:
    pred = artifact.predict([row["text"]])[0]

print("Raw prediction:", repr(pred))
label = str(pred).strip().lower()
if label not in {"positif", "netral", "negatif"}:
    label = "netral"

cursor.execute(
    "UPDATE reviews SET label = %s, confidence = %s, status = 'done', updated_at = NOW() WHERE id = %s",
    (label, 85.00, row["id"]),
)
conn.commit()
print("Berhasil update id 1432 ->", label)
