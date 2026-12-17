<?php
$pageTitle = 'Home';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<style>
/* =====================================================
   BANNER SELAMAT DATANG - sky blue + teks biru tua
   ===================================================== */
.welcome-panel {
    min-height: 350px;
    color: #0b2a5e;
    background: linear-gradient(135deg, #eaf7ff 0%, #c6e8fb 45%, #8fd0f7 100%);
    border: 1px solid rgba(255, 255, 255, .75);
    box-shadow: 0 22px 50px rgba(56, 150, 214, .22);
}
/* lingkaran dekoratif kanan atas */
.welcome-panel:after {
    border: 1px solid rgba(255, 255, 255, .6);
    box-shadow: 0 0 0 45px rgba(255, 255, 255, .20), 0 0 0 90px rgba(255, 255, 255, .12);
}
/* cahaya lembut kiri bawah */
.welcome-panel:before {
    content: '';
    position: absolute;
    left: -90px; bottom: -130px;
    width: 380px; height: 380px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255, 255, 255, .85), rgba(255, 255, 255, 0) 70%);
    z-index: 0;
}

/* gelombang bawah */
.hero-wave {
    position: absolute; left: 0; right: 0; bottom: 0;
    width: 100%; height: 90px; z-index: 1; pointer-events: none;
}

/* gelembung air */
.bubble {
    position: absolute; border-radius: 50%; z-index: 1; pointer-events: none;
    background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.95), rgba(255,255,255,.35) 60%, rgba(255,255,255,.12));
    border: 1px solid rgba(255, 255, 255, .8);
    animation: bubbleFloat 7s ease-in-out infinite;
}
.bubble.b1 { width: 26px; height: 26px; left: 46%; top: 22%; animation-delay: 0s; }
.bubble.b2 { width: 14px; height: 14px; left: 54%; top: 58%; animation-delay: 1.4s; }
.bubble.b3 { width: 38px; height: 38px; left: 38%; bottom: 14%; animation-delay: 2.6s; }
.bubble.b4 { width: 18px; height: 18px; right: 30%; top: 14%; animation-delay: .8s; }
@keyframes bubbleFloat {
    0%, 100% { transform: translateY(0); }
    50%      { transform: translateY(-16px); }
}

/* teks */
.welcome-copy { max-width: 640px; }
.welcome-copy .eyebrow {
    padding: 7px 14px;
    color: #0b4a9a;
    font-size: 10.5px; letter-spacing: 1.7px;
    background: rgba(255, 255, 255, .78);
    border-radius: 30px;
    box-shadow: 0 6px 16px rgba(30, 110, 180, .12);
}
.welcome-copy h1 {
    margin: 20px 0 14px;
    color: #0a2a5e;
    font-size: clamp(32px, 4.2vw, 50px);
    line-height: 1.1;
    letter-spacing: -1.6px;
}
.welcome-copy h1 .hero-accent {
    background: linear-gradient(90deg, #0b4fb5, #1590e6);
    -webkit-background-clip: text; background-clip: text;
    color: transparent;
}
.welcome-copy p { color: #2f4a70; font-size: 15px; line-height: 1.8; margin-bottom: 26px; }

/* tombol akses cepat */
.hero-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.hero-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 11px 17px;
    color: #0a2a5e; font-size: 12.5px; font-weight: 700; text-decoration: none;
    background: rgba(255, 255, 255, .85);
    border: 1px solid rgba(255, 255, 255, .9);
    border-radius: 12px;
    box-shadow: 0 8px 18px rgba(30, 110, 180, .12);
    transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
}
.hero-btn i { font-size: 15px; }
.hero-btn.c-blue i   { color: #2f6fd6; }
.hero-btn.c-teal i   { color: #15998a; }
.hero-btn.c-purple i { color: #7c5bd0; }
.hero-btn:hover {
    color: #0a2a5e; background: #fff;
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(30, 110, 180, .2);
}

/* kartu logo kanan */
.welcome-art .orbit-one, .welcome-art .orbit-two { border-color: rgba(11, 92, 199, .22); }
.welcome-art .art-glass {
    background: rgba(255, 255, 255, .94);
    border-radius: 26px;
    box-shadow: 0 22px 44px rgba(11, 70, 140, .18), inset 0 0 0 1px rgba(255, 255, 255, .9);
}
.welcome-art .art-dot { background: #1590e6; box-shadow: 0 0 20px rgba(21, 144, 230, .7); }

.welcome-copy, .welcome-art { z-index: 2; }

@media (max-width: 575.98px) {
    .welcome-panel { min-height: 380px; }
    .welcome-copy p { font-size: 13px; }
    .welcome-art { opacity: .25; }
    .hero-btn { padding: 10px 13px; }
}
</style>

<main class="container-fluid page-shell">
    <section class="welcome-panel">

        <span class="bubble b1"></span>
        <span class="bubble b2"></span>
        <span class="bubble b3"></span>
        <span class="bubble b4"></span>

        <svg class="hero-wave" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
            <path fill="rgba(255,255,255,.35)" d="M0,64 C240,110 480,10 720,50 C960,90 1200,30 1440,70 L1440,120 L0,120 Z"/>
            <path fill="rgba(255,255,255,.55)" d="M0,88 C260,50 520,120 780,84 C1040,48 1240,100 1440,80 L1440,120 L0,120 Z"/>
        </svg>

        <div class="welcome-copy">
            <span class="eyebrow"><i class="bi bi-stars"></i> AQUAMATE BUSINESS INTELLIGENCE</span>
            <h1>Selamat datang di <span class="hero-accent">Aquamate.</span></h1>
            <p>Pusat informasi operasional untuk membantu memantau aktivitas penjualan, pembelian, dan produksi dalam satu tempat.</p>

            <div class="hero-actions">
                <a class="hero-btn c-blue" href="Penjualan/Main-Penjualan.php"><i class="bi bi-graph-up-arrow"></i> Penjualan</a>
                <a class="hero-btn c-teal" href="Pembelian/Main-Pembelian.php"><i class="bi bi-box-seam"></i> Pembelian</a>
                <a class="hero-btn c-purple" href="Produksi/Main-Produksi.php"><i class="bi bi-gear-wide-connected"></i> Produksi</a>
            </div>
        </div>

        <div class="welcome-art" aria-hidden="true">
            <div class="art-orbit orbit-one"></div>
            <div class="art-orbit orbit-two"></div>
                <img
                    src="https://images.squarespace-cdn.com/content/v1/686dcb511f1eac53aee09c48/e5d6d21d-bda0-415b-94fe-5b808a9aa30f/Untitled+design.png"
                    alt="Logo Aquamate"
                    class="aquamate-logo"
                >
            <span class="art-dot dot-one"></span><span class="art-dot dot-two"></span>
        </div>
    </section>

    <div class="section-heading">
        <div>
            <h2>PUSAT DASHBOARD</h2>
            <p>Pilih dashboard yang ingin Anda lihat.</p>
        </div>
        <span class="live-indicator"><span></span> Sistem siap digunakan</span>
    </div>

    <section class="row g-4 dashboard-grid">
        <div class="col-md-6 col-xl-4">
            <a class="module-card sales-card" href="Penjualan/Main-Penjualan.php">
                <div class="module-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <span class="module-tag">COMMERCIAL</span>
                <h3>Dashboard Penjualan</h3>
                <p>Pantau aktivitas penjualan, pesanan pelanggan, dan perkembangan transaksi.</p>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="module-card purchase-card" href="Pembelian/Main-Pembelian.php">
                <div class="module-icon"><i class="bi bi-box-seam"></i></div>
                <span class="module-tag">PROCUREMENT</span>
                <h3>Dashboard Pembelian</h3>
                <p>Telusuri informasi pembelian, kebutuhan material, dan aktivitas pengadaan.</p>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="module-card production-card" href="Produksi/Main-Produksi.php">
                <div class="module-icon"><i class="bi bi-gear-wide-connected"></i></div>
                <span class="module-tag">OPERATIONS</span>
                <h3>Dashboard Produksi</h3>
                <p>Memantau keseluruhan proses produksi mulai dari Work Order, permintaan dan penyerahan bahan, 
                    hingga progres produksi, pencapaian target setiap mesin, serta tingkat reject secara terintegrasi.</p>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </section>

    <section class="info-strip">
        <div class="info-strip-icon"><i class="bi bi-lightbulb"></i></div>
        <div>
            <h3>Sistem Dashboard Aquamate</h3>
            <p>Pembelian Aman, Penjualan Nyaman, Produksi Jadi Andalan.</p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>