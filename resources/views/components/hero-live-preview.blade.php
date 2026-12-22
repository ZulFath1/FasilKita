<div class="hero-preview" id="heroLivePreview">
    {{-- Minimalist App Top Bar (No macOS traffic-light dots) --}}
    <div class="hero-preview-bar">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <x-brand-logo :size="20" />
            <span class="fw-semibold text-white small text-truncate">Kampus Contoh</span>
            <span class="text-muted small d-none d-sm-inline">/ Peminjaman</span>
        </div>

        <div class="hero-cmd-bar d-none d-md-flex">
            <i class="bi bi-search"></i>
            <span>Cari ruangan, alat, atau kode...</span>
            <kbd>⌘K</kbd>
        </div>

        <div class="d-flex align-items-center gap-2 small">
            <span class="em-live-dot"></span>
            <span class="fk-mono text-muted" style="font-size: 0.72rem;">LIVE · WITA</span>
        </div>
    </div>

    {{-- Body: Active Workflow Beam + Live Activity Feed --}}
    <div class="hero-preview-body">
        {{-- 1. Active Workflow Node Beam (Trigger -> Process -> Output) --}}
        <div class="hero-flow-wrap">
            <div class="hero-node is-focus" data-hero-step="0">
                <div class="hero-node-meta">
                    <span class="hero-node-tag">TRIGGER</span>
                    <span class="fk-mono">PJM-0014</span>
                </div>
                <div class="hero-node-title">Pengajuan Masuk</div>
                <div class="hero-node-sub">Ruang Seminar Lt. 2 · 09:00–11:00</div>
            </div>

            <div class="hero-beam d-none d-md-flex" aria-hidden="true">
                <svg viewBox="0 0 80 12" fill="none" preserveAspectRatio="none">
                    <line x1="0" y1="6" x2="80" y2="6" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>
                    <line x1="0" y1="6" x2="80" y2="6" class="hero-beam-pulse" stroke="rgba(255,255,255,0.75)" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </div>

            <div class="hero-node" data-hero-step="1">
                <div class="hero-node-meta">
                    <span class="hero-node-tag">PROSES</span>
                    <span class="fk-mono">Otomatis</span>
                </div>
                <div class="hero-node-title">Cek Bentrok &amp; Stok</div>
                <div class="hero-node-sub">0 konflik · Proyektor 4/5 tersedia</div>
            </div>

            <div class="hero-beam d-none d-md-flex" aria-hidden="true">
                <svg viewBox="0 0 80 12" fill="none" preserveAspectRatio="none">
                    <line x1="0" y1="6" x2="80" y2="6" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>
                    <line x1="0" y1="6" x2="80" y2="6" class="hero-beam-pulse hero-beam-delay" stroke="rgba(74,222,128,0.85)" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </div>

            <div class="hero-node" data-hero-step="2">
                <div class="hero-node-meta">
                    <span class="hero-node-tag">OUTPUT</span>
                    <span class="fk-mono">Notifikasi</span>
                </div>
                <div class="hero-node-title">Jadwal Terkunci</div>
                <div class="hero-node-sub">Status diperbarui ke dasbor</div>
            </div>
        </div>

        {{-- 2. Bottom Split: Focused Queue Rows + Live Command Feed --}}
        <div class="row g-3 mt-1">
            <div class="col-md-7">
                <div class="hero-subpanel">
                    <div class="hero-subpanel-head">
                        <span>Antrian Aktif</span>
                        <span class="fk-mono">3 pengajuan</span>
                    </div>
                    <div class="hero-queue">
                        <div class="hero-queue-row is-focus" data-hero-row="0">
                            <span class="fk-mono text-white">PJM-0014</span>
                            <span class="text-truncate text-muted">Ruang Seminar Lt. 2</span>
                            <span class="hero-status-pill is-running" data-hero-status="0">
                                <span class="hero-spinner"></span>
                                <span class="hero-status-text">Memeriksa</span>
                            </span>
                        </div>
                        <div class="hero-queue-row" data-hero-row="1">
                            <span class="fk-mono text-white">PJM-0013</span>
                            <span class="text-truncate text-muted">Lab. Komputer 1 + Proyektor</span>
                            <span class="hero-status-pill is-done" data-hero-status="1">
                                <i class="bi bi-check2"></i>
                                <span class="hero-status-text">Disetujui</span>
                            </span>
                        </div>
                        <div class="hero-queue-row" data-hero-row="2">
                            <span class="fk-mono text-white">PJM-0012</span>
                            <span class="text-truncate text-muted">Studio A (Band)</span>
                            <span class="hero-status-pill is-done" data-hero-status="2">
                                <i class="bi bi-check2"></i>
                                <span class="hero-status-text">Selesai</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Command Feed (hidden on small mobile for zero overflow) --}}
            <div class="col-md-5 d-none d-md-block">
                <div class="hero-subpanel h-100">
                    <div class="hero-subpanel-head">
                        <span>Aktivitas Sistem</span>
                        <span class="fk-mono">Kampus Contoh</span>
                    </div>
                    <div class="hero-feed">
                        <div class="hero-feed-item is-active" data-hero-feed="0">
                            <span class="hero-feed-icon"><i class="bi bi-arrow-right-short"></i></span>
                            <span class="text-truncate">Ruang kerja terverifikasi</span>
                            <span class="fk-mono text-muted">2ms</span>
                        </div>
                        <div class="hero-feed-item" data-hero-feed="1">
                            <span class="hero-feed-icon"><i class="bi bi-shield-check"></i></span>
                            <span class="text-truncate">Slot R-01 kosong &amp; terkunci</span>
                            <span class="fk-mono text-muted">9ms</span>
                        </div>
                        <div class="hero-feed-item" data-hero-feed="2">
                            <span class="hero-feed-icon text-success"><i class="bi bi-check2"></i></span>
                            <span class="text-truncate">Notifikasi dikirim ke peminjam</span>
                            <span class="fk-mono text-muted">14ms</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
