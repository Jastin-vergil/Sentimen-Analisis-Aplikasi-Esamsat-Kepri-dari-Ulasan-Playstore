@echo off
cd /d C:\laragon\www\Sentimen-Analisis-Aplikasi-Esamsat-Kepri-dari-Ulasan-Playstore\python
start "" "C:\laragon\www\Sentimen-Analisis-Aplikasi-Esamsat-Kepri-dari-Ulasan-Playstore\python\venv\Scripts\python.exe" -m uvicorn api:app --host 127.0.0.1 --port 8001
