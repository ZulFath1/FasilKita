<section id="mekanisme" class="em-section" style="background: var(--cal-bg-elevated);">
    <div class="em-container">
        <div class="mb-5" style="max-width: 600px;">
            <div class="small fk-mono text-muted mb-2">ARSITEKTUR &amp; KEAMANAN</div>
            <h2 class="em-section-title mb-2">Dirancang ketat dari lapisan data.</h2>
            <p class="em-lead mb-0">Setiap modul dilindungi kebijakan akses, validasi server, dan pencadangan otomatis.</p>
        </div>

        <div class="row g-4" id="bentoGrid">
            {{-- Bento 1 (7 cols): Isolasi 4 Lapis & Log HTTP --}}
            <div class="col-lg-7">
                <div class="fk-panel fk-panel-hover h-100 bento-card" data-bento-delay="0">
                    <div class="fk-panel-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-semibold text-white mb-0">Proteksi Lintas Organisasi</h3>
                            <span class="fk-mono small text-muted">4 Lapis</span>
                        </div>
                        <p class="small text-muted mb-3">Sistem validasi 4 lapis otomatis menolak setiap akses ke data organisasi lain.</p>
                        <div class="border rounded overflow-hidden" style="background: #0E0F12;">
                            <div class="em-log-row">
                                <span class="fk-badge fk-badge-disetujui">Diizinkan</span>
                                <span class="text-white text-truncate">Pengajuan PT Borneo Digital · Slot terkunci</span>
                                <span class="fk-mono text-muted">12ms</span>
                            </div>
                            <div class="em-log-row">
                                <span class="fk-badge fk-badge-ditolak">Ditolak</span>
                                <span class="text-muted text-truncate">Akses Dasbor Kantor · Bukan anggota</span>
                                <span class="fk-mono text-muted">3ms</span>
                            </div>
                            <div class="em-log-row">
                                <span class="fk-badge fk-badge-dibatalkan">Diblokir</span>
                                <span class="text-muted text-truncate">Akses ruang organisasi lain · Terisolasi</span>
                                <span class="fk-mono text-muted">4ms</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bento 2 (5 cols): Kuota Paket & Downgrade Aman --}}
            <div class="col-lg-5">
                <div class="fk-panel fk-panel-hover h-100 bento-card" data-bento-delay="100">
                    <div class="fk-panel-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-semibold text-white mb-0">Kuota Paket Freemium</h3>
                            <span class="fk-badge fk-badge-menunggu">Downgrade Aman</span>
                        </div>
                        <p class="small text-muted mb-3">Saat masa aktif habis, batas kembali ke Gratis tanpa menghapus data lama.</p>
                        <div class="d-flex flex-column gap-2 p-3 rounded border" style="background: #0E0F12;">
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Ruangan</span>
                                <span class="fk-mono text-white">2 / 3</span>
                            </div>
                            <div class="fk-quota-track w-100"><div class="fk-quota-fill" style="width: 66%;"></div></div>
                            <div class="d-flex justify-content-between small mt-1">
                                <span class="text-muted">Jenis Alat</span>
                                <span class="fk-mono text-white">4 / 10</span>
                            </div>
                            <div class="fk-quota-track w-100"><div class="fk-quota-fill" style="width: 40%;"></div></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bento 3 (5 cols): Dokumen Privat & Autentikasi --}}
            <div class="col-lg-5">
                <div class="fk-panel fk-panel-hover h-100 bento-card" data-bento-delay="200">
                    <div class="fk-panel-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-semibold text-white mb-0">Dokumen Privat &amp; Akses</h3>
                            <span class="fk-mono small text-muted">PDF ≤ 2 MB</span>
                        </div>
                        <p class="small text-muted mb-3">Surat pengantar disimpan di ruang privat per organisasi dan hanya dibuka pihak berwenang.</p>
                        <div class="p-3 rounded border d-flex flex-column gap-2" style="background: #0E0F12;">
                            <div class="small text-white text-truncate"><i class="bi bi-file-earmark-lock me-2 text-muted"></i>Surat_Pengantar_Seminar.pdf · Privat</div>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <span class="fk-badge fk-badge-disetujui">Sandi Terenkripsi</span>
                                <span class="fk-badge fk-badge-selesai">Batas Login Aman</span>
                                <span class="fk-badge fk-badge-dibatalkan">Proteksi Sesi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bento 4 (7 cols): Infrastruktur Virtual & Backup --}}
            <div class="col-lg-7">
                <div class="fk-panel fk-panel-hover h-100 bento-card" data-bento-delay="300">
                    <div class="fk-panel-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-semibold text-white mb-0">Keandalan &amp; Backup Harian</h3>
                            <span class="fk-mono small text-muted">Aktif 24/7</span>
                        </div>
                        <p class="small text-muted mb-3">Dirancang untuk operasional harian dengan koneksi HTTPS terenkripsi dan pencadangan data rutin.</p>
                        <div class="row g-2">
                            @foreach([['Layanan Web', 'Aktif'], ['Basis Data', 'Tersinkron'], ['Backup Harian', 'Terjadwal'], ['Akses HTTPS', 'Terenkripsi']] as [$svc, $meta])
                                <div class="col-6">
                                    <div class="p-2 px-3 rounded border d-flex justify-content-between align-items-center" style="background: #0E0F12;">
                                        <span class="small text-white">{{ $svc }}</span>
                                        <span class="d-inline-flex align-items-center gap-1" style="font-size: 0.72rem; color: #4ADE80;">
                                            <span class="em-live-dot"></span>{{ $meta }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
