<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/tb', [DashboardController::class, 'updateTb'])
        ->middleware('role:pic,admin')
        ->name('dashboard.tb.update');

    // CSV Templates & Exports
    Route::get('/submissions/export', [SubmissionController::class, 'export'])->name('submissions.export');
    Route::get('/submissions/template/{category}', [SubmissionController::class, 'downloadTemplate'])->name('submissions.template');

    // Submissions Write Routes (only User submitter and Admin)
    Route::middleware('role:user,admin')->group(function () {
        Route::post('/submissions/import-csv', [SubmissionController::class, 'importCsv'])->name('submissions.import-csv');
        Route::get('/submissions/create', [SubmissionController::class, 'create'])->name('submissions.create');
        Route::post('/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::get('/submissions/{submission}/edit', [SubmissionController::class, 'edit'])->name('submissions.edit');
        Route::put('/submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
        Route::delete('/submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
        Route::post('/submissions/{submission}/submit', [SubmissionController::class, 'submit'])->name('submissions.submit');
    });

    // Submissions Read Routes (accessible by all authenticated roles including Unit Head)
    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('/submissions/{submission}/export', [SubmissionController::class, 'exportSingle'])->name('submissions.export-single');
    Route::get('/submissions/{submission}/export-xml', [SubmissionController::class, 'exportCoretaxXml'])->name('submissions.export-xml');

    // Workflow Transitions
    Route::post('/submissions/{submission}/validate', [SubmissionController::class, 'validateSubmission'])
        ->middleware('role:pic,admin')
        ->name('submissions.validate');
    Route::post('/submissions/{submission}/approve', [SubmissionController::class, 'approve'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.approve');
    Route::post('/submissions/{submission}/issue-number', [SubmissionController::class, 'issueNumber'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.issue-number');
    Route::post('/submissions/{submission}/complete', [SubmissionController::class, 'complete'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.complete');
    Route::post('/submissions/{submission}/request-revision', [SubmissionController::class, 'requestRevision'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.request-revision');
    Route::post('/submissions/{submission}/reject', [SubmissionController::class, 'reject'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.reject');
    Route::post('/submissions/{submission}/void', [SubmissionController::class, 'void'])
        ->middleware('role:pic,approver,admin')
        ->name('submissions.void');

    // Attachments
    Route::get('/attachments/{attachment}/preview', [SubmissionController::class, 'previewAttachment'])->name('attachments.preview');
    Route::get('/attachments/{attachment}/download', [SubmissionController::class, 'downloadAttachment'])->name('attachments.download');

    // Admin
    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::post('/master-items', [AdminController::class, 'storeMasterItem'])->name('master.store');
        Route::delete('/master-items/{masterItem}', [AdminController::class, 'destroyMasterItem'])->name('master.destroy');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    });
});
