<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Finance\ReportExportController;
use App\Livewire\Auth\Login;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Permission;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/mon-code', fn () => view('access.change'))->name('access.change');

    Route::middleware('password.changed')->group(function () {
        Route::middleware('driver')->group(function () {
            Route::view('/mon-espace', 'driver-space')->name('driver.space');
        });

        Route::middleware('staff')->group(function () {
            Route::view('/', 'home')->name('home');
            Route::view('/parametres', 'settings')->name('settings');
            Route::view('/alertes', 'alerts.index')->name('alerts');

            Route::middleware('users.manage')->group(function () {
                Route::view('/utilisateurs', 'users.index')->name('utilisateur');
                Route::view('/utilisateurs/nouveau', 'users.form')->name('utilisateur.create');
                Route::get('/utilisateurs/{user}/modifier', fn (User $user) => view('users.form', ['user' => $user]))->name('utilisateur.edit');
            });

            Route::middleware('admin')->group(function () {
                Route::view('/roles', 'roles.index')->name('roles');
                Route::view('/roles/nouveau', 'roles.form')->name('roles.create');
                Route::get('/roles/{role}', fn (Role $role) => view('roles.show', ['role' => $role]))->name('roles.show');
                Route::get('/roles/{role}/modifier', fn (Role $role) => view('roles.form', ['role' => $role]))->name('roles.edit');
                Route::view('/permissions', 'permissions.index')->name('permissions');
                Route::view('/permissions/nouvelle', 'permissions.form')->name('permissions.create');
                Route::get('/permissions/{permission}/modifier', fn (Permission $permission) => view('permissions.form', ['permission' => $permission]))->name('permissions.edit');
            });

            Route::middleware('operations')->group(function () {
                Route::middleware('fleet')->group(function () {
                    Route::view('/chauffeurs/nouveau', 'drivers.form')->name('drivers.create');
                    Route::view('/vehicules/nouveau', 'vehicles.form')->name('vehicles.create');
                    Route::view('/affectations/nouvelle', 'assignments.form')->name('assignments.create');
                    Route::get('/chauffeurs/{driver}/modifier', fn (Driver $driver) => view('drivers.form', ['driver' => $driver]))->name('drivers.edit');
                    Route::get('/vehicules/{vehicle}/modifier', fn (Vehicle $vehicle) => view('vehicles.form', ['vehicle' => $vehicle]))->name('vehicles.edit');
                    Route::get('/affectations/{assignment}/modifier', fn (Assignment $assignment) => view('assignments.form', ['assignment' => $assignment]))->name('assignments.edit');
                });

                Route::middleware('accountant:fleet')->group(function () {
                    Route::view('/chauffeurs', 'drivers.index')->name('drivers');
                    Route::view('/vehicules', 'vehicles.index')->name('vehicles');
                    Route::view('/affectations', 'assignments.index')->name('assignments');
                    Route::get('/chauffeurs/{driver}', fn (Driver $driver) => view('drivers.show', ['driver' => $driver]))->name('drivers.show');
                    Route::get('/vehicules/{vehicle}', fn (Vehicle $vehicle) => view('vehicles.show', ['vehicle' => $vehicle]))->name('vehicles.show');
                });

                Route::middleware('accountant:finance')->group(function () {
                    Route::view('/finances', 'finance.overview')->name('finance');
                });

                Route::middleware('finance.write')->group(function () {
                    Route::view('/finances/recettes/saisie', 'finance.daily-receipts')->name('finance.receipts.daily');
                    Route::get('/finances/recettes/nouvelle', fn () => redirect()->route('finance.receipts.daily'));
                    Route::view('/finances/versements/nouveau', 'finance.remittance-form')->name('finance.remittances.create');
                    Route::view('/finances/depenses/nouvelle', 'finance.expense-form')->name('finance.expenses.create');
                });

                Route::middleware('accountant:receipts')->group(function () {
                    Route::view('/finances/recettes', 'finance.receipts')->name('finance.receipts');
                    Route::get('/finances/recettes/{receipt}', fn (Receipt $receipt) => view('finance.receipt-show', ['receipt' => $receipt]))->name('finance.receipts.show');
                });

                Route::middleware('accountant:remittances')->group(function () {
                    Route::view('/finances/versements', 'finance.remittances')->name('finance.remittances');
                });

                Route::middleware('accountant:expenses')->group(function () {
                    Route::view('/finances/depenses', 'finance.expenses')->name('finance.expenses');
                });

                Route::middleware('accountant:reports')->group(function () {
                    Route::view('/finances/rapports', 'finance.report')->name('finance.report');
                    Route::get('/finances/rapports/export', ReportExportController::class)->name('finance.report.export');
                    Route::view('/rapports', 'modules.placeholder', ['title' => 'Rapports'])->name('reports');
                });

                Route::view('/courses', 'modules.placeholder', ['title' => 'Courses'])->name('trips');

                Route::middleware('finance.write')->group(function () {
                    Route::get('/finances/recettes/{receipt}/modifier', fn (Receipt $receipt) => view('finance.receipt-form', ['receipt' => $receipt]))->name('finance.receipts.edit');
                    Route::get('/finances/versements/{remittance}/modifier', fn (Remittance $remittance) => view('finance.remittance-form', ['remittance' => $remittance]))->name('finance.remittances.edit');
                    Route::get('/finances/depenses/{expense}/modifier', fn (Expense $expense) => view('finance.expense-form', ['expense' => $expense]))->name('finance.expenses.edit');
                });
            });
        });
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
