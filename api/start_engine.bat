@echo off
title CyberShield Neural Engine v2.0
color 0A
echo ============================================================
echo   CyberShield Neural Engine v2.0
echo   Powered by Google Gemini AI
echo ============================================================
echo.

:: Check Python
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Python is not installed or not in PATH!
    echo Please install Python from https://python.org/downloads
    echo Make sure to check "Add Python to PATH" during installation.
    pause
    exit /b 1
)

:: Install dependencies
echo [*] Checking dependencies...
pip install -r requirements.txt -q 2>nul
if %errorlevel% neq 0 (
    echo [WARN] Could not install via requirements.txt, trying directly...
    pip install flask flask-cors -q
)

echo.
echo [*] Starting Neural Engine on http://localhost:5000 ...
echo [*] Press Ctrl+C to stop the server.
echo.
python app.py
pause
