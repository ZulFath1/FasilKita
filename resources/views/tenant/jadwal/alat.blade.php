@extends('layouts.tenant')

@section('title', 'Katalog Alat')
@section('page_title', 'Katalog & Ketersediaan Alat')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel mb-3">
    <div class="fk-panel-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Cari Alat</label>
                <input type="text" name="q" class="form-control form-control-sm" value="{{ $cari }}" placeholder="Nama atau kode alat...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($kategoriOptions as $kat)
                        <option value="{{ $kat }}" @selected($kategoriFilter === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Cek Stok Mulai</label>
                <input type="datetime-local" name="mulai" class="form-control form-control-sm fk-mono" value="{{ $mulai->format('Y-m-d\TH:i') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai</label>
                <input type="datetime-local" name="selesai" class="form-control form-control-sm fk-mono" value="{{ $selesai->format('Y-m-d\TH:i') }}">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Cek</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @forelse($alatList as $alat)
        @php
            $stok = $alat->stok_info;
            $imgSrc = $alat->foto ? asset('storage/' . $alat->foto) : asset('images/placeholders/equip-av.jpg');
        @endphp
        <div class="col-md-6 col-lg-4">
            <div class="fk-panel fk-panel-hover h-100 d-flex flex-column">
                <div class="at-media-wrap">
                    <img src="{{ $imgSrc }}" alt="{{ $alat->nama_alat }}" class="at-media-thumb">
                </div>
                <div class="fk-panel-body flex-grow-1 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <span class="fk-mono small text-muted">{{ $alat->kode_alat }}</span>
                        <span class="fk-badge fk-badge-{{ $alat->kondisi->value }}">{{ $alat->kondisi->label() }}</span>
                    </div>
                    <h2 class="h6 fw-semibold mb-1">{{ $alat->nama_alat }}</h2>
                    <div class="text-muted small mb-3">{{ $alat->kategori }} · {{ $alat->lokasi_simpan }}</div>

                    <div class="mt-auto">
                        <div class="p-2 rounded border small d-flex justify-content-between align-items-center fk-subbar">
                            <span class="text-muted">Sisa stok</span>
                            <span class="fk-mono fw-semibold {{ $stok['sisa'] > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $stok['sisa'] }} / {{ $stok['total'] }} unit
                            </span>
                        </div>
                        @if($stok['terlambat'] > 0)
                            <div class="text-danger small mt-1" style="font-size: 0.75rem;">
                                <i class="bi bi-clock-history me-1"></i>{{ $stok['terlambat'] }} unit belum dikembalikan (terlambat).
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="fk-panel fk-empty">Belum ada alat yang terdaftar.</div>
        </div>
    @endforelse
</div>
@endsection
