@extends('layouts.auth')

@section('title', 'Organisasi Ditangguhkan — FasilKita')

@section('content')
<div class="fk-auth-card text-center">
    <div class="mb-3">
        <i class="bi bi-shield-exclamation text-danger" style="font-size: 2rem;"></i>
    </div>
    <h1 class="h5 fw-bold mb-2">Akses Organisasi Ditangguhkan</h1>
    <p class="text-muted small mb-3">
        Layanan untuk <strong>{{ $organisasi->nama }}</strong> (<span class="fk-mono">/{{ $organisasi->slug }}</span>) sedang ditangguhkan sementara oleh penyedia layanan FasilKita.
    </p>
    <p class="text-muted small mb-4">
        Hubungi admin organisasi Anda atau tim penyedia untuk mengaktifkan kembali layanan.
    </p>
    <a href="{{ route('landing') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Halaman Utama</a>
</div>
@endsection
