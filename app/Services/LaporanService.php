<?php

namespace App\Services;

use App\Enums\StatusPeminjaman;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanService
{
    public function queryLaporan(Organisasi $organisasi, ?string $dari, ?string $sampai, ?string $status): Collection
    {
        return Peminjaman::with(['peminjam', 'ruangan', 'detailAlat.alat', 'pengembalian'])
            ->where('organisasi_id', $organisasi->id)
            ->when($dari, fn ($q) => $q->where('waktu_mulai', '>=', Carbon::parse($dari)->startOfDay()))
            ->when($sampai, fn ($q) => $q->where('waktu_mulai', '<=', Carbon::parse($sampai)->endOfDay()))
            ->when($status && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByDesc('waktu_mulai')
            ->get();
    }

    public function ringkasan(Collection $items): array
    {
        return [
            'total' => $items->count(),
            'menunggu' => $items->where('status', StatusPeminjaman::Menunggu)->count(),
            'disetujui' => $items->where('status', StatusPeminjaman::Disetujui)->count(),
            'ditolak' => $items->where('status', StatusPeminjaman::Ditolak)->count(),
            'selesai' => $items->where('status', StatusPeminjaman::Selesai)->count(),
        ];
    }

    public function exportCsv(Organisasi $organisasi, Collection $items, ?string $dari, ?string $sampai): StreamedResponse
    {
        $filename = 'laporan-' . $organisasi->slug . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items, $organisasi): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar rapi dibuka di Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Kode',
                'Peminjam',
                $organisasi->label_identitas,
                'Objek Peminjaman',
                'Waktu Mulai',
                'Waktu Selesai',
                'Keperluan',
                'Status',
                'Kondisi Kembali',
            ]);

            foreach ($items as $row) {
                fputcsv($out, [
                    $row->kode_peminjaman,
                    $row->peminjam?->nama ?? '-',
                    $row->peminjam?->nomor_identitas ?? '-',
                    $row->ringkasanObjek(),
                    $row->waktu_mulai->format('Y-m-d H:i'),
                    $row->waktu_selesai->format('Y-m-d H:i'),
                    $row->keperluan,
                    $row->status->label(),
                    $row->pengembalian?->kondisi_kembali?->label() ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Organisasi $organisasi, Collection $items, ?string $dari, ?string $sampai): Response
    {
        $ringkasan = $this->ringkasan($items);

        $pdf = Pdf::loadView('tenant.laporan.pdf', [
            'organisasi' => $organisasi,
            'items' => $items,
            'ringkasan' => $ringkasan,
            'dari' => $dari,
            'sampai' => $sampai,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-' . $organisasi->slug . '-' . now()->format('Ymd-His') . '.pdf');
    }
}
