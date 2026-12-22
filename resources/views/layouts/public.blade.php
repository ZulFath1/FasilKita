<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'FasilKita — Peminjaman Ruang & Alat Multi-Organisasi')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fasilkita.css') }}?v={{ filemtime(public_path('css/fasilkita.css')) }}" rel="stylesheet">
</head>
<body>
    <header class="fk-public-nav">
        <div class="em-container d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-4">
                <a href="{{ route('landing') }}" class="fk-brand-mark">
                    <x-brand-logo :size="26" />
                    <span>FasilKita</span>
                </a>
                <nav class="d-none d-md-flex align-items-center gap-4 small">
                    <a href="{{ route('landing') }}#fitur" class="text-decoration-none text-muted">Alur Kerja</a>
                    <a href="{{ route('landing') }}#mekanisme" class="text-decoration-none text-muted">Arsitektur</a>
                    <a href="{{ route('landing') }}#organisasi-contoh" class="text-decoration-none text-muted">Demo</a>
                    <a href="{{ route('landing') }}#paket" class="text-decoration-none text-muted">Harga</a>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('super-admin.login') }}" class="btn btn-outline-secondary btn-sm">Panel Penyedia</a>
                <a href="{{ route('daftar.create') }}" class="btn btn-primary btn-sm">Mulai Gratis</a>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="py-4" style="background: var(--cal-bg-elevated);">
        <div class="em-container d-flex flex-wrap justify-content-between align-items-center gap-2 text-muted small">
            <div class="d-flex align-items-center gap-2">
                <x-brand-logo :size="20" />
                <strong class="text-white">FasilKita</strong>
                <span>· Peminjaman Ruang &amp; Alat Multi-Organisasi</span>
            </div>
            <div class="fk-mono" style="font-size: 0.75rem;">Kelompok 7 · LSV · FT ULM 2026</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/fasilkita.js') }}?v={{ filemtime(public_path('js/fasilkita.js')) }}"></script>
    @stack('scripts')
</body>
</html>
