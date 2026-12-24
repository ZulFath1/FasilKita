@extends('layouts.public')

@section('title', 'Daftarkan Organisasi — FasilKita')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Daftarkan Organisasi Anda</h1>
        <p class="text-muted small mb-0">Siapkan halaman peminjaman ruang dan alat untuk organisasi Anda dalam satu langkah.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 px-3 mb-4">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('daftar.store') }}" class="row g-4">
        @csrf
        <div class="col-lg-7">
            <div class="fk-panel">
                <div class="fk-panel-header">
                    <h2 class="fk-panel-title">1. Identitas Organisasi &amp; Akun Admin</h2>
                </div>
                <div class="fk-panel-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="nama_organisasi">Nama Organisasi</label>
                            <input type="text" id="nama_organisasi" name="nama_organisasi" class="form-control" value="{{ old('nama_organisasi') }}" placeholder="Contoh: Studio Nada Banjarmasin" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="jenis">Jenis Organisasi</label>
                            <select id="jenis" name="jenis" class="form-select" required>
                                @foreach($jenisOptions as $jenis)
                                    <option value="{{ $jenis }}" @selected(old('jenis') === $jenis)>{{ $jenis }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="slug">Alamat Halaman (Slug)</label>
                            <div class="input-group">
                                <span class="input-group-text fk-mono text-muted">/</span>
                                <input type="text" id="slug" name="slug" class="form-control fk-mono" value="{{ old('slug') }}" placeholder="studio-nada" required>
                            </div>
                            <div class="form-text">Huruf kecil, angka, dan tanda hubung. Tidak boleh memakai alamat sistem seperti <span class="fk-mono">/daftar</span>.</div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <div class="col-md-6">
                            <label class="form-label" for="nama_admin">Nama Lengkap Admin</label>
                            <input type="text" id="nama_admin" name="nama_admin" class="form-control" value="{{ old('nama_admin') }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="email_admin">Email Admin</label>
                            <input type="email" id="email_admin" name="email_admin" class="form-control" value="{{ old('email_admin') }}" placeholder="admin@organisasi.id" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="password">Kata Sandi</label>
                            <input type="password" id="password" name="password" class="form-control" minlength="8" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">Ulangi Kata Sandi</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" required>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-between">
                        <a href="{{ route('landing') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                        <button type="submit" class="btn btn-primary">Buat Akun Organisasi</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="fk-panel">
                <div class="fk-panel-header">
                    <h2 class="fk-panel-title">2. Pilih Paket Langganan</h2>
                </div>
                <div class="fk-panel-body d-flex flex-column gap-3">
                    @foreach($paketList as $paket)
                        @php
                            $isChecked = old('paket_id')
                                ? (int) old('paket_id') === (int) $paket->id
                                : $paket->nama === $selectedPaket;
                        @endphp
                        <label class="fk-plan-card">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="paket_id" value="{{ $paket->id }}" class="form-check-input mt-0" @checked($isChecked) required>
                                    <span class="fw-semibold">{{ $paket->nama }}</span>
                                </div>
                                <span class="fw-bold fk-num">{{ $paket->formatHarga() }}<span class="small fw-normal text-muted">/bln</span></span>
                            </div>
                            <div class="text-muted small mt-2 ps-4">
                                {{ $paket->maks_ruangan ? $paket->maks_ruangan . ' ruangan' : 'Ruangan tanpa batas' }} ·
                                {{ $paket->maks_alat ? $paket->maks_alat . ' jenis alat' : 'Alat tanpa batas' }} ·
                                {{ $paket->maks_pengguna ? $paket->maks_pengguna . ' pengguna' : 'Pengguna tanpa batas' }}
                            </div>
                        </label>
                    @endforeach
                    <div class="small text-muted">
                        Paket berbayar membuat tagihan simulasi yang diaktifkan setelah dikonfirmasi Tim Penyedia. Sambil menunggu, organisasi langsung dapat menggunakan batas paket Gratis.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const namaInput = document.getElementById('nama_organisasi');
    const slugInput = document.getElementById('slug');
    let slugTouched = slugInput.value.trim().length > 0;

    slugInput.addEventListener('input', () => { slugTouched = true; });
    namaInput.addEventListener('input', () => {
        if (slugTouched) return;
        slugInput.value = namaInput.value
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    });
})();
</script>
@endpush
