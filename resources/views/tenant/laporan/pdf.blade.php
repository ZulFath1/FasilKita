<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peminjaman — {{ $organisasi->nama }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #14191F; }
        .header { border-bottom: 2px solid #155E4B; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; margin: 0 0 3px; }
        .meta { color: #5C6672; font-size: 10px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary td { border: 1px solid #DCE3EC; padding: 6px 10px; text-align: center; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #F4F6F9; border: 1px solid #CBD3DE; padding: 6px; text-align: left; font-size: 10px; }
        table.data td { border: 1px solid #DCE3EC; padding: 5px 6px; vertical-align: top; }
        .footer { margin-top: 16px; font-size: 9px; color: #5C6672; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">LAPORAN REKAP PEMINJAMAN FASILITAS — {{ strtoupper($organisasi->nama) }}</div>
        <div class="meta">
            Jenis: {{ $organisasi->jenis }} · Periode: {{ $dari ?: 'Awal' }} s.d. {{ $sampai ?: 'Sekarang' }} · Dicetak: {{ now()->format('d/m/Y H:i') }} WITA
        </div>
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Pengajuan</strong><br>{{ $ringkasan['total'] }}</td>
            <td><strong>Menunggu</strong><br>{{ $ringkasan['menunggu'] }}</td>
            <td><strong>Disetujui</strong><br>{{ $ringkasan['disetujui'] }}</td>
            <td><strong>Selesai</strong><br>{{ $ringkasan['selesai'] }}</td>
            <td><strong>Ditolak</strong><br>{{ $ringkasan['ditolak'] }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Peminjam</th>
                <th>{{ $organisasi->label_identitas }}</th>
                <th>Objek</th>
                <th>Waktu</th>
                <th>Keperluan</th>
                <th>Status</th>
                <th>Kondisi Kembali</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $row)
                <tr>
                    <td>{{ $row->kode_peminjaman }}</td>
                    <td>{{ $row->peminjam?->nama }}</td>
                    <td>{{ $row->peminjam?->nomor_identitas ?? '-' }}</td>
                    <td>{{ $row->ringkasanObjek() }}</td>
                    <td>{{ $row->waktu_mulai->format('d/m/Y H:i') }} – {{ $row->waktu_selesai->format('H:i') }}</td>
                    <td>{{ $row->keperluan }}</td>
                    <td>{{ $row->status->label() }}</td>
                    <td>{{ $row->pengembalian?->kondisi_kembali?->label() ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;">Tidak ada data peminjaman pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dihasilkan oleh FasilKita (Layanan Peminjaman Ruang &amp; Alat Multi-Organisasi)</div>
</body>
</html>
