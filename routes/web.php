<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminTicketController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BugAssistantController;
use App\Http\Controllers\Infrastructure\AlisRemoteBackupKeyController;
use App\Http\Controllers\Infrastructure\InHouseBackupController;
use App\Http\Controllers\ManagerListController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\PublicSubmissionAdminController;
use App\Http\Controllers\PublicTicketController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketFeedbackController;
use App\Http\Controllers\TicketTrackingController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\PublicNutritionTaskController;
use App\Http\Controllers\NutritionTaskController;
use App\Http\Controllers\NutritionUserController;
use App\Http\Controllers\NutritionThemeController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Middleware\EnsurePasswordIsCurrent;
use App\Http\Middleware\EnsureWorkspaceAccess;
use App\Support\InHouseBackupStatusService;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicDashboardController::class, 'home'])->name('home');

Route::get('/report', [PublicTicketController::class, 'create'])->name('tickets.create');
Route::post('/report', [PublicTicketController::class, 'store'])->name('tickets.store');

Route::get('/track', [TicketTrackingController::class, 'create'])->name('tickets.track');
Route::post('/track', [TicketTrackingController::class, 'search'])->name('tickets.track.search');
Route::get('/track/{ticket}/incident-resolution-report', [TicketTrackingController::class, 'downloadIncidentResolutionReport'])->middleware('signed')->name('tickets.report.download');
Route::get('/attachments/{attachment}', [TicketAttachmentController::class, 'show'])->middleware('signed:relative')->name('tickets.attachments.show');
Route::get('/attachments/{attachment}/preview', [TicketAttachmentController::class, 'preview'])->middleware('signed:relative')->name('tickets.attachments.preview');
Route::get('/track/{ticket}/feedback', [TicketFeedbackController::class, 'create'])->middleware('signed:relative')->name('tickets.feedback.show');
Route::post('/track/{ticket}/feedback', [TicketFeedbackController::class, 'store'])->middleware('signed:relative')->name('tickets.feedback.store');

Route::get('/dashboard/public', [PublicDashboardController::class, 'index'])->name('dashboard.public');
Route::get('/external-tasks', [PublicNutritionTaskController::class, 'create'])->name('nutrition-tasks.create');
Route::post('/external-tasks', [PublicNutritionTaskController::class, 'store'])->middleware('throttle:10,1')->name('nutrition-tasks.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordController::class, 'createForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'storeForgotPassword'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'createResetPassword'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'storeResetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/password/change', [PasswordController::class, 'editCurrentPassword'])->name('password.change.edit');
    Route::put('/password/change', [PasswordController::class, 'updateCurrentPassword'])->name('password.change.update');

    Route::middleware([EnsurePasswordIsCurrent::class, EnsureWorkspaceAccess::class])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/support-performance/export/{format}', [AdminDashboardController::class, 'exportPerformance'])->name('dashboard.support-performance.export');
        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('admin.tickets.index');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('admin.tickets.show');
        Route::get('/tickets/{ticket}/incident-resolution-report', [AdminTicketController::class, 'downloadIncidentResolutionReport'])->name('admin.tickets.incident-resolution-report');
        Route::get('/tickets/{ticket}/audit-trail', [AdminTicketController::class, 'auditTrail'])->name('admin.tickets.audit-trail');
        Route::put('/tickets/{ticket}', [AdminTicketController::class, 'update'])->name('admin.tickets.update');
        Route::post('/tickets/{ticket}/ai-assistant', [BugAssistantController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('admin.tickets.ai-assistant.store');
        Route::get('/anti-spam', [PublicSubmissionAdminController::class, 'dashboard'])->name('admin.anti-spam.dashboard');
        Route::get('/anti-spam/quarantine', [PublicSubmissionAdminController::class, 'quarantine'])->name('admin.anti-spam.quarantine');
        Route::put('/anti-spam/quarantine/{ticket}', [PublicSubmissionAdminController::class, 'updateQuarantine'])->name('admin.anti-spam.quarantine.update');
        Route::get('/anti-spam/events', [PublicSubmissionAdminController::class, 'events'])->name('admin.anti-spam.events');
        Route::post('/anti-spam/blocks', [PublicSubmissionAdminController::class, 'storeBlock'])->name('admin.anti-spam.blocks.store');
        Route::delete('/anti-spam/blocks/{block}', [PublicSubmissionAdminController::class, 'destroyBlock'])->name('admin.anti-spam.blocks.destroy');
        Route::get('/users', [UserManagementController::class, 'index'])->name('admin.users.index');
        Route::get('/roles', [RoleManagementController::class, 'index'])->name('admin.roles.index');
        Route::post('/roles', [RoleManagementController::class, 'store'])->name('admin.roles.store');
        Route::put('/roles/{role}', [RoleManagementController::class, 'update'])->name('admin.roles.update');
        Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])->name('admin.roles.destroy');
        Route::post('/users', [UserManagementController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
        Route::get('/nutrition-users', [NutritionUserController::class, 'index'])->name('admin.nutrition-users.index');
        Route::post('/nutrition-users', [NutritionUserController::class, 'store'])->name('admin.nutrition-users.store');
        Route::put('/nutrition-users/{nutritionTeamUser}', [NutritionUserController::class, 'update'])->name('admin.nutrition-users.update');
        Route::get('/nutrition-dashboard', [NutritionTaskController::class, 'dashboard'])->name('nutrition-tasks.dashboard');
        Route::post('/nutrition-themes', [NutritionThemeController::class, 'store'])->name('nutrition-themes.store');
        Route::put('/nutrition-themes/{nutritionTheme}', [NutritionThemeController::class, 'update'])->name('nutrition-themes.update');
        Route::get('/nutrition-themes/export.xlsx', [NutritionThemeController::class, 'export'])->name('nutrition-themes.export');
        Route::get('/nutrition-tasks', [NutritionTaskController::class, 'index'])->name('nutrition-tasks.index');
        Route::get('/nutrition-tasks/{nutritionTask}', [NutritionTaskController::class, 'show'])->name('nutrition-tasks.show');
        Route::put('/nutrition-tasks/{nutritionTask}', [NutritionTaskController::class, 'update'])->name('nutrition-tasks.update');
        Route::post('/nutrition-tasks/{nutritionTask}/subtasks', [NutritionTaskController::class, 'storeSubtask'])->name('nutrition-subtasks.store');
        Route::put('/nutrition-tasks/{nutritionTask}/subtasks/{nutritionSubtask}', [NutritionTaskController::class, 'updateSubtask'])->name('nutrition-subtasks.update');
        Route::get('/infrastructure/alis-remote-backup-keys', [AlisRemoteBackupKeyController::class, 'index'])->name('infrastructure.alis-remote-backup-keys.index');
        Route::get('/infrastructure/alis-remote-backup-keys/{configuration}/download-script', [AlisRemoteBackupKeyController::class, 'downloadScript'])->name('infrastructure.alis-remote-backup-keys.download-script');
        Route::get('/infrastructure/alis-remote-backup-keys/{configuration}/backups/{filename}', [AlisRemoteBackupKeyController::class, 'downloadBackup'])
            ->where('filename', '[A-Za-z0-9_.-]+\.sql\.gz')
            ->name('infrastructure.alis-remote-backup-keys.download-backup');
        Route::get('/infrastructure/in-house-backups', [InHouseBackupController::class, 'index'])->name('infrastructure.in-house-backups.index');
        Route::get('/infrastructure/in-house-backups/{configuration}/download-script', [InHouseBackupController::class, 'downloadScript'])->name('infrastructure.in-house-backups.download-script');
        Route::get('/infrastructure/in-house-backups/{configuration}/backups/{filename}', [InHouseBackupController::class, 'downloadBackup'])
            ->where('filename', InHouseBackupStatusService::BACKUP_FILENAME_PATTERN)
            ->name('infrastructure.in-house-backups.download-backup');
        Route::get('/lists/{list}', [ManagerListController::class, 'index'])->name('lists.index');
        Route::post('/lists/{list}', [ManagerListController::class, 'store'])->name('lists.store');
        Route::put('/lists/{list}/{id}', [ManagerListController::class, 'update'])->name('lists.update');
        Route::post('/lists/facilities/sync', [ManagerListController::class, 'syncFacilities'])->name('lists.facilities.sync');
    });
});
