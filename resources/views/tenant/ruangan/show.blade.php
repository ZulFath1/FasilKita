@extends('layouts.tenant')

@section('title', $ruangan->nama_ruangan)
@section('page_title', 'Detail Ruangan')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel" style="max-width: 720px;">
    <div class="fk-panel-header">
        <div>
            <span class="fk-mono text-muted small me-2">{{ $ruangan->kode_ruangan }}</span>
            <span class="fw-semibold">{{ $ruangan->nama_ruangan }}</span>
        </div>
        <span class="fk-badge fk-badge-{{ $ruangan->status->value }}">{{ $ruangan->status->label() }}</span>
    </div>
    <div class="fk-panel-body">
        @php
            $fallbackRoomImg = match ($org->slug) {
                'kantor-contoh' => 'images/placeholders/room-meeting.jpg',
                'studio-nada' => 'images/placeholders/room-studio.jpg',
                default => 'images/placeholders/room-seminar.jpg',
            };
        @endphp
        <div class="at-media-wrap rounded border mb-3" style="max-height: 280px;">
            <img src="{{ $ruangan->foto ? asset('storage/' . $ruangan->foto) : asset($fallbackRoomImg) }}" alt="{{ $ruangan->nama_ruangan }}" class="at-media-thumb" style="max-height: 280px;">
        </div>
        <dl class="row small mb-0">
            <dt class="col-sm-4 text-muted">Lokasi</dt>
            <dd class="col-sm-8">{{ $ruangan->lokasi }}</dd>
            <dt class="col-sm-4 text-muted">Kapasitas</dt>
            <dd class="col-sm-8 fk-mono">{{ $ruangan->kapasitas }} orang</dd>
            <dt class="col-sm-4 text-muted">Fasilitas</dt>
            <dd class="col-sm-8">{{ $ruangan->fasilitas ?: '—' }}</dd>
            <dt class="col-sm-4 text-muted">Total Riwayat Peminjaman</dt>
            <dd class="col-sm-8 fk-mono">{{ $ruangan->peminjaman_count }}</dd>
        </dl>
        <div class="mt-4 pt-3 border-top d-flex justify-content-between">
            <a href="{{ route('tenant.ruangan.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
            <a href="{{ route('tenant.ruangan.edit', [$org, $ruangan]) }}" class="btn btn-primary btn-sm">Ubah Ruangan</a>
        </div>
    </div>
</div>
@endsection
