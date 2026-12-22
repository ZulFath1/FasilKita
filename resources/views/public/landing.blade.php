@extends('layouts.public')

@section('title', 'FasilKita — Peminjaman Ruang & Alat Multi-Organisasi')

@section('content')
{{-- 1. ATTIO-STYLE DARK HERO SECTION (PERTAHANKAN) --}}
<section class="hero-section">
    <x-hero-background />

    <div class="em-container hero-inner">
        <div class="mx-auto text-center" style="max-width: 740px;">
            <div class="mb-4 hero-enter">
                <a href="#fitur" class="hero-pill">
                    <span class="at-eyebrow-dot"></span>
                    <span>Multi-Tenant SaaS · Peminjaman Ruang &amp; Alat</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <h1 class="hero-headline mb-3 hero-enter hero-enter-d1">
                Jadwal ruang &amp; alat, tanpa bentrok.
            </h1>
            <p class="hero-subheadline mx-auto mb-4 hero-enter hero-enter-d2">
                Satu sistem peminjaman dengan cek bentrok otomatis, kontrol stok alat, dan isolasi data terpisah untuk setiap organisasi.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-5 hero-enter hero-enter-d3">
                <a href="{{ route('daftar.create') }}" class="btn btn-primary px-4 py-2">
                    Daftarkan Organisasi
                </a>
                <a href="#organisasi-contoh" class="btn btn-outline-secondary px-4 py-2">
                    Coba Demo Langsung
                </a>
            </div>
        </div>

        <div class="hero-enter hero-enter-d3">
            <x-hero-live-preview />
        </div>
    </div>
</section>

{{-- 2. STICKY SCROLL-DRIVEN SHOWCASE (4 SISTEM FASILKITA) --}}
<x-scroll-showcase />

{{-- 3. STAGGERED REVEAL BENTO GRID (ARSITEKTUR & KEAMANAN) --}}
<x-architecture-bento />

{{-- 4. ORGANISASI DEMO --}}
<section id="organisasi-contoh" class="em-section">
    <div class="em-container">
        <div class="mb-5">
            <h2 class="em-section-title mb-2">Coba tiga organisasi demo.</h2>
            <p class="em-lead mb-0">Aturan dokumen, persetujuan, dan batas paket berbeda pada satu aplikasi.</p>
        </div>

        @php
            $orgThumbs = [
                'kampus-contoh' => 'images/placeholders/room-seminar.jpg',
                'kantor-contoh' => 'images/placeholders/room-meeting.jpg',
                'studio-nada' => 'images/placeholders/room-studio.jpg',
            ];
        @endphp

        <div class="row g-4">
            @foreach($organisasiContoh as $org)
                @php $thumb = $orgThumbs[$org->slug] ?? 'images/placeholders/room-studio.jpg'; @endphp
                <div class="col-md-4">
                    <div class="fk-panel fk-panel-hover h-100 d-flex flex-column">
                        <div class="at-media-wrap">
                            <img src="{{ asset($thumb) }}" alt="{{ $org->nama }}" class="at-media-thumb">
                        </div>
                        <div class="fk-panel-body flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="fk-org-logo" style="width: 28px; height: 28px; font-size: 0.72rem;">{{ $org->initials() }}</span>
                                <div>
                                    <div class="fw-semibold text-white" style="font-size: 0.94rem;">{{ $org->nama }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">{{ $org->jenis }}</div>
                                </div>
                            </div>
                            <dl class="row small mb-0 text-muted">
                                <dt class="col-5 fw-normal">Identitas</dt>
                                <dd class="col-7 text-white mb-1">{{ $org->label_identitas }}</dd>
                                <dt class="col-5 fw-normal">Dokumen PDF</dt>
                                <dd class="col-7 text-white mb-1">{{ $org->wajib_dokumen ? 'Wajib' : 'Opsional' }}</dd>
                                <dt class="col-5 fw-normal">Persetujuan</dt>
                                <dd class="col-7 text-white mb-1">{{ $org->isOtomatis() ? 'Otomatis' : 'Manual' }}</dd>
                                <dt class="col-5 fw-normal">Kode Gabung</dt>
                                <dd class="col-7 fk-mono text-white mb-0">{{ $org->kode_gabung }}</dd>
                            </dl>
                        </div>
                        <div class="px-4 py-3 border-top fk-subbar fk-panel-footer d-flex justify-content-between align-items-center">
                            <a href="{{ route('tenant.login', $org) }}" class="btn btn-primary btn-sm">Masuk</a>
                            <a href="{{ route('tenant.register', $org) }}" class="small text-decoration-none text-muted">Daftar Anggota <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 5. PAKET LANGGANAN & CLOSING CTA --}}
<section id="paket" class="em-section" style="background: var(--cal-bg-elevated);">
    <div class="em-container">
        <div class="mb-5">
            <h2 class="em-section-title mb-2">Paket transparan.</h2>
            <p class="em-lead mb-0">Mulai gratis tanpa batas waktu. Tingkatkan kapasitas sesuai kebutuhan.</p>
        </div>

        <div class="row g-4 mb-5">
            @foreach($paketList as $paket)
                <div class="col-md-4">
                    <div class="fk-panel fk-panel-hover h-100 d-flex flex-column" @if($paket->nama === 'Dasar') style="border-color: rgba(255,255,255,0.2);" @endif>
                        <div class="fk-panel-body flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold text-white">{{ $paket->nama }}</span>
                                @if($paket->nama === 'Dasar')
                                    <span class="fk-badge fk-badge-disetujui">Populer</span>
                                @endif
                            </div>
                            <div class="h2 fw-semibold fk-num text-white mb-4" style="letter-spacing: -0.03em;">
                                {{ $paket->formatHarga() }}
                                <span class="small fw-normal text-muted">/ bln</span>
                            </div>
                            <ul class="list-unstyled small d-flex flex-column gap-2 mb-0 text-muted">
                                <li><i class="bi bi-check2 me-2 text-white"></i>{{ $paket->maks_ruangan ? $paket->maks_ruangan . ' ruangan' : 'Ruangan tanpa batas' }}</li>
                                <li><i class="bi bi-check2 me-2 text-white"></i>{{ $paket->maks_alat ? $paket->maks_alat . ' jenis alat' : 'Alat tanpa batas' }}</li>
                                <li><i class="bi bi-check2 me-2 text-white"></i>{{ $paket->maks_pengguna ? $paket->maks_pengguna . ' pengguna aktif' : 'Pengguna tanpa batas' }}</li>
                                <li>
                                    <i class="bi bi-check2 me-2 text-white"></i>
                                    @if($paket->bolehEksporPdf())
                                        Laporan CSV &amp; PDF
                                    @elseif($paket->bolehEksporCsv())
                                        Laporan CSV
                                    @else
                                        Laporan di layar
                                    @endif
                                </li>
                            </ul>
                        </div>
                        <div class="p-4 pt-3 border-top">
                            <a href="{{ route('daftar.create', ['paket' => $paket->nama]) }}" class="btn {{ $paket->nama === 'Dasar' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm w-100">
                                Pilih {{ $paket->nama }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Closing CTA --}}
        <div class="fk-panel p-4 p-md-5 d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div>
                <h3 class="h4 fw-semibold text-white mb-1" style="letter-spacing: -0.02em;">Siap menata peminjaman organisasi?</h3>
                <p class="text-muted small mb-0">Buat ruang kerja organisasi Anda dalam kurang dari satu menit.</p>
            </div>
            <a href="{{ route('daftar.create') }}" class="btn btn-primary px-4 py-2">Buat Ruang Kerja Gratis</a>
        </div>
    </div>
</section>
@endsection
