<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function index(): View
    {
        $paketList = Paket::withCount('langganan')->orderBy('harga_bulanan')->get();

        return view('super-admin.paket.index', [
            'paketList' => $paketList,
        ]);
    }

    public function update(Request $request, Paket $paket): RedirectResponse
    {
        $validated = $request->validate([
            'harga_bulanan' => ['required', 'integer', 'min:0'],
            'maks_ruangan' => ['nullable', 'integer', 'min:1'],
            'maks_alat' => ['nullable', 'integer', 'min:1'],
            'maks_pengguna' => ['nullable', 'integer', 'min:1'],
            'ekspor_csv' => ['nullable', 'boolean'],
            'ekspor_pdf' => ['nullable', 'boolean'],
        ]);

        $paket->update([
            'harga_bulanan' => $validated['harga_bulanan'],
            'maks_ruangan' => $validated['maks_ruangan'] ?: null,
            'maks_alat' => $validated['maks_alat'] ?: null,
            'maks_pengguna' => $validated['maks_pengguna'] ?: null,
            'fitur' => [
                'ekspor_csv' => $request->boolean('ekspor_csv'),
                'ekspor_pdf' => $request->boolean('ekspor_pdf'),
            ],
        ]);

        return back()->with('success', "Ketentuan paket {$paket->nama} berhasil diperbarui.");
    }
}
