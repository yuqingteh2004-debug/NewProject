#!/bin/bash
# QUICK START SCRIPT - Professional Relief System
# Run this to setup the relief system immediately

echo "🚀 Professional Relief Management System - Quick Start"
echo "=================================================="
echo ""

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    echo "❌ Error: Please run this from your Laravel project root"
    echo "   cd C:\laragon\www\rivervale"
    exit 1
fi

echo "✅ Correct directory detected"
echo ""

# Clear cache
echo "🧹 Clearing caches..."
php artisan cache:clear
php artisan config:clear
echo "✅ Caches cleared"
echo ""

# Run migration
echo "📋 Running database migration..."
echo "   This creates 10 new tables for the relief system"
php artisan migrate
echo "✅ Migration complete"
echo ""

# Verify tables created
echo "🔍 Verifying tables..."
php artisan db:show
echo ""

echo "=================================================="
echo "✅ SETUP COMPLETE!"
echo "=================================================="
echo ""
echo "📖 Next Steps:"
echo "1. Read: PHASE_1_COMPLETE.md"
echo "2. Read: PROFESSIONAL_RELIEF_STATUS.md"
echo "3. Run: php artisan tinker"
echo "4. Copy-paste the scenario from PROFESSIONAL_RELIEF_STATUS.md"
echo "5. See your relief system in action!"
echo ""
echo "📚 Documentation Files:"
echo "   - README_PROFESSIONAL_RELIEF.md"
echo "   - PHASE_1_COMPLETE.md"
echo "   - PROFESSIONAL_RELIEF_STATUS.md"
echo "   - IMPLEMENTATION_GUIDE_PROFESSIONAL_RELIEF.md"
echo "   - PHASE_1_CHECKLIST.md"
echo ""
echo "💻 Production Files:"
echo "   - database/migrations/2026_07_04_000001_create_professional_relief_system.php"
echo "   - app/Http/Controllers/LeaveApprovalController.php"
echo "   - app/Services/EnhancedReliefAlgorithm.php"
echo ""
echo "🎯 Your 8-Step Workflow is Ready!"
echo "=================================================="
