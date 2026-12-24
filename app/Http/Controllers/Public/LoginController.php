<?php

namespace App\Http\Controllers\Public;

use App\Enums\StatusOrganisasi;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin(Auth::user());
        }

        return view('public.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = 'login-global:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik."]);
        }

        $candidates = User::where('email', $email)->get();
        $user = $candidates->first(fn (User $u) => Hash::check($credentials['password'], $u->password));

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh admin organisasi.']);
        }

        if ($user->role !== UserRole::SuperAdmin) {
            $org = Organisasi::find($user->organisasi_id);
            if (! $org || $org->status === StatusOrganisasi::Ditangguhkan) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Layanan organisasi Anda sedang ditangguhkan sementara.']);
            }
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user);
    }

    private function redirectAfterLogin(User $user): RedirectResponse
    {
        if ($user->role === UserRole::SuperAdmin) {
            return redirect()->route('super-admin.organisasi.index');
        }

        $org = Organisasi::find($user->organisasi_id);
        if ($org) {
            return redirect()->route('tenant.dasbor', $org);
        }

        return redirect()->route('landing');
    }
}
