@echo off
setlocal
cd /d "%~dp0.."
set "DB_DATABASE=geek_adverts_runner"
set "PHP_EXE=C:\OSPanel\modules\PHP-8.4\php.exe"
if not exist "%PHP_EXE%" (
    echo PHP 8.4 was not found in C:\OSPanel.
    pause
    exit /b 1
)
netstat -ano -p tcp | findstr /R /C:"127\.0\.0\.1:8176 .*LISTENING" >nul
if not errorlevel 1 (
    echo The Runner server is already listening on http://127.0.0.1:8176.
    echo Close its previous console before resetting its test database.
    pause
    exit /b 1
)
"%PHP_EXE%" postman\reset-runner.php
if errorlevel 1 (
    echo The Runner database could not be prepared.
    pause
    exit /b 1
)
echo Open the Geek Adverts Runner collection in Postman. Keep this console open.
"%PHP_EXE%" artisan serve --host=127.0.0.1 --port=8176
if errorlevel 1 pause
