<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\BienController;
use App\Http\Controllers\ContratController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LocataireController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// ─── Espace gestionnaire ───────────────────────────────────────────
Route::middleware(['auth', 'verified', 'update.last.login'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Les formulaires de création sont intégrés aux pages de liste.
    Route::resource('biens', BienController::class)->except('create');
    Route::resource('locataires', LocataireController::class)->except('create');
    Route::resource('contrats', ContratController::class)->except('create');
    Route::resource('paiements', PaiementController::class)->only(['index', 'store', 'show']);
    Route::resource('incidents', IncidentController::class)->except(['create', 'edit']);

    Route::get('/contrats/{contrat}/pdf', [ContratController::class, 'generatePDF'])->name('contrats.pdf');
    Route::get('/paiements/{paiement}/quittance', [PaiementController::class, 'generateQuittance'])->name('paiements.quittance');
    Route::patch('/paiements/{paiement}/annuler', [PaiementController::class, 'annuler'])->name('paiements.annuler');

    Route::controller(SettingsController::class)->group(function () {
        Route::get('/settings', 'index')->name('settings.index');
        Route::put('/settings/profile', 'updateProfile')->name('settings.profile.update');
        Route::put('/settings/password', 'updatePassword')->name('settings.password.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ─── Administration ────────────────────────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/utilisateurs', [AdminController::class, 'utilisateurs'])->name('utilisateurs');
    Route::post('/utilisateurs', [AdminController::class, 'storeUtilisateur'])->name('utilisateurs.store');
    Route::get('/utilisateurs/{user}', [AdminController::class, 'showUtilisateur'])->name('utilisateurs.show');
    Route::post('/utilisateurs/{user}/reinitialisation', [AdminController::class, 'envoyerReinitialisation'])->name('utilisateurs.reset');
    Route::patch('/utilisateurs/{user}/toggle', [AdminController::class, 'toggleActif'])->name('utilisateurs.toggle');
    Route::patch('/utilisateurs/{user}/change-role', [AdminController::class, 'changeRole'])->name('utilisateurs.changeRole');
    Route::delete('/utilisateurs/{user}', [AdminController::class, 'destroyUtilisateur'])->name('utilisateurs.destroy');
    Route::get('/stats', [AdminController::class, 'stats'])->name('stats');
});

require __DIR__ . '/auth.php';
