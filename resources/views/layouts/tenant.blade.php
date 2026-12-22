<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') — {{ $currentOrganisasi->nama }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fasilkita.css') }}?v={{ filemtime(public_path('css/fasilkita.css')) }}" rel="stylesheet">
</head>
<body>
@php
    $org = $currentOrganisasi;
    $user = auth()->user();
    $unreadNotifs = $user->unreadNotifications()->limit(6)->get();
@endphp

<div class="fk-shell">
    {{-- Cal.com Dark Sidebar --}}
    <aside class="fk-sidebar">
        <div class="fk-sidebar-brand">
            <span class="fk-org-logo">
                @if($org->logo)
                    <img src="{{ asset('storage/' . $org->logo) }}" alt="Logo {{ $org->nama }}">
                @else
                    {{ $org->initials() }}
                @endif
            </span>
            <div class="min-w-0 flex-grow-1">
                <div class="fw-semibold text-truncate text-white" style="font-size: 0.87rem;">{{ $org->nama }}</div>
                <div class="text-truncate" style="font-size: 0.72rem; color: var(--cal-ink-muted);">{{ $user->role->label() }}</div>
            </div>
        </div>

        <nav class="fk-sidebar-nav">
            @include('layouts.partials.tenant-nav', ['org' => $org, 'user' => $user])
        </nav>

        <div class="fk-sidebar-footer">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-medium text-white">Paket {{ $currentKuota['paket']->nama }}</span>
            </div>
            <div style="font-size: 0.71rem;">Didukung oleh FasilKita</div>
        </div>
    </aside>

    {{-- Offcanvas Mobile --}}
    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="mobileSidebar" style="background-color: var(--cal-bg-elevated); width: 260px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="fk-org-logo" style="width: 28px; height: 28px;">
                    @if($org->logo)
                        <img src="{{ asset('storage/' . $org->logo) }}" alt="Logo">
                    @else
                        {{ $org->initials() }}
                    @endif
                </span>
                <span class="fw-semibold small text-white">{{ $org->nama }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-2">
            @include('layouts.partials.tenant-nav', ['org' => $org, 'user' => $user])
        </div>
    </div>

    {{-- Main Workspace Column --}}
    <div class="fk-main">
        <header class="fk-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="at-breadcrumb text-truncate">
                    <span class="text-muted d-none d-sm-inline">{{ $org->nama }}</span>
                    <span class="at-breadcrumb-sep d-none d-sm-inline">/</span>
                    <h1 class="h6 mb-0 fw-semibold text-truncate text-white" style="font-size: 0.88rem;">@yield('page_title', 'Dasbor')</h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                {{-- Notifikasi --}}
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifikasi">
                        <i class="bi bi-bell"></i>
                        @if($unreadNotifs->isNotEmpty())
                            <span class="fk-notif-dot"></span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0" style="width: 320px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center fk-subbar">
                            <span class="fw-semibold small text-white">Notifikasi</span>
                            @if($unreadNotifs->isNotEmpty())
                                <form method="POST" action="{{ route('tenant.notifikasi.baca', $org) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.75rem;">Tandai dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div style="max-height: 280px; overflow-y: auto;">
                            @forelse($unreadNotifs as $notif)
                                <div class="px-3 py-2 border-bottom small">
                                    <div class="fw-semibold text-white">{{ $notif->data['judul'] ?? 'Pembaruan' }}</div>
                                    <div class="text-muted" style="font-size: 0.79rem;">{{ $notif->data['pesan'] ?? '' }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.71rem;">{{ $notif->created_at->diffForHumans() }}</div>
                                </div>
                            @empty
                                <div class="px-3 py-3 text-center text-muted small">Tidak ada notifikasi baru.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- User Menu --}}
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <span class="at-avatar" style="width: 20px; height: 20px; font-size: 0.65rem;">{{ strtoupper(substr($user->nama, 0, 1)) }}</span>
                        <span class="d-none d-sm-inline">{{ $user->nama }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="font-size: 0.84rem;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold text-white">{{ $user->nama }}</div>
                            <div class="text-muted fk-mono" style="font-size: 0.74rem;">{{ $user->email }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('tenant.profil.edit', $org) }}">
                                <i class="bi bi-person-gear me-2 text-muted"></i>Profil Saya
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form method="POST" action="{{ route('tenant.logout', $org) }}">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="fk-content">
            @if(session('success'))
                <div class="alert alert-dismissible fade show d-flex align-items-center gap-2 py-2 px-3 small" role="alert" style="background: var(--st-disetujui-bg); border: 1px solid var(--st-disetujui-bd); color: var(--st-disetujui-fg);">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close btn-close-sm ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-dismissible fade show py-2 px-3 small" role="alert" style="background: var(--st-ditolak-bg); border: 1px solid var(--st-ditolak-bd); color: var(--st-ditolak-fg);">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali isian Anda:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close btn-close-sm ms-auto" data-bs-dismiss="alert"></button>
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
