<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check() || Auth::user()->role !== $role) {
            DB::table('audit_logs')->insert([
                'user_id' => Auth::id(),
                'action' => 'UNAUTHORIZED_ACCESS_ATTEMPT (' . $request->path() . ')',
                'target_table' => 'users',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            abort(403, 'Akses Ditolak (RBAC): Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}