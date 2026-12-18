<?php

use App\Http\Controllers\InquiryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [InquiryController::class, 'index'])->name('inquiries.index');

// „Ich bin …“: merkt sich in der Sitzung, wer gerade am Gerät sitzt (bewusst kein Login im Prototyp).
Route::post('/ich-bin', function (Request $request) {
    $data = $request->validate(['employee_id' => 'nullable|exists:employees,id']);
    $request->session()->put('employee_id', $data['employee_id'] ?? null);

    return back();
})->name('whoami');
