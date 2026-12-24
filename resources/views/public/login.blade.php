@extends('layouts.auth')

@section('title', 'Masuk — FasilKita')

@section('content')
<div class="fk-auth-card">
    <div class="text-center mb-4">
        <div class="d-inline-block mb-2"><x-brand-logo :size="42" /></div>
        <h1 class="h5 fw-bold mb-1">Masuk ke FasilKita</h1>
        <div class="text-muted small">Gunakan email akun organisasi atau penyedia Anda</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 px-3 mb-3">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="nama@organisasi.id" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" id="remember" name="remember" class="form-check-input" value="1">
            <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">Masuk</button>
    </form>

    <div class="text-center mt-3 pt-3 border-top small">
        <span class="text-muted">Belum punya ruang kerja?</span>
        <a href="{{ route('daftar.create') }}" class="text-decoration-none fw-semibold text-white">Daftar</a>
    </div>
</div>

<div class="mt-3 text-muted small">
    <a href="{{ route('landing') }}" class="text-muted text-decoration-none">Kembali ke Halaman Utama</a>
</div>
@endsection
