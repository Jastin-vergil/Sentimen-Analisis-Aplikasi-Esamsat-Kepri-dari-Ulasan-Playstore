import os
import joblib
import os
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATASET_FILE = os.path.join(BASE_DIR, 'data_training_model.csv')
OUT_MODEL = "model_svm.joblib"

# 1. Load 1 dataset
df = pd.read_csv(DATASET_FILE)

# 2. Rapikan teks dan hapus duplikat (case-insensitive) sebelum split
df["ulasan_clean"] = (
    df["ulasan"]
    .fillna("")
    .astype(str)
    .str.replace(r"\s+", " ", regex=True)
    .str.strip()
)
df["ulasan_lower"] = df["ulasan_clean"].str.lower()
df = df[df["ulasan_clean"] != ""].copy()
df = df.drop_duplicates(subset=["ulasan_lower"], keep="first").reset_index(drop=True)

print("Total baris setelah deduplikasi:", len(df))
print(df["label"].value_counts())

# 3. Split stratified 80% Train, 20% Test
X_train, X_test, y_train, y_test = train_test_split(
    df["ulasan_clean"],
    df["label"],
    test_size=0.2,
    random_state=42,
    stratify=df["label"],
)

# 4. Train Pipeline TF-IDF (N-gram 1-2) + SVM standar
pipeline = Pipeline([
    ("tfidf", TfidfVectorizer(ngram_range=(1, 2))),
    ("svm", SVC(kernel="linear", probability=True, random_state=42)),
])
pipeline.fit(X_train, y_train)

# 5. Evaluasi Performa
y_pred = pipeline.predict(X_test)
print(f"\nAccuracy: {accuracy_score(y_test, y_pred):.4f}")
print("\nClassification Report:")
print(classification_report(y_test, y_pred, digits=2, zero_division=0))

print("Urutan kelas:", pipeline.classes_)
print("Confusion Matrix:")
print(confusion_matrix(y_test, y_pred, labels=pipeline.classes_))

# 6. Simpan model
joblib.dump(pipeline, OUT_MODEL)
print(f"\nModel tersimpan -> {OUT_MODEL}")
