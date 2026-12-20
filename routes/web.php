<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\TextTemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1'); // max. 5 Versuche pro Minute
});

// Alles Weitere nur mit Anmeldung.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::get('/anfragen/neu', [InquiryController::class, 'create'])->name('inquiries.create');
    Route::post('/anfragen', [InquiryController::class, 'store'])->name('inquiries.store');
    Route::get('/anfragen/{inquiry}/bearbeiten', [InquiryController::class, 'edit'])->name('inquiries.edit');
    Route::put('/anfragen/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
    Route::patch('/anfragen/{inquiry}/erledigt', [InquiryController::class, 'complete'])->name('inquiries.complete');
    Route::delete('/anfragen/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');

    // Adminbereich: nur für den Inhaber (Regel in AppServiceProvider).
    Route::middleware('can:manage-text-templates')->group(function () {
        Route::get('/admin/textbausteine', [TextTemplateController::class, 'index'])->name('text-templates.index');
        Route::post('/admin/textbausteine', [TextTemplateController::class, 'store'])->name('text-templates.store');
        Route::put('/admin/textbausteine/{textTemplate}', [TextTemplateController::class, 'update'])->name('text-templates.update');
        Route::delete('/admin/textbausteine/{textTemplate}', [TextTemplateController::class, 'destroy'])->name('text-templates.destroy');
    });
});
