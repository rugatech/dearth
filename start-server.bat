@echo off
cd /d "%~dp0"
echo Starting PHP development server at http://localhost:8080
php -S localhost:8080 -t public
pause
