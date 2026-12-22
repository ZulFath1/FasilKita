@extends('layouts.auth')

@section('title', 'Daftar Anggota — ' . $organisasi->nama)

@section('content')
<div class="fk-auth-card" style="max-width: 460px;">
    <div class="text-center mb-3">
        <div class="fk-org-logo mx-auto mb-2" style="width: 46px; height: 46px;">
            @if($organisasi->logo)
                <img src="{{ asset('storage/' . $organisasi->logo) }}" alt="Logo {{ $organisasi->nama }}">
            @else
                {{ $organisasi->initials() }}
            @endif
        </div>
        <h1 class="h5 fw-bold mb-1">Daftar Anggota {{ $organisasi->nama }}</h1>
        <p class="text-muted small mb-0">Masukkan kode gabung yang diberikan oleh admin organisasi Anda.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 px-3 mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('tenant.register.post', $organisasi) }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="kode_gabung">Kode Gabung Organisasi</label>
            <input type="text" id="kode_gabung" name="kode_gabung" class="form-control fk-mono text-uppercase" value="{{ old('kode_gabung') }}" placeholder="Contoh: {{ $organisasi->kode_gabung }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama') }}" required>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label" for="nomor_identitas">{{ $organisasi->label_identitas }}</label>
                <input type="text" id="nomor_identitas" name="nomor_identitas" class="form-control fk-mono" value="{{ old('nomor_identitas') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="no_hp">No. HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp') }}">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label" for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirmation">Ulangi Kata Sandi</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Daftar sebagai Peminjam</button>
    </form>

    <div class="text-center mt-3 pt-3 border-top small">
        <span class="text-muted">Sudah punya akun?</span>
        <a href="{{ route('tenant.login', $organisasi) }}" class="text-decoration-none fw-semibold text-white">Masuk di sini</a>
    </div>
</div>
@endsection
