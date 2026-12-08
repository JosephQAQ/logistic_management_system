@echo off
cd /d "%~dp0"
echo Starting RouteForge LMS at http://localhost:8080
echo Open install.php first if you have not created the database yet.
set "PHP_EXE="

rem Prefer PHP already available on PATH.
where php >nul 2>nul
if not errorlevel 1 set "PHP_EXE=php"

rem Fall back to common local PHP installations.
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "C:\laragon\bin\php\php.exe" set "PHP_EXE=C:\laragon\bin\php\php.exe"
if not defined PHP_EXE if exist "%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" set "PHP_EXE=%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"

if not defined PHP_EXE (
  echo.
  echo ERROR: PHP was not found.
  echo Install PHP with WinGet using: winget install PHP.PHP.NTS
  echo Then run this file again.
  pause
  exit /b 1
)

"%PHP_EXE%" -S localhost:8080
pause
