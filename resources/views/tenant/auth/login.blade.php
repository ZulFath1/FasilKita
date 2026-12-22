@extends('layouts.auth')

@section('title', 'Masuk — ' . $organisasi->nama)

@section('content')
<div class="fk-auth-card">
    <div class="text-center mb-4">
        <div class="fk-org-logo mx-auto mb-2" style="width: 52px; height: 52px; font-size: 1rem;">
            @if($organisasi->logo)
                <img src="{{ asset('storage/' . $organisasi->logo) }}" alt="Logo {{ $organisasi->nama }}">
            @else
                {{ $organisasi->initials() }}
            @endif
        </div>
        <h1 class="h5 fw-bold mb-1">{{ $organisasi->nama }}</h1>
        <div class="text-muted small">{{ $organisasi->jenis }}</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 px-3 mb-3">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('tenant.login.post', $organisasi) }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="identifier">Email atau {{ $organisasi->label_identitas }}</label>
            <input type="text" id="identifier" name="identifier" class="form-control" value="{{ old('identifier') }}" required autofocus>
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
        <span class="text-muted">Belum punya akun?</span>
        <a href="{{ route('tenant.register', $organisasi) }}" class="text-decoration-none fw-semibold text-white">Daftar dengan kode gabung</a>
    </div>
</div>

<div class="mt-3 text-muted small d-flex align-items-center gap-2">
    <span>Didukung oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold text-white">FasilKita</a></span>
    <span>·</span>
    <span class="fk-mono">/{{ $organisasi->slug }}</span>
</div>
@endsection
