<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $allowedRoles = array_values(array_filter(
            array_map('trim', $roles),
            fn (string $role) => $role !== ''
        ));

        if ($allowedRoles === [] || ! $request->user()?->hasRole(...$allowedRoles)) {
            abort(403, 'Anda tidak memiliki akses.');
        }

        return $next($request);
    }
}
