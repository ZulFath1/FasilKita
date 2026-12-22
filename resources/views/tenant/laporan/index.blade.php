@extends('layouts.tenant')

@section('title', 'Laporan Pemakaian')
@section('page_title', 'Laporan Rekap Pemakaian Fasilitas')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel mb-3">
    <div class="fk-panel-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="dari" class="form-control form-control-sm fk-mono" value="{{ $filters['dari'] }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="sampai" class="form-control form-control-sm fk-mono" value="{{ $filters['sampai'] }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua</option>
                    @foreach(['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan', 'selesai' => 'Selesai'] as $val => $lbl)
                        <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex flex-wrap gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>

                @if($paket->bolehEksporCsv())
                    <a href="{{ route('tenant.laporan.csv', array_merge(['organisasi' => $org], $filters)) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-filetype-csv me-1"></i>Ekspor CSV
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tersedia pada paket Dasar & Pro">
                        <i class="bi bi-lock me-1"></i>CSV (Dasar)
                    </button>
                @endif

                @if($paket->bolehEksporPdf())
                    <a href="{{ route('tenant.laporan.pdf', array_merge(['organisasi' => $org], $filters)) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-filetype-pdf me-1 text-danger"></i>Ekspor PDF
                    </a>
                @else
                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tersedia pada paket Pro">
                        <i class="bi bi-lock me-1"></i>PDF (Pro)
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="fk-stat-strip mb-3">
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Total Pengajuan</div>
        <div class="fk-stat-value">{{ $ringkasan['total'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Disetujui</div>
        <div class="fk-stat-value">{{ $ringkasan['disetujui'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Selesai</div>
        <div class="fk-stat-value">{{ $ringkasan['selesai'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Ditolak</div>
        <div class="fk-stat-value">{{ $ringkasan['ditolak'] }}</div>
    </div>
</div>

<div class="fk-panel">
    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Peminjam</th>
                    <th>Objek</th>
                    <th>Waktu</th>
                    <th>Status</th>
                    <th>Kondisi Kembali</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $row)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $row->kode_peminjaman }}</td>
                        <td>
                            <div>{{ $row->peminjam?->nama }}</div>
                            <div class="fk-mono small text-muted">{{ $row->peminjam?->nomor_identitas }}</div>
                        </td>
                        <td>{{ $row->ringkasanObjek() }}</td>
                        <td class="fk-mono small text-muted">{{ $row->waktu_mulai->format('d/m/Y H:i') }} – {{ $row->waktu_selesai->format('H:i') }}</td>
                        <td><span class="{{ $row->status->badgeClass() }}">{{ $row->status->label() }}</span></td>
                        <td class="small">{{ $row->pengembalian?->kondisi_kembali?->label() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty py-4">Tidak ada data peminjaman pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
