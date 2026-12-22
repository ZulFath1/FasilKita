<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Super Admin') — FasilKita</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fasilkita.css') }}?v={{ filemtime(public_path('css/fasilkita.css')) }}" rel="stylesheet">
</head>
<body>
<div class="fk-shell">
    <aside class="fk-sidebar">
        <div class="fk-sidebar-brand">
            <x-brand-logo :size="28" />
            <div>
                <div class="fw-semibold text-white" style="font-size: 0.88rem;">FasilKita</div>
                <div style="font-size: 0.72rem; color: var(--cal-ink-muted);">Super Admin Penyedia</div>
            </div>
        </div>
        <nav class="fk-sidebar-nav">
            <div class="fk-nav-section">Pengelolaan Layanan</div>
            <a href="{{ route('super-admin.organisasi.index') }}" class="fk-nav-link {{ request()->routeIs('super-admin.organisasi.*') ? 'active' : '' }}">
                <i class="bi bi-buildings"></i><span>Organisasi</span>
            </a>
            <a href="{{ route('super-admin.paket.index') }}" class="fk-nav-link {{ request()->routeIs('super-admin.paket.*') ? 'active' : '' }}">
                <i class="bi bi-layers"></i><span>Paket Langganan</span>
            </a>
            <a href="{{ route('super-admin.tagihan.index') }}" class="fk-nav-link {{ request()->routeIs('super-admin.tagihan.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i><span>Tagihan Simulasi</span>
            </a>
        </nav>
        <div class="fk-sidebar-footer">
            <div class="mb-2" style="font-size: 0.71rem;">Hanya mengelola organisasi, paket, dan tagihan (tanpa akses isi peminjaman).</div>
            <form method="POST" action="{{ route('super-admin.logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="fk-main">
        <header class="fk-topbar">
            <div class="at-breadcrumb">
                <span class="text-muted">Super Admin</span>
                <span class="at-breadcrumb-sep">/</span>
                <h1 class="h6 mb-0 fw-semibold text-white" style="font-size: 0.88rem;">@yield('page_title', 'Panel Super Admin')</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('landing') }}" class="btn btn-outline-secondary btn-sm">Halaman Publik</a>
                <span class="small text-muted d-none d-sm-inline">{{ auth()->user()->nama }}</span>
            </div>
        </header>

        <main class="fk-content">
            @if(session('success'))
                <div class="alert alert-dismissible fade show py-2 px-3 small" role="alert" style="background: var(--st-disetujui-bg); border: 1px solid var(--st-disetujui-bd); color: var(--st-disetujui-fg);">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                    <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert py-2 px-3 small" style="background: var(--st-ditolak-bg); border: 1px solid var(--st-ditolak-bd); color: var(--st-ditolak-fg);">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/fasilkita.js') }}?v={{ filemtime(public_path('js/fasilkita.js')) }}"></script>
@stack('scripts')
</body>
</html>
