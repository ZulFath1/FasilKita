<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\ModePersetujuan;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function edit(Organisasi $organisasi): View
    {
        return view('tenant.pengaturan.edit', [
            'organisasi' => $organisasi,
            'jenisOptions' => Organisasi::JENIS_OPTIONS,
            'modeOptions' => ModePersetujuan::cases(),
        ]);
    }

    public function update(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'jenis' => ['required', 'string', 'max:60'],
            'label_identitas' => ['required', 'string', 'min:2', 'max:50'],
            'wajib_dokumen' => ['required', 'boolean'],
            'mode_persetujuan' => ['required', Rule::in(array_column(ModePersetujuan::cases(), 'value'))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($organisasi->logo) {
                Storage::disk('public')->delete($organisasi->logo);
            }
            $validated['logo'] = $request->file('logo')->store('organisasi/' . $organisasi->id . '/logo', 'public');
        }

        $organisasi->update($validated);

        return back()->with('success', 'Pengaturan organisasi berhasil disimpan.');
    }

    public function regenerateKode(Organisasi $organisasi): RedirectResponse
    {
        $kodeBaru = Organisasi::generateKodeGabung($organisasi->nama);
        $organisasi->update(['kode_gabung' => $kodeBaru]);

        return back()->with('success', "Kode gabung baru berhasil dibuat: {$kodeBaru}. Kode lama tidak lagi berlaku.");
    }
}
