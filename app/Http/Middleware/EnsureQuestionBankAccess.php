<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureQuestionBankAccess
{
    /**
     * Batasi akses bank soal ke peran tertentu (v5 §3.5 & §6.2).
     *
     * Pemakaian: ->middleware('bank-soal:super_admin,admin,guru')
     * Tanpa parameter peran, bawaan: super_admin, admin, guru.
     * Kepsek hanya boleh melihat ringkasan (rute tersendiri).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = $roles !== [] ? $roles : ['super_admin', 'admin', 'guru'];

        $user = $request->user();

        if (! $user || ! in_array($user->role, $allowed, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke bank soal.');
        }

        return $next($request);
    }
}
