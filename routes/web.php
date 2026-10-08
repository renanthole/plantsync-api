<?php

use App\Http\Controllers\Web\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return abort(404);
});

// Páginas públicas exigidas pela App Store e pelo Google Play.
Route::view('/privacidade', 'legal.privacy')->name('legal.privacy');
Route::view('/termos', 'legal.terms')->name('legal.terms');
Route::view('/excluir-conta', 'legal.account-deletion')->name('legal.account-deletion');

Route::get('/reset-password/{token}', [PasswordResetController::class, 'show'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
