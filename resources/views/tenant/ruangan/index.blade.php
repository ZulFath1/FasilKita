@extends('layouts.tenant')

@section('title', 'Kelola Ruangan')
@section('page_title', 'Kelola Data Ruangan')

@section('content')
@php
    $org = $currentOrganisasi;
    $q = $currentKuota['ruangan'];
    $pct = $q['maks'] ? min(100, (int) round(($q['terpakai'] / $q['maks']) * 100)) : 0;
@endphp

<div class="fk-quota-bar mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="small">
            <strong>Paket {{ $currentKuota['paket']->nama }}:</strong>
            <span class="fk-mono">{{ $q['terpakai'] }}</span>
            dari
            <span class="fk-mono">{{ $q['maks'] ?? 'tanpa batas' }}</span>
            ruangan terpakai
        </div>
        @if($q['maks'])
            <div class="fk-quota-track">
                <div class="fk-quota-fill {{ $q['penuh'] ? 'is-full' : '' }}" style="width: {{ $pct }}%;"></div>
            </div>
        @endif
    </div>
    @if($q['penuh'])
        <a href="{{ route('tenant.langganan.index', $org) }}" class="btn btn-outline-danger btn-sm">Batas Tercapai · Tingkatkan Paket</a>
    @endif
</div>

<div class="fk-panel">
    <div class="fk-panel-header flex-wrap">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari kode, nama, lokasi..." value="{{ $cari }}">
            <select name="status" class="form-select form-select-sm" style="width: 145px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="tersedia" @selected($statusFilter === 'tersedia')>Tersedia</option>
                <option value="perbaikan" @selected($statusFilter === 'perbaikan')>Perbaikan</option>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
        </form>

        @if($q['penuh'])
            <button type="button" class="btn btn-primary btn-sm" disabled title="Batas ruangan paket tercapai">
                <i class="bi bi-plus-lg me-1"></i>Tambah Ruangan
            </button>
        @else
            <a href="{{ route('tenant.ruangan.create', $org) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Tambah Ruangan
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Ruangan</th>
                    <th>Lokasi</th>
                    <th>Kapasitas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ruanganList as $r)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $r->kode_ruangan }}</td>
                        <td>
                            <a href="{{ route('tenant.ruangan.show', [$org, $r]) }}" class="text-decoration-none fw-medium text-white">{{ $r->nama_ruangan }}</a>
                        </td>
                        <td class="text-muted">{{ $r->lokasi }}</td>
                        <td class="fk-mono">{{ $r->kapasitas }}</td>
                        <td><span class="fk-badge fk-badge-{{ $r->status->value }}">{{ $r->status->label() }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('tenant.ruangan.show', [$org, $r]) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                            <a href="{{ route('tenant.ruangan.edit', [$org, $r]) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                            <form method="POST" action="{{ route('tenant.ruangan.destroy', [$org, $r]) }}" class="d-inline" onsubmit="return confirm('Hapus ruangan {{ $r->nama_ruangan }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty">Belum ada data ruangan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($ruanganList->hasPages())
        <div class="px-3 py-2 border-top">{{ $ruanganList->links() }}</div>
    @endif
</div>
@endsection
