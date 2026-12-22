@extends('layouts.tenant')

@section('title', 'Kelola Alat')
@section('page_title', 'Kelola Data Alat')

@section('content')
@php
    $org = $currentOrganisasi;
    $q = $currentKuota['alat'];
    $pct = $q['maks'] ? min(100, (int) round(($q['terpakai'] / $q['maks']) * 100)) : 0;
@endphp

<div class="fk-quota-bar mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="small">
            <strong>Paket {{ $currentKuota['paket']->nama }}:</strong>
            <span class="fk-mono">{{ $q['terpakai'] }}</span>
            dari
            <span class="fk-mono">{{ $q['maks'] ?? 'tanpa batas' }}</span>
            jenis alat terpakai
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
            <input type="text" name="q" class="form-control form-control-sm" style="width: 210px;" placeholder="Cari kode, nama, lokasi..." value="{{ $cari }}">
            <select name="kategori" class="form-select form-select-sm" style="width: 160px;" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($kategoriOptions as $kat)
                    <option value="{{ $kat }}" @selected($kategoriFilter === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
        </form>

        @if($q['penuh'])
            <button type="button" class="btn btn-primary btn-sm" disabled>
                <i class="bi bi-plus-lg me-1"></i>Tambah Alat
            </button>
        @else
            <a href="{{ route('tenant.alat.create', $org) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Tambah Alat
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Stok Total</th>
                    <th>Kondisi</th>
                    <th>Lokasi Simpan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($alatList as $a)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $a->kode_alat }}</td>
                        <td class="fw-medium">{{ $a->nama_alat }}</td>
                        <td class="text-muted">{{ $a->kategori }}</td>
                        <td class="fk-mono fw-semibold">{{ $a->jumlah_total }}</td>
                        <td><span class="fk-badge fk-badge-{{ $a->kondisi->value }}">{{ $a->kondisi->label() }}</span></td>
                        <td class="text-muted small">{{ $a->lokasi_simpan }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('tenant.alat.edit', [$org, $a]) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                            <form method="POST" action="{{ route('tenant.alat.destroy', [$org, $a]) }}" class="d-inline" onsubmit="return confirm('Hapus alat {{ $a->nama_alat }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="fk-empty">Belum ada data alat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($alatList->hasPages())
        <div class="px-3 py-2 border-top">{{ $alatList->links() }}</div>
    @endif
</div>
@endsection
