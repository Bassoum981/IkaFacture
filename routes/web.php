<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/mentions-legales', 'legal.notice')->name('legal.notice');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');

// L'éditeur et la génération restent ouverts aux invités.
Route::get('/creer-facture', [FactureController::class, 'create'])->name('facture.create');
Route::post('/factures', [FactureController::class, 'store'])
    ->middleware('throttle:factures')
    ->name('factures.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/connexion', [AccountController::class, 'login'])
        ->middleware('throttle:connexion')
        ->name('login.store');

    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])
        ->middleware('throttle:inscription')
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/tableau-de-bord', [AccountController::class, 'dashboard'])->name('account.dashboard');
    Route::get('/factures/{facture}/pdf', [FactureController::class, 'download'])->name('factures.download');
    Route::patch('/factures/{facture}/statut', [FactureController::class, 'updateStatut'])->name('factures.statut');
    Route::post('/deconnexion', [AccountController::class, 'logout'])->name('logout');
});
