<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\Paket;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $paketList = Paket::orderBy('harga_bulanan')->get();
        $organisasiContoh = Organisasi::where('status', 'aktif')
            ->whereIn('slug', ['kampus-contoh', 'kantor-contoh', 'studio-nada'])
            ->get();

        return view('public.landing', [
            'paketList' => $paketList,
            'organisasiContoh' => $organisasiContoh,
        ]);
    }
}
