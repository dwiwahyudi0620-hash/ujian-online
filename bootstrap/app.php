<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hak akses bank soal (v5 §3.5 & §6.2): super_admin, admin, guru.
        // Pemakaian: ->middleware('bank-soal:super_admin,admin,guru')
        // Hak akses umum berdasarkan peran (v5 §3.5).
        // Pemakaian: ->middleware('role:super_admin,admin')
        $middleware->alias([
            'bank-soal' => \App\Http\Middleware\EnsureQuestionBankAccess::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // Pencatat metrik request (v5 §6.7.3): laju request, error 5xx,
        // durasi respons (p95) — ringan, tidak pernah menggagalkan request.
        $middleware->append(\App\Http\Middleware\RecordRequestMetrics::class);

        // Dipasang di subpath https://pakwi.my.id/ujian-online lewat reverse
        // proxy nginx: percayai header X-Forwarded-* agar skema & host benar.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
