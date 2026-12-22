<div class="sc-ui-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <div class="small fw-semibold text-white">Kalender Ruangan · Selasa, 23 Des</div>
            <div class="text-muted" style="font-size: 0.74rem;">Pemeriksaan irisan otomatis sebelum simpan</div>
        </div>
        <span class="fk-badge fk-badge-selesai" data-s1-banner>Memindai slot...</span>
    </div>

    <div class="sc-cal-grid">
        <div class="sc-cal-head"></div>
        <div class="sc-cal-head fk-mono">08:00</div>
        <div class="sc-cal-head fk-mono">09:00</div>
        <div class="sc-cal-head fk-mono">11:00</div>
        <div class="sc-cal-head fk-mono">13:00</div>

        {{-- Row 1: Ruang Seminar Lt. 2 --}}
        <div class="sc-cal-room">
            <div class="fw-medium text-white">Ruang Seminar Lt. 2</div>
            <div class="fk-mono text-muted" style="font-size: 0.68rem;">R-01 · 80 org</div>
        </div>
        <div class="sc-cal-cell"></div>
        <div class="sc-cal-cell">
            <div class="sc-slot sc-slot-busy" data-s1-conflict>
                <span class="fk-mono">PJM-0011</span>
                <span class="sc-slot-pill">Bentrok</span>
            </div>
        </div>
        <div class="sc-cal-cell">
            <div class="sc-slot sc-slot-suggest" data-s1-locked>
                <span class="fk-mono">PJM-0014</span>
                <span class="sc-slot-pill">Terkunci</span>
            </div>
        </div>
        <div class="sc-cal-cell"></div>

        {{-- Row 2: Lab Komputer 1 --}}
        <div class="sc-cal-room">
            <div class="fw-medium text-white">Lab. Komputer 1</div>
            <div class="fk-mono text-muted" style="font-size: 0.68rem;">R-LAB1 · 40 org</div>
        </div>
        <div class="sc-cal-cell"></div>
        <div class="sc-cal-cell"></div>
        <div class="sc-cal-cell"></div>
        <div class="sc-cal-cell">
            <div class="sc-slot sc-slot-normal">
                <span class="fk-mono">PJM-0012</span>
                <span class="sc-slot-pill">Disetujui</span>
            </div>
        </div>
    </div>

    <div class="sc-ui-footer mt-3">
        <span class="fk-mono text-muted" data-s1-log>09:00–11:00 bentrok → dialihkan ke 11:00–13:00 (Terkunci)</span>
    </div>
</div>
