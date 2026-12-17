<?php
// includes/header.php
$page_title = $page_title ?? 'DompetKu';
$active_page = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F766E">
    <meta name="description" content="DompetKu — catatan keuangan pribadi yang ringan dan cepat.">
    <title><?= e($page_title) ?> · DompetKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body>
<div class="app">
    <header class="topbar">
        <a class="brand" href="index.php" aria-label="DompetKu — kembali ke beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5z"/>
                    <path d="M16 12h5"/>
                    <circle cx="16.5" cy="12" r="0.6" fill="currentColor"/>
                </svg>
            </span>
            <span class="brand-copy">
                <span class="brand-name">DompetKu</span>
                <span class="brand-tagline">Catatan keuangan pribadi</span>
            </span>
        </a>
        <span class="brand-badge">v1.0</span>
    </header>

    <main class="app-main" id="konten">
