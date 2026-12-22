@extends('layouts.super-admin')

@section('title', 'Daftar Organisasi')
@section('page_title', 'Daftar Organisasi & Konfirmasi Tagihan')

@section('content')
<div class="fk-stat-strip mb-4">
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Total Organisasi</div>
        <div class="fk-stat-value">{{ $stats['total_organisasi'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Organisasi Aktif</div>
        <div class="fk-stat-value">{{ $stats['organisasi_aktif'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Ditangguhkan</div>
        <div class="fk-stat-value">{{ $stats['ditangguhkan'] }}</div>
    </div>
    <div class="fk-stat-cell">
        <div class="fk-stat-label">Tagihan Menunggu</div>
        <div class="fk-stat-value">{{ $stats['tagihan_menunggu'] }}</div>
    </div>
</div>

{{-- Filter & Daftar Organisasi --}}
<div class="fk-panel mb-4">
    <div class="fk-panel-header flex-wrap">
        <h2 class="fk-panel-title">Daftar Organisasi Pelanggan</h2>
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Cari organisasi / slug..." value="{{ $filters['cari'] }}">
            <select name="paket" class="form-select form-select-sm" style="width: 130px;">
                <option value="">Semua Paket</option>
                @foreach($paketList as $p)
                    <option value="{{ $p->nama }}" @selected($filters['paketFilter'] === $p->nama)>{{ $p->nama }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: 140px;">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                <option value="ditangguhkan" @selected($filters['status'] === 'ditangguhkan')>Ditangguhkan</option>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Saring</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Organisasi</th>
                    <th>Jenis</th>
                    <th>Paket Aktif</th>
                    <th>Berakhir</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($organisasiList as $org)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $org->nama }}</div>
                            <a href="{{ route('tenant.login', $org) }}" target="_blank" class="fk-mono small text-muted text-decoration-none">/{{ $org->slug }}</a>
                        </td>
                        <td class="text-muted">{{ $org->jenis }}</td>
                        <td><span class="fw-semibold">{{ $org->paket_aktif_resolved->nama }}</span></td>
                        <td class="fk-mono text-muted">
                            {{ $org->langgananAktif?->berakhir_pada ? $org->langgananAktif->berakhir_pada->format('d/m/Y') : '—' }}
                        </td>
                        <td>
                            <span class="fk-badge fk-badge-{{ $org->status->value }}">{{ $org->status->label() }}</span>
                        </td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('super-admin.organisasi.toggle-status', $org->id) }}" class="d-inline" onsubmit="return confirm('Ubah status organisasi {{ $org->nama }}?')">
                                @csrf
                                @method('PATCH')
                                @if($org->isAktif())
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tangguhkan</button>
                                @else
                                    <button type="submit" class="btn btn-primary btn-sm">Aktifkan</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty">Tidak ada organisasi yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tagihan Menunggu Konfirmasi (Simulasi) --}}
<div class="fk-panel">
    <div class="fk-panel-header">
        <h2 class="fk-panel-title">Tagihan Menunggu Konfirmasi (Simulasi)</h2>
        <a href="{{ route('super-admin.tagihan.index') }}" class="btn btn-outline-secondary btn-sm">Lihat Semua Tagihan</a>
    </div>
    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Nomor Tagihan</th>
                    <th>Organisasi</th>
                    <th>Paket</th>
                    <th>Jumlah</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihanMenunggu as $tagihan)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $tagihan->nomor_tagihan }}</td>
                        <td>{{ $tagihan->organisasi->nama }}</td>
                        <td>{{ $tagihan->paket->nama }}</td>
                        <td class="fk-mono">{{ $tagihan->formatJumlah() }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('super-admin.tagihan.konfirmasi', $tagihan) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Konfirmasi Pembayaran</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="fk-empty py-4">Tidak ada tagihan yang menunggu konfirmasi saat ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
