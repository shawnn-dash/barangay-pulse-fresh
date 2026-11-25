<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ResidentController as AdminResidentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\ActivityLogController;
use App\Http\Controllers\SuperAdmin\BarangayAdminController;
use App\Http\Controllers\SuperAdmin\BarangayController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ResidentController as SuperAdminResidentController;

// ==========================================
// AUTHENTICATION ROUTES
// ==========================================
// Guest-only pages. Already-signed-in users are redirected to the dashboard
// for their role (see redirectUsersTo() in bootstrap/app.php).
Route::middleware('guest')->group(function () {
    // Resident login
    Route::view('/', 'auth.login')->name('login');

    // Admin login (there is intentionally NO public admin registration:
    // administrators are created with `php artisan admin:create`).
    Route::view('/admin/login', 'auth.admin-login')->name('admin.login.form');

    // Resident registration
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

    // Registration submitted / success page
    Route::view('/register/submitted', 'auth.register-submitted');

    // Forgot / reset password
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');

    Route::post('/login', [AuthController::class, 'login'])->defaults('role', 'resident')->middleware('throttle:login')->name('resident.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->defaults('role', 'admin')->middleware('throttle:login')->name('admin.login');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('resident.register');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');


// ==========================================
// RESIDENT ROUTES (All-in-One Setup)
// ==========================================
Route::prefix('resident')->middleware(['auth', 'role:resident,youth', 'password.changed'])->group(function () {
    
    // 1. Dashboard
    Route::get('/dashboard', function () { 
        return view('resident.dashboard'); 
    });

    // 2. Barangay Services
    Route::get('/services', function () { 
        return view('resident.services'); 
    });

    // 2.1 Indigency Request Form
    Route::get('/request-indigency', function () { 
        return view('resident.request-indigency'); 
    });

    Route::get('/indigency-confirmation', function () { 
        return view('resident.indigency-confirmation'); 
    });
    // Incident Blotter Submission Screen
    Route::get('/blotter-submit', function () { 
        return view('resident.blotter-submit'); 
    });

    // Health Center Appointment Page
    Route::get('/health-appointment', function () { 
        return view('resident.health-appointment'); 
    });

    // 3. Barangay Activities
    Route::get('/activities', function () { 
        return view('resident.activities'); 
    });

    // 4. My Transactions
    Route::get('/transactions', function () { 
        return view('resident.transactions'); 
    });

    // 5. Submit Report / Community Reporting
    Route::get('/submit-report', function () { 
        return view('resident.submit-report'); 
    });

    // 6. Announcements
    Route::get('/announcements', function () { 
        return view('resident.announcements'); 
    });

    // 7. Infrastructure Projects
    Route::get('/infrastructure', function () { 
        return view('resident.infrastructure'); 
    });

    // 8. Community Feedback
    Route::get('/feedback', function () { 
        return view('resident.feedback'); 
    });

    // 9. My Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('resident.profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('resident.profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('resident.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('resident.profile.password');
    
});


// ==========================================
// ADMIN ROUTES (All-in-One Setup)
// ==========================================
Route::prefix('admin')->middleware(['auth', 'role:admin', 'password.changed'])->group(function () {
    
    // 1. Dashboard
    Route::get('/dashboard', function () { 
        return view('admin.dashboard'); 
    });

    // 2. Resident Records & Verification
    // Resident records & verification (hard-limited to the admin's own barangay; no delete, only deactivate)
    Route::get('/residents', [AdminResidentController::class, 'index'])->name('admin.residents.index');
    Route::get('/residents/create', [AdminResidentController::class, 'create'])->name('admin.residents.create');
    Route::post('/residents', [AdminResidentController::class, 'store'])->name('admin.residents.store');
    Route::get('/residents/{resident}', [AdminResidentController::class, 'show'])->whereNumber('resident')->name('admin.residents.show');
    Route::get('/residents/{resident}/edit', [AdminResidentController::class, 'edit'])->whereNumber('resident')->name('admin.residents.edit');
    Route::put('/residents/{resident}', [AdminResidentController::class, 'update'])->whereNumber('resident')->name('admin.residents.update');
    Route::post('/residents/{resident}/verify', [AdminResidentController::class, 'verify'])->whereNumber('resident')->name('admin.residents.verify');
    Route::post('/residents/{resident}/correction', [AdminResidentController::class, 'requestCorrection'])->whereNumber('resident')->name('admin.residents.correction');
    Route::patch('/residents/{resident}/status', [AdminResidentController::class, 'toggleStatus'])->whereNumber('resident')->name('admin.residents.status');

    // 3. Resident Reports Management
    Route::get('/reports', function () { 
        return view('admin.reports'); 
    });

    // 4. Services Request Management
    Route::get('/services', function () { 
        return view('admin.services'); 
    });

    // 5. Activities Management
    Route::get('/activities', function () { 
        return view('admin.activities'); 
    });

    // 6. Infrastructure Management
    Route::get('/infrastructure', function () { 
        return view('admin.infrastructure'); 
    });

    // 7. Feedback Management
    Route::get('/feedback', function () { 
        return view('admin.feedback'); 
    });

    // 8. Announcements Management
    Route::get('/announcements', function () { 
        return view('admin.announcements'); 
    });

    // 9. Inter-Barangay
    Route::get('/inter-barangay', function () { 
        return view('admin.inter-barangay'); 
    });

    // 10. Barangay Network
    Route::get('/network', function () { 
        return view('admin.network'); 
    });

// My Profile & Edit Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('admin.profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('admin.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('admin.profile.password');
    
});


// ==========================================
// SUPER ADMIN ROUTES (platform owner only)
// ==========================================
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/dashboard', SuperAdminDashboardController::class)->name('dashboard');

    // Barangays are never deleted, only deactivated (no destroy route).
    Route::resource('barangays', BarangayController::class)->except(['show', 'destroy']);
    Route::patch('/barangays/{barangay}/status', [BarangayController::class, 'toggleStatus'])->name('barangays.status');

    Route::resource('admins', BarangayAdminController::class)->except(['show', 'destroy'])->parameters(['admins' => 'admin']);
    Route::patch('/admins/{admin}/status', [BarangayAdminController::class, 'toggleStatus'])->name('admins.status');

    Route::get('/residents', [SuperAdminResidentController::class, 'index'])->name('residents.index');
    Route::patch('/residents/{resident}', [SuperAdminResidentController::class, 'update'])->name('residents.update');
    Route::patch('/residents/{resident}/status', [SuperAdminResidentController::class, 'toggleStatus'])->name('residents.status');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
});
