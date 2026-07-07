# Professional Relief Management System - Implementation Guide

## ✅ COMPLETED (Steps 1-3)

### Step 1: Database Schema ✅
- `database/migrations/2026_07_04_000001_create_professional_relief_system.php`
- Created 10 new tables with complete 8-step workflow support
- All audit trails, foreign keys, and indexes

### Step 2: Leave Approval Controller ✅  
- `app/Http/Controllers/LeaveApprovalController.php`
- Implements STEP 3: Manager/KP Reviews & Approves
- Leave balance validation, conflict checking, automatic relief generation

### Step 3: Enhanced Relief Algorithm ✅
- `app/Services/EnhancedReliefAlgorithm.php`
- Implements STEP 5: Relief Matching Algorithm
- Intelligent scoring with workload balancing

---

## 📋 REMAINING STEPS TO COMPLETE

### Step 4: Create GenerateReliefAssignmentsJob
**Purpose**: Async relief generation (STEP 4-5 execution)

```php
// app/Jobs/GenerateReliefAssignmentsJob.php

namespace App\Jobs;

use App\Models\LeaveRequest;
use App\Models\ReliefGap;
use App\Services\EnhancedReliefAlgorithm;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateReliefAssignmentsJob implements ShouldQueue
{
    use Queueable, SerializesModels, InteractsWithQueue;

    public function __construct(private int $leaveRequestId) {}

    public function handle(EnhancedReliefAlgorithm $algorithm)
    {
        $leave = LeaveRequest::findOrFail($this->leaveRequestId);
        $gaps = ReliefGap::where('leave_request_id', $leave->id)
            ->where('status', 'pending')
            ->get();

        foreach ($gaps as $gap) {
            // STEP 5: Run algorithm on each gap
            $algorithm->assignBestRelief($gap);
        }

        $leave->update(['workflow_status' => 'relief_generated']);
    }
}
```

### Step 5: Create ReliefConfirmationController
**Purpose**: STEP 6-7 - Relief teacher confirmation and execution tracking

```php
// app/Http/Controllers/ReliefConfirmationController.php

// confirm() - Relief teacher confirms assignment
// checkIn() - Records arrival time
// checkOut() - Records departure time  
// complete() - Marks relief as completed with feedback
```

### Step 6: Create Models
**Required Models**:

```php
app/Models/LeaveRequest.php         ✅ Already exists, needs update
app/Models/ReliefGap.php            ← CREATE
app/Models/ReliefAssignment.php     ✅ Already exists, needs update
app/Models/ReliefCandidate.php      ← CREATE
app/Models/ReliefAuditLog.php       ← CREATE  
app/Models/ReliefNotification.php   ← CREATE
app/Models/TeacherLeaveBalance.php  ← CREATE
app/Models/ReliefStatistics.php     ← CREATE
```

### Step 7: Create UniTime Integration Service
**Purpose**: Real-time timetable synchronization

```php
// app/Services/UniTimeIntegrationService.php

class UniTimeIntegrationService
{
    // syncTimetables() - Import schedules from UniTime
    // checkConflicts() - Detect scheduling conflicts
    // mappings() - Manage local↔UniTime ID mappings
    // webhooks() - Handle real-time updates
}
```

### Step 8: Create Routes
**New Routes Needed**:

```php
// routes/relief-workflow.php

Route::prefix('leave')->group(function () {
    Route::get('/request', [LeaveController::class, 'create']);      // Create leave
    Route::post('/request', [LeaveController::class, 'store']);      // Submit leave
    Route::get('/my-leaves', [LeaveController::class, 'myLeaves']);  // View own leaves
});

Route::prefix('leave-approval')->middleware('kp')->group(function () {
    Route::get('/', [LeaveApprovalController::class, 'index']);      // All pending
    Route::get('/{leave}', [LeaveApprovalController::class, 'show']); // Details
    Route::post('/{leave}/approve', [LeaveApprovalController::class, 'approve']); // Approve
    Route::post('/{leave}/reject', [LeaveApprovalController::class, 'reject']);   // Reject
});

Route::prefix('relief')->group(function () {
    Route::get('/', [ReliefController::class, 'index']);             // Dashboard
    Route::get('/{relief}', [ReliefController::class, 'show']);      // Details
    Route::post('/{relief}/confirm', [ReliefConfirmationController::class, 'confirm']); // Confirm
    Route::post('/{relief}/check-in', [ReliefConfirmationController::class, 'checkIn']);
    Route::post('/{relief}/check-out', [ReliefConfirmationController::class, 'checkOut']);
    Route::post('/{relief}/complete', [ReliefConfirmationController::class, 'complete']);
});

Route::prefix('unitime')->middleware('admin')->group(function () {
    Route::get('/sync', [UniTimeController::class, 'syncStatus']);
    Route::post('/sync', [UniTimeController::class, 'triggerSync']);
    Route::get('/logs', [UniTimeController::class, 'syncLogs']);
});
```

### Step 9: Create Views/Blade Templates
**Needed Templates**:

```
resources/views/
├── leave-approval/
│   ├── index.blade.php         # All pending leaves
│   ├── show.blade.php          # Leave details for review
│   └── components/
│       ├── conflict-checker.blade.php
│       ├── balance-display.blade.php
│       └── affected-classes.blade.php
├── relief/
│   ├── dashboard.blade.php     # Relief overview
│   ├── assignment.blade.php    # Relief details
│   └── confirmation.blade.php  # Confirmation form
└── analytics/
    ├── relief-stats.blade.php
    ├── workload-distribution.blade.php
    └── absence-patterns.blade.php
```

### Step 10: Validation & Testing
**Test Scenarios**:

```
✓ Complete 8-step workflow with real leave
✓ Leave approval triggers relief generation
✓ Algorithm assigns correct relief teacher
✓ Notifications sent to all parties
✓ Workload properly balanced
✓ Audit trail recorded completely
✓ Teacher can confirm assignment
✓ Check-in/check-out recorded
✓ Completion tracked with feedback
✓ Reports generated correctly
```

---

## 🗂️ QUICK SETUP - What to Do Next

### 1. Create Models (5 minutes)
```bash
php artisan make:model ReliefGap -m
php artisan make:model ReliefCandidate -m
php artisan make:model ReliefAuditLog -m
php artisan make:model ReliefNotification -m
php artisan make:model TeacherLeaveBalance -m
php artisan make:model ReliefStatistics -m
```

### 2. Run Migrations
```bash
php artisan migrate
```

### 3. Implement Models with Relationships
```php
// In each model: add fillable, relationships, scopes
```

### 4. Create Remaining Controllers
- ReliefConfirmationController (STEP 6-7)
- UniTimeController (Admin)
- ReliefAnalyticsController (STEP 8)

### 5. Add Routes
```bash
# Append to routes/web.php
Route::include('relief-workflow.php');
```

### 6. Create Views
- Use Blade templates for all UI

### 7. Test Complete Workflow
- Teacher submits leave
- Admin approves
- Relief auto-generates
- Relief teacher confirms
- Execution tracked
- Reports generated

---

## 🔧 UniTime Integration Setup

### Docker Setup (Recommended)
```bash
# Install UniTime via Docker
docker run -d \
  -p 8080:8080 \
  -e UNITIME_DB_URL=jdbc:mysql://mysql:3306/unitime \
  -e UNITIME_DB_USER=unitime \
  -e UNITIME_DB_PASSWORD=password \
  --name unitime \
  unitime/latest
```

### API Integration
```php
// In app/Services/UniTimeIntegrationService.php
class UniTimeIntegrationService
{
    private $apiUrl = 'http://localhost:8080/api/v3';

    public function getTimetables()
    {
        // GET /api/v3/instructional-offerings/{id}/timetables
        // Return data for sync
    }

    public function checkConflict(Teacher $teacher, $date, $time)
    {
        // Query UniTime for conflicts
        // Return boolean
    }
}
```

---

## 📊 Database Verification

After migrations, verify tables:
```sql
SHOW TABLES LIKE '%relief%';
SHOW TABLES LIKE '%leave%';

-- Verify relationships
DESCRIBE relief_assignments;
DESCRIBE relief_gaps;
DESCRIBE relief_candidates;
```

---

## 🚀 Testing the Workflow

```bash
# 1. Create test data
php artisan tinker
> Teacher::first()->leaves()->create([...])

# 2. Approve via UI or CLI
php artisan tinker
> LeaveRequest::first()->update(['status' => 'approved'])

# 3. Check relief generation
> ReliefGap::count() // Should see gaps
> ReliefAssignment::count() // Should see assignments

# 4. Check notifications
> ReliefNotification::count() // Should see emails queued

# 5. Verify audit trail
> ReliefAuditLog::latest()->first() // Should see all actions
```

---

## 📝 Next Immediate Actions

1. **Create Models** with all relationships
2. **Update Existing Models** (LeaveRequest, ReliefAssignment)
3. **Create Controllers** for confirmation/execution
4. **Add Routes** to web.php
5. **Create Blade Views** for UI
6. **Test Complete Workflow** end-to-end
7. **Setup UniTime Integration** 
8. **Create Reporting Dashboard**

---

## ⚠️ Important Notes

- All migrations reference existing tables (teachers, users, timetables)
- Jobs require queue configured (`php artisan queue:work`)
- Notifications need email configured
- UniTime requires separate installation
- All timestamps are UTC in database, converted to local time in views

---

**STATUS**: Ready for Phase 2 Implementation
**ESTIMATED TIME**: 4-6 hours for complete setup
**COMPLEXITY**: Enterprise Grade ⭐⭐⭐⭐⭐

---

For questions or clarification, refer to the code comments in each file.
