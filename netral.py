import pandas as pd

FILES = [
    "signal_samsat_digital_2000.csv",
    # "dataset_ulasan_esamsat.csv",  # opsional: tambah CSV e-Samsat lain
]

dfs = []
for f in FILES:
    try:
        tmp = pd.read_csv(f)
        rating_col = "Rating" if "Rating" in tmp.columns else "rating"
        tmp["rating_norm"] = pd.to_numeric(tmp[rating_col], errors="coerce")
        tmp["ulasan"] = tmp["ulasan"].fillna("").astype(str).str.strip()
        tmp = tmp[tmp["ulasan"] != ""]
        dfs.append(tmp[["ulasan", "rating_norm"]])
    except FileNotFoundError:
        continue

df = pd.concat(dfs, ignore_index=True).drop_duplicates(subset=["ulasan"])

patterns = [
    r"\bgimana\b", r"\bbagaimana\b", r"\bcara\b", r"\binfo\b", r"\btanya\b",
    r"\bcek\b", r"\bstatus\b", r"\bversi\b", r"\bupdate\b", r"\binstall\b",
    r"\bdownload\b", r"\bbelum coba\b", r"\blumayan\b", r"\bstandar\b",
    r"\bbiasa aja\b", r"\bbiasa saja\b", r"\bcukup\b",
]
regex = "|".join(patterns)

kandidat = df[
    (df["rating_norm"] == 3)
    | (df["ulasan"].str.lower().str.contains(regex, regex=True))
].copy()

# Ambil lebih banyak agar setelah disaring manual sisa Netral tetap cukup
kandidat = kandidat.sample(n=min(400, len(kandidat)), random_state=42)
kandidat["label_manual"] = ""  # isi: Positif / Netral / Negatif

kandidat.to_csv("kandidat_netral_diperkaya.csv", index=False, encoding="utf-8-sig")
print(f"Tersimpan {len(kandidat)} baris -> kandidat_netral_diperkaya.csv")
