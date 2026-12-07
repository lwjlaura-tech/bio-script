@echo off
taskkill /F /IM uvicorn.exe >nul 2>&1
taskkill /F /IM php.exe >nul 2>&1
echo Servidores BioScript detenidos.
pause
