import json
import re
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import (accuracy_score, classification_report,
                             confusion_matrix, f1_score)
from sklearn.model_selection import StratifiedKFold, cross_val_predict, train_test_split
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

BASE = Path(__file__).parent
MAX_GAP = 0.25        # selisih F1 maksimum antar kelas
MIN_F1 = 0.50         # F1 minimum tiap kelas
THRESHOLD = 0.60      # di bawah ini -> review manual

# ---------- PRIVASI ----------
PII = {
    "[EMAIL]": r"[\w\.-]+@[\w\.-]+\.\w+",
    "[HP]": r"(?:\+62|62|0)8\d{8,12}",
    "[NIK]": r"\b\d{16}\b",
    "[NOPOL]": r"\b[A-Za-z]{1,2}\s?\d{1,4}\s?[A-Za-z]{1,3}\b",
}

def anonymize(text: str) -> str:
    for token, pattern in PII.items():
        text = re.sub(pattern, token, text)
    return text

def count_pii(series) -> int:
    return int(sum(bool(re.search(p, t)) for t in series for p in PII.values()))

# ---------- 1. DATA ----------
dataset = pd.read_csv(BASE / "dataset_preprocessed.csv")

def map_sentiment(rating):
    if rating >= 4:
        return "Positif"
    elif rating == 3:
        return "Netral"
    return "Negatif"

dataset["label"] = dataset["Rating"].apply(map_sentiment)
dataset["teks_bersih"] = dataset["teks_bersih"].fillna("")

pii_sebelum = count_pii(dataset["teks_bersih"])
dataset["teks_bersih"] = dataset["teks_bersih"].apply(anonymize)
pii_sesudah = count_pii(dataset["teks_bersih"].str.replace(r"\[[A-Z]+\]", "", regex=True))

# ---------- 2. AUDIT DISTRIBUSI ----------
share = dataset["label"].value_counts(normalize=True).round(3).to_dict()
minoritas = [k for k, v in share.items() if v < 0.15]
print("Distribusi label:", share, "| kelas minoritas:", minoritas)

# Sampel untuk validasi label manual (label dari rating bisa noisy)
dataset.sample(min(30, len(dataset)), random_state=42)[
    ["Rating", "teks_bersih", "label"]
].to_csv(BASE / "sampel_validasi_label.csv", index=False)

X, y = dataset["teks_bersih"], dataset["label"]

def build_model():
    return Pipeline([
        ("tfidf", TfidfVectorizer(max_features=1000, ngram_range=(1, 2))),
        ("svm", SVC(kernel="linear", C=1.0, probability=True,
                    class_weight="balanced", random_state=42)),   # anti-bias kelas
    ])

# ---------- 3. EVALUASI LEBIH STABIL (5-fold stratified CV) ----------
cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=42)
y_cv = cross_val_predict(build_model(), X, y, cv=cv)
labels = sorted(y.unique())
f1_kelas = dict(zip(labels, f1_score(y, y_cv, average=None, labels=labels,
                                     zero_division=0).round(3)))
gap = round(max(f1_kelas.values()) - min(f1_kelas.values()), 3)
lolos = bool(gap <= MAX_GAP and min(f1_kelas.values()) >= MIN_F1)

print("\n=== Evaluasi Cross-Validation ===")
print(classification_report(y, y_cv, zero_division=0))
print("F1 per kelas:", f1_kelas, "| gap:", gap, "| lolos gate:", lolos)

# ---------- 4. MODEL FINAL + HOLD-OUT ----------
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.2, random_state=42, stratify=y)
model = build_model().fit(X_train, y_train)
y_pred = model.predict(X_test)
print(f"\nAccuracy hold-out: {accuracy_score(y_test, y_pred):.4f}")
print(confusion_matrix(y_test, y_pred))

# ---------- 5. MODEL CARD ----------
card = {
    "tujuan": "Analisis sentimen ulasan eSamsat Kepri (riset akademik)",
    "jumlah_data": int(len(dataset)),
    "distribusi_label": share,
    "kelas_minoritas": minoritas,
    "pii_ditemukan_sebelum_anonimisasi": pii_sebelum,
    "pii_tersisa_setelah_anonimisasi": pii_sesudah,
    "f1_per_kelas_cv": f1_kelas,
    "gap_f1": gap,
    "lolos_fairness_gate": lolos,
    "threshold_keyakinan": THRESHOLD,
    "keterbatasan": [
        "Label diturunkan dari rating, bukan anotasi manual penuh",
        "Hanya mewakili pengguna Play Store yang menulis ulasan",
        "Data kecil; kelas netral sangat sedikit",
        "Sarkasme dan bahasa campuran sulit dideteksi",
        "Hasil perlu ditinjau manusia, bukan keputusan tunggal",
    ],
}
(BASE / "model_card.json").write_text(
    json.dumps(card, indent=2, ensure_ascii=False), encoding="utf-8")

# ---------- 6. SIMPAN HANYA JIKA LOLOS ----------
assert pii_sesudah == 0, "Masih ada data pribadi di dataset!"
if lolos:
    joblib.dump(model, BASE / "model_svm.joblib")
    print("\nModel tersimpan: model_svm.joblib")
else:
    raise SystemExit("\nGAGAL fairness gate: model TIDAK disimpan. "
                     "Tambah data kelas minoritas lalu latih ulang.")

# ---------- 7. DIPAKAI WORKER/FLASK ----------
def predict_safe(model, teks: str) -> dict:
    proba = model.predict_proba([anonymize(teks)])[0]
    i = int(np.argmax(proba))
    if proba[i] < THRESHOLD:
        return {"label": "Perlu Review Manual", "confidence": round(float(proba[i]), 2)}
    return {"label": model.classes_[i], "confidence": round(float(proba[i]), 2)}
