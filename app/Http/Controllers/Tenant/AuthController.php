<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\User;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function showLogin(Organisasi $organisasi): View|RedirectResponse
    {
        if (Auth::check() && (int) Auth::user()->organisasi_id === (int) $organisasi->id) {
            return redirect()->route('tenant.dasbor', $organisasi);
        }

        return view('tenant.auth.login', [
            'organisasi' => $organisasi,
        ]);
    }

    public function login(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => "Masukkan email atau {$organisasi->label_identitas}.",
        ]);

        $key = 'tenant-login:' . $organisasi->id . '|' . Str::lower($validated['identifier']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()
                ->withErrors(['identifier' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik."])
                ->onlyInput('identifier');
        }

        $identifier = trim($validated['identifier']);
        $user = User::where('organisasi_id', $organisasi->id)
            ->where(function ($q) use ($identifier) {
                $q->where('email', $identifier)
                    ->orWhere('nomor_identitas', $identifier);
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            return back()
                ->withErrors(['identifier' => 'Email/nomor identitas atau kata sandi tidak cocok.'])
                ->onlyInput('identifier');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['identifier' => 'Akun Anda sedang dinonaktifkan oleh admin organisasi.'])
                ->onlyInput('identifier');
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('tenant.dasbor', $organisasi));
    }

    public function showRegister(Organisasi $organisasi): View|RedirectResponse
    {
        if (Auth::check() && (int) Auth::user()->organisasi_id === (int) $organisasi->id) {
            return redirect()->route('tenant.dasbor', $organisasi);
        }

        return view('tenant.auth.register', [
            'organisasi' => $organisasi,
        ]);
    }

    public function register(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $this->langgananService->cekBatas($organisasi, 'pengguna');

        $validated = $request->validate([
            'kode_gabung' => ['required', 'string'],
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'nomor_identitas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'nomor_identitas')->where('organisasi_id', $organisasi->id),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->where('organisasi_id', $organisasi->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nomor_identitas.unique' => "{$organisasi->label_identitas} sudah terdaftar di organisasi ini.",
            'email.unique' => 'Email sudah terdaftar di organisasi ini.',
        ]);

        if (Str::upper(trim($validated['kode_gabung'])) !== Str::upper($organisasi->kode_gabung)) {
            return back()
                ->withErrors(['kode_gabung' => 'Kode gabung organisasi tidak sesuai. Minta kode yang benar kepada admin organisasi.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user = User::create([
            'organisasi_id' => $organisasi->id,
            'nama' => $validated['nama'],
            'nomor_identitas' => $validated['nomor_identitas'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tenant.dasbor', $organisasi)
            ->with('success', "Selamat bergabung di {$organisasi->nama}.");
    }

    public function logout(Request $request, Organisasi $organisasi): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login', $organisasi);
    }
}
