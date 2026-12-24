@extends('layouts.tenant')

@section('title', 'Dasbor')
@section('page_title', auth()->user()->isPeminjam() ? 'Dasbor Peminjam' : 'Dasbor ' . auth()->user()->role->label())

@section('content')
@php
    $org = $currentOrganisasi;
    $user = auth()->user();
@endphp

@if($user->isPeminjam())
    <div class="fk-stat-strip mb-3">
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Menunggu</div>
            <div class="fk-stat-value">{{ $ringkasan['menunggu'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Disetujui</div>
            <div class="fk-stat-value">{{ $ringkasan['disetujui'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Ditolak</div>
            <div class="fk-stat-value">{{ $ringkasan['ditolak'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Selesai</div>
            <div class="fk-stat-value">{{ $ringkasan['selesai'] }}</div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('tenant.peminjaman.create', $org) }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Ajukan Peminjaman
        </a>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.jadwal.ruangan', $org) }}" class="btn btn-outline-secondary btn-sm">Lihat Jadwal Ruangan</a>
            <a href="{{ route('tenant.jadwal.alat', $org) }}" class="btn btn-outline-secondary btn-sm">Cek Katalog Alat</a>
        </div>
    </div>

    <div class="fk-panel">
        <div class="fk-panel-header">
            <h2 class="fk-panel-title">Pengajuan Terbaru</h2>
            <a href="{{ route('tenant.peminjaman.index', $org) }}" class="small text-decoration-none fw-medium text-white">Lihat semua</a>
        </div>
        <div class="table-responsive">
            <table class="table fk-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Objek</th>
                        <th>Mulai – Selesai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengajuanTerbaru as $p)
                        <tr>
                            <td class="fk-mono fw-semibold">{{ $p->kode_peminjaman }}</td>
                            <td>
                                <div class="fw-medium">{{ $p->ringkasanObjek() }}</div>
                                <div class="text-muted small text-truncate" style="max-width: 280px;">{{ $p->keperluan }}</div>
                            </td>
                            <td class="fk-mono small text-muted">
                                {{ $p->waktu_mulai->format('d/m/Y H:i') }} – {{ $p->waktu_selesai->format('H:i') }}
                            </td>
                            <td>
                                <span class="{{ $p->status->badgeClass() }}">{{ $p->status->label() }}</span>
                                @if($p->sudahDilaporkanKembali())
                                    <div class="mt-1"><span class="fk-badge fk-badge-selesai">Menunggu Cek Petugas</span></div>
                                @elseif($p->isTerlambat())
                                    <div class="mt-1"><span class="fk-badge fk-badge-ditolak">Terlambat</span></div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('tenant.peminjaman.show', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                                @if($p->bisaDiubahPeminjam())
                                    <a href="{{ route('tenant.peminjaman.edit', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                                @endif
                                @if($p->bisaDibatalkanPeminjam())
                                    <form method="POST" action="{{ route('tenant.peminjaman.cancel', [$org, $p]) }}" class="d-inline" onsubmit="return confirm('Batalkan pengajuan {{ $p->kode_peminjaman }}?')">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="fk-empty">
                                <i class="bi bi-calendar-plus"></i>
                                <div class="mb-2">Belum ada pengajuan peminjaman.</div>
                                <a href="{{ route('tenant.peminjaman.create', $org) }}" class="btn btn-primary btn-sm">Buat Pengajuan Pertama</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="fk-stat-strip mb-4">
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Perlu Verifikasi</div>
            <div class="fk-stat-value">{{ $ringkasan['menunggu'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Sedang Disetujui</div>
            <div class="fk-stat-value">{{ $ringkasan['disetujui'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Terlambat Kembali</div>
            <div class="fk-stat-value {{ $ringkasan['terlambat'] > 0 ? 'text-danger' : '' }}">{{ $ringkasan['terlambat'] }}</div>
        </div>
        <div class="fk-stat-cell">
            <div class="fk-stat-label">Selesai</div>
            <div class="fk-stat-value">{{ $ringkasan['selesai'] }}</div>
        </div>
    </div>

    @if($asetStats)
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="fk-panel fk-panel-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Ruangan Terdaftar</div>
                        <div class="h5 fw-bold mb-0 fk-num">
                            {{ $asetStats['ruangan'] }}
                            <span class="small fw-normal text-muted">/ {{ $currentKuota['ruangan']['maks'] ?? '∞' }}</span>
                        </div>
                    </div>
                    <a href="{{ route('tenant.ruangan.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kelola</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fk-panel fk-panel-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Jenis Alat</div>
                        <div class="h5 fw-bold mb-0 fk-num">
                            {{ $asetStats['alat'] }}
                            <span class="small fw-normal text-muted">/ {{ $currentKuota['alat']['maks'] ?? '∞' }}</span>
                        </div>
                    </div>
                    <a href="{{ route('tenant.alat.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kelola</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fk-panel fk-panel-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Anggota Aktif</div>
                        <div class="h5 fw-bold mb-0 fk-num">
                            {{ $asetStats['anggota'] }}
                            <span class="small fw-normal text-muted">/ {{ $currentKuota['pengguna']['maks'] ?? '∞' }}</span>
                        </div>
                    </div>
                    <a href="{{ route('tenant.anggota.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kelola</a>
                </div>
            </div>
        </div>
    @endif

    <div class="fk-panel">
        <div class="fk-panel-header">
            <h2 class="fk-panel-title">Antrian Pengajuan Menunggu (Urutan FIFO)</h2>
            <a href="{{ route('tenant.verifikasi.index', $org) }}" class="btn btn-primary btn-sm">Buka Halaman Verifikasi</a>
        </div>
        <div class="table-responsive">
            <table class="table fk-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Peminjam</th>
                        <th>Objek</th>
                        <th>Waktu</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($antrianVerifikasi as $p)
                        <tr>
                            <td class="fk-mono fw-semibold">{{ $p->kode_peminjaman }}</td>
                            <td>
                                <div class="fw-medium">{{ $p->peminjam?->nama }}</div>
                                <div class="text-muted fk-mono small">{{ $p->peminjam?->nomor_identitas }}</div>
                            </td>
                            <td>{{ $p->ringkasanObjek() }}</td>
                            <td class="fk-mono small text-muted">{{ $p->waktu_mulai->format('d/m H:i') }} – {{ $p->waktu_selesai->format('H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('tenant.peminjaman.show', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Periksa</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="fk-empty py-4">Tidak ada pengajuan yang menunggu verifikasi saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
