#!/usr/bin/env powershell
# ============================================================================
# Rivervale School - Relief Management System Setup (PowerShell)
# Run this script to set up and seed the relief system
# ============================================================================

Write-Host ""
Write-Host "============================================================================" -ForegroundColor Cyan
Write-Host "  RIVERVALE SCHOOL - RELIEF MANAGEMENT SYSTEM SETUP" -ForegroundColor Cyan
Write-Host "============================================================================" -ForegroundColor Cyan
Write-Host ""

# Get to project directory
Set-Location -Path "C:\laragon\www\rivervale" -ErrorAction SilentlyContinue

if (-not (Test-Path "artisan")) {
    Write-Host "ERROR: Not in Laravel project directory!" -ForegroundColor Red
    Write-Host "Please run from C:\laragon\www\rivervale" -ForegroundColor Red
    Read-Host "Press Enter to exit"
    exit 1
}

Write-Host "Step 1: Clearing Laravel cache..." -ForegroundColor Yellow
php artisan cache:clear
php artisan config:clear

Write-Host ""
Write-Host "Step 2: Running migrations and seeds..." -ForegroundColor Yellow
Write-Host "This will reset your database and create relief data for Ahmad's absences." -ForegroundColor Yellow
Write-Host ""
Read-Host "Press Enter to continue"

php artisan migrate:fresh --seed

Write-Host ""
Write-Host "============================================================================" -ForegroundColor Green
Write-Host "  SETUP COMPLETE! ✅" -ForegroundColor Green
Write-Host "============================================================================" -ForegroundColor Green
Write-Host ""

Write-Host "Next steps:" -ForegroundColor Cyan
Write-Host "  1. Start Laragon (if not running)" -ForegroundColor White
Write-Host "  2. Open browser: http://localhost/rivervale" -ForegroundColor White
Write-Host "  3. Login with:" -ForegroundColor White
Write-Host "     Email:    admin@school.edu.my" -ForegroundColor Green
Write-Host "     Password: password" -ForegroundColor Green
Write-Host "  4. Go to /relief to view relief assignments" -ForegroundColor White
Write-Host ""

Write-Host "Relief data created:" -ForegroundColor Cyan
Write-Host "  ✓ Teacher: Ahmad Hassan (absent)" -ForegroundColor Yellow
Write-Host "  ✓ Relief Teachers: Sarah Lee, Rajesh Kumar, Nur Azizah" -ForegroundColor Yellow
Write-Host "  ✓ Absences: Medical, Training, Personal, Extended Medical" -ForegroundColor Yellow
Write-Host "  ✓ Notifications: Complete audit trail" -ForegroundColor Yellow
Write-Host ""

Write-Host "To re-run seeder manually:" -ForegroundColor Cyan
Write-Host "  php artisan seed:relief-scenarios" -ForegroundColor Green
Write-Host ""

Write-Host "For more information:" -ForegroundColor Cyan
Write-Host "  - QUICK_START_RELIEF.md" -ForegroundColor Green
Write-Host "  - RELIEF_SYSTEM_GUIDE.md" -ForegroundColor Green
Write-Host "  - IMPLEMENTATION_SUMMARY.md" -ForegroundColor Green
Write-Host ""

Read-Host "Press Enter to exit"
