from pathlib import Path
import joblib
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.svm import SVC

BASE = Path(__file__).parent

# 1. Baca dataset hasil pra-pemrosesan
dataset = pd.read_csv(BASE / "dataset_preprocessed.csv")


# 2. Pelabelan berdasarkan kolom Rating
def map_sentiment(rating):
    if rating >= 4:
        return "Positif"
    elif rating == 3:
        return "Netral"
    return "Negatif"


dataset["label"] = dataset["Rating"].apply(map_sentiment)

X = dataset["teks_bersih"].fillna("")
y = dataset["label"]

# 3. Split data
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.2, random_state=42, stratify=y
)

# 4-5. TF-IDF + SVM dalam satu pipeline (probability=True agar ada nilai keyakinan)
model = Pipeline([
    ("tfidf", TfidfVectorizer(max_features=1000, ngram_range=(1, 2))),
    ("svm", SVC(kernel="linear", C=1.0, probability=True, random_state=42)),
])
model.fit(X_train, y_train)

# 6. Evaluasi
y_pred = model.predict(X_test)
print("=== Baseline Model SVM (Evaluasi Performa) ===")
print(f"Accuracy: {accuracy_score(y_test, y_pred):.4f}\n")
print("Classification Report:")
print(classification_report(y_test, y_pred))
print("\nConfusion Matrix:")
print(confusion_matrix(y_test, y_pred))

# 7. Simpan model untuk worker
joblib.dump(model, BASE / "model_svm.joblib")
print("\nModel tersimpan: model_svm.joblib")
