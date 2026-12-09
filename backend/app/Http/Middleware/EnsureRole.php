<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user || $user->role?->value !== $role) {
            abort(403);
        }

        if ($user->status !== 'aktivan') {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect($user->status === 'blokiran' ? '/nalog-blokiran' : '/nalog-na-odobrenju');
        }

        return $next($request);
    }
}
