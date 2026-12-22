<?php

namespace App\Console\Commands;

use App\Services\LanggananService;
use Illuminate\Console\Command;

class CekMasaLanggananCommand extends Command
{
    protected $signature = 'fasilkita:cek-langganan';

    protected $description = 'Memeriksa masa aktif langganan organisasi dan menandai paket yang telah berakhir.';

    public function handle(LanggananService $langgananService): int
    {
        $jumlah = $langgananService->cekMasaAktifSemua();
        $this->info("Pemeriksaan selesai. {$jumlah} langganan ditandai berakhir.");

        return self::SUCCESS;
    }
}
