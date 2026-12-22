<a href="{{ route('tenant.dasbor', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.dasbor') ? 'active' : '' }}">
    <i class="bi bi-grid"></i><span>Dasbor</span>
</a>
<a href="{{ route('tenant.jadwal.ruangan', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.jadwal.ruangan') ? 'active' : '' }}">
    <i class="bi bi-calendar3"></i><span>Jadwal Ruangan</span>
</a>
<a href="{{ route('tenant.jadwal.alat', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.jadwal.alat') ? 'active' : '' }}">
    <i class="bi bi-box-seam"></i><span>Katalog Alat</span>
</a>

<div class="fk-nav-section">Peminjaman</div>
<a href="{{ route('tenant.peminjaman.create', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.peminjaman.create') ? 'active' : '' }}">
    <i class="bi bi-plus-square"></i><span>Ajukan Peminjaman</span>
</a>
<a href="{{ route('tenant.peminjaman.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.peminjaman.index', 'tenant.peminjaman.show', 'tenant.peminjaman.edit') ? 'active' : '' }}">
    <i class="bi bi-clock-history"></i><span>Riwayat Saya</span>
</a>

@if($user->canVerify())
    <div class="fk-nav-section">Operasional Petugas</div>
    <a href="{{ route('tenant.verifikasi.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.verifikasi.*') ? 'active' : '' }}">
        <i class="bi bi-check2-square"></i><span>Verifikasi</span>
    </a>
    <a href="{{ route('tenant.pengembalian.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.pengembalian.*') ? 'active' : '' }}">
        <i class="bi bi-arrow-return-left"></i><span>Pengembalian</span>
    </a>
    <a href="{{ route('tenant.laporan.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.laporan.*') ? 'active' : '' }}">
        <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span>
    </a>
@endif

@if($user->isAdmin())
    <div class="fk-nav-section">Admin Organisasi</div>
    <a href="{{ route('tenant.ruangan.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.ruangan.*') ? 'active' : '' }}">
        <i class="bi bi-door-open"></i><span>Kelola Ruangan</span>
    </a>
    <a href="{{ route('tenant.alat.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.alat.*') ? 'active' : '' }}">
        <i class="bi bi-tools"></i><span>Kelola Alat</span>
    </a>
    <a href="{{ route('tenant.anggota.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.anggota.*') ? 'active' : '' }}">
        <i class="bi bi-people"></i><span>Kelola Anggota</span>
    </a>
    <a href="{{ route('tenant.pengaturan.edit', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.pengaturan.*') ? 'active' : '' }}">
        <i class="bi bi-sliders"></i><span>Pengaturan</span>
    </a>
    <a href="{{ route('tenant.langganan.index', $org) }}" class="fk-nav-link {{ request()->routeIs('tenant.langganan.*') ? 'active' : '' }}">
        <i class="bi bi-layers"></i><span>Langganan</span>
    </a>
@endif
