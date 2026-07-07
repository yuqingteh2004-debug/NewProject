<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\ReliefController;
use App\Http\Controllers\UniTimeUploadController;
use App\Http\Controllers\UniTimeIntegrationController;
use Illuminate\Support\Facades\Auth;

// 1. Core Authentication Routes
Route::get('/login', function() {
    return view('auth.login'); 
})->name('login');

Route::post('/login', function(\Illuminate\Http\Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (\Illuminate\Support\Facades\Auth::attempt($credentials)) {
        $request->session()->regenerate();
        $user = \Illuminate\Support\Facades\Auth::user();

        $home = match ($user->role) {
            'student', 'teacher' => '/timetable',
            default => '/dashboard',
        };

        return redirect()->intended($home);
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our Rivervale records.',
    ]);
});

Route::post('/logout', function(\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/login');
})->name('logout');

// Redirect root to dashboard
Route::get('/', fn() => redirect('/dashboard'));

// Dashboard (Protected) — admin/KP only; others use their own home pages
Route::get('/dashboard', function () {
    $user = Auth::user();

    if ($user->isStudent() || $user->isTeacher()) {
        return redirect('/timetable');
    }

    if (!$user->isAdmin() && !$user->isKP()) {
        abort(403, 'Unauthorized');
    }

    return view('dashboard.index');
})->middleware('auth')->name('dashboard');

// ==========================================================================
// 📋 TIMETABLE ROUTES (All authenticated users)
// ==========================================================================
Route::middleware(['auth'])->prefix('timetable')->group(function () {
    Route::get('/', [TimetableController::class, 'index'])->name('timetable.index');
});

// ==========================================================================
// 📝 LEAVE MANAGEMENT ROUTES
// ==========================================================================
// Teacher: Submit and view their own leaves
Route::middleware(['auth', 'role:teacher'])->prefix('leave')->group(function () {
    Route::get('/', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/store', [LeaveController::class, 'store'])->name('leave.store');
});

// Admin only: Approve/reject leaves
Route::middleware(['auth', 'role:admin'])->prefix('leave')->group(function () {
    Route::get('/admin', [LeaveController::class, 'index'])->name('leave.admin');
    Route::post('/{leaveId}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
    Route::post('/{leaveId}/reject', [LeaveController::class, 'reject'])->name('leave.reject');
    Route::get('/{leaveId}', [LeaveController::class, 'show'])->name('leave.show');
});

// ==========================================================================
// 🆘 RELIEF ROUTES (staff only — not for students)
// ==========================================================================
Route::middleware(['auth', 'role:teacher,admin,kp'])->prefix('relief')->group(function () {
    Route::get('/', [ReliefController::class, 'index'])->name('relief.index');
    Route::get('/{reliefId}', [ReliefController::class, 'details'])->name('relief.details');

    Route::middleware(['role:admin,kp'])->group(function () {
        Route::post('/generate-daily', [ReliefController::class, 'generateDaily'])->name('relief.generate-daily');
        Route::post('/{reliefId}/assign', [ReliefController::class, 'manualAssign'])->name('relief.assign');
        Route::get('/{reliefId}/available', [ReliefController::class, 'availableTeachers'])->name('relief.available');
    });

    Route::middleware(['role:teacher'])->group(function () {
        Route::post('/{reliefId}/complete', [ReliefController::class, 'complete'])->name('relief.complete');
    });
});

// ==========================================================================
// 🏛️ ADMIN & KP ONLY ROUTES
// ==========================================================================
Route::middleware(['auth', 'role:admin,kp'])->group(function () {
    
    // UniTime Integration
    Route::prefix('unitime-integration')->group(function () {
        Route::get('/dashboard', [UniTimeIntegrationController::class, 'dashboard'])->name('unitime.dashboard');
        Route::post('/settings', [UniTimeIntegrationController::class, 'saveSettings'])->name('unitime.settings.save');
        Route::post('/test-connection', [UniTimeIntegrationController::class, 'testConnection'])->name('unitime.test-connection');
        Route::post('/sync-now', [UniTimeIntegrationController::class, 'syncNow'])->name('unitime.sync-now');
        Route::post('/import', [UniTimeIntegrationController::class, 'importTimetable'])->name('unitime.import');
        Route::post('/export', [UniTimeIntegrationController::class, 'exportToUniTime'])->name('unitime.export');
        Route::post('/import-generated', [UniTimeIntegrationController::class, 'importGeneratedTimetable'])->name('unitime.import-generated');
        Route::get('/versions/{id}/preview', [UniTimeIntegrationController::class, 'previewVersion'])->name('unitime.versions.preview');
        Route::post('/versions/{id}/publish', [UniTimeIntegrationController::class, 'publishVersion'])->name('unitime.versions.publish');
        Route::delete('/versions/{id}', [UniTimeIntegrationController::class, 'deleteVersion'])->name('unitime.versions.delete');

        // Backward compatibility step aliases
        Route::get('/step1-upload', fn() => redirect()->route('unitime.dashboard'))->name('unitime.step1');
        Route::get('/step2-download', fn() => redirect()->route('unitime.dashboard'))->name('unitime.step2');
        Route::post('/step3-import', [UniTimeIntegrationController::class, 'importTimetable'])->name('unitime.step3');
        Route::get('/step4-validate', fn() => redirect()->route('unitime.dashboard'))->name('unitime.step4');
    });

    // Timetable Management
    Route::get('/timetable/export', [UniTimeIntegrationController::class, 'exportToUniTime'])->name('timetable.export');
    Route::post('/timetable/import', [UniTimeIntegrationController::class, 'importGeneratedTimetable'])->name('timetable.import');
});

// ==========================================================================
// 🔐 STRICT ADMIN ONLY ROUTES
// ==========================================================================
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/settings', fn() => view('admin.settings'))->name('admin.settings');
    Route::get('/admin/users', fn() => view('admin.users'))->name('admin.users');
    Route::get('/admin/audit-logs', fn() => view('admin.audit-logs'))->name('admin.audit-logs');
    Route::get('/notifications', function () {
        $notifications = \App\Models\SystemNotification::latest()->paginate(20);
        $unreadCount = \App\Models\SystemNotification::whereNull('read_at')->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    })->name('notifications.index');
});

