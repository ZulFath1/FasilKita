<?php

namespace App\Http\Middleware;

use App\Models\Organisasi;
use App\Services\LanggananService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveOrganisasi
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly LanggananService $langgananService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $param = $request->route('organisasi');
        $organisasi = $param instanceof Organisasi
            ? $param
            : Organisasi::where('slug', (string) $param)->first();

        if (! $organisasi) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        if (! $organisasi->isAktif()) {
            if (Auth::check() && Auth::user()->organisasi_id === $organisasi->id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->view('errors.organisasi-ditangguhkan', [
                'organisasi' => $organisasi,
            ], 403);
        }

        $this->tenantContext->set($organisasi);
        $request->route()->setParameter('organisasi', $organisasi);

        $kuota = $this->langgananService->ringkasanKuota($organisasi);
        View::share('currentOrganisasi', $organisasi);
        View::share('currentKuota', $kuota);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->tenantContext->clear();
    }
}
