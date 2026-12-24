@extends('layouts.tenant')

@section('title', 'Detail ' . $peminjaman->kode_peminjaman)
@section('page_title', 'Detail Pengajuan ' . $peminjaman->kode_peminjaman)

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="fk-panel mb-3">
            <div class="fk-panel-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="fk-mono fw-bold">{{ $peminjaman->kode_peminjaman }}</span>
                    <span class="{{ $peminjaman->status->badgeClass() }}">{{ $peminjaman->status->label() }}</span>
                    @if($peminjaman->sudahDilaporkanKembali())
                        <span class="fk-badge fk-badge-selesai">Menunggu Cek Petugas</span>
                    @elseif($peminjaman->isTerlambat())
                        <span class="fk-badge fk-badge-ditolak">Terlambat Kembali</span>
                    @endif
                </div>
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
            </div>
            <div class="fk-panel-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Peminjam</dt>
                    <dd class="col-sm-8">
                        <div class="fw-semibold">{{ $peminjaman->peminjam?->nama }}</div>
                        <div class="text-muted fk-mono">{{ $org->label_identitas }}: {{ $peminjaman->peminjam?->nomor_identitas ?? '-' }}</div>
                    </dd>

                    <dt class="col-sm-4 text-muted">Ruangan</dt>
                    <dd class="col-sm-8">
                        @if($peminjaman->ruangan)
                            <span class="fk-mono">{{ $peminjaman->ruangan->kode_ruangan }}</span> — {{ $peminjaman->ruangan->nama_ruangan }} ({{ $peminjaman->ruangan->lokasi }})
                        @else
                            <span class="text-muted">Tidak meminjam ruangan</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Alat Dipinjam</dt>
                    <dd class="col-sm-8">
                        @if($peminjaman->detailAlat->isNotEmpty())
                            <ul class="mb-0 ps-3">
                                @foreach($peminjaman->detailAlat as $d)
                                    <li>{{ $d->alat?->nama_alat ?? 'Alat' }} — <strong class="fk-mono">{{ $d->jumlah }} unit</strong></li>
                                @endforeach
                            </ul>
                        @else
                            <span class="text-muted">Tidak meminjam alat</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Waktu Pemakaian</dt>
                    <dd class="col-sm-8 fk-mono">
                        {{ $peminjaman->waktu_mulai->format('d/m/Y H:i') }} s.d. {{ $peminjaman->waktu_selesai->format('d/m/Y H:i') }} WITA
                    </dd>

                    <dt class="col-sm-4 text-muted">Keperluan</dt>
                    <dd class="col-sm-8">{{ $peminjaman->keperluan }}</dd>

                    <dt class="col-sm-4 text-muted">Dokumen Pendukung</dt>
                    <dd class="col-sm-8">
                        @if($peminjaman->dokumen)
                            <a href="{{ route('tenant.peminjaman.dokumen', [$org, $peminjaman]) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Buka Dokumen PDF
                            </a>
                        @else
                            <span class="text-muted">Tidak ada dokumen dilampirkan</span>
                        @endif
                    </dd>

                    @if($peminjaman->catatan_petugas || $peminjaman->diverifikasi_pada)
                        <dt class="col-sm-4 text-muted">Verifikasi</dt>
                        <dd class="col-sm-8">
                            <div>{{ $peminjaman->verifikator ? 'Oleh ' . $peminjaman->verifikator->nama : 'Disetujui otomatis oleh sistem' }}</div>
                            @if($peminjaman->diverifikasi_pada)
                                <div class="fk-mono text-muted">{{ $peminjaman->diverifikasi_pada->format('d/m/Y H:i') }} WITA</div>
                            @endif
                            @if($peminjaman->catatan_petugas)
                                <div class="mt-1 p-2 rounded border fk-subbar">{{ $peminjaman->catatan_petugas }}</div>
                            @endif
                        </dd>
                    @endif
                </dl>

                <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
                    @can('update', $peminjaman)
                        <a href="{{ route('tenant.peminjaman.edit', [$org, $peminjaman]) }}" class="btn btn-outline-secondary btn-sm">Ubah Pengajuan</a>
                    @endcan
                    @can('cancel', $peminjaman)
                        <form method="POST" action="{{ route('tenant.peminjaman.cancel', [$org, $peminjaman]) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Pengajuan</button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if($peminjaman->pengembalian)
            <div class="fk-panel">
                <div class="fk-panel-header">
                    <h2 class="fk-panel-title">Catatan Pengembalian</h2>
                </div>
                <div class="fk-panel-body small">
                    <div class="mb-2">
                        <div class="text-muted">Waktu Kembali</div>
                        <div class="fk-mono fw-semibold">{{ $peminjaman->pengembalian->waktu_kembali->format('d/m/Y H:i') }} WITA</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-muted">Kondisi Barang</div>
                        <span class="fk-badge fk-badge-{{ $peminjaman->pengembalian->kondisi_kembali->value }}">
                            {{ $peminjaman->pengembalian->kondisi_kembali->label() }}
                        </span>
                    </div>
                    <div class="mb-2">
                        <div class="text-muted">Catatan</div>
                        <div>{{ $peminjaman->pengembalian->catatan ?: '—' }}</div>
                    </div>
                    <div class="text-muted">Dicatat oleh: {{ $peminjaman->pengembalian->pencatat?->nama }}</div>
                </div>
            </div>
        @elseif($peminjaman->sudahDilaporkanKembali())
            <div class="fk-panel">
                <div class="fk-panel-header flex-wrap">
                    <h2 class="fk-panel-title">Pengembalian Dilaporkan</h2>
                    <span class="fk-badge fk-badge-selesai">Menunggu Cek</span>
                </div>
                <div class="fk-panel-body small">
                    <div class="mb-2">
                        <div class="text-muted">Dilaporkan pada</div>
                        <div class="fk-mono fw-semibold">{{ $peminjaman->dilaporkan_kembali_pada->format('d/m/Y H:i') }} WITA</div>
                    </div>
                    @if($peminjaman->catatan_peminjam_kembali)
                        <div class="mb-2">
                            <div class="text-muted">Catatan Peminjam</div>
                            <div class="p-2 rounded border fk-subbar mt-1">{{ $peminjaman->catatan_peminjam_kembali }}</div>
                        </div>
                    @endif
                    <p class="text-muted mb-0">Petugas telah menerima notifikasi dan akan segera memverifikasi kondisi fasilitas untuk menandai peminjaman selesai.</p>
                </div>
            </div>
        @elseif(auth()->user()->can('reportReturn', $peminjaman))
            <div class="fk-panel">
                <div class="fk-panel-header">
                    <h2 class="fk-panel-title">Konfirmasi Pengembalian</h2>
                </div>
                <div class="fk-panel-body small">
                    <p class="text-muted mb-3">Sudah selesai memakai ruangan atau mengembalikan alat? Laporkan agar petugas segera memverifikasi dan mengubah status menjadi selesai.</p>
                    <form method="POST" action="{{ route('tenant.peminjaman.report-return', [$org, $peminjaman]) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="catatan_peminjam_kembali">Catatan (Opsional)</label>
                            <textarea id="catatan_peminjam_kembali" name="catatan_peminjam_kembali" rows="2" class="form-control form-control-sm" placeholder="Contoh: kunci & proyektor sudah diserahkan di loket sarpras"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-check2-circle me-1"></i>Laporkan Sudah Dikembalikan
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
