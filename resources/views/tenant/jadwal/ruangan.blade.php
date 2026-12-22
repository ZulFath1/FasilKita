@extends('layouts.tenant')

@section('title', 'Jadwal Ruangan')
@section('page_title', 'Jadwal Pemakaian Ruangan')

@section('content')
@php
    $org = $currentOrganisasi;
    $fallbackRoomImg = match ($org->slug) {
        'kantor-contoh' => 'images/placeholders/room-meeting.jpg',
        'studio-nada' => 'images/placeholders/room-studio.jpg',
        default => 'images/placeholders/room-seminar.jpg',
    };
@endphp

<div class="fk-panel mb-3">
    <div class="fk-panel-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" class="form-control form-control-sm fk-mono" value="{{ $tanggal->format('Y-m-d') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Lokasi</label>
                <select name="lokasi" class="form-select form-select-sm">
                    <option value="">Semua Lokasi</option>
                    @foreach($lokasiOptions as $lok)
                        <option value="{{ $lok }}" @selected($lokasiFilter === $lok)>{{ $lok }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm">Tampilkan Jadwal</button>
            </div>
            <div class="col-md-3 text-md-end">
                <a href="{{ route('tenant.peminjaman.create', [$org, 'tanggal' => $tanggal->format('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Ajukan Peminjaman
                </a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @forelse($ruanganList as $r)
        @php
            $slots = $jadwalPerRuangan->get($r->id, collect());
            $imgSrc = $r->foto ? asset('storage/' . $r->foto) : asset($fallbackRoomImg);
        @endphp
        <div class="col-lg-6">
            <div class="fk-panel fk-panel-hover h-100 d-flex flex-column">
                <div class="at-media-wrap" style="max-height: 175px;">
                    <img src="{{ $imgSrc }}" alt="{{ $r->nama_ruangan }}" class="at-media-thumb" style="height: 175px;">
                </div>
                <div class="fk-panel-header">
                    <div>
                        <span class="fk-mono text-muted small me-2">{{ $r->kode_ruangan }}</span>
                        <span class="fw-semibold">{{ $r->nama_ruangan }}</span>
                        <div class="text-muted small">{{ $r->lokasi }} · Kapasitas {{ $r->kapasitas }} orang</div>
                    </div>
                    <span class="fk-badge fk-badge-{{ $r->status->value }}">{{ $r->status->label() }}</span>
                </div>
                <div class="fk-panel-body flex-grow-1">
                    @if($slots->isEmpty())
                        <div class="text-muted small">
                            <i class="bi bi-check-circle text-success me-1"></i>Belum ada jadwal terpakai pada {{ $tanggal->format('d/m/Y') }}.
                        </div>
                    @else
                        <div class="d-flex flex-column gap-2">
                            @foreach($slots as $s)
                                <div class="d-flex justify-content-between align-items-center p-2 rounded border fk-subbar small">
                                    <div>
                                        <span class="fk-mono fw-semibold">{{ $s->waktu_mulai->format('H:i') }} – {{ $s->waktu_selesai->format('H:i') }}</span>
                                        <span class="text-muted ms-2">{{ Str::limit($s->keperluan, 42) }}</span>
                                    </div>
                                    <span class="{{ $s->status->badgeClass() }}">{{ $s->status->label() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($r->status->value === 'tersedia')
                    <div class="px-3 py-2 border-top text-end fk-subbar fk-panel-footer">
                        <a href="{{ route('tenant.peminjaman.create', [$org, 'ruangan_id' => $r->id, 'tanggal' => $tanggal->format('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm">
                            Ajukan Ruangan Ini <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="fk-panel fk-empty">Belum ada ruangan yang terdaftar di organisasi ini.</div>
        </div>
    @endforelse
</div>
@endsection
