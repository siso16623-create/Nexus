@echo off
setlocal
cd /d "%~dp0.."
echo =============================================
echo UBMA Smart Rooms - STEP 08 validation
echo =============================================
echo.
echo [1/3] PHP syntax check for main dashboard
php -l web\dashboard.php
if errorlevel 1 goto :failed

echo.
echo [2/3] Static R13 checks
php tests\static_r13_v2.php
if errorlevel 1 goto :failed

echo.
echo [3/3] Integration tests (requires PDO database driver and valid DB config)
php tests\run.php
if errorlevel 1 (
  echo.
  echo Integration tests did not complete. Check PDO extension and config\database.php.
  echo This does not modify the database.
  pause
  exit /b 2
)
echo.
echo All available checks completed.
pause
exit /b 0
:failed
echo Validation stopped because a check failed.
pause
exit /b 1
