<?php
// includes/bottom_nav.php
$active_page = $active_page ?? '';
?>
<nav class="bottom-nav" aria-label="Navigasi utama">
    <a href="index.php" class="nav-item tap-scale<?= $active_page === 'beranda' ? ' is-active' : '' ?>"<?= $active_page === 'beranda' ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 10.5L12 3l9 7.5"/>
            <path d="M5 9.5V20h14V9.5"/>
            <path d="M10 20v-5h4v5"/>
        </svg>
        <span>Beranda</span>
    </a>

    <div class="nav-fab-wrap">
        <button type="button" class="nav-fab tap-scale" id="btn-tambah" data-open-modal="tambah"
                aria-label="Tambah transaksi" aria-haspopup="dialog">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
        </button>
    </div>

    <a href="riwayat.php" class="nav-item tap-scale<?= $active_page === 'riwayat' ? ' is-active' : '' ?>"<?= $active_page === 'riwayat' ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 5h16v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/>
            <path d="M8 3v4M16 3v4M4 10h16"/>
            <path d="M8 14h5M8 17h8"/>
        </svg>
        <span>Riwayat</span>
    </a>
</nav>
