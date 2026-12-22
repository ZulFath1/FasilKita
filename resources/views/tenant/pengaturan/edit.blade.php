@extends('layouts.tenant')

@section('title', 'Pengaturan Organisasi')
@section('page_title', 'Pengaturan Identitas & Aturan Organisasi')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="fk-panel">
            <div class="fk-panel-header">
                <h2 class="fk-panel-title">Identitas &amp; Aturan Peminjaman</h2>
                <span class="fk-mono small text-muted">/{{ $org->slug }}</span>
            </div>
            <div class="fk-panel-body">
                <form method="POST" action="{{ route('tenant.pengaturan.update', $org) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="nama">Nama Organisasi</label>
                            <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama', $org->nama) }}" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="jenis">Jenis Organisasi</label>
                            <select id="jenis" name="jenis" class="form-select" required>
                                @foreach($jenisOptions as $j)
                                    <option value="{{ $j }}" @selected(old('jenis', $org->jenis) === $j)>{{ $j }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="logo">Logo Organisasi (JPG/PNG, opsional)</label>
                            <input type="file" id="logo" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="label_identitas">Sebutan Nomor Identitas</label>
                            <input type="text" id="label_identitas" name="label_identitas" class="form-control" value="{{ old('label_identitas', $org->label_identitas) }}" placeholder="NIM / NIS / Nomor Karyawan" required>
                            <div class="form-text">Ditampilkan otomatis pada halaman login, pendaftaran, dan laporan.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="wajib_dokumen">Dokumen Pendukung (PDF)</label>
                            <select id="wajib_dokumen" name="wajib_dokumen" class="form-select" required>
                                <option value="0" @selected(! old('wajib_dokumen', $org->wajib_dokumen))>Tidak wajib (opsional)</option>
                                <option value="1" @selected(old('wajib_dokumen', $org->wajib_dokumen))>Wajib melampirkan dokumen PDF</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="mode_persetujuan">Mode Persetujuan Peminjaman</label>
                            <select id="mode_persetujuan" name="mode_persetujuan" class="form-select" required>
                                @foreach($modeOptions as $m)
                                    <option value="{{ $m->value }}" @selected(old('mode_persetujuan', $org->mode_persetujuan->value) === $m->value)>{{ $m->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top text-end">
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        {{-- Kode Gabung Anggota --}}
        <div class="fk-panel">
            <div class="fk-panel-header">
                <h2 class="fk-panel-title">Kode Gabung Anggota</h2>
            </div>
            <div class="fk-panel-body">
                <p class="small text-muted mb-2">Bagikan kode ini kepada anggota agar mereka dapat mendaftar mandiri di <span class="fk-mono">/{{ $org->slug }}/daftar-anggota</span>.</p>
                <div class="input-group mb-3">
                    <input type="text" id="kodeGabungField" class="form-control fk-mono fw-bold" value="{{ $org->kode_gabung }}" readonly>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('kodeGabungField').value); this.textContent='Disalin'; setTimeout(() => this.textContent='Salin', 1500);">Salin</button>
                </div>
                <form method="POST" action="{{ route('tenant.pengaturan.regenerate-kode', $org) }}" onsubmit="return confirm('Buat ulang kode gabung? Kode lama tidak akan berlaku lagi.')">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="bi bi-arrow-repeat me-1"></i>Buat Ulang Kode Gabung
                    </button>
                </form>
            </div>
        </div>

        {{-- Info Langganan --}}
        <div class="fk-panel">
            <div class="fk-panel-header">
                <h2 class="fk-panel-title">Langganan Aktif</h2>
            </div>
            <div class="fk-panel-body small">
                <div class="fw-bold mb-1">Paket {{ $currentKuota['paket']->nama }}</div>
                <div class="text-muted mb-3">
                    @if($currentKuota['langganan']?->berakhir_pada)
                        Aktif hingga <span class="fk-mono text-white">{{ $currentKuota['langganan']->berakhir_pada->format('d/m/Y') }}</span>.
                    @else
                        Tingkatkan paket untuk menambah batas ruangan, alat, anggota, dan fitur ekspor laporan.
                    @endif
                </div>
                <a href="{{ route('tenant.langganan.index', $org) }}" class="btn btn-primary btn-sm w-100">Kelola / Pilih Paket</a>
            </div>
        </div>
    </div>
</div>
@endsection
