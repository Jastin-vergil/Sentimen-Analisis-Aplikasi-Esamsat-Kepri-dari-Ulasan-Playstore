import re
from pathlib import Path
from typing import Any

import joblib
import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field
from sklearn.feature_extraction.text import TfidfVectorizer

BASE_DIR = Path(__file__).resolve().parent


def find_model_path() -> Path:
    candidates = [
        BASE_DIR / "model_svm.joblib",
        BASE_DIR.parent / "model_svm.joblib",
    ]
    for path in candidates:
        if path.exists():
            return path
    raise FileNotFoundError(
        "File model .joblib tidak ditemukan. Pastikan ada model_svm.joblib, "
        "model_svm2.joblib, atau model_svm1.joblib."
    )


MODEL_PATH = find_model_path()
model = joblib.load(MODEL_PATH)

app = FastAPI(
    title="Sentiment Analysis API (e-Samsat)",
    version="1.0.0",
)

STOPWORDS_ID = {
   "yang", "yg", "dan", "di", "ke", "dari", "ini", "itu", "untuk", "utk",
    "dengan", "dgn", "pada", "adalah", "atau", "juga", "aja", "saja", "sudah",
    "udah", "udh", "bs", "mau", "akan", "ada", "nya", "saya", "aku", "kami",
    "kita", "anda", "kalian", "bapak", "ibu", "pak", "bu", "min", "admin",
    "kak", "bang", "mas", "mbak", "tolong", "mohon", "dong", "deh", "sih",
    "lah", "kan", "kok", "lagi", "lg", "banget", "bgt", "sekali", "sangat",
    "terlalu", "lebih", "sampai", "sampe", "kalau", "kalo", "klo", "karena",
    "krn", "tapi", "tetapi", "tp", "padahal", "cuma", "cm", "hanya", "harus",
    "hrs", "buat", "bt", "jd", "jadi", "pas", "saat", "ketika", "masih", "msh",
    "terus", "trs", "semua", "banyak", "bikin", "apa", "gimana", "bagaimana",
    "kenapa", "knp", "dapat", "dpt", "pake", "pakai", "perlu", "langsung",
    "ya", "yah", "iya", "ni", "nih", "tuh", "gitu", "kayak", "seperti", "dll",
    "dsb", "stlh", "setelah", "sebelum", "sblm", "hari", "jam", "minggu",
    "bulan", "tahun", "kali", "ajaib", "pun", "per", "para", "oleh", "antara",
    "agar", "supaya", "memang", "mmg", "emang", "malah", "tetap", "ttp",
    "sendiri", "sini", "situ"
}


class PredictRequest(BaseModel):
    texts: list[str] = Field(..., min_length=1)
    use_gate: bool = True
    margin_threshold: float = 1.35
    neutral_max_score: float = 0.0
    lowercase: bool = True


class SinglePredictRequest(BaseModel):
    text: str
    use_gate: bool = True
    margin_threshold: float = 1.35
    neutral_max_score: float = 0.0
    lowercase: bool = True


class ReviewItem(BaseModel):
    text: str
    label: str
    kategori: list[int]


class InsightRequest(BaseModel):
    kategori_nama: list[str]
    ulasan: list[ReviewItem]


def normalize_label(label: str, lowercase: bool) -> str:
    cleaned = str(label).strip()
    return cleaned.lower() if lowercase else cleaned


def predict_texts(
    texts: list[str],
    use_gate: bool = True,
    margin_threshold: float = 1.35,
    neutral_max_score: float = 0.0,
    lowercase: bool = True,
) -> list[dict[str, Any]]:
    cleaned_texts = [t if isinstance(t, str) else "" for t in texts]
    classes = [str(c) for c in getattr(model, "classes_", ["Negatif", "Netral", "Positif"])]

    raw_preds = model.predict(cleaned_texts)
    has_decision = hasattr(model, "decision_function")
    scores = model.decision_function(cleaned_texts) if has_decision else None

    results: list[dict[str, Any]] = []
    for i, raw_pred in enumerate(raw_preds):
        label = str(raw_pred)
        scores_map: dict[str, float] | None = None
        margin: float | None = None
        best_score: float | None = None

        if scores is not None:
            row = np.asarray(scores[i], dtype=float).ravel()
            scores_map = {classes[j]: round(float(row[j]), 4) for j in range(len(classes))}

            if len(row) >= 2:
                order = np.argsort(row)[::-1]
                best_idx = int(order[0])
                second_idx = int(order[1])
                best_score = float(row[best_idx])
                margin = float(row[best_idx] - row[second_idx])

                triggered_max = neutral_max_score > 0 and best_score < neutral_max_score
                if use_gate and (margin < margin_threshold or triggered_max):
                    label = "Netral"
                else:
                    label = classes[best_idx]

        results.append(
            {
                "text": cleaned_texts[i],
                "clean_text": bersihkan_teks(cleaned_texts[i]),  # <-- tambahkan baris ini
                "label": normalize_label(label, lowercase),
                "raw_label": normalize_label(str(raw_pred), lowercase),
                "best_score": round(best_score, 4) if best_score is not None else None,
                "margin": round(margin, 4) if margin is not None else None,
                "scores": scores_map,
            }
        )

    return results


def bersihkan_teks(teks: str) -> str:
    teks = teks.lower()
    teks = re.sub(r"[^a-z\s]", " ", teks)
    kata = [k for k in teks.split() if len(k) > 1 and k not in STOPWORDS_ID]
    return " ".join(kata)


def ekstrak_frasa_tfidf(daftar_teks: list[str], top_n: int = 3) -> list[str]:
    teks_bersih = [bersihkan_teks(t) for t in daftar_teks if t.strip()]
    teks_bersih = [t for t in teks_bersih if t]

    if len(teks_bersih) < 2:
        return []

    vectorizer = TfidfVectorizer(
        ngram_range=(1, 2),
        min_df=1,
        max_features=100,
    )
    tfidf_matrix = vectorizer.fit_transform(teks_bersih)
    skor = tfidf_matrix.sum(axis=0).A1
    fitur = vectorizer.get_feature_names_out()

    indeks_urut = skor.argsort()[::-1]
    hasil: list[str] = []
    for i in indeks_urut:
        frasa = fitur[i]
        if not any(frasa in h or h in frasa for h in hasil):
            hasil.append(frasa)
        if len(hasil) >= top_n:
            break
    return hasil


def buat_kalimat_temuan(ulasan_list: list[dict[str, Any]], nama_kategori: str) -> str:
    total = len(ulasan_list)
    if total == 0:
        return f"Belum ada ulasan pada kategori {nama_kategori}."
    if total <= 3:
        return f"Data sangat sedikit ({total} ulasan), sehingga belum bisa disimpulkan."

    pos = [u["text"] for u in ulasan_list if u["label"] == "Pos"]
    neg = [u["text"] for u in ulasan_list if u["label"] == "Neg"]

    persen_neg = round((len(neg) / total) * 100)
    persen_pos = round((len(pos) / total) * 100)

    if len(neg) > len(pos):
        frasa = ekstrak_frasa_tfidf(neg, top_n=3)
        topik = ", ".join(frasa) if frasa else "kendala umum"
        return f"Dari {total} ulasan, {persen_neg}% bersentimen negatif. Keluhan dominan terkait: {topik}."
    elif len(pos) > len(neg):
        frasa = ekstrak_frasa_tfidf(pos, top_n=3)
        topik = ", ".join(frasa) if frasa else "kemudahan penggunaan"
        return f"Dari {total} ulasan, {persen_pos}% bersentimen positif. Apresiasi utama terkait: {topik}."
    else:
        frasa = ekstrak_frasa_tfidf([u["text"] for u in ulasan_list], top_n=3)
        topik = ", ".join(frasa) if frasa else "berbagai aspek"
        return f"Sentimen terbelah seimbang ({total} ulasan: {len(pos)} positif, {len(neg)} negatif), terutama membahas {topik}."


@app.get("/health")
def health() -> dict[str, Any]:
    return {
        "status": "ok",
        "model_file": MODEL_PATH.name,
        "model_path": str(MODEL_PATH),
        "classes": [str(c) for c in getattr(model, "classes_", [])],
        "has_decision_function": hasattr(model, "decision_function"),
    }


@app.post("/predict")
def predict(req: PredictRequest) -> dict[str, Any]:
    try:
        items = predict_texts(
            texts=req.texts,
            use_gate=req.use_gate,
            margin_threshold=req.margin_threshold,
            neutral_max_score=req.neutral_max_score,
            lowercase=req.lowercase,
        )
        return {
            "model_file": MODEL_PATH.name,
            "count": len(items),
            "predictions": [x["label"] for x in items],
            "details": items,
        }
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc


@app.post("/predict_single")
def predict_single(req: SinglePredictRequest) -> dict[str, Any]:
    try:
        item = predict_texts(
            texts=[req.text],
            use_gate=req.use_gate,
            margin_threshold=req.margin_threshold,
            neutral_max_score=req.neutral_max_score,
            lowercase=req.lowercase,
        )[0]
        return {"model_file": MODEL_PATH.name, **item}
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc


@app.post("/generate-temuan")
def generate_temuan(req: InsightRequest) -> dict[str, Any]:
    try:
        temuan_per_kategori = []
        for idx, nama in enumerate(req.kategori_nama):
            subset = [
                {"text": u.text, "label": u.label}
                for u in req.ulasan
                if idx in u.kategori
            ]
            temuan_per_kategori.append(buat_kalimat_temuan(subset, nama))

        semua = [{"text": u.text, "label": u.label} for u in req.ulasan]
        temuan_umum = buat_kalimat_temuan(semua, "keseluruhan")

        return {
            "temuan": temuan_per_kategori,
            "temuan_umum": temuan_umum,
        }
    except Exception as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc
