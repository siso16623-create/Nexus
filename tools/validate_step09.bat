@echo off
setlocal
cd /d "%~dp0.."

echo ==========================================
echo UBMA Smart Rooms - STEP 09 ACCEPTANCE
echo ==========================================

where php >nul 2>nul
if errorlevel 1 (
  echo [BLOCKED] PHP not found. Start XAMPP Shell or add PHP to PATH.
  exit /b 2
)

echo.
echo [1/3] PHP syntax check
set "LINT_FAIL=0"
for /r %%F in (*.php) do (
  php -l "%%F" >nul 2>&1
  if errorlevel 1 (
    echo [FAIL] %%F
    set "LINT_FAIL=1"
  )
)
if "%LINT_FAIL%"=="0" (
  echo [PASS] PHP syntax checks
) else (
  echo [FAIL] One or more PHP files have syntax errors
)

echo.
echo [2/3] Static R13 tests
php tests\static_r13_v2.php
if errorlevel 1 (
  echo [FAIL] Static R13 tests
) else (
  echo [PASS] Static R13 tests
)

echo.
echo [3/3] Database integration tests
echo NOTE: Requires PDO MySQL enabled and config/database.php configured for your existing DB.
php tests\run.php
if errorlevel 1 (
  echo [BLOCKED/FAIL] Integration tests did not pass. Read the PHP error above.
) else (
  echo [PASS] Integration tests
)

echo.
echo IMPORTANT:
echo - This script does NOT run SQL migrations.
echo - Do NOT import schema.sql or demo_*.sql into your existing database.
echo - A successful syntax/static run alone does NOT prove CDC compliance.
pause
endlocal
