<?php
$pageTitle = 'Home';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<style>

/* =====================================================
   JUDUL "PUSAT DASHBOARD" - cute
   ===================================================== */
.section-heading {
    position: relative;
    align-items: center;
    margin: 44px 0 24px;
    padding: 18px 24px 18px 28px;
    border: 1px solid #dff0fb;
    border-radius: 20px;
    background: linear-gradient(110deg, #ffffff 0%, #f1faff 60%, #e3f4fd 100%);
    box-shadow: 0 8px 22px rgba(56, 150, 214, .10);
    overflow: hidden;
}
/* gelembung kecil dekoratif */
.section-heading::after {
    content: '';
    position: absolute; right: 190px; top: -26px;
    width: 90px; height: 90px; border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.95), rgba(143,208,247,.28) 70%);
    border: 1px solid rgba(255, 255, 255, .9);
    pointer-events: none;
}
.section-heading h2 {
    display: flex; align-items: center; gap: 10px;
    margin: 0 0 6px;
    color: #0a2a5e;
    font-size: 21px; font-weight: 800; letter-spacing: .6px;
}
/* ikon bulat kecil di depan judul */
.section-heading h2::before {
    content: '\F3E8';              /* bi-grid-fill */
    font-family: 'bootstrap-icons';
    display: grid; place-items: center;
    width: 36px; height: 36px;
    border-radius: 12px;
    color: #fff; font-size: 16px;
    background: linear-gradient(145deg, #3d8bf0, #0b4fb5);
    box-shadow: 0 6px 14px rgba(11, 79, 181, .25);
    animation: headingWiggle 3.6s ease-in-out infinite;
}
@keyframes headingWiggle {
    0%, 86%, 100% { transform: rotate(0); }
    90%           { transform: rotate(-10deg); }
    95%           { transform: rotate(8deg); }
}
.section-heading p {
    color: #5b7396; font-size: 13px; font-weight: 500;
    padding-left: 46px;            /* sejajar dengan teks judul */
}
/* indikator "Sistem siap digunakan" jadi pil */
.live-indicator {
    position: relative; z-index: 1;
    padding: 8px 15px;
    color: #0f7a5c; font-size: 11.5px; font-weight: 700;
    background: #fff;
    border: 1px solid #cdeee0;
    border-radius: 999px;
    box-shadow: 0 6px 14px rgba(50, 185, 130, .14);
}
.live-indicator span { animation: livePulse 1.8s ease-out infinite; }
@keyframes livePulse {
    0%   { box-shadow: 0 0 0 0 rgba(50, 185, 130, .5); }
    100% { box-shadow: 0 0 0 9px rgba(50, 185, 130, 0); }
}
@media (max-width: 767.98px) {
    .section-heading { align-items: flex-start; padding: 16px 18px 16px 22px; }
    .section-heading h2 { font-size: 18px; }
    .section-heading p { padding-left: 0; }
    .section-heading::after { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    .section-heading h2::before, .live-indicator span { animation: none; }
}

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

/* Kartu pusat dashboard */
.dashboard-grid .module-card { --a:#fef36c; --b:#fdfead; position:relative; overflow:hidden; isolation:isolate; display:flex; flex-direction:column; height:100%; min-height:0; padding:24px; border:0; border-radius:20px; color:#fff; background:linear-gradient(140deg,var(--a),var(--b)); box-shadow:0 10px 24px rgba(20,50,100,.16); transition:transform .25s, box-shadow .25s; }
.dashboard-grid .purchase-card { --a:#14b8a6; --b:#ECFDF1; }
.dashboard-grid .production-card { --a:#EFB9B5; --b:#FEE7E6; }
.dashboard-grid .module-card::before { content:""; position:absolute; inset:0; z-index:-1; background:radial-gradient(240px circle at var(--x,85%) var(--y,10%), rgba(255,255,255,.28), transparent 70%); }
.dashboard-grid .module-card::after { display:none; }
.dashboard-grid .module-card:hover, .dashboard-grid .module-card:focus-visible { transform:translateY(-6px); box-shadow:0 20px 36px rgba(20,50,100,.26); color:#fff; }
.dashboard-grid .module-icon { width:52px; height:52px; margin:0 0 18px; display:grid; place-items:center; border-radius:14px; background:#fff; color:var(--b); font-size:24px; }
.dashboard-grid .module-tag { display:none; }
.dashboard-grid .module-card h3 { color:#fff; margin:0 0 8px; font-size:21px; letter-spacing:0; }
.dashboard-grid .module-card p { color:rgba(255,255,255,.9); margin:0 0 16px; }
.module-chips { display:flex; flex-wrap:wrap; gap:7px; margin-bottom:20px; }
.module-chips span { padding:4px 11px; border-radius:999px; font-size:11px; font-weight:700; background:rgba(255,255,255,.18); }
.dashboard-grid .module-link { margin-top:auto; display:flex; justify-content:space-between; align-items:center; padding:11px 16px; border-radius:12px; background:#fff; color:var(--b); font-weight:700; }
.dashboard-grid .module-link i { transition:transform .25s; }
.dashboard-grid .module-card:hover .module-link i { transform:translateX(6px); }
@media (prefers-reduced-motion:reduce) { .dashboard-grid .module-card, .dashboard-grid .module-card:hover { transform:none; transition:none; } }

/* Teks gelap untuk semua kartu */
.dashboard-grid .module-card, .dashboard-grid .module-card:hover, .dashboard-grid .module-card:focus-visible, .dashboard-grid .module-card h3, .dashboard-grid .module-card p { color:#4a1f1c; }
.dashboard-grid .module-card .module-icon, .dashboard-grid .module-card .module-link { color:#8f3f39; }
.dashboard-grid .module-card .module-chips span { background:rgba(255,255,255,.55); }

/* =====================================================
   KARTU SLOGAN "Sistem Dashboard Aquamate"
   ===================================================== */
.info-strip {
    position: relative; overflow: hidden; isolation: isolate;
    gap: 22px; margin-top: 32px; padding: 28px 32px;
    border: 1px solid rgba(255, 255, 255, .85); border-radius: 22px;
    background: linear-gradient(120deg, #eaf7ff 0%, #d4eefc 50%, #bfe3f9 100%);
    box-shadow: 0 16px 36px rgba(56, 150, 214, .18);
}
.info-strip::before {
    content: ''; position: absolute; z-index: -1; right: -70px; top: -120px;
    width: 300px; height: 300px; border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, .7);
    box-shadow: 0 0 0 36px rgba(255, 255, 255, .22), 0 0 0 72px rgba(255, 255, 255, .13);
}
.info-strip::after {
    content: ''; position: absolute; z-index: -1; left: -60px; bottom: -110px;
    width: 260px; height: 260px; border-radius: 50%;
    background: radial-gradient(circle, rgba(255, 255, 255, .8), rgba(255, 255, 255, 0) 70%);
}
.info-strip-icon {
    position: relative; flex: 0 0 64px; height: 64px; border-radius: 20px;
    color: #fff; font-size: 28px;
    background: linear-gradient(145deg, #3d8bf0, #0b4fb5);
    box-shadow: 0 12px 24px rgba(11, 79, 181, .30), inset 0 1px 0 rgba(255, 255, 255, .4);
}
.info-strip-icon::after {
    content: ''; position: absolute; inset: -7px; border-radius: 26px;
    border: 2px solid rgba(21, 144, 230, .35);
    animation: stripPulse 2.6s ease-out infinite;
}
@keyframes stripPulse {
    0%   { transform: scale(.92); opacity: .9; }
    100% { transform: scale(1.18); opacity: 0; }
}
.info-strip h3 {
    margin: 0 0 10px; color: #0a2a5e;
    font-size: 21px; font-weight: 800; letter-spacing: -.4px;
}
.info-strip h3 span {
    background: linear-gradient(90deg, #0b4fb5, #1590e6);
    -webkit-background-clip: text; background-clip: text; color: transparent;
}
.info-strip p {
    margin: 0; color: #2f4a70;
    font-size: 15px; font-weight: 700;
}
.slogan-chip {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 7px 14px; border-radius: 999px;
    color: #0a2a5e; font-size: 13px; font-weight: 800;
    background: linear-gradient(135deg, var(--a), var(--b));
    box-shadow: 0 6px 14px rgba(20, 50, 100, .12);
    transition: transform .2s ease, box-shadow .2s ease;
}
.slogan-chip:hover { transform: translateY(-2px); box-shadow: 0 10px 18px rgba(20, 50, 100, .18); }
.slogan-chip i { font-size: 14px; }
.slogan-chip.beli  { --a: #14b8a6; --b: #ECFDF1; color: #0b3d38; }
.slogan-chip.jual  { --a: #fef36c; --b: #fdfead; color: #5b4a00; }
.slogan-chip.prod  { --a: #EFB9B5; --b: #FEE7E6; color: #4a1f1c; }
@media (max-width: 575.98px) {
    .info-strip { padding: 22px 20px; gap: 16px; }
    .info-strip-icon { flex-basis: 52px; height: 52px; font-size: 23px; border-radius: 16px; }
    .info-strip h3 { font-size: 18px; }
}
@media (prefers-reduced-motion: reduce) { .info-strip-icon::after { animation: none; } }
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
                <span class="module-chips"><span>Sales Order</span><span>Work Order</span><span>Logistik</span><span>Invoice</span></span>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="module-card purchase-card" href="Pembelian/Main-Pembelian.php">
                <div class="module-icon"><i class="bi bi-box-seam"></i></div>
                <span class="module-tag">PROCUREMENT</span>
                <h3>Dashboard Pembelian</h3>
                <p>Telusuri informasi pembelian, kebutuhan material, dan aktivitas pengadaan.</p>
                <span class="module-chips"><span>Purchase Request</span><span>Purchase Order</span><span>Bahan Baku</span></span>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-md-6 col-xl-4">
            <a class="module-card production-card" href="Produksi/Main-Produksi.php">
                <div class="module-icon"><i class="bi bi-gear-wide-connected"></i></div>
                <span class="module-tag">OPERATIONS</span>
                <h3>Dashboard Produksi</h3>
                <p>Pantau Work Order, permintaan dan penyerahan bahan, yield penggunaan bahan, target mesin, dan tingkat reject.</p>
                <span class="module-chips"><span>Work Order</span><span>PB</span><span>SB</span><span>Target Mesin</span><span>Reject</span></span>
                <span class="module-link">Buka dashboard <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </section>

    <section class="info-strip">
        <div class="info-strip-icon"><i class="bi bi-lightbulb"></i></div>
        <div>
            <h3>Sistem Dashboard <span>Aquamate</span></h3>
            <p>Pembelian Aman, Penjualan Nyaman, Produksi Jadi Andalan.</p>
        </div>
    </section>
</main>
<script>
// Sorotan cahaya mengikuti kursor
document.querySelectorAll('.module-card').forEach(card => card.addEventListener('pointermove', e => {
    const r = card.getBoundingClientRect();
    card.style.setProperty('--x', (e.clientX - r.left) + 'px');
    card.style.setProperty('--y', (e.clientY - r.top) + 'px');
}));
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>