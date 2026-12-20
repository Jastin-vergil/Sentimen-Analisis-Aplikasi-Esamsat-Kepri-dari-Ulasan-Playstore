import joblib
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

BASE_FILE = "signal_samsat_digital_2000.csv"
LABELED_FILE = "kandidat_netral_diperkaya_terisi.csv"
OUT_MERGED = "dataset_gabungan_samsat.csv"
OUT_MODEL = "model_svm.joblib"


def normalize_text(series: pd.Series) -> pd.Series:
    return (
        series.fillna("")
        .astype(str)
        .str.replace(r"\s+", " ", regex=True)
        .str.strip()
    )


def map_rating_to_label(r) -> str:
    val = pd.to_numeric(r, errors="coerce")
    if pd.isna(val):
        return "Netral"
    if val >= 4:
        return "Positif"
    if val == 3:
        return "Netral"
    return "Negatif"


# 1. Load dataset utama
base_df = pd.read_csv(BASE_FILE)
rating_col = "Rating" if "Rating" in base_df.columns else "rating"
base_df["ulasan_clean"] = normalize_text(base_df["ulasan"])
base_df = base_df[base_df["ulasan_clean"] != ""].copy()
base_df["label"] = base_df[rating_col].apply(map_rating_to_label)
base_df["sumber"] = "base"

# 2. Load file hasil label terisi
lab_df = pd.read_csv(LABELED_FILE)
lab_df["ulasan_clean"] = normalize_text(lab_df["ulasan"])
lab_df["label"] = lab_df["label_manual"].fillna("").astype(str).str.strip()
valid = {"Positif", "Netral", "Negatif"}
lab_df = lab_df[(lab_df["ulasan_clean"] != "") & (lab_df["label"].isin(valid))].copy()
lab_df["sumber"] = "manual_terisi"

# 3. Gabung & prioritaskan label dari kandidat_netral_diperkaya_terisi.csv
merged = pd.concat(
    [
        base_df[["ulasan_clean", "label", "sumber"]].assign(_prio=0),
        lab_df[["ulasan_clean", "label", "sumber"]].assign(_prio=1),
    ],
    ignore_index=True,
)
merged = (
    merged.sort_values("_prio")
    .drop_duplicates(subset=["ulasan_clean"], keep="last")
    .drop(columns=["_prio"])
    .rename(columns={"ulasan_clean": "ulasan"})
    .reset_index(drop=True)
)

print("Total baris setelah merge:", len(merged))
print(merged["label"].value_counts())
merged.to_csv(OUT_MERGED, index=False, encoding="utf-8-sig")

# 4. Split stratified (anti bocor karena sudah deduplikasi di atas)
X_train, X_test, y_train, y_test = train_test_split(
    merged["ulasan"],
    merged["label"],
    test_size=0.2,
    random_state=42,
    stratify=merged["label"],
)

# 5. Train Pipeline TF-IDF + SVM
pipeline = Pipeline([
    ("tfidf", TfidfVectorizer(ngram_range=(1, 2), min_df=2, max_features=5000, sublinear_tf=True)),
    ("svm", SVC(kernel="linear", C=0.5, class_weight="balanced", probability=True, random_state=42)),
])
pipeline.fit(X_train, y_train)

# 6. Evaluasi
y_pred = pipeline.predict(X_test)
print(f"\nAccuracy: {accuracy_score(y_test, y_pred):.4f}")
print(classification_report(y_test, y_pred, digits=2, zero_division=0))
print("Urutan kelas:", pipeline.classes_)
print(confusion_matrix(y_test, y_pred, labels=pipeline.classes_))

# 7. Simpan model
joblib.dump(pipeline, OUT_MODEL)
print(f"\nTersimpan -> {OUT_MODEL} dan {OUT_MERGED}")
