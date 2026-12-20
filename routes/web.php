<?php

use App\Http\Controllers\InquiryController;
use App\Http\Controllers\TextTemplateController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [InquiryController::class, 'index'])->name('inquiries.index');
Route::get('/anfragen/neu', [InquiryController::class, 'create'])->name('inquiries.create');
Route::post('/anfragen', [InquiryController::class, 'store'])->name('inquiries.store');

// Adminbereich. shortcut: ohne Login offen für alle – mit Benutzerverwaltung auf Inhaber/Büro beschränken.
Route::get('/admin/textbausteine', [TextTemplateController::class, 'index'])->name('text-templates.index');
Route::post('/admin/textbausteine', [TextTemplateController::class, 'store'])->name('text-templates.store');
Route::put('/admin/textbausteine/{textTemplate}', [TextTemplateController::class, 'update'])->name('text-templates.update');
Route::delete('/admin/textbausteine/{textTemplate}', [TextTemplateController::class, 'destroy'])->name('text-templates.destroy');

// „Ich bin …“: merkt sich in der Sitzung, wer gerade am Gerät sitzt (bewusst kein Login im Prototyp).
Route::post('/ich-bin', function (Request $request) {
    $data = $request->validate(['employee_id' => 'nullable|exists:employees,id']);
    $request->session()->put('employee_id', $data['employee_id'] ?? null);

    return back();
})->name('whoami');
