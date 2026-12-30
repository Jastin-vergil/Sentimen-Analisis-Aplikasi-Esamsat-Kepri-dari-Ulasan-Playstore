import os
import joblib
import pandas as pd
import matplotlib.pyplot as plt
import seaborn as sns
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import train_test_split

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.path.join(BASE_DIR, "model_svm.joblib")
DATASET_FILE = os.path.join(BASE_DIR, "data_training_model.csv")
CM_PATH = os.path.join(BASE_DIR, "confusion_matrix.png")

# 1. Load model & dataset
model = joblib.load(MODEL_PATH)
df = pd.read_csv(DATASET_FILE)

# 2. Preprocessing & deduplikasi HARUS SAMA PERSIS dengan modelML.py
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

# 3. Split stratified 80% Train, 20% Test (random_state=42)
_, X_test, _, y_test = train_test_split(
    df["ulasan_clean"],
    df["label"],
    test_size=0.2,
    random_state=42,
    stratify=df["label"],
)

# 4. Prediksi & evaluasi
y_pred = model.predict(X_test)
acc = accuracy_score(y_test, y_pred)

print(f"Accuracy: {acc:.4f}\n")
print("=== Classification Report ===")
print(classification_report(y_test, y_pred, digits=2, zero_division=0))

labels = list(model.classes_)
cm = confusion_matrix(y_test, y_pred, labels=labels)
print("Urutan kelas:", labels)
print("=== Confusion Matrix ===")
print(cm)

# 5. Simpan gambar heatmap PNG
plt.figure(figsize=(6, 5))
sns.heatmap(
    cm,
    annot=True,
    fmt="d",
    cmap="Blues",
    xticklabels=labels,
    yticklabels=labels,
)
plt.xlabel("Prediksi Model")
plt.ylabel("Label Sebenarnya (Aktual)")
plt.title(f"Confusion Matrix Model SVM (Akurasi {acc * 100:.1f}%)")
plt.tight_layout()
plt.savefig(CM_PATH, dpi=150)
print(f"\nGambar tersimpan -> {CM_PATH}")
plt.show()
