<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountantAccess
{
    public function handle(Request $request, Closure $next, string $area): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $allowed = match ($area) {
            'fleet' => $user->canViewFleet(),
            'receipts' => $user->canViewReceipts(),
            'remittances' => $user->canViewRemittances(),
            'expenses' => $user->canViewExpenses(),
            'reports' => $user->canViewReports(),
            'finance' => $user->canViewFinance(),
            default => false,
        };

        abort_unless($allowed, 403);

        return $next($request);
    }
}
