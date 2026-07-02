<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\UniTimeUploadController;
use App\Http\Controllers\UniTimeIntegrationController;
use Illuminate\Support\Facades\Auth;

// 1. Core Authentication Routes (Make sure this is present for user logging in/out)
Route::get('/login', function() {
    return view('auth.login'); 
})->name('login');

// 2. Handle the login submit processing using core Laravel features
Route::post('/login', function(\Illuminate\Http\Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (\Illuminate\Support\Facades\Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/timetable');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our Rivervale records.',
    ]);
});

// 3. Handle logging out cleanly
Route::post('/logout', function(\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/login');
})->name('logout');

// Redirect root to dashboard
Route::get('/', fn() => redirect('/dashboard'));

// Dashboard (Protected by standard auth so we know who is logged in)
Route::get('/dashboard', fn() => view('dashboard.index'))->middleware('auth');

// ==========================================================================
// 🏛️ ROLE 1: ADMIN ONLY CHANNELS (Protected behind 'admin' firewall)
// ==========================================================================
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Core API Handshakes (UniTime Engine Contexts)
    Route::get('/timetable/export', [TimetableController::class, 'exportToUniTime']);
    Route::post('/timetable/import', [TimetableController::class, 'importFromUniTime']);
    Route::get('/timetable/sync-live', [TimetableController::class, 'pushToLiveUniTime']);

    // UniTime Data Upload Admin Controls
    Route::get('/unitime/upload', [UniTimeUploadController::class, 'uploadData']);
    Route::get('/unitime/download/{type}', [UniTimeUploadController::class, 'downloadXml']);

    // E-Relief Management Actions
    Route::get('/relief/generate', function() {
        return redirect('/relief')->with('success', 'Relief auto-generated successfully for today!');
    });
    Route::get('/relief/approve/{period}', function($period) {
        return redirect('/relief')->with('success', "Period {$period} relief approved! Notification sent to teacher.");
    });
    Route::get('/relief/reassign/{period}', function($period) {
        return redirect('/relief')->with('success', "Period {$period} reassignment saved.");
    });

    // Leave Approval Handlers
    Route::get('/leave/approve/{id}', [LeaveController::class, 'approve']);
    Route::get('/leave/reject/{id}', [LeaveController::class, 'reject']);
});

// ==========================================================================
// 👥 SHARED ACCESS ROUTES (Filtered inside their respective controllers)
// ==========================================================================
Route::middleware(['auth'])->group(function () {
    
    // Timetable views (The controller will check if admin/teacher/student and render accordingly)
    Route::get('/timetable', [TimetableController::class, 'index']);
    Route::get('/timetable/{classId}', [TimetableController::class, 'show']);
    Route::get('/timetable/print', fn() => view('timetable.index'));

    // Leave Submission (Teachers can apply, anyone authenticated can see index)
    Route::get('/leave', [LeaveController::class, 'index']);
    Route::post('/leave/store', [LeaveController::class, 'store']);

    // Generic View UI Layouts
    Route::get('/relief', fn() => view('relief.index'));
    Route::get('/teachers',        fn() => view('teachers.index'));
    Route::get('/teachers/create', fn() => view('teachers.index'));
    Route::get('/teachers/view',   fn() => view('teachers.index'));
    Route::get('/teachers/edit',   fn() => view('teachers.index'));
    Route::get('/notifications',   fn() => view('notifications.index'));
});

// ==========================================================================
// 🚀 PHASE 1: UNITIME INTEGRATION ROUTES (Admin Only)
// ==========================================================================
Route::middleware(['auth', 'role:admin'])->prefix('unitime-integration')->group(function () {
    Route::get('/dashboard', [UniTimeIntegrationController::class, 'dashboard'])->name('unitime.dashboard');
    Route::get('/step1-upload', [UniTimeIntegrationController::class, 'uploadToUniTime'])->name('unitime.step1');
    Route::get('/step2-download', [UniTimeIntegrationController::class, 'downloadFromUniTime'])->name('unitime.step2');
    Route::post('/step3-import', [UniTimeIntegrationController::class, 'importTimetable'])->name('unitime.step3');
    Route::get('/step4-validate', [UniTimeIntegrationController::class, 'validateTimetable'])->name('unitime.step4');
});


