<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Finance\ReportExportController;
use App\Livewire\Auth\Login;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/', 'home')->name('home');
    Route::view('/chauffeurs', 'drivers.index')->name('drivers');
    Route::view('/chauffeurs/nouveau', 'drivers.form')->name('drivers.create');
    Route::get('/chauffeurs/{driver}', fn (Driver $driver) => view('drivers.show', ['driver' => $driver]))->name('drivers.show');
    Route::get('/chauffeurs/{driver}/modifier', fn (Driver $driver) => view('drivers.form', ['driver' => $driver]))->name('drivers.edit');
    Route::view('/vehicules', 'vehicles.index')->name('vehicles');
    Route::view('/vehicules/nouveau', 'vehicles.form')->name('vehicles.create');
    Route::get('/vehicules/{vehicle}', fn (Vehicle $vehicle) => view('vehicles.show', ['vehicle' => $vehicle]))->name('vehicles.show');
    Route::get('/vehicules/{vehicle}/modifier', fn (Vehicle $vehicle) => view('vehicles.form', ['vehicle' => $vehicle]))->name('vehicles.edit');
    Route::view('/affectations', 'assignments.index')->name('assignments');
    Route::view('/affectations/nouvelle', 'assignments.form')->name('assignments.create');
    Route::get('/affectations/{assignment}/modifier', fn (Assignment $assignment) => view('assignments.form', ['assignment' => $assignment]))->name('assignments.edit');
    Route::view('/finances', 'finance.overview')->name('finance');
    Route::view('/finances/recettes', 'finance.receipts')->name('finance.receipts');
    Route::view('/finances/recettes/saisie', 'finance.daily-receipts')->name('finance.receipts.daily');
    Route::view('/finances/recettes/nouvelle', 'finance.receipt-form')->name('finance.receipts.create');
    Route::get('/finances/recettes/{receipt}', fn (Receipt $receipt) => view('finance.receipt-show', ['receipt' => $receipt]))->name('finance.receipts.show');
    Route::get('/finances/recettes/{receipt}/modifier', fn (Receipt $receipt) => view('finance.receipt-form', ['receipt' => $receipt]))->name('finance.receipts.edit');
    Route::view('/finances/versements', 'finance.remittances')->name('finance.remittances');
    Route::view('/finances/versements/nouveau', 'finance.remittance-form')->name('finance.remittances.create');
    Route::get('/finances/versements/{remittance}/modifier', fn (Remittance $remittance) => view('finance.remittance-form', ['remittance' => $remittance]))->name('finance.remittances.edit');
    Route::view('/finances/depenses', 'finance.expenses')->name('finance.expenses');
    Route::view('/finances/depenses/nouvelle', 'finance.expense-form')->name('finance.expenses.create');
    Route::get('/finances/depenses/{expense}/modifier', fn (Expense $expense) => view('finance.expense-form', ['expense' => $expense]))->name('finance.expenses.edit');
    Route::view('/finances/rapports', 'finance.report')->name('finance.report');
    Route::get('/finances/rapports/export', ReportExportController::class)->name('finance.report.export');
    Route::view('/courses', 'modules.placeholder', ['title' => 'Courses'])->name('trips');
    Route::view('/rapports', 'modules.placeholder', ['title' => 'Rapports'])->name('reports');
    Route::middleware('admin')->group(function () {
        Route::view('/utilisateurs', 'users.index')->name('utilisateur');
        Route::view('/utilisateurs/nouveau', 'users.form')->name('utilisateur.create');
        Route::get('/utilisateurs/{user}/modifier', fn (User $user) => view('users.form', ['user' => $user]))->name('utilisateur.edit');
    });
    Route::view('/parametres', 'modules.placeholder', ['title' => 'Paramètres'])->name('settings');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
