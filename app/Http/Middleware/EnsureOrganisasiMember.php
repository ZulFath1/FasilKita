<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganisasiMember
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organisasi = $this->tenantContext->get();

        if (! $user || ! $organisasi) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->isSuperAdmin() || (int) $user->organisasi_id !== (int) $organisasi->id) {
            abort(403, 'Anda bukan anggota organisasi ini.');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('tenant.login', $organisasi)
                ->withErrors(['identifier' => 'Akun Anda telah dinonaktifkan oleh admin organisasi.']);
        }

        return $next($request);
    }
}
