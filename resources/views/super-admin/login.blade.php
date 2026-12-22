@extends('layouts.auth')

@section('title', 'Masuk Super Admin — FasilKita')

@section('content')
<div class="fk-auth-card">
    <div class="text-center mb-4">
        <div class="d-inline-block mb-2"><x-brand-logo :size="42" /></div>
        <h1 class="h5 fw-bold mb-1">Panel Penyedia FasilKita</h1>
        <div class="text-muted small">Masuk sebagai Super Admin</div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2 px-3 mb-3">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.login.post') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email Super Admin</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Masuk Panel Super Admin</button>
    </form>

    <div class="text-center mt-3 pt-3 border-top small">
        <a href="{{ route('landing') }}" class="text-muted text-decoration-none">Kembali ke Halaman Publik</a>
    </div>
</div>
@endsection
