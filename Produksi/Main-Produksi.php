<?php
$pageTitle = 'Dashboard Produksi';
$activePage = 'produksi';
$basePath = '../';

require_once __DIR__ . '/data-produksi.php';
require_once __DIR__ . '/../includes/header.php';

// Filter tanggal
$startDate = $_GET['tanggal_awal'] ?? date('Y-m-01');
$endDate = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi format tanggal
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d');
}
?>

<!-- Chart.js -->
<!-- defer: halaman tampil dulu, Chart.js dimuat tanpa memblokir render.
     Aman karena semua pemakaian Chart ada di dalam DOMContentLoaded / fungsi. -->
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>

<!-- CSS Dashboard Produksi -->
<link rel="stylesheet" href="Prod.css?v=<?= @filemtime(__DIR__ . '/Prod.css') ?: time() ?>">

<style>
/* ==================================================
   PENYELARASAN GAYA DENGAN DASHBOARD PENJUALAN
   (hanya tampilan; isi/informasi tidak berubah)
================================================== */

/* Header: ikon + judul + tombol sama dengan Penjualan */
.production-dashboard {
    background: #f5f7fc;
    padding: 24px 28px;
}

/* Filter: kartu biru langit, input 42px & radius 8 */
.production-filter {
    background: #eaf2ff;
    border: 1px solid #dce9fb;
    border-radius: 15px;
    padding: 16px 20px;
}

.production-filter-title {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 10px;
    text-transform: none;
    letter-spacing: 0;
    color: #334e70;
    font-size: 12px;
    font-weight: 800;
}

.production-filter-title i {
    margin-right: 0;
    color: #0878d5;
    font-size: 16px;
}

.production-filter-form input[type="date"],
.production-filter-submit,
.production-today {
    height: 42px;
    border-radius: 8px;
}

.production-filter-form input[type="date"] {
    border: 1px solid #d8e4f3;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    transition: all .2s ease;
}

.production-filter-form input[type="date"]:focus {
    border-color: #1684df;
    box-shadow: 0 0 0 4px rgba(22, 132, 223, .10);
}

.production-filter-form .separator {
    color: #7b8da5;
    font-weight: 700;
}

.production-filter-submit {
    font-size: 12px;
    font-weight: 800;
    padding: 0 27px;
}

.production-today {
    border: 1px solid #d8e4f3;
    color: #52657f;
    font-size: 12px;
    font-weight: 700;
    transition: all .2s ease;
}

.production-today:hover {
    border-color: #a9cdf7;
    background: #f0f7ff;
}

/* Kartu: putih, border tipis, sudut 14, bar atas 4px, hover naik */
.production-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf5;
    border-top: 4px solid #38bdf8;
    border-radius: 14px;
    padding: 22px 24px;
    box-shadow: 0 4px 18px rgba(30, 64, 120, .06);
    transition: transform .25s ease, box-shadow .25s ease;
}

.production-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 13px 32px rgba(30, 64, 110, .10);
}

/* Pilihan warna kartu tetap (biru / hijau / oranye), kini sebagai bar atas */
.production-card.blue-outline {
    border-color: #e3eaf5;
    border-top-color: #0875d1;
}

.production-card.green-outline {
    border-color: #e3eaf5;
    border-top-color: #00b77a;
}

.production-card.orange-outline {
    border-color: #e3eaf5;
    border-top-color: #ff925c;
}

/* Judul kartu: rata kiri, tanpa garis, huruf seperti Penjualan */
.production-card-heading {
    border-bottom: none;
    padding-bottom: 0;
    margin-bottom: 18px;
}

.production-card-heading h3 {
    color: #17365d;
    font-size: 15px;
    letter-spacing: 0;
}

/* Isi kartu ringkasan & rasio: kotak bergaya "metric box" Penjualan */
.production-donut-content {
    padding: 16px 18px;
    border: 1px solid #d6e8fb;
    border-radius: 14px;
    background: linear-gradient(120deg, #ffffff 40%, #e6f4ff);
}

.blue-outline .production-donut-content {
    border-left: 5px solid #0875d1;
}

.green-outline .production-donut-content {
    border-left: 5px solid #00b77a;
    background: linear-gradient(120deg, #ffffff 40%, #e4f8ef);
    border-color: #d3efe3;
    border-left-color: #00b77a;
}

.production-ratio-content {
    padding: 16px 18px;
    border: 1px solid #ffe3d1;
    border-left: 5px solid #ff925c;
    border-radius: 14px;
    background: linear-gradient(120deg, #ffffff 40%, #fff0e5);
}

.production-ratio-card .production-ratio-detail {
    border-radius: 14px;
    border: 1px solid #ffe3d1;
    border-left: 5px solid #ff925c;
    background: linear-gradient(120deg, #ffffff 40%, #fff7f0);
    padding: 12px 18px;
    margin-top: 14px;
}

.production-total,
.production-target,
.production-average {
    border-radius: 999px;
}

.production-donut-center strong {
    color: #0754a5;
}

.production-ratio-card .production-ratio-detail strong {
    color: #17365d;
}

/* Kartu grafik pencapaian & reject: palet #FEE7E6 yang serasi */
.production-chart-card {
    border-top-color: #f4a6a0;
}

.production-chart-icon,
.production-chart-icon.danger {
    background: #FEE7E6;
    color: #d9534f;
}

.production-average,
.production-average.danger {
    background: #FEE7E6;
    color: #b8423d;
}

.production-chart-container {
    background: #ffffff;
    border: 1px solid #fbd3d0;
    border-radius: 12px;
    background-image: linear-gradient(180deg, rgba(254, 231, 230, .28), rgba(254, 231, 230, 0) 60%);
}

/* Footer catatan di bawah grafik: nada netral */
.production-chart-card > div[style*="font-size:12px"] {
    color: #8a6d00;
}

@media (max-width: 650px) {
    .production-dashboard {
        padding: 16px 12px;
    }

    .production-card {
        padding: 18px 16px;
    }

    .production-donut-content,
    .production-ratio-content {
        padding: 14px;
    }
}

@media print {
    .production-card {
        transform: none;
        box-shadow: none;
    }
}

</style>

<main class="production-dashboard">

    <!-- ==================================================
         HEADER DASHBOARD
    =================================================== -->

    <section class="production-heading">

        <div class="production-heading-info">
            <div class="production-title">

                <div class="heading-icon">
                    <i class="bi bi-clipboard2-data-fill"></i>
                </div>

                <h1>Dashboard Laporan Produksi — AQUAMATE</h1>

            </div>
        </div>

        <div class="production-actions">

            <button
                type="button"
                class="production-btn"
                onclick="location.reload()"
            >
                <i class="bi bi-arrow-clockwise"></i>
                Refresh Data
            </button>

            <button
                type="button"
                class="production-btn"
                onclick="exportExcel()"
            >
                <i class="bi bi-file-earmark-excel"></i>
                Export XLS
            </button>

            <button
                type="button"
                class="production-btn primary"
                onclick="window.print()"
            >
                <i class="bi bi-printer"></i>
                Print Laporan
            </button>

        </div>

    </section>


    <!-- ==================================================
         FILTER PERIODE
    =================================================== -->

    <section class="production-filter">

        <div class="production-filter-title">
            <i class="bi bi-calendar3"></i>
            Periode Tanggal Transaksi
        </div>

        <form method="GET" class="production-filter-form">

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

            <button
                type="submit"
                class="production-filter-submit"
            >
                Tampilkan
            </button>

            <label class="production-today">

                <input
                    type="checkbox"
                    id="todayOnly"
                    <?= (
                        $startDate === date('Y-m-d') &&
                        $endDate === date('Y-m-d')
                    ) ? 'checked' : '' ?>
                >

                <i class="bi bi-calendar-check"></i>
                Hari Ini Saja

            </label>

        </form>

    </section>


    <!-- ==================================================
         GRID KARTU DASHBOARD
    =================================================== -->

    <section class="production-grid">

        <!-- ==============================================
             1. WO BELUM DIOPTIMASI
        =============================================== -->

        <div class="production-card production-summary-card blue-outline">

            <div class="production-card-heading">

                <h3>
                    <i class="bi bi-clipboard-data"></i>
                    WO BELUM DIOPTIMASI
                </h3>

                <span class="production-total">
                    Total:
                    <?= number_format($woTotal, 0, ',', '.') ?>
                    WO
                </span>

            </div>

            <div class="production-donut-content">

                <div class="production-donut-wrap">

                    <canvas id="woChart"></canvas>

                    <div class="production-donut-center">

                        <strong>
                            <?= number_format($woTotal, 0, ',', '.') ?>
                        </strong>

                        <span>WO</span>

                    </div>

                </div>

                <div class="production-legend">

                    <?php foreach ($woData as $item): ?>

                        <?php
                        $percentage = $woTotal > 0
                            ? round(($item['value'] / $woTotal) * 100)
                            : 0;
                        ?>

                        <div class="production-legend-item">

                            <span
                                class="production-legend-dot"
                                style="background: <?= htmlspecialchars($item['color']) ?>"
                            ></span>

                            <span class="production-legend-label">
                                <?= htmlspecialchars($item['label']) ?>
                            </span>

                            <span class="production-legend-value">
                                <?= number_format($item['value'], 0, ',', '.') ?>
                            </span>

                            <span class="production-legend-percent">
                                (<?= $percentage ?>%)
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>


        <!-- ==============================================
             2. PERMINTAAN DAN PENYERAHAN BAHAN
        =============================================== -->

        <div class="production-card production-summary-card green-outline">

            <div class="production-card-heading">

                <h3>
                    <i class="bi bi-box-seam"></i>
                    PERMINTAAN & PENYERAHAN BAHAN
                </h3>

                <span class="production-total green">
                    Total:
                    <?= number_format($pbTotal, 0, ',', '.') ?>
                    PB
                </span>

            </div>

            <div class="production-donut-content">

                <div class="production-donut-wrap">

                    <canvas id="pbChart"></canvas>

                    <div class="production-donut-center">

                        <strong>
                            <?= number_format($pbTotal, 0, ',', '.') ?>
                        </strong>

                        <span>PB</span>

                    </div>

                </div>

                <div class="production-legend">

                    <?php foreach ($pbData as $item): ?>

                        <?php
                        $percentage = $pbTotal > 0
                            ? round(($item['value'] / $pbTotal) * 100)
                            : 0;
                        ?>

                        <div class="production-legend-item">

                            <span
                                class="production-legend-dot"
                                style="background: <?= htmlspecialchars($item['color']) ?>"
                            ></span>

                            <span class="production-legend-label">
                                <?= htmlspecialchars($item['label']) ?>
                            </span>

                            <span class="production-legend-value">
                                <?= number_format($item['value'], 0, ',', '.') ?>
                            </span>

                            <span class="production-legend-percent">
                                (<?= $percentage ?>%)
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>


        <!-- ==============================================
             3. RASIO PENGGUNAAN BAHAN
        =============================================== -->

        <div class="production-card production-ratio-card orange-outline">

            <div class="production-card-heading">
                <h3>
                    <i class="bi bi-calculator"></i>
                    RASIO PENGGUNAAN BAHAN
                </h3>

                <span class="production-target">
                    Target ≤ 1.20
                </span>
            </div>

            <div class="production-ratio-content">

                <div>

                    <div class="production-ratio-main">

                        <span class="production-ratio-number">
                            <?= number_format($rasio, 2, ',', '.') ?>
                        </span>

                        <span class="production-efficiency">
                            <?php if ($statusRasio === 'Efisien'): ?>
                                <i class="bi bi-check-circle"></i>
                            <?php else: ?>
                                <i class="bi bi-exclamation-circle"></i>
                            <?php endif; ?>

                            <?= htmlspecialchars($statusRasio) ?>
                            (Yield <?= number_format($yield, 1, ',', '.') ?>%)
                        </span>

                    </div>

                    <div class="production-ratio-description">
                        Rasio = Luas Bahan (m²) ÷ Luas Potong (m²)
                    </div>

                </div>

            </div>

            <div class="production-ratio-detail"
                onclick="openRatioModal()"
                onmouseenter="this.style.backgroundColor='#ffdfc7'; this.style.borderColor='#fb923c';"
                onmouseleave="this.style.backgroundColor='#fff7f1'; this.style.borderColor='#ffeadc';"
                style="cursor: pointer; transition: background-color 0.2s ease, border-color 0.2s ease;"
                title="Klik untuk melihat detail rasio penggunaan bahan">

                <div>
                    <span>Jml Bahan:</span>
                    <strong>
                        <?= number_format($luasBahan, 2, ',', '.') ?> m²
                    </strong>
                </div>

                <div>
                    <span>Jml Potong:</span>
                    <strong>
                        <?= number_format($luasPotong, 2, ',', '.') ?> m²
                    </strong>
                </div>

                <div>
                    <span>Offcut/Trim:</span>
                    <strong>
                        <?= number_format($offcut, 2, ',', '.') ?> m²
                    </strong>
                </div>

            </div>

        </div>


        <!-- ==============================================
             4. GRAFIK PENCAPAIAN PRODUKSI
        =============================================== -->

        <div class="production-card production-chart-card">

            <div class="production-card-heading">

                <h3 class="production-chart-title">

                    <span class="production-chart-icon">
                        <i class="bi bi-bar-chart-fill"></i>
                    </span>

                    Grafik % Pencapaian Produksi / Kapasitas

                </h3>

                <span class="production-average">
                    Rata-rata: <?= number_format($pencapaianAvg, 1, ',', '.') ?>%
                </span>

            </div>

            <div class="production-chart-container">
                <canvas id="productionChart"></canvas>
            </div>

            <?php if (!$pencapaianSiap): ?>
                <div style="margin-top:10px;font-size:12px;color:#8a6d00;">
                    Kapasitas mesin belum diisi (file kapasitas-mesin.php).
                </div>
            <?php elseif ($kapasitasPerkiraan): ?>
                <div style="margin-top:10px;font-size:12px;color:#8a6d00;">
                    Dihitung atas <?= (int)$hariKerja ?> hari kerja (Senin–Sabtu).
                </div>
            <?php endif; ?>

        </div>


        <!-- ==============================================
             5. GRAFIK REJECT MESIN
        =============================================== -->

        <div class="production-card production-chart-card">

            <div class="production-card-heading">

                <h3 class="production-chart-title">

                    <span class="production-chart-icon danger">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </span>

                    Grafik % Reject Mesin

                </h3>

                <span class="production-average danger">
                    Rata-rata: <?= number_format($rejectAvg, 1, ',', '.') ?>%
                </span>

            </div>

            <div class="production-chart-container">
                <canvas id="rejectChart"></canvas>
            </div>

        </div>

    </section>

</main>


<!-- ==================================================
     POPUP CARD 
================================================== -->

<?php
require_once __DIR__ . '/POPCARD1.php';
require_once __DIR__ . '/POPCARD2.php';
require_once __DIR__ . '/POPCARD3.php';
require_once __DIR__ . '/PopCard4.php';
require_once __DIR__ . '/PopCard5.php';
?>



<!-- ==================================================
     JAVASCRIPT DASHBOARD PRODUKSI
================================================== -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // DATA DARI PHP
    // ======================================

    // Kode mesin di database, urutannya sama dengan label grafik (dipakai popup klik bar)
    const mesinKode  = <?= json_encode($mesinKode) ?>;
    const mesinLabel = <?= json_encode($mesinLabel) ?>;

    const woValues = <?= json_encode(array_column($woData, 'value')) ?>;
    const woColors = <?= json_encode(array_column($woData, 'color')) ?>;
    const woLabels = <?= json_encode(array_column($woData, 'label')) ?>;

    const pbValues = <?= json_encode(array_column($pbData, 'value')) ?>;
    const pbColors = <?= json_encode(array_column($pbData, 'color')) ?>;
    const pbLabels = <?= json_encode(array_column($pbData, 'label')) ?>;


    // ======================================
    // KONFIGURASI UMUM CHART
    // ======================================

    Chart.defaults.font.family = "'DM Sans', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#65738a';


    // ======================================
    // FUNGSI DONUT CHART
    // ======================================
    // onSliceClick hanya dijalankan jika
    // callback diberikan pada chart tersebut.
    // Jadi PB tidak membuka popup WO.

    function createDonutChart(
        elementId,
        labels,
        values,
        colors,
        onSliceClick = null
    ) {

        const canvas = document.getElementById(elementId);

        if (!canvas) {
            return;
        }

        return new Chart(canvas, {

            type: 'doughnut',

            data: {
                labels: labels,

                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: 0,
                    hoverOffset: 8,
                    spacing: 2,
                    borderRadius: 6
                }]
            },

            options: {

                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',

                onClick: function (event, elements, chart) {

                    if (
                        elements.length > 0 &&
                        typeof onSliceClick === 'function'
                    ) {

                        const index = elements[0].index;
                        const kategori = chart.data.labels[index];

                        onSliceClick(kategori);
                    }

                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        enabled: true
                    }

                }

            }

        });

    }


    // ======================================
    // JALANKAN DONUT CHART
    // ======================================

    // Card 1: klik irisan membuka popup detail WO
    createDonutChart(
        'woChart',
        woLabels,
        woValues,
        woColors,
        openWODetail
    );

    // Card 2: klik irisan membuka popup detail PB-SB
    createDonutChart(
        'pbChart',
        pbLabels,
        pbValues,
        pbColors,
        openPBDetail
    );


    // ======================================
    // GRAFIK PENCAPAIAN PRODUKSI
    // ======================================

    const productionCanvas = document.getElementById('productionChart');

    if (productionCanvas) {

        new Chart(productionCanvas, {

            type: 'bar',

            data: {

                labels: <?= json_encode($mesinLabel) ?>,

                datasets: [{

                    label: 'Pencapaian Produksi',

                    data: <?= json_encode($pencapaianValues) ?>,

                    backgroundColor: '#FEE7E6',
                    borderColor: '#f4a6a0',
                    borderWidth: 1.5,
                    hoverBackgroundColor: '#fbcfcc',

                    borderRadius: 6,

                    barPercentage: 0.58

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                // Klik di mana saja pada kolom mesin (termasuk bar bernilai 0)
                interaction: {
                    mode: 'index',
                    intersect: false
                },

                onClick: function (event, elements) {

                    if (elements.length > 0) {

                        const i = elements[0].index;

                        openCPDetail(mesinKode[i], mesinLabel[i]);
                    }

                },

                onHover: function (event, elements) {

                    event.native.target.style.cursor =
                        elements.length > 0 ? 'pointer' : 'default';

                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                return ctx.parsed.y + '%';
                            }
                        }
                    }

                },

                scales: {

                    y: {

                        min: 0,
                        max: <?= (int)$pencapaianMax ?>,

                        ticks: {

                            callback: function (value) {
                                return value + '%';
                            }

                        },

                        grid: {
                            color: '#e6edf6',
                            borderDash: [3, 3]
                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }


    // ======================================
    // GRAFIK REJECT MESIN
    // ======================================

    const rejectCanvas = document.getElementById('rejectChart');

    if (rejectCanvas) {

        new Chart(rejectCanvas, {

            type: 'bar',

            data: {

                labels: <?= json_encode($mesinLabel) ?>,

                datasets: [{

                    label: 'Persentase Reject',

                    data: <?= json_encode($rejectValues) ?>,

                    backgroundColor: '#FEE7E6',
                    borderColor: '#f4a6a0',
                    borderWidth: 1.5,
                    hoverBackgroundColor: '#fbcfcc',

                    borderRadius: 6,

                    barPercentage: 0.58

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                // Klik di mana saja pada kolom mesin (termasuk bar bernilai 0)
                interaction: {
                    mode: 'index',
                    intersect: false
                },

                onClick: function (event, elements) {

                    if (elements.length > 0) {

                        const i = elements[0].index;

                        openRJDetail(mesinKode[i], mesinLabel[i]);
                    }

                },

                onHover: function (event, elements) {

                    event.native.target.style.cursor =
                        elements.length > 0 ? 'pointer' : 'default';

                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                return ctx.parsed.y + '%';
                            }
                        }
                    }

                },

                scales: {

                    y: {

                        min: 0,
                        max: <?= (int)$rejectMax ?>,

                        ticks: {

                            callback: function (value) {
                                return value + '%';
                            }

                        },

                        grid: {
                            color: '#e6edf6',
                            borderDash: [3, 3]
                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }


    // ======================================
    // FILTER HARI INI
    // ======================================

    const todayCheckbox = document.getElementById('todayOnly');

    if (todayCheckbox) {

        todayCheckbox.addEventListener('change', function () {

            if (this.checked) {

                const today = new Date();

                const year = today.getFullYear();
                const month = String(today.getMonth() + 1).padStart(2, '0');
                const day = String(today.getDate()).padStart(2, '0');

                const formattedDate = `${year}-${month}-${day}`;

                document.getElementById('tanggalAwal').value = formattedDate;
                document.getElementById('tanggalAkhir').value = formattedDate;
                document.getElementById('tanggalAwal').form.submit();

            }

        });

    }

});


// ======================================
// EXPORT EXCEL SEMENTARA
// ======================================

function exportExcel() {

    alert(
        'Fitur Export Excel akan diaktifkan setelah data produksi terhubung dengan database.'
    );

}
</script>


<?php
require_once __DIR__ . '/../includes/footer.php';
?>