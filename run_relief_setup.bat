@echo off
REM ============================================================================
REM Rivervale School - Relief Management System Setup
REM Run this script to set up and seed the relief system
REM ============================================================================

echo.
echo ============================================================================
echo   RIVERVALE SCHOOL - RELIEF MANAGEMENT SYSTEM SETUP
echo ============================================================================
echo.

REM Get to project directory
cd /d C:\laragon\www\rivervale

if not exist "artisan" (
    echo ERROR: Not in Laravel project directory!
    echo Please run from C:\laragon\www\rivervale
    pause
    exit /b 1
)

echo.
echo Step 1: Clearing cache...
php artisan cache:clear
php artisan config:clear

echo.
echo Step 2: Running migrations and seeds...
echo This will reset your database and create relief data for Ahmad's absences.
echo.
pause

php artisan migrate:fresh --seed

echo.
echo ============================================================================
echo   SETUP COMPLETE!
echo ============================================================================
echo.
echo Next steps:
echo   1. Start Laragon (if not running)
echo   2. Open: http://localhost/rivervale
echo   3. Login with: admin@school.edu.my / password
echo   4. Go to /relief to view relief assignments
echo.
echo Relief data created:
echo   - Teacher: Ahmad Hassan (absent)
echo   - Relief Teachers: Sarah Lee, Rajesh Kumar, Nur Azizah
echo   - Absences: Medical, Training, Personal, Extended Medical
echo   - Notifications: Complete audit trail
echo.
echo To re-run seeder manually:
echo   php artisan seed:relief-scenarios
echo.
pause
