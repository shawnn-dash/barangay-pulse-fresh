<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CoordinationController as AdminCoordinationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NetworkController as AdminNetworkController;
use App\Http\Controllers\Admin\ResidentController as AdminResidentController;
use App\Http\Controllers\Admin\ManageActivitiesController;
use App\Http\Controllers\Admin\ManageAnnouncementsController;
use App\Http\Controllers\Admin\ManageAppointmentsController;
use App\Http\Controllers\Admin\ManageBlotterController;
use App\Http\Controllers\Admin\ManageFeedbackController;
use App\Http\Controllers\Admin\ManageProjectsController;
use App\Http\Controllers\Admin\ManageReportsController;
use App\Http\Controllers\Admin\ManageServiceRequestsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\Resident\ActivityController as ResidentActivityController;
use App\Http\Controllers\Resident\AnnouncementController as ResidentAnnouncementController;
use App\Http\Controllers\Resident\BlotterController as ResidentBlotterController;
use App\Http\Controllers\Resident\CommunityReportController as ResidentReportController;
use App\Http\Controllers\Resident\DashboardController as ResidentDashboardController;
use App\Http\Controllers\Resident\FeedbackController as ResidentFeedbackController;
use App\Http\Controllers\Resident\HealthAppointmentController as ResidentHealthController;
use App\Http\Controllers\Resident\ServiceRequestController as ResidentServiceRequestController;
use App\Http\Controllers\Resident\ProjectController as ResidentProjectController;
use App\Http\Controllers\Resident\TransactionsController as ResidentTransactionsController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\ActivityLogController;
use App\Http\Controllers\SuperAdmin\BarangayAdminController;
use App\Http\Controllers\SuperAdmin\ContentOverviewController;
use App\Http\Controllers\SuperAdmin\BarangayController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ResidentController as SuperAdminResidentController;

// ==========================================
// AUTHENTICATION ROUTES
// ==========================================
// Guest-only pages. Already-signed-in users are redirected to the dashboard
// for their role (see redirectUsersTo() in bootstrap/app.php).
// Public legal pages (readable without an account, linked from registration).
Route::get('/notifications/summary', [NotificationController::class, 'summary'])->middleware(['auth', 'throttle:notifications'])->name('notifications.summary');
Route::get('/avatars/{user}', [AvatarController::class, 'show'])->whereNumber('user')->middleware('auth')->name('avatar.show');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');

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

// Banner images (private disk): visible only to people who may see the record they belong to.
Route::get('/media/{type}/{id}', [MediaController::class, 'show'])->whereNumber('id')->middleware('auth')->name('media.show');


// ==========================================
// RESIDENT ROUTES (All-in-One Setup)
// ==========================================
Route::prefix('resident')->middleware(['auth', 'role:resident,youth', 'password.changed'])->group(function () {
    
    // 1. Dashboard
    Route::get('/dashboard', ResidentDashboardController::class)->name('resident.dashboard');

    // 2. Barangay Services hub + transactions (service requests, blotter, health, community reports)
    Route::view('/services', 'resident.services')->name('resident.services');

    // Old links keep working
    Route::redirect('/request-indigency', '/resident/services/requests/create?type=indigency');
    Route::redirect('/indigency-confirmation', '/resident/transactions');
    Route::redirect('/blotter-submit', '/resident/blotter/create');
    Route::redirect('/health-appointment', '/resident/health/create');
    Route::redirect('/submit-report', '/resident/reports/create');

    foreach ([
        ['services/requests', ResidentServiceRequestController::class, 'service-requests'],
        ['blotter', ResidentBlotterController::class, 'blotter'],
        ['health', ResidentHealthController::class, 'health'],
        ['reports', ResidentReportController::class, 'reports'],
    ] as [$uri, $controller, $name]) {
        // Submitting needs a VERIFIED resident; browsing, editing and cancelling own records does not.
        Route::middleware('resident.verified')->group(function () use ($uri, $controller, $name) {
            Route::get("/{$uri}/create", [$controller, 'create'])->name("resident.{$name}.create");
            Route::post("/{$uri}", [$controller, 'store'])->middleware('throttle:20,1')->name("resident.{$name}.store");
        });

        Route::get("/{$uri}/{reference}", [$controller, 'show'])->where('reference', '[A-Z0-9\-]+')->name("resident.{$name}.show");
        Route::get("/{$uri}/{reference}/edit", [$controller, 'edit'])->where('reference', '[A-Z0-9\-]+')->name("resident.{$name}.edit");
        Route::put("/{$uri}/{reference}", [$controller, 'update'])->where('reference', '[A-Z0-9\-]+')->name("resident.{$name}.update");
        Route::post("/{$uri}/{reference}/cancel", [$controller, 'cancel'])->where('reference', '[A-Z0-9\-]+')->name("resident.{$name}.cancel");
    }
    Route::get('/reports/{reference}/attachment', [ResidentReportController::class, 'attachment'])->where('reference', '[A-Z0-9\-]+')->name('resident.reports.attachment');

    // 3. Barangay Activities
    Route::get('/activities', [ResidentActivityController::class, 'index'])->name('resident.activities.index');
    Route::get('/activities/{id}', [ResidentActivityController::class, 'show'])->whereNumber('id')->name('resident.activities.show');
    Route::post('/activities/{id}/register', [ResidentActivityController::class, 'register'])->whereNumber('id')->middleware(['resident.verified', 'throttle:20,1'])->name('resident.activities.register');
    Route::post('/activities/{id}/unregister', [ResidentActivityController::class, 'unregister'])->whereNumber('id')->name('resident.activities.unregister');

    // 4. My Transactions
    Route::get('/transactions', [ResidentTransactionsController::class, 'index'])->name('resident.transactions');

    // 6. Announcements
    Route::get('/announcements', [ResidentAnnouncementController::class, 'index'])->name('resident.announcements.index');
    Route::get('/announcements/{id}', [ResidentAnnouncementController::class, 'show'])->whereNumber('id')->name('resident.announcements.show');

    // 7. Infrastructure Projects
    Route::get('/infrastructure', [ResidentProjectController::class, 'index'])->name('resident.infrastructure.index');
    Route::get('/infrastructure/{id}', [ResidentProjectController::class, 'show'])->whereNumber('id')->name('resident.infrastructure.show');

    // 8. Community Feedback
    Route::get('/feedback', [ResidentFeedbackController::class, 'index'])->name('resident.feedback.index');
    // Writing on the wall needs a verified resident; editing / deleting your own posts does not.
    Route::middleware(['resident.verified', 'throttle:30,1'])->group(function () {
        Route::post('/feedback', [ResidentFeedbackController::class, 'store'])->name('resident.feedback.store');
        Route::post('/feedback/{id}/replies', [ResidentFeedbackController::class, 'reply'])->whereNumber('id')->name('resident.feedback.reply');
        Route::post('/feedback/{id}/like', [ResidentFeedbackController::class, 'like'])->whereNumber('id')->name('resident.feedback.like');
        Route::post('/feedback/{id}/report', [ResidentFeedbackController::class, 'report'])->whereNumber('id')->name('resident.feedback.report');
    });
    Route::put('/feedback/{id}', [ResidentFeedbackController::class, 'update'])->whereNumber('id')->name('resident.feedback.update');
    Route::delete('/feedback/{id}', [ResidentFeedbackController::class, 'destroy'])->whereNumber('id')->name('resident.feedback.destroy');
    Route::delete('/feedback/{id}/replies/{reply}', [ResidentFeedbackController::class, 'destroyReply'])->whereNumber(['id', 'reply'])->name('resident.feedback.replies.destroy');

    // 9. My Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('resident.profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('resident.profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('resident.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('resident.profile.password');
    Route::post('/profile/photo', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('resident.profile.photo');
    Route::delete('/profile/photo', [AvatarController::class, 'destroy'])->name('resident.profile.photo.destroy');
    
});


// ==========================================
// ADMIN ROUTES (All-in-One Setup)
// ==========================================
Route::prefix('admin')->middleware(['auth', 'role:admin', 'password.changed'])->group(function () {
    
    // 1. Dashboard
    Route::get('/dashboard', AdminDashboardController::class)->name('admin.dashboard');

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

    // 3-4. Transactions: service requests, blotter, health appointments, community reports
    //      (own barangay only; processed along fixed status transitions; nothing is deleted)
    foreach ([
        ['services', ManageServiceRequestsController::class],
        ['blotter', ManageBlotterController::class],
        ['appointments', ManageAppointmentsController::class],
        ['reports', ManageReportsController::class],
    ] as [$uri, $controller]) {
        Route::get("/{$uri}", [$controller, 'index'])->name("admin.{$uri}.index");
        Route::get("/{$uri}/{id}", [$controller, 'show'])->whereNumber('id')->name("admin.{$uri}.show");
        Route::patch("/{$uri}/{id}/status", [$controller, 'updateStatus'])->whereNumber('id')->name("admin.{$uri}.status");
    }
    Route::get('/reports/{id}/attachment', [ManageReportsController::class, 'attachment'])->whereNumber('id')->name('admin.reports.attachment');

    // 5. Activities Management
    
    // 6. Infrastructure Management
    
    // 7. Feedback Management
    // Freedom Wall moderation (own barangay only)
    Route::get('/feedback', [ManageFeedbackController::class, 'index'])->name('admin.feedback.index');
    Route::get('/feedback/{id}', [ManageFeedbackController::class, 'show'])->whereNumber('id')->name('admin.feedback.show');
    Route::post('/feedback/{id}/replies', [ManageFeedbackController::class, 'reply'])->whereNumber('id')->name('admin.feedback.reply');
    Route::patch('/feedback/{id}/status', [ManageFeedbackController::class, 'setStatus'])->whereNumber('id')->name('admin.feedback.status');
    Route::post('/feedback/{id}/hide', [ManageFeedbackController::class, 'hide'])->whereNumber('id')->name('admin.feedback.hide');
    Route::post('/feedback/{id}/unhide', [ManageFeedbackController::class, 'unhide'])->whereNumber('id')->name('admin.feedback.unhide');
    Route::post('/feedback/{id}/dismiss-reports', [ManageFeedbackController::class, 'dismissReports'])->whereNumber('id')->name('admin.feedback.dismiss');
    Route::delete('/feedback/{id}/replies/{reply}', [ManageFeedbackController::class, 'destroyReply'])->whereNumber(['id', 'reply'])->name('admin.feedback.replies.destroy');

    // 8. Announcements Management
    // Publishable content: announcements (activities and projects are added to this list below)
    foreach ([
        ['announcements', ManageAnnouncementsController::class],
        ['activities', ManageActivitiesController::class],
        ['infrastructure', ManageProjectsController::class],
    ] as [$uri, $controller]) {
        Route::get("/{$uri}", [$controller, 'index'])->name("admin.{$uri}.index");
        Route::get("/{$uri}/create", [$controller, 'create'])->name("admin.{$uri}.create");
        Route::post("/{$uri}", [$controller, 'store'])->name("admin.{$uri}.store");
        Route::get("/{$uri}/{id}/edit", [$controller, 'edit'])->whereNumber('id')->name("admin.{$uri}.edit");
        Route::put("/{$uri}/{id}", [$controller, 'update'])->whereNumber('id')->name("admin.{$uri}.update");
        Route::patch("/{$uri}/{id}/publish", [$controller, 'publish'])->whereNumber('id')->name("admin.{$uri}.publish");
        Route::patch("/{$uri}/{id}/unpublish", [$controller, 'unpublish'])->whereNumber('id')->name("admin.{$uri}.unpublish");
        Route::patch("/{$uri}/{id}/archive", [$controller, 'archive'])->whereNumber('id')->name("admin.{$uri}.archive");
        Route::patch("/{$uri}/{id}/restore", [$controller, 'restore'])->whereNumber('id')->name("admin.{$uri}.restore");
    }

    // Activities: participants, attendance and cancelling an event
    Route::get('/activities/{id}/participants', [ManageActivitiesController::class, 'participants'])->whereNumber('id')->name('admin.activities.participants');
    Route::patch('/activities/{id}/participants/{registration}', [ManageActivitiesController::class, 'attendance'])->whereNumber(['id', 'registration'])->name('admin.activities.attendance');
    Route::post('/activities/{id}/cancel', [ManageActivitiesController::class, 'cancelEvent'])->whereNumber('id')->name('admin.activities.cancel');

    // Projects: detail page and progress updates
    Route::get('/infrastructure/{id}', [ManageProjectsController::class, 'show'])->whereNumber('id')->name('admin.infrastructure.show');
    Route::post('/infrastructure/{id}/updates', [ManageProjectsController::class, 'storeUpdate'])->whereNumber('id')->name('admin.infrastructure.updates');

    // 9. Inter-Barangay coordination desk
    //    (a barangay sees only the requests it sent or received; see CoordinationController)
    Route::get('/inter-barangay', [AdminCoordinationController::class, 'index'])->name('admin.coordination.index');
    Route::get('/inter-barangay/create', [AdminCoordinationController::class, 'create'])->name('admin.coordination.create');
    Route::post('/inter-barangay', [AdminCoordinationController::class, 'store'])->middleware('throttle:20,1')->name('admin.coordination.store');
    Route::get('/inter-barangay/{id}', [AdminCoordinationController::class, 'show'])->whereNumber('id')->name('admin.coordination.show');
    Route::post('/inter-barangay/{id}/messages', [AdminCoordinationController::class, 'message'])->whereNumber('id')->middleware('throttle:30,1')->name('admin.coordination.message');
    Route::post('/inter-barangay/{id}/{action}', [AdminCoordinationController::class, 'transition'])->whereNumber('id')->whereIn('action', array_keys(\App\Models\CoordinationRequest::ACTIONS))->middleware('throttle:30,1')->name('admin.coordination.transition');

    // 10. Barangay Network: directory and public profiles of the other barangays (read-only)
    Route::get('/network', [AdminNetworkController::class, 'index'])->name('admin.network.index');
    Route::get('/network/{barangay}', [AdminNetworkController::class, 'show'])->whereNumber('barangay')->name('admin.network.show');

// My Profile & Edit Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('admin.profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('admin.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('admin.profile.password');
    Route::post('/profile/photo', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('admin.profile.photo');
    Route::delete('/profile/photo', [AvatarController::class, 'destroy'])->name('admin.profile.photo.destroy');
    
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

    // Platform-wide content overview and moderation (archive / hide, always audited)
    Route::get('/content', [ContentOverviewController::class, 'index'])->name('content.index');
    Route::post('/content/feedback/{id}/hide', [ContentOverviewController::class, 'hideFeedback'])->whereNumber('id')->name('content.feedback.hide');
    Route::post('/content/{type}/{id}/archive', [ContentOverviewController::class, 'archive'])->whereNumber('id')->name('content.archive');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    Route::post('/profile/photo', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('profile.photo');
    Route::delete('/profile/photo', [AvatarController::class, 'destroy'])->name('profile.photo.destroy');
});
