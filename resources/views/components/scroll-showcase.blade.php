<section class="sc-section" id="fitur">
    <div class="sc-track" id="scrollShowcase">
        <div class="sc-pin">
            <div class="em-container w-100">
                <div class="mb-4 mb-lg-5" style="max-width: 600px;">
                    <div class="small fk-mono text-muted mb-2">ALUR KERJA PLATFORM</div>
                    <h2 class="em-section-title mb-2">Empat sistem inti dalam satu alur.</h2>
                </div>

                <div class="sc-layout">
                    {{-- Kolom Kiri (40%): Daftar 4 Tahap Kompak & Sejajar --}}
                    <div class="sc-steps">
                        <div class="sc-step is-active" data-sc-step="0">
                            <div class="sc-step-indicator"></div>
                            <div class="sc-step-num fk-mono">01 · PENJADWALAN</div>
                            <h3 class="sc-step-title">Cek Bentrok Otomatis</h3>
                            <div class="sc-step-extra">
                                <div class="sc-step-extra-inner">
                                    <p class="sc-step-desc">Sistem memindai jadwal aktif, mendeteksi irisan waktu, dan mengunci slot kosong secara otomatis.</p>
                                    <div class="sc-step-tags">
                                        <span class="fk-mono">Kunci Slot</span>
                                        <span class="fk-mono">Zona Waktu WITA</span>
                                    </div>
                                </div>
                            </div>
                            <div class="sc-mobile-stage d-lg-none mt-3">
                                @include('components.partials.showcase-stage-1')
                            </div>
                        </div>

                        <div class="sc-step" data-sc-step="1">
                            <div class="sc-step-indicator"></div>
                            <div class="sc-step-num fk-mono">02 · INVENTARIS</div>
                            <h3 class="sc-step-title">Kontrol Stok Alat Real-Time</h3>
                            <div class="sc-step-extra">
                                <div class="sc-step-extra-inner">
                                    <p class="sc-step-desc">Sisa stok dihitung otomatis per rentang waktu. Alat terlambat kembali tetap terhitung terpakai hingga dicatat petugas.</p>
                                    <div class="sc-step-tags">
                                        <span class="fk-mono">Sisa Stok Dinamis</span>
                                        <span class="fk-mono">Deteksi Terlambat</span>
                                    </div>
                                </div>
                            </div>
                            <div class="sc-mobile-stage d-lg-none mt-3">
                                @include('components.partials.showcase-stage-2')
                            </div>
                        </div>

                        <div class="sc-step" data-sc-step="2">
                            <div class="sc-step-indicator"></div>
                            <div class="sc-step-num fk-mono">03 · WORKFLOW</div>
                            <h3 class="sc-step-title">Alur Persetujuan &amp; Notifikasi</h3>
                            <div class="sc-step-extra">
                                <div class="sc-step-extra-inner">
                                    <p class="sc-step-desc">Pilih persetujuan manual oleh petugas atau otomatis tanpa bentrok, lengkap dengan notifikasi status langsung ke dasbor.</p>
                                    <div class="sc-step-tags">
                                        <span class="fk-mono">Manual / Otomatis</span>
                                        <span class="fk-mono">Pratinjau PDF</span>
                                    </div>
                                </div>
                            </div>
                            <div class="sc-mobile-stage d-lg-none mt-3">
                                @include('components.partials.showcase-stage-3')
                            </div>
                        </div>

                        <div class="sc-step" data-sc-step="3">
                            <div class="sc-step-indicator"></div>
                            <div class="sc-step-num fk-mono">04 · MULTI-TENANT</div>
                            <h3 class="sc-step-title">Isolasi Data Antar Organisasi</h3>
                            <div class="sc-step-extra">
                                <div class="sc-step-extra-inner">
                                    <p class="sc-step-desc">Satu aplikasi melayani kampus, kantor, hingga studio. Setiap organisasi hanya melihat ruang, alat, dan jadwalnya sendiri.</p>
                                    <div class="sc-step-tags">
                                        <span class="fk-mono">Data Terpisah</span>
                                        <span class="fk-mono">Isolasi 4 Lapis</span>
                                    </div>
                                </div>
                            </div>
                            <div class="sc-mobile-stage d-lg-none mt-3">
                                @include('components.partials.showcase-stage-4')
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan (60%): Live UI Window Sejajar di Tengah Viewport --}}
                    <div class="sc-stage-col d-none d-lg-block">
                        <div class="sc-sticky-window">
                            <div class="hero-preview-bar">
                                <div class="d-flex align-items-center gap-2">
                                    <x-brand-logo :size="20" />
                                    <span class="fw-semibold text-white small" id="scWindowTitle">Fakultas Teknik ULM / Jadwal &amp; Kunci</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="em-live-dot"></span>
                                    <span class="fk-mono text-muted" style="font-size: 0.72rem;" id="scWindowBadge">SISTEM 01 / 04</span>
                                </div>
                            </div>

                            <div class="sc-stage-body">
                                <div class="sc-pane is-active" data-sc-pane="0">
                                    @include('components.partials.showcase-stage-1')
                                </div>
                                <div class="sc-pane" data-sc-pane="1">
                                    @include('components.partials.showcase-stage-2')
                                </div>
                                <div class="sc-pane" data-sc-pane="2">
                                    @include('components.partials.showcase-stage-3')
                                </div>
                                <div class="sc-pane" data-sc-pane="3">
                                    @include('components.partials.showcase-stage-4')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
