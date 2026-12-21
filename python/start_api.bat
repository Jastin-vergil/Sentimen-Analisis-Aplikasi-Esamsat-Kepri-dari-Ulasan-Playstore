@echo off
set "APP_DIR=C:\laragon\www\Sentimen-Analisis-Aplikasi-Esamsat-Kepri-dari-Ulasan-Playstore"
set "VENV_PY=%APP_DIR%\python\venv\Scripts\python.exe"

if not exist "%VENV_PY%" set "VENV_PY=python"


