@echo off
title BioScript IDE - Servidores
cd /d "%~dp0"

echo [1/3] Iniciando motor IA FastAPI en puerto 5050...
start "BioScript IA (FastAPI)" /min cmd /c "python -m uvicorn ia_server:app --app-dir ia --host 127.0.0.1 --port 5050"

timeout /t 2 /nobreak >nul

echo [2/3] Iniciando servidor PHP en puerto 8000...
start "BioScript Web (PHP)" /min cmd /c "php -S localhost:8000"

echo [3/3] Abriendo BioScript IDE en el navegador...
start http://localhost:8000

echo Listo. Minimiza esta ventana mientras trabajas.
