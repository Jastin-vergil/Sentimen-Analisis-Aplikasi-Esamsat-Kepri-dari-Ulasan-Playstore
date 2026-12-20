@echo off
set "APP_DIR=C:\laragon\www\Sentimen-Analisis-Aplikasi-Esamsat-Kepri-dari-Ulasan-Playstore"
set "VENV_PY=%APP_DIR%\python\venv\Scripts\python.exe"

if not exist "%VENV_PY%" set "VENV_PY=python"

cd /d "%APP_DIR%"
"%VENV_PY%" -m uvicorn api:app --host 127.0.0.1 --port 8001 --reload
pause
