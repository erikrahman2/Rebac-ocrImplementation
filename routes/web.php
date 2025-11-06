<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Guest Routes (Token-based, no auth)
Route::prefix('pengajuan')->name('guest.')->group(function () {
    Route::get('/', [App\Http\Controllers\Guest\SubmissionController::class, 'index'])->name('submission.index');
    Route::get('/create', [App\Http\Controllers\Guest\SubmissionController::class, 'create'])->name('submission.create');
    Route::post('/', [App\Http\Controllers\Guest\SubmissionController::class, 'store'])->name('submission.store');
});

Route::prefix('tracking')->name('tracking.')->group(function () {
    Route::get('/', [App\Http\Controllers\Guest\TrackingController::class, 'index'])->name('index');
    Route::get('/{token}', [App\Http\Controllers\Guest\TrackingController::class, 'show'])->name('show');
    Route::get('/{token}/download', [App\Http\Controllers\Guest\TrackingController::class, 'download'])->name('download');
});

// Authenticated Routes
Route::middleware(['auth'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    
    // PA Routes
    Route::prefix('pa')->name('pa.')->middleware(['role:pa_assistant,pa_management'])->group(function () {
        // PA Assistant - Help create submissions
        Route::prefix('assistant')->name('assistant.')->middleware(['role:pa_assistant'])->group(function () {
            Route::get('/', [App\Http\Controllers\PA\AssistantController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\PA\AssistantController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\PA\AssistantController::class, 'store'])->name('store');
        });
        
        // PA Management - Review and approve
        Route::prefix('management')->name('management.')->middleware(['role:pa_management'])->group(function () {
            Route::get('/', [App\Http\Controllers\PA\ManagementController::class, 'index'])->name('index');
            Route::get('/{pengajuan}', [App\Http\Controllers\PA\ManagementController::class, 'show'])->name('show');
            Route::post('/{pengajuan}/review', [App\Http\Controllers\PA\ManagementController::class, 'review'])->name('review');
            Route::post('/{pengajuan}/approve', [App\Http\Controllers\PA\ManagementController::class, 'approve'])->name('approve');
            Route::post('/{pengajuan}/reject', [App\Http\Controllers\PA\ManagementController::class, 'reject'])->name('reject');
            Route::post('/{pengajuan}/request-revision', [App\Http\Controllers\PA\ManagementController::class, 'requestRevision'])->name('request-revision');
        });
    });
    
    // Disdukcapil Routes
    Route::prefix('disdukcapil')->name('disdukcapil.')->middleware(['role:disdukcapil_staff,disdukcapil_management'])->group(function () {
        Route::get('/', [App\Http\Controllers\Disdukcapil\ValidationController::class, 'index'])->name('index');
        Route::get('/{pengajuan}', [App\Http\Controllers\Disdukcapil\ValidationController::class, 'show'])->name('show');
        Route::post('/{pengajuan}/validate', [App\Http\Controllers\Disdukcapil\ValidationController::class, 'validate'])->name('validate');
        
        Route::prefix('akta')->name('akta.')->middleware(['role:disdukcapil_management'])->group(function () {
            Route::post('/{pengajuan}/generate', [App\Http\Controllers\Disdukcapil\AktaController::class, 'generate'])->name('generate');
            Route::post('/{pengajuan}/publish', [App\Http\Controllers\Disdukcapil\AktaController::class, 'publish'])->name('publish');
            Route::get('/{akta}/preview', [App\Http\Controllers\Disdukcapil\AktaController::class, 'preview'])->name('preview');
        });
    });
    
    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware(['role:admin,super_admin'])->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        
        // User Management
        Route::resource('users', App\Http\Controllers\Admin\UserController::class);
        
        // CMS
        Route::prefix('cms')->name('cms.')->group(function () {
            Route::resource('pages', App\Http\Controllers\Admin\PageController::class);
            Route::resource('announcements', App\Http\Controllers\Admin\AnnouncementController::class);
        });
        
        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ReportController::class, 'index'])->name('index');
            Route::get('/statistics', [App\Http\Controllers\Admin\ReportController::class, 'statistics'])->name('statistics');
            Route::get('/export', [App\Http\Controllers\Admin\ReportController::class, 'export'])->name('export');
        });
    });
});

require __DIR__.'/auth.php';
