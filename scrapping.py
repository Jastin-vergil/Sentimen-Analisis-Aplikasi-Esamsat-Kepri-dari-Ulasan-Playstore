import os
import time
import pandas as pd
from google_play_scraper import Sort, reviews

APP_ID = "esamsat.kepri"
TARGET_COUNT = 500
BATCH_SIZE = 200
OUTPUT_FILE = "dataset_ulasan.csv"

print("Mengambil ulasan ESamsat KEPRI...")

all_data = []
continuation_token = None

while len(all_data) < TARGET_COUNT:
    sisa = TARGET_COUNT - len(all_data)
    jumlah_ambil = min(BATCH_SIZE, sisa)

    try:
        result, continuation_token = reviews(
            APP_ID,
            lang="id",
            country="id",
            sort=Sort.NEWEST,
            count=jumlah_ambil,
            continuation_token=continuation_token,
        )
    except Exception as e:
        print(f"Terjadi kesalahan saat mengambil data: {e}")
        break

    if not result:
        print("Tidak ada ulasan tambahan yang tersedia.")
        break

    all_data.extend(result)
    print(f"Terkumpul sementara: {len(all_data)} ulasan...")

    if continuation_token is None:
        print("Sudah mencapai halaman ulasan terakhir.")
        break

    time.sleep(1)

if all_data:
    ulasan = pd.DataFrame(all_data)
    print("Key mentah dari scraper:", list(ulasan.columns))

    ulasan = ulasan.rename(
        columns={
            "at": "Tanggal",
            "date": "Tanggal",
            "content": "Teks",
            "score": "Rating",
            "reviewId": "ID_Ulasan",
        }
    )

    kolom_tersedia = [
        col for col in ["Tanggal", "ID_Ulasan", "Teks", "Rating"] if col in ulasan.columns
    ]
    ulasan = ulasan[kolom_tersedia]

    ulasan = ulasan.drop_duplicates(subset="ID_Ulasan")
    ulasan = ulasan.dropna(subset=["Teks"])
    ulasan["Teks"] = ulasan["Teks"].astype(str).str.strip()
    ulasan = ulasan[ulasan["Teks"] != ""]

    if "Tanggal" in ulasan.columns:
        dt_series = pd.to_datetime(ulasan["Tanggal"], errors="coerce")
        if getattr(dt_series.dt, "tz", None) is not None:
            dt_series = dt_series.dt.tz_convert("Asia/Jakarta").dt.tz_localize(None)
        ulasan["Tanggal"] = dt_series.dt.strftime("%Y-%m-%d %H:%M:%S").fillna(
            ulasan["Tanggal"].astype(str)
        )

    ulasan.to_csv(
        OUTPUT_FILE,
        index=False,
        encoding="utf-8-sig",
    )

    print("Scraping berhasil!")
    print("Lokasi file:", os.path.abspath(OUTPUT_FILE))
    print("Jumlah ulasan bersih:", len(ulasan))
    print(ulasan.head())
else:
    print("Belum ada ulasan yang berhasil diambil.")
