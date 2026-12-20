import time
import pandas as pd
from google_play_scraper import Sort, app, reviews

APP_ID = "app.signal.id"
TARGET_COUNT = 2000
BATCH_SIZE = 200
OUTPUT_FILE = "signal_samsat_digital_2000.csv"

info = app(APP_ID, lang="id", country="id")
print(f"OK: {info.get('title')} | appId={APP_ID} | ratings={info.get('ratings')}")

seen_ids = set()
seen_texts = set()
rows = []

for sort_mode in (Sort.NEWEST, Sort.MOST_RELEVANT):
    if len(rows) >= TARGET_COUNT:
        break

    token = None
    while len(rows) < TARGET_COUNT:
        remaining = TARGET_COUNT - len(rows)
        batch, token = reviews(
            APP_ID,
            lang="id",
            country="id",
            sort=sort_mode,
            count=min(BATCH_SIZE, remaining),
            continuation_token=token,
        )
        if not batch:
            break

        added = 0
        for item in batch:
            rid = item.get("reviewId")
            text = " ".join((item.get("content") or "").split())
            if not text or (rid and rid in seen_ids) or text in seen_texts:
                continue

            if rid:
                seen_ids.add(rid)
            seen_texts.add(text)
            item["content"] = text
            rows.append(item)
            added += 1

            if len(rows) >= TARGET_COUNT:
                break

        print(f"[{sort_mode.name}] Terkumpul: {len(rows)}/{TARGET_COUNT} (+{added})")
        if not token:
            break
        time.sleep(1.0)

df = pd.DataFrame(rows)
if df.empty:
    raise RuntimeError("0 ulasan terkumpul dari app.signal.id")

dt = pd.to_datetime(df.get("at"), errors="coerce", utc=True)
df["tanggal"] = dt.dt.tz_convert("Asia/Jakarta").dt.strftime("%Y-%m-%d %H:%M:%S").fillna("")
df["ulasan"] = df["content"]
df = df.rename(columns={"score": "rating"})

cols = [
    c for c in [
        "reviewId",
        "userName",
        "rating",
        "tanggal",
        "ulasan",
        "thumbsUpCount",
        "reviewCreatedVersion",
    ]
    if c in df.columns
]

df[cols].head(TARGET_COUNT).to_csv(OUTPUT_FILE, index=False, encoding="utf-8-sig")
print(f"Selesai -> {OUTPUT_FILE} | Total baris: {min(len(df), TARGET_COUNT)}")
