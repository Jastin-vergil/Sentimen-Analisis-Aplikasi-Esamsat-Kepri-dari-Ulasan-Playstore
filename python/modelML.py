import os
import joblib
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, classification_report
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.svm import LinearSVC

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATASET_FILE = os.path.join(BASE_DIR, "data_training_model_merged.csv")
MODEL_PATH = os.path.join(BASE_DIR, "model_svm.joblib")

# 1. Load dataset
df = pd.read_csv(DATASET_FILE)

# 2. Preprocessing & deduplikasi (HARUS SAMA PERSIS dengan skrip evaluasi)
df["ulasan_clean"] = (
    df["ulasan"]
    .fillna("")
    .astype(str)
    .str.replace(r"\s+", " ", regex=True)
    .str.strip()
)
df["ulasan_lower"] = df["ulasan_clean"].str.lower()
df["label"] = df["label"].astype(str).str.strip()

df = df[(df["ulasan_clean"] != "") & (df["label"] != "nan")].copy()
df = df.drop_duplicates(subset=["ulasan_lower"], keep="first").reset_index(drop=True)

print(f"Total data bersih: {len(df)}")
print("Distribusi label:")
print(df["label"].value_counts(), "\n")

# 3. Split stratified 80% Train, 20% Test (random_state=42)
X_train, X_test, y_train, y_test = train_test_split(
    df["ulasan_clean"],
    df["label"],
    test_size=0.2,
    random_state=42,
    stratify=df["label"],
)

# 4. Buat Pipeline TF-IDF + SVM
model = Pipeline([
    ("tfidf", TfidfVectorizer(
        lowercase=True,
        ngram_range=(1, 2),   # unigram & bigram
        min_df=2,             # abaikan kata yang hanya muncul 1 kali
        sublinear_tf=True,    # skala logaritmik agar kata dominan tidak terlalu mendikte
    )),
    ("svm", LinearSVC(
        C=1.0,
        dual="auto",          # otomatis memilih solver primal/dual terbaik
        class_weight="balanced",  # aman jika jumlah label tidak seimbang
        random_state=42,
    )),
])

# 5. Training model (fit hanya pada X_train untuk mencegah data leakage)
model.fit(X_train, y_train)

# 6. Evaluasi singkat
y_pred = model.predict(X_test)
print(f"Accuracy: {accuracy_score(y_test, y_pred):.4f}\n")
print("=== Classification Report ===")
print(classification_report(y_test, y_pred, digits=2, zero_division=0))

# 7. Simpan model
joblib.dump(model, MODEL_PATH)
print(f"Model tersimpan -> {MODEL_PATH}")
