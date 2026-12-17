<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Membatasi route hanya untuk role tertentu.
// Pemakaian di route: ->middleware('role:admin')
// atau beberapa role:  ->middleware('role:admin,staf')
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('api');

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak punya akses untuk tindakan ini',
            ], 403);
        }

        return $next($request);
    }
}
