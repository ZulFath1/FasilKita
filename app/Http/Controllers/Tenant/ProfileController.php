<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, Organisasi $organisasi): View
    {
        return view('tenant.profil.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'nomor_identitas' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'nomor_identitas')
                    ->where('organisasi_id', $organisasi->id)
                    ->ignore($user->id),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->where('organisasi_id', $organisasi->id)
                    ->ignore($user->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'nomor_identitas' => $validated['nomor_identitas'] ?? $user->nomor_identitas,
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }
}
