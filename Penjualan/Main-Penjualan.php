<?php
$pageTitle = 'Dashboard Penjualan';
$activePage = 'penjualan';
$basePath = '../';

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/header.php';
$currentUser = 'Administrator';
// ==========================================
// FILTER PERIODE
// ==========================================

$startDate = $_GET['tanggal_awal'] ?? '2026-10-01';
$endDate   = $_GET['tanggal_akhir'] ?? '2026-10-31';

// ==========================================
// 1. DATA SALES ORDER
// ==========================================

$stmtSO = $conn->prepare("
    SELECT
        COUNT(*) AS total_so,
        COALESCE(SUM(total_rp), 0) AS nominal_so
    FROM sales_order
    WHERE inquiry_date BETWEEN :start_date AND :end_date
");

$stmtSO->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$dataSO = $stmtSO->fetch();

$salesOrderItemCount = (int) $dataSO['total_so'];
$salesOrderNominal = (float) $dataSO['nominal_so'];

// ==========================================
// 2. DATA WORK ORDER
// ==========================================

$stmtWO = $conn->prepare("
    SELECT COUNT(DISTINCT no_wo) AS total_wo
    FROM work_order
    WHERE tgl_trans_wo BETWEEN :start_date AND :end_date
");

$stmtWO->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$workOrderItemCount = (int) $stmtWO->fetchColumn();

// Nominal WO tidak tersedia pada laporan yang digunakan.
$workOrderNominal = 0;

// ==========================================
// 3. DATA MONITORING LOGISTIK
// ==========================================

$stmtLogistik = $conn->prepare("
    SELECT
        COUNT(DISTINCT CASE
            WHEN (d.tgl_kirim IS NULL
                OR DATE(d.tgl_kirim) = '0000-00-00')
            THEN d.no_do
        END) AS siap_dikirim,

        COUNT(DISTINCT CASE
            WHEN d.tgl_kirim IS NOT NULL
                AND DATE(d.tgl_kirim) <> '0000-00-00'
                AND (d.tgl_terima IS NULL
                    OR DATE(d.tgl_terima) = '0000-00-00')
            THEN d.no_do
        END) AS proses_pengiriman,

        COUNT(DISTINCT CASE
            WHEN d.tgl_terima IS NOT NULL
                AND DATE(d.tgl_terima) <> '0000-00-00'
            THEN d.no_do
        END) AS barang_diterima

    FROM status_do d
    INNER JOIN sales_order s
        ON d.no_so = s.no_so

    WHERE s.inquiry_date BETWEEN :start_date AND :end_date
");

$stmtLogistik->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$logistik = $stmtLogistik->fetch();

$logisticData = [
    [
        'label' => 'Siap Untuk Dikirim',
        'value' => (int) $logistik['siap_dikirim'],
        'percent' => 0,
        'color' => '#7066e0'
    ],
    [
        'label' => 'Proses Pengiriman',
        'value' => (int) $logistik['proses_pengiriman'],
        'percent' => 0,
        'color' => '#34d399'
    ],
    [
        'label' => 'Barang Diterima',
        'value' => (int) $logistik['barang_diterima'],
        'percent' => 0,
        'color' => '#ff8a7a'
    ]
];

$logisticTotal = array_sum(array_column($logisticData, 'value'));

foreach ($logisticData as &$item) {
    $item['percent'] = $logisticTotal > 0
        ? round(($item['value'] / $logisticTotal) * 100, 2)
        : 0;
}
unset($item);

// ==========================================
// 4. DATA GRAFIK INVOICE
// ==========================================

$stmtInvoice = $conn->prepare("
    SELECT
        DAY(tgl_final) AS hari,
        SUM(total_sudah_invoice) AS total_invoice
    FROM invoice_per_so
    WHERE tgl_final BETWEEN :start_date AND :end_date
    GROUP BY DAY(tgl_final)
    ORDER BY DAY(tgl_final)
");

$stmtInvoice->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$invoiceRows = $stmtInvoice->fetchAll();

$invoicePeriodLabels = range(1, 31);
$invoicePeriodData = array_fill(0, 31, 0);

foreach ($invoiceRows as $row) {
    $hari = (int) $row['hari'];

    if ($hari >= 1 && $hari <= 31) {
        $invoicePeriodData[$hari - 1] = (float) $row['total_invoice'];
    }
}
?>
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* =========================================
   AQUAMATE — PREMIUM SALES DASHBOARD
========================================= */

.sales-dashboard {
    position: relative;
    isolation: isolate;
    width: 100%;
    min-height: calc(100vh - 100px);
    padding: 30px 32px;
    background:
        radial-gradient(ellipse at 5% 0%, rgba(59,130,246,.13), transparent 32%),
        radial-gradient(ellipse at 95% 15%, rgba(14,165,233,.10), transparent 30%),
        linear-gradient(135deg, #edf4ff 0%, #f5f8ff 48%, #eaf2fc 100%);
}

.sales-dashboard * {
    box-sizing: border-box;
}

/* TOPBAR */

.sales-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 22px;
}

.sales-user-tag {
    color: #64748b;
    font-size: 14px;
    font-weight: 600;
}

.sales-user-tag span {
    color: #075db5;
    font-weight: 800;
}

.sales-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.sales-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 17px;
    border: 1px solid #dce7f5;
    border-radius: 11px;
    background: rgba(255,255,255,.9);
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 3px 10px rgba(30,64,110,.04);
    transition: all .25s ease;
}

.sales-btn:hover {
    transform: translateY(-2px);
    background: #eff6ff;
    color: #075db5;
    border-color: #b9d6fb;
    box-shadow: 0 6px 16px rgba(37,99,235,.10);
}

.sales-btn.primary {
    background: linear-gradient(135deg, #0878d5, #0754ad);
    color: #fff;
    border-color: transparent;
    box-shadow: 0 5px 14px rgba(8,102,198,.22);
}

.sales-btn.primary:hover {
    background: linear-gradient(135deg, #0868bd, #064895);
    color: #fff;
}

/* =========================================
   BANNER & FILTER
========================================= */

.sales-banner-card {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid #dce8f7;
    border-radius: 20px;
    margin-bottom: 24px;
    box-shadow: 0 10px 30px rgba(30,64,110,.07);
}

.sales-banner-header {
    position: relative;
    overflow: hidden;
    padding: 30px 32px;
    color: #fff;
    background:
        radial-gradient(circle at 90% 20%, rgba(255,255,255,.18), transparent 25%),
        linear-gradient(115deg, #073b78 0%, #075db5 52%, #1688e5 100%);
}

.sales-banner-header::after {
    content: "";
    position: absolute;
    width: 260px;
    height: 260px;
    right: -70px;
    bottom: -190px;
    border: 35px solid rgba(255,255,255,.09);
    border-radius: 50%;
}

.sales-banner-title {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 0 9px;
    color: #ffffff !important;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.6px;
}

.sales-banner-title i {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 12px;
    background: rgba(255,255,255,.14);
    font-size: 20px;
}

.sales-banner-desc {
    position: relative;
    z-index: 1;
    max-width: 720px;
    margin: 0;
    color: rgba(255,255,255,.88) !important;
    font-size: 13px;
    line-height: 1.7;
}

.sales-filter-body {
    padding: 22px 28px 25px;
    background: linear-gradient(135deg, #f5f9ff, #eaf3ff);
    border-top: 1px solid #dce8f7;
}

.sales-filter-title {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 15px;
    color: #334e70;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .7px;
    text-transform: uppercase;
}

.sales-filter-title i {
    color: #0878d5;
    font-size: 16px;
}

.sales-filter-form {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
}

.sales-filter-form input[type="date"] {
    height: 49px;
    flex: 1;
    min-width: 0;
    padding: 0 15px;
    border: 1px solid #d8e4f3;
    border-radius: 11px;
    background: #fff;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    transition: all .2s ease;
}

.sales-filter-form input[type="date"]:focus {
    outline: none;
    border-color: #1684df;
    box-shadow: 0 0 0 4px rgba(22,132,223,.10);
}

.sales-filter-form .separator {
    color: #7b8da5;
    font-size: 13px;
    font-weight: 700;
}

.sales-filter-submit {
    height: 49px;
    padding: 0 27px;
    border: none;
    border-radius: 11px;
    background: linear-gradient(135deg, #087bd8, #0756b0);
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 5px 13px rgba(8,102,198,.20);
    transition: all .25s ease;
}

.sales-filter-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(8,102,198,.25);
}

.sales-today {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    height: 49px;
    padding: 0 17px;
    margin: 0;
    border: 1px solid #d8e4f3;
    border-radius: 11px;
    background: #fff;
    color: #52657f;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    transition: all .2s ease;
}

.sales-today:hover {
    border-color: #a9cdf7;
    background: #f0f7ff;
}

.sales-today input {
    width: 15px;
    height: 15px;
    accent-color: #0878d5;
}

/* =========================================
   INVOICE CHART
========================================= */

.sales-invoice-card {
    position: relative;
    overflow: hidden;
    padding: 25px 28px 24px;
    margin-bottom: 24px;
    border: 1px solid #e0eaf6;
    border-radius: 20px;
    background: linear-gradient(145deg, #ffffff 0%, #fbfdff 100%);
    box-shadow: 0 9px 28px rgba(30,64,110,.065);
    transition: all .25s ease;
}

.sales-invoice-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, #0754ad, #1688e5, #69c5ff);
}

.sales-invoice-header {
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    margin-bottom: 22px;
}

.sales-invoice-title {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    margin: 0;
    color: #17365d;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.invoice-legend-symbol {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    color: #0878d5;
}

.invoice-legend-symbol .line {
    width: 20px;
    height: 3px;
    border-radius: 5px;
    background: linear-gradient(90deg, #0754ad, #36a3f5);
}

.invoice-legend-symbol .dot {
    width: 9px;
    height: 9px;
    margin-left: -14px;
    border: 2px solid #1688e5;
    border-radius: 50%;
    background: #fff;
}

.sales-line-container {
    position: relative;
    width: 100%;
    height: 290px;
}

/* =========================================
   BOTTOM CARDS
========================================= */

.sales-bottom-grid {
    display: grid;
    grid-template-columns: 1.45fr 1fr;
    gap: 22px;
    margin-bottom: 24px;
}

.sales-sub-card {
    display: flex;
    flex-direction: column;
    padding: 25px;
    border: 1px solid #e0eaf6;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 9px 28px rgba(30,64,110,.06);
    transition: transform .25s ease, box-shadow .25s ease;
}

.sales-sub-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 13px 32px rgba(30,64,110,.10);
}

.sales-sub-header {
    margin-bottom: 23px;
    text-align: center;
}

.sales-sub-title {
    margin: 0;
    color: #17365d;
    font-size: 18px;
    font-weight: 800;
}

/* OPERATIONAL METRICS */

.sales-operasional-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
    flex: 1;
}

.s-metric-box {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 165px;
    padding: 21px;
    border: 1px solid #d7e8fb;
    border-radius: 16px;
    background: linear-gradient(145deg, #f5faff, #eaf4ff);
    box-shadow: 0 4px 13px rgba(8,102,198,.045);
    transition: all .25s ease;
}

.s-metric-box::after {
    content: "";
    position: absolute;
    width: 110px;
    height: 110px;
    right: -38px;
    bottom: -52px;
    border: 17px solid rgba(8,120,213,.07);
    border-radius: 50%;
}

.s-metric-box:hover {
    transform: translateY(-4px);
    border-color: #9bc9f7;
    box-shadow: 0 10px 22px rgba(8,102,198,.12);
}

.s-box-top {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.s-box-title {
    margin: 0;
    color: #29496e;
    font-size: 15px;
    font-weight: 800;
}

.s-circle-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border: 1px solid #c8e1fc;
    border-radius: 11px;
    background: #fff;
    color: #0878d5;
    font-size: 14px;
    text-decoration: none;
    cursor: pointer;
    transition: all .2s ease;
}

.s-circle-btn:hover {
    transform: rotate(45deg);
    background: #0878d5;
    color: #fff;
}

.s-box-metric {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: baseline;
    gap: 9px;
    margin: 18px 0 12px;
}

.s-metric-num {
    color: #0754ad;
    font-size: 37px;
    font-weight: 800;
    line-height: 1;
}

.s-metric-unit {
    color: #71839b;
    font-size: 13px;
    font-weight: 700;
}

.s-box-footer {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: auto;
    color: #71839b;
    font-size: 11px;
    font-weight: 600;
}

.s-box-footer strong {
    color: #29496e;
    font-weight: 800;
}

/* LOGISTICS CHART */

.sales-pie-layout {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex: 1;
    min-height: 220px;
}

.sales-pie-wrapper {
    position: relative;
    width: 180px;
    height: 180px;
    margin: 5px 0 20px;
}

.sales-pie-legend {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: auto;
}

.sales-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
}

.sales-legend-dot {
    width: 9px;
    height: 9px;
    flex-shrink: 0;
    border-radius: 50%;
}

/* =========================================
   FOOTER
========================================= */

.sales-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 15px 22px;
    margin-top: 15px;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 13px;
    background: linear-gradient(110deg, #102b4b, #173e68);
    color: #c1d0e3;
    font-size: 11px;
}

.sales-footer .online {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #6ee7b7;
    font-weight: 800;
}

.sales-footer .online-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 9px rgba(52,211,153,.7);
}

/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 1100px) {
    .sales-bottom-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .sales-dashboard {
        padding: 17px 14px;
    }

    .sales-topbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .sales-actions {
        width: 100%;
    }

    .sales-actions .sales-btn {
        flex: 1;
    }

    .sales-banner-header {
        padding: 23px 20px;
    }

    .sales-banner-title {
        font-size: 19px;
    }

    .sales-filter-body {
        padding: 18px;
    }

    .sales-filter-form {
        flex-wrap: wrap;
    }

    .sales-filter-form input[type="date"] {
        flex: 1 1 40%;
        min-width: 120px;
    }

    .sales-filter-form .separator {
        display: none;
    }

    .sales-filter-submit,
    .sales-today {
        flex: 1 1 100%;
    }

    .sales-invoice-card,
    .sales-sub-card {
        padding: 19px;
    }

    .sales-line-container {
        height: 220px;
    }

    .sales-operasional-container {
        grid-template-columns: 1fr;
    }

    .sales-pie-wrapper {
        width: 155px;
        height: 155px;
    }

    .sales-footer {
        flex-direction: column;
        align-items: flex-start;
    }
}

/* PRINT */

@media print {
    body {
        background: #fff !important;
    }

    .sales-dashboard {
        padding: 10px;
        background: #fff;
    }

    .sales-actions,
    .sales-filter-body {
        display: none !important;
    }

    .sales-invoice-card,
    .sales-sub-card {
        box-shadow: none !important;
        break-inside: avoid;
    }

    .sales-footer {
        display: none !important;
    }
}

/* HEADER (sama dengan Pembelian & Produksi) + penyegaran konten */
.sales-dashboard { background:#f5f7fc; padding:24px 28px; }
.production-heading { display:flex; justify-content:space-between; align-items:center; gap:20px; margin-bottom:20px; }
.production-title { display:flex; align-items:center; gap:10px; }
.production-title .heading-icon { color:#0866c6; font-size:22px; display:flex; }
.production-title h1 { font-size:22px; font-weight:800; color:#25364d; margin:0; }
.production-actions { display:flex; flex-wrap:wrap; gap:9px; }
.production-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:10px 15px; border-radius:8px; border:1px solid #dce5f1; background:#fff; color:#46566d; font-size:12px; font-weight:700; cursor:pointer; transition:.2s; }
.production-btn:hover { background:#edf4ff; color:#0866c6; border-color:#bcd5f5; }
.production-btn.primary { background:#0866c6; color:#fff; border-color:#0866c6; }
.production-btn.primary:hover { background:#0754a5; border-color:#0754a5; }
.sales-banner-card, .sales-invoice-card, .sales-sub-card { background:#fff; border:1px solid #e3eaf5; border-radius:14px; box-shadow:0 4px 18px rgba(30,64,120,.06); }
.sales-invoice-card::before { display:none; }
.sales-filter-body { padding:16px 20px; background:transparent; }
.sales-filter-title { text-transform:none; letter-spacing:0; margin-bottom:10px; }
.sales-filter-form input[type="date"], .sales-filter-submit, .sales-today { height:42px; border-radius:8px; }
.sales-invoice-title, .sales-sub-title { text-align:left; justify-content:flex-start; }
.sales-invoice-header, .sales-sub-header { justify-content:flex-start; }
@media (max-width:768px) {
  .sales-dashboard { padding:16px 12px; }
  .production-heading { flex-direction:column; align-items:flex-start; }
  .production-title h1 { font-size:18px; }
  .production-actions { width:100%; }
  .production-btn { flex:1; }
}
@media print { .production-actions { display:none !important; } }

/* Filter biru langit seperti Pembelian & Produksi */
.sales-banner-card { background:#eaf2ff; border-color:#dce9fb; border-radius:15px; }
.sales-filter-form input[type="date"], .sales-today { background:#fff; }
.sales-invoice-card, .sales-sub-card { border-top:4px solid #38bdf8; }
/* Kartu order: ringkas, terang, seimbang dengan logistik */
.sales-bottom-grid { grid-template-columns:minmax(0,1fr) minmax(0,1fr); align-items:stretch; }
.sales-sub-card { min-width:0; display:flex; flex-direction:column; }
.sales-operasional-container { flex:1; grid-template-columns:1fr; grid-auto-rows:1fr; gap:16px; }
.s-metric-box { min-height:0; display:flex; flex-direction:column; justify-content:space-between; gap:14px; padding:20px 22px; background:linear-gradient(120deg,#fff 40%,#e6f4ff); border:1px solid #d6e8fb; border-left:5px solid #0ea5e9; border-radius:14px; }
.s-metric-box:hover { transform:translateY(-2px); box-shadow:0 10px 22px rgba(8,102,198,.14); }
.s-metric-box::after { display:none; }
.s-metric-box .s-box-metric { margin:0; }
.s-metric-box .s-metric-num { font-size:36px; font-weight:800; color:#0754a5; line-height:1; }
.s-metric-box .s-box-footer { margin:0; padding-top:12px; border-top:1px dashed #c5ddf5; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; }
.s-metric-box .s-box-footer > :last-child { font-size:20px; font-weight:800; color:#0b2f5c; font-variant-numeric:tabular-nums; }
@media (max-width:1100px) { .sales-bottom-grid { grid-template-columns:minmax(0,1fr); } }
.log-gauge { position:relative; height:150px; }
.log-center { position:absolute; left:0; right:0; bottom:2px; text-align:center; pointer-events:none; }
.log-center strong { display:block; font-size:30px; color:#0f766e; line-height:1.1; }
.log-center span, .log-total { font-size:12px; color:#6b7a90; }
.log-list { display:grid; gap:10px; margin-top:18px; }
.log-row { display:grid; grid-template-columns:38px 1fr auto; gap:4px 12px; align-items:center; padding:10px 12px; border:1px solid #e3eaf5; border-radius:12px; text-decoration:none; color:#25364d; transition:.2s; }
.log-row:hover, .log-row:focus-visible { border-color:var(--c); transform:translateX(3px); }
.log-row > i { grid-row:span 2; width:38px; height:38px; display:grid; place-items:center; border-radius:10px; background:var(--c); color:#fff; font-size:18px; }
.log-name { font-size:13px; font-weight:700; }
.log-row b { text-align:right; font-size:15px; }
.log-bar { height:6px; border-radius:6px; background:#edf1f8; overflow:hidden; }
.log-bar span { display:block; height:100%; background:var(--c); }
.log-row small { text-align:right; color:#6b7a90; }
.log-total { margin:12px 0 0; text-align:center; }
</style>

<!-- ==========================================
     MAIN DASHBOARD
========================================== -->

<main class="sales-dashboard">

    <!-- HEADER DASHBOARD -->
    <section class="production-heading">
        <div class="production-title">
            <div class="heading-icon"><i class="bi bi-clipboard2-data-fill"></i></div>
            <h1>Dashboard Monitoring Penjualan — AQUAMATE</h1>
        </div>
        <div class="production-actions">
            <button type="button" class="production-btn" onclick="location.reload()">
                <i class="bi bi-arrow-clockwise"></i> Refresh Data
            </button>
            <button type="button" class="production-btn" onclick="exportExcel()">
                <i class="bi bi-file-earmark-excel"></i> Export XLS
            </button>
            <button type="button" class="production-btn primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Laporan
            </button>
        </div>
    </section>

    <!-- FILTER TRANSAKSI -->
    <section class="sales-banner-card">
        <div class="sales-filter-body">
            <div class="sales-filter-title">
                <i class="bi bi-calendar3"></i>
                Periode Transaksi SO
            </div>

            <form method="GET" class="sales-filter-form">
                <input
                    type="date"
                    name="tanggal_awal"
                    id="tanggalAwal"
                    value="<?= htmlspecialchars($startDate) ?>"
                >

                <span class="separator">s/d</span>

                <input
                    type="date"
                    name="tanggal_akhir"
                    id="tanggalAkhir"
                    value="<?= htmlspecialchars($endDate) ?>"
                >

                <button type="submit" class="sales-filter-submit">
                    Tampilkan
                </button>

                <label class="sales-today">
                    <input
                        type="checkbox"
                        id="todayOnly"
                        <?= ($startDate === date('Y-m-d') && $endDate === date('Y-m-d')) ? 'checked' : '' ?>
                    >
                    <i class="bi bi-calendar-check"></i>
                    Hari Ini Saja
                </label>
            </form>
        </div>
    </section>

    <!-- ======================================
         MIDDLE SECTION: TOTAL INVOICE CHART
    ======================================= -->
    <section class="sales-invoice-card">
        <div class="sales-invoice-header">
            <h2 class="sales-invoice-title">
                <span class="invoice-legend-symbol">
                    <span class="line"></span>
                    <span class="dot"></span>
                </span>
                Total Invoice
            </h2>
        </div>

        <div class="sales-line-container">
            <canvas id="invoicePeriodChart"></canvas>
        </div>
    </section>

    <!-- ======================================
         BOTTOM SECTION: OPERASIONAL & LOGISTIK
    ======================================= -->
    <section class="sales-bottom-grid">

        <!-- Left: Monitoring Aktivitas Operasional -->
        <div class="sales-sub-card">
            <div class="sales-sub-header">
                <h3 class="sales-sub-title">Monitoring Aktivitas Operasional</h3>
            </div>

            <div class="sales-operasional-container">

                <!-- 1. Sales Order -->
                <div class="s-metric-box"
                style="cursor:pointer;"
                onclick="window.location.href='Detail-SO.php?tanggal_awal=<?= urlencode($startDate) ?>&tanggal_akhir=<?= urlencode($endDate) ?>'">
                    <div class="s-box-top">
                        <h4 class="s-box-title">Sales Order</h4>
                        <a href="Detail-SO.php?tanggal_awal=<?= urlencode($startDate) ?>&tanggal_akhir=<?= urlencode($endDate) ?>"
                    class="s-circle-btn" title="Lihat Detail Sales Order">
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                    <div class="s-box-metric">
                        <span class="s-metric-num"><?= number_format($salesOrderItemCount, 0, ',', '.') ?></span>
                        <span class="s-metric-unit">item</span>
                    </div>

                    <div class="s-box-footer">
                        <span>Total Nominal :</span>
                        <strong>Rp <?= number_format($salesOrderNominal, 0, ',', '.') ?>, 00</strong>
                    </div>
                </div>

                <!-- 2. Work Order -->
                <div class="s-metric-box"
                style="cursor:pointer;"
                onclick="window.location.href='Detail-WO.php?tanggal_awal=<?= urlencode($startDate) ?>&tanggal_akhir=<?= urlencode($endDate) ?>'">
                    <div class="s-box-top">
                        <h4 class="s-box-title">Work Order</h4>
                        <a href="Detail-WO.php?tanggal_awal=<?= urlencode($startDate) ?>&tanggal_akhir=<?= urlencode($endDate) ?>"
                        class="s-circle-btn" title="Lihat Detail Work Order">
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                    <div class="s-box-metric">
                        <span class="s-metric-num"><?= number_format($workOrderItemCount, 0, ',', '.') ?></span>
                        <span class="s-metric-unit">item</span>
                    </div>

                    <div class="s-box-footer">
                     <span>Total Work Order</span>
                        <strong><?= number_format($workOrderItemCount, 0, ',', '.') ?> WO</strong>
                    </div>
                </div>

            </div>
        </div>

        <!-- Right: Monitoring Logistik -->
        <div class="sales-sub-card">
            <div class="sales-sub-header">
                <h3 class="sales-sub-title">Monitoring Logistik</h3>
            </div>

            <?php
            $logStyle = [['#0ea5e9', 'bi-box-seam'], ['#f59e0b', 'bi-truck'], ['#10b981', 'bi-check2-circle']];
            $logTotal = array_sum(array_column($logisticData, 'value'));
            $logDone  = $logisticData[2]['percent'] ?? 0;
            ?>
            <div class="log-gauge">
                <canvas id="logisticsPieChart"></canvas>
                <div class="log-center">
                    <strong><?= htmlspecialchars((string) $logDone) ?>%</strong>
                    <span>sudah diterima</span>
                </div>
            </div>

            <div class="log-list">
                <?php foreach (array_values($logisticData) as $i => $item):
                    [$color, $icon] = $logStyle[$i % 3];
                    $link = 'Detail-Logistik.php?' . http_build_query(['tanggal_awal' => $startDate, 'tanggal_akhir' => $endDate, 'status' => $item['label']]);
                ?>
                    <a class="log-row" style="--c: <?= $color ?>" href="<?= htmlspecialchars($link) ?>">
                        <i class="bi <?= $icon ?>"></i>
                        <span class="log-name"><?= htmlspecialchars($item['label']) ?></span>
                        <b><?= number_format($item['value'], 0, ',', '.') ?></b>
                        <span class="log-bar"><span style="width: <?= (float) $item['percent'] ?>%"></span></span>
                        <small><?= htmlspecialchars((string) $item['percent']) ?>%</small>
                    </a>
                <?php endforeach; ?>
            </div>
            <p class="log-total">Total <?= number_format($logTotal, 0, ',', '.') ?> pengiriman. Klik status untuk melihat detail.</p>
        </div>
    </section>

</main>

<!-- ======================================
     JAVASCRIPT
======================================= -->
<script>
// ======================================
// CHART CONFIGURATION
// ======================================
Chart.defaults.font.family = "'DM Sans', sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = '#64748b';

// ======================================
// 1. LINE CHART: TOTAL INVOICE
// ======================================
const invoiceLabels = <?= json_encode($invoicePeriodLabels) ?>;
const invoiceData = <?= json_encode($invoicePeriodData) ?>;

const ctxInvoice = document.getElementById('invoicePeriodChart').getContext('2d');

new Chart(ctxInvoice, {
    type: 'line',
    data: {
        labels: invoiceLabels,
        datasets: [{
            label: 'Total Invoice',
            data: invoiceData,
            borderColor: '#5b52e0',
            backgroundColor: 'rgba(91, 82, 224, 0.04)',
            borderWidth: 2,
            tension: 0.2,
            fill: true,
            pointBackgroundColor: '#ffffff',
            pointBorderColor: '#5b52e0',
            pointBorderWidth: 2,
            pointRadius: 3.5,
            pointHoverRadius: 6,
            pointHoverBackgroundColor: '#5b52e0',
            pointHoverBorderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: '#1e293b',
                titleFont: { weight: 'bold', size: 12 },
                bodyFont: { size: 11 },
                padding: 10,
                cornerRadius: 8,
                callbacks: {
                    label: function(context) {
                        return ' Total Invoice: Rp ' +
                        new Intl.NumberFormat('id-ID').format(context.parsed.y);
                    }
                }
            }
        },
        scales: {
            y: {
            beginAtZero: true,
            ticks: {
        font: { size: 10 },
        callback: function(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        }
    },
                grid: {
                    color: '#e2e8f0',
                    borderDash: [3, 3],
                    drawBorder: false
                }
            },
            x: {
                ticks: {
                    font: { size: 10 }
                },
                grid: {
                    display: false,
                    drawBorder: false
                }
            }
        }
    }
});

// ======================================
// 2. PIE CHART: MONITORING LOGISTIK
// ======================================
const logisticData = <?= json_encode($logisticData) ?>;
const logValues = logisticData.map(l => l.value);
const logColors = logisticData.map(l => l.color);
const logLabels = logisticData.map(l => l.label);

// Warna grafik
(() => {
    const chart = Chart.getChart(ctxInvoice.canvas);
    const g = ctxInvoice.createLinearGradient(0, 0, 0, 300);
    g.addColorStop(0, 'rgba(8,102,198,.22)');
    g.addColorStop(1, 'rgba(8,102,198,0)');
    Object.assign(chart.data.datasets[0], {
        borderColor: '#0866c6', pointBorderColor: '#0866c6',
        pointHoverBackgroundColor: '#0866c6', backgroundColor: g,
        cubicInterpolationMode: 'monotone'
    });
    chart.update();
})();


const logTotal = logisticData.reduce((n, l) => n + Number(l.value), 0);

new Chart(document.getElementById('logisticsPieChart'), {
    type: 'doughnut',
    data: {
        labels: logisticData.map(l => l.label),
        datasets: [{
            data: logTotal ? logisticData.map(l => Number(l.value)) : [1],
            backgroundColor: logTotal ? ['#0ea5e9', '#f59e0b', '#10b981'] : ['#e5edf7'],
            borderWidth: 0,
            borderRadius: 8
        }]
    },
    options: {
        rotation: -90,
        circumference: 180,
        cutout: '76%',
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { enabled: logTotal > 0 } }
    }
});

// ======================================
// 3. FILTER HARI INI
// ======================================
const todayCheckbox = document.getElementById('todayOnly');

todayCheckbox.addEventListener('change', function() {
    if (this.checked) {
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');
        const formattedDate = `${year}-${month}-${day}`;

        document.getElementById('tanggalAwal').value = formattedDate;
        document.getElementById('tanggalAkhir').value = formattedDate;
    }
});

// ======================================
// 4. EXPORT EXCEL SEMENTARA
// ======================================
function exportExcel() {
    alert('Fitur Export Excel akan diaktifkan setelah data penjualan terhubung dengan database.');
}
// TOGGLE RIWAYAT AKTIVITAS
function toggleActivityHistory() {
    const panel = document.getElementById('activityHistoryPanel');
    const button = document.getElementById('activityToggleBtn');

    if (!panel || !button) return;

    const isHidden = panel.hidden;

    panel.hidden = !isHidden;
    button.classList.toggle('active', isHidden);

    button.setAttribute(
        'aria-expanded',
        isHidden ? 'true' : 'false'
    );
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>