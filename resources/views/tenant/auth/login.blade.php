@extends('layouts.auth')

@section('title', 'Masuk — ' . $organisasi->nama)

@section('content')
<div class="fk-auth-card">
    <div class="text-center mb-4">
        <div class="d-inline-block mb-2"><x-brand-logo :size="42" /></div>
        <h1 class="h5 fw-bold mb-1">FasilKita</h1>
        <div class="text-muted small">Masuk ke <span class="text-white fw-medium">{{ $organisasi->nama }}</span></div>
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
        <span class="text-muted">Belum terdaftar di {{ $organisasi->nama }}?</span>
        <a href="{{ route('tenant.register', $organisasi) }}" class="text-decoration-none fw-semibold text-white">Daftar Anggota</a>
    </div>
</div>

<div class="mt-3 text-muted small">
    <span>Didukung oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold text-white">FasilKita</a></span>
</div>
@endsection
