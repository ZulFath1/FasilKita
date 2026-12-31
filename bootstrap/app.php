<?php

use App\Http\Middleware\EnsureOrganisasiMember;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\ResolveOrganisasi;
use App\Models\Organisasi;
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
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);

        $middleware->alias([
            'resolve.organisasi' => ResolveOrganisasi::class,
            'org.member' => EnsureOrganisasiMember::class,
            'role' => EnsureUserRole::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            ResolveOrganisasi::class,
        );

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('super-admin') || $request->is('super-admin/*')) {
                return route('super-admin.login');
            }

            $org = $request->route('organisasi');
            if ($org instanceof Organisasi) {
                return route('tenant.login', $org);
            }
            if (is_string($org) && $org !== '') {
                return '/' . $org . '/login';
            }

            return route('daftar.create');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('*/api/*') || $request->expectsJson(),
        );
    })->create();
