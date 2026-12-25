<?php

use App\Http\Middleware\EnsureAccountantAccess;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureCanManageUsers;
use App\Http\Middleware\EnsureCanWriteFinance;
use App\Http\Middleware\EnsureCanWriteFleet;
use App\Http\Middleware\EnsureDriver;
use App\Http\Middleware\EnsureOwnerOperations;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureStaff;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'admin' => EnsureAdministrator::class,
            'driver' => EnsureDriver::class,
            'staff' => EnsureStaff::class,
            'users.manage' => EnsureCanManageUsers::class,
            'fleet' => EnsureCanWriteFleet::class,
            'finance.write' => EnsureCanWriteFinance::class,
            'password.changed' => EnsurePasswordChanged::class,
            'operations' => EnsureOwnerOperations::class,
            'accountant' => EnsureAccountantAccess::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();

            return $user instanceof User ? route($user->homeRoute()) : route('home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
