<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$basePath = $basePath ?? (str_contains($_SERVER['PHP_SELF'], '/pages/') ? '../' : '');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fc">
    <title><?= htmlspecialchars($pageTitle) ?> | Aquamate Indonesia Industries</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $basePath ?>assets/css/style.css" rel="stylesheet">

    <style>
    /* =====================================================
       HEADER / NAVBAR (taruh di sini agar cukup 1 file)
       ===================================================== */

    /* ---------- Bar utama ---------- */
    .aquamate-navbar {
        min-height: 80px;
        background: rgba(255, 255, 255, .9);
        -webkit-backdrop-filter: saturate(180%) blur(14px);
        backdrop-filter: saturate(180%) blur(14px);
        box-shadow: 0 10px 32px rgba(25, 48, 86, .07);
        border-bottom: 2px solid transparent;
        border-image: linear-gradient(90deg,
            rgba(22, 139, 234, 0) 0%,
            rgba(22, 139, 234, .55) 25%,
            rgba(71, 121, 223, .55) 60%,
            rgba(136, 100, 213, .45) 85%,
            rgba(136, 100, 213, 0) 100%) 1;
    }
    .aquamate-navbar .nav-container { padding: 0 4.2%; }

    /* ---------- Logo ---------- */
    .aquamate-brand { display: flex; align-items: center; gap: 12px; margin-right: 8px; text-decoration: none; transition: opacity .2s ease, transform .2s ease; }
    .aquamate-brand:hover { opacity: .9; transform: translateY(-1px); }
    .aquamate-brand .brand-mark {
        width: 44px; height: 44px; display: grid; place-items: center; flex: 0 0 44px;
        color: #fff; font-size: 22px; border-radius: 14px;
        background: linear-gradient(145deg, #5c8df0, #2855b2);
        box-shadow: 0 8px 18px rgba(49, 94, 190, .28), inset 0 1px 0 rgba(255,255,255,.35);
    }
    .aquamate-brand .brand-word {
        font-family: 'Manrope', sans-serif;
        font-size: 18px; font-weight: 800; line-height: 1.05; letter-spacing: 1.5px;
        background: linear-gradient(90deg, #1f4fae, #2b8cf0);
        -webkit-background-clip: text; background-clip: text; color: transparent;
    }
    .aquamate-brand .brand-word small {
        display: block; margin-top: 5px;
        font-family: 'DM Sans', sans-serif; font-size: 8.5px; font-weight: 700; letter-spacing: 1.8px;
        -webkit-text-fill-color: #8693a8; color: #8693a8;
    }

    /* ---------- Menu (wadah pil) ---------- */
    .aquamate-navbar .nav-links {
        align-items: center; gap: 3px; padding: 5px;
        background: #f2f5fb; border: 1px solid #e8edf6; border-radius: 16px;
    }
    .aquamate-navbar .nav-links .nav-link {
        display: flex; align-items: center; gap: 8px;
        padding: 9px 16px !important;
        color: #66758d; font-size: 13.5px; font-weight: 600; border-radius: 12px;
        transition: color .2s ease, background .2s ease, box-shadow .2s ease;
    }
    .aquamate-navbar .nav-links .nav-link i { font-size: 16px; color: #93a2ba; transition: color .2s ease; }
    .aquamate-navbar .nav-links .nav-link:hover { color: #2858b8; background: rgba(255,255,255,.75); }
    .aquamate-navbar .nav-links .nav-link:hover i { color: #2858b8; }
    .aquamate-navbar .nav-links .nav-link.active {
        color: #1f4fae; background: #fff;
        box-shadow: 0 4px 12px rgba(40, 88, 184, .13), 0 0 0 1px #e1eafa;
    }
    .aquamate-navbar .nav-links .nav-link.active i { color: #2858b8; }

    /* ---------- Tombol Import Data ---------- */
    .nav-import {
        display: inline-flex; align-items: center; justify-content: center; gap: 9px;
        padding: 12px 22px; border-radius: 13px; white-space: nowrap;
        color: #fff; font-size: 13.5px; font-weight: 700; text-decoration: none;
        background: linear-gradient(135deg, #2b8cf0 0%, #0866c6 100%);
        box-shadow: 0 8px 20px rgba(8, 102, 198, .28), inset 0 1px 0 rgba(255,255,255,.25);
        transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
    }
    .nav-import i { font-size: 16px; }
    .nav-import:hover {
        color: #fff; transform: translateY(-2px);
        background: linear-gradient(135deg, #1f7fe3 0%, #0754a3 100%);
        box-shadow: 0 12px 26px rgba(8, 102, 198, .36), inset 0 1px 0 rgba(255,255,255,.25);
    }
    .nav-import.active {
        color: #fff; background: linear-gradient(135deg, #1f7fe3 0%, #0754a3 100%);
        box-shadow: 0 0 0 4px rgba(8, 102, 198, .16), 0 8px 20px rgba(8, 102, 198, .30);
    }

    /* ---------- Tombol hamburger ---------- */
    .aquamate-navbar .nav-toggle { padding: 8px 11px; border-radius: 11px; background: #f1f5ff; border: 0; box-shadow: none !important; }

    /* ---------- Mobile ---------- */
    @media (max-width: 991.98px) {
        .aquamate-navbar { background: #fff; -webkit-backdrop-filter: none; backdrop-filter: none; }
        .aquamate-navbar .nav-container { padding: 10px 5%; }
        .aquamate-navbar .nav-links { margin: 14px 0 0 !important; align-items: stretch; flex-direction: column; }
        .aquamate-navbar .nav-links .nav-link { padding: 12px 14px !important; }
        .nav-import { width: 100%; margin: 12px 0 8px; }
    }
    </style>
</head>

<body>
<nav class="navbar navbar-expand-lg aquamate-navbar sticky-top">
    <div class="container-fluid nav-container">

        <a class="navbar-brand aquamate-brand" href="<?= $basePath ?>index.php" aria-label="Aquamate Home">
            <span class="brand-mark" aria-hidden="true">
                <!-- Ikon lembar kaca dengan kilau pantulan -->
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none">
                    <rect x="4.5" y="3.5" width="15" height="17" rx="2.5" fill="rgba(255,255,255,.22)" stroke="#fff" stroke-width="1.6"/>
                    <path d="M8 16.5 L14 7" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M11.5 17 L15.5 10.5" stroke="#fff" stroke-opacity=".7" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-word">AQUAMATE<small>INDONESIA INDUSTRIES</small></span>
        </a>

        <button class="navbar-toggler nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">

            <!-- Menu utama (tengah) -->
            <ul class="navbar-nav mx-auto nav-links">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>"
                       href="<?= $basePath ?>index.php">
                        <i class="bi bi-house-door"></i> Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'penjualan' ? 'active' : '' ?>"
                       href="<?= $basePath ?>Penjualan/Main-Penjualan.php">
                        <i class="bi bi-graph-up-arrow"></i> Dashboard Penjualan
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'pembelian' ? 'active' : '' ?>"
                       href="<?= $basePath ?>Pembelian/Main-Pembelian.php">
                        <i class="bi bi-box-seam"></i> Dashboard Pembelian
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'produksi' ? 'active' : '' ?>"
                       href="<?= $basePath ?>Produksi/Main-Produksi.php">
                        <i class="bi bi-gear"></i> Dashboard Produksi
                    </a>
                </li>
            </ul>

            <!-- Import Data (kanan) -->
            <a class="nav-import <?= $activePage === 'import' ? 'active' : '' ?>"
               href="<?= $basePath ?>import-data.php">
                <i class="bi bi-cloud-arrow-up-fill"></i> Import Data
            </a>

        </div>
    </div>
</nav>