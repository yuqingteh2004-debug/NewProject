# QUICK START SCRIPT - Professional Relief System (PowerShell)
# Run this to setup the relief system immediately

Write-Host "🚀 Professional Relief Management System - Quick Start" -ForegroundColor Cyan
Write-Host "==================================================" -ForegroundColor Cyan
Write-Host ""

# Check if we're in the right directory
if (-not (Test-Path "artisan")) {
    Write-Host "❌ Error: Please run this from your Laravel project root" -ForegroundColor Red
    Write-Host "   cd C:\laragon\www\rivervale" -ForegroundColor Yellow
    exit 1
}

Write-Host "✅ Correct directory detected" -ForegroundColor Green
Write-Host ""

# Clear cache
Write-Host "🧹 Clearing caches..." -ForegroundColor Yellow
php artisan cache:clear
php artisan config:clear
Write-Host "✅ Caches cleared" -ForegroundColor Green
Write-Host ""

# Run migration
Write-Host "📋 Running database migration..." -ForegroundColor Yellow
Write-Host "   This creates 10 new tables for the relief system" -ForegroundColor Gray
php artisan migrate
Write-Host "✅ Migration complete" -ForegroundColor Green
Write-Host ""

# Verify tables created
Write-Host "🔍 Verifying tables..." -ForegroundColor Yellow
php artisan db:show
Write-Host ""

Write-Host "==================================================" -ForegroundColor Green
Write-Host "✅ SETUP COMPLETE!" -ForegroundColor Green
Write-Host "==================================================" -ForegroundColor Green
Write-Host ""

Write-Host "📖 Next Steps:" -ForegroundColor Cyan
Write-Host "1. Read: PHASE_1_COMPLETE.md" -ForegroundColor White
Write-Host "2. Read: PROFESSIONAL_RELIEF_STATUS.md" -ForegroundColor White
Write-Host "3. Run: php artisan tinker" -ForegroundColor White
Write-Host "4. Copy-paste the scenario from PROFESSIONAL_RELIEF_STATUS.md" -ForegroundColor White
Write-Host "5. See your relief system in action!" -ForegroundColor White
Write-Host ""

Write-Host "📚 Documentation Files:" -ForegroundColor Cyan
Write-Host "   - README_PROFESSIONAL_RELIEF.md" -ForegroundColor Gray
Write-Host "   - PHASE_1_COMPLETE.md" -ForegroundColor Gray
Write-Host "   - PROFESSIONAL_RELIEF_STATUS.md" -ForegroundColor Gray
Write-Host "   - IMPLEMENTATION_GUIDE_PROFESSIONAL_RELIEF.md" -ForegroundColor Gray
Write-Host "   - PHASE_1_CHECKLIST.md" -ForegroundColor Gray
Write-Host ""

Write-Host "💻 Production Files:" -ForegroundColor Cyan
Write-Host "   - database/migrations/2026_07_04_000001_create_professional_relief_system.php" -ForegroundColor Gray
Write-Host "   - app/Http/Controllers/LeaveApprovalController.php" -ForegroundColor Gray
Write-Host "   - app/Services/EnhancedReliefAlgorithm.php" -ForegroundColor Gray
Write-Host ""

Write-Host "🎯 Your 8-Step Workflow is Ready!" -ForegroundColor Green
Write-Host "==================================================" -ForegroundColor Green
