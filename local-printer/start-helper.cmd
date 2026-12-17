@echo off
cd /d "%~dp0.."
python local-printer\receipt_helper.py --printer "justinerovira" --columns 32
if errorlevel 1 (
  echo.
  echo The helper did not start. See local-printer\README.md for setup.
  pause
)
