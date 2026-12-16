<?php
/**
 * pembelian_bahan_baku.php
 * Modul "Pembelian Bahan Baku Kaca" (grafik batang per BULAN
 * + modal detail tonase & luasan per Nota Beli).
 * Dipanggil dari main_pembelian.php.
 *
 * Tabel sumber: mutasi_pembelian (ketebalan, luas_m2, berat, total_harga_rp)
 * Tanggal NB diturunkan lewat pembelian_tgl_nb_sql() di main_pembelian.php.
 */

/**
 * Ambil data grafik batang (per bulan) + detail barang per NB.
 * Grafik menampilkan SEMUA bulan yang ada datanya ($start / $end sengaja tidak dipakai,
 * parameter dipertahankan agar pemanggil di main_pembelian.php tidak perlu diubah).
 * Hanya bahan kaca: ketebalan > 0 dan punya luas.
 *
 *  - tonase pada grafik dalam satuan TON (berat Kg / 1000)
 *  - luas pada grafik dalam satuan m²
 *  - tonase pada tabel detail dalam Kg
 *  - jumlah_nb = banyaknya Nota Beli unik per bulan
 *
 * @return array{keys: array, labels: array, jumlah_nb: array, tonase: array, luas: array, detail: array}
 */
function getBahanBakuData(?mysqli $db, string $start, string $end): array
{
    $tglExpr = pembelian_tgl_nb_sql();

    $rows = pembelian_query(
        $db,
        "SELECT x.*
         FROM (
            SELECT m.no_pembelian AS no_trans,
                   COALESCE(i.nama_barang, m.kode_barang) AS nama_barang,
                   i.tebal AS ketebalan,
                   m.luas_m2,
                   m.berat,
                   m.total_harga_rp,
                   {$tglExpr} AS tgl
            FROM mutasi_pembelian m
            LEFT JOIN payable_aging p
                   ON REPLACE(m.no_pembelian, '/', '-') = REPLACE(p.no_pembelian, '/', '-')
            LEFT JOIN items i
                   ON i.kode_barang = m.kode_barang
         ) x
         WHERE x.tgl > '1900-01-01'
           AND x.ketebalan > 0
           AND x.luas_m2 <> 0
         ORDER BY x.tgl, x.no_trans, x.nama_barang"
    );

    $perBulan = [];
    $detail   = [];

    foreach ($rows as $r) {
        $bulan = substr((string) $r['tgl'], 0, 7);
        $berat = (float) $r['berat'];
        $luas  = (float) $r['luas_m2'];
        // "NB/01" dan "NB-01" dianggap nota yang sama
        $nbKey = str_replace('/', '-', (string) $r['no_trans']);

        if (!isset($perBulan[$bulan])) {
            $perBulan[$bulan] = ['berat' => 0.0, 'luas' => 0.0, 'nb' => []];
        }
        $perBulan[$bulan]['berat'] += $berat;
        $perBulan[$bulan]['luas']  += $luas;
        $perBulan[$bulan]['nb'][$nbKey] = true;

        $detail[] = [
            'bulan'       => $bulan,
            'nb_key'      => $nbKey,
            'tebal'       => (string) (float) $r['ketebalan'],
            'no_nb'       => (string) $r['no_trans'],
            'nama_barang' => (string) $r['nama_barang'],
            'tonase'      => $berat,
            'luas'        => $luas,
            'nominal'     => (float) $r['total_harga_rp'],
        ];
    }

    ksort($perBulan);

    // Isi bulan kosong di antara bulan pertama dan terakhir
    if ($perBulan) {
        $d     = new DateTime(array_key_first($perBulan) . '-01');
        $akhir = new DateTime(array_key_last($perBulan) . '-01');
        for (; $d <= $akhir; $d->modify('+1 month')) {
            $perBulan += [$d->format('Y-m') => ['berat' => 0.0, 'luas' => 0.0, 'nb' => []]];
        }
        ksort($perBulan);
    }

    $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    // Tahun hanya ditulis bila data melewati lebih dari satu tahun
    $tahun = [];
    foreach (array_keys($perBulan) as $k) {
        $tahun[substr($k, 0, 4)] = true;
    }

    $keys = $labels = $jumlahNb = $tonase = $luas = [];
    foreach ($perBulan as $bulan => $v) {
        $label = $namaBulan[(int) substr($bulan, 5, 2)];
        if (count($tahun) > 1) {
            $label .= ' ' . substr($bulan, 0, 4);
        }
        $keys[]     = $bulan;
        $labels[]   = $label;
        $jumlahNb[] = count($v['nb']);
        $tonase[]   = round($v['berat'] / 1000, 2);
        $luas[]     = round($v['luas'], 2);
    }

    return [
        'keys'      => $keys,
        'labels'    => $labels,
        'jumlah_nb' => $jumlahNb,
        'tonase'    => $tonase,
        'luas'      => $luas,
        'detail'    => $detail,
    ];
}

/** Section grafik batang "Pembelian Bahan Baku Kaca" */
function renderBahanBakuChartSection(): void
{
    ?>
    <!-- Right: Bar Chart (Pembelian per Bulan) -->
    <section class="purchase-barchart-card">
        <div class="purchase-barchart-header">
            <h3 class="purchase-barchart-title">Pembelian Bahan Baku Kaca</h3>
            <select id="monthlyTebalSelect" onchange="setMonthlyTebal(this.value)" aria-label="Filter ketebalan kaca" style="height:32px; padding:0 10px; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; font-size:12px; font-weight:700; color:#334155; cursor:pointer;">
                <option value="">Semua Ketebalan</option>
            </select>
        </div>
        <div class="purchase-barchart-card">
            <div class="purchase-barchart-container">
                <canvas id="monthlyBarChart"></canvas>
            </div>
        </div>
    </section>
    <?php
}

/** Modal detail tonase & luas kaca */
function renderBahanBakuModal(array $monthlyDetailList): void
{
    $jumlahNb = count(array_unique(array_column($monthlyDetailList, 'nb_key')));
    ?>
    <!-- ==========================================
         MODAL POPUP: DETAIL TONASE & LUAS KACA
    ========================================== -->
    <div class="period-modal-overlay" id="monthlyDetailModal" onclick="handleMonthlyBackdropClick(event)">
        <div class="period-modal-window" onclick="event.stopPropagation()">

            <!-- Header Modal -->
            <div class="period-modal-header">
                <div class="period-header-top">
                    <div class="period-header-left">
                        <div class="period-header-icon">
                            <i class="bi bi-bar-chart-fill"></i>
                        </div>
                        <div class="period-header-title-wrap">
                            <h3>
                                Detail Tonase &amp; Luas Kaca
                                <span class="period-badge-count" id="monthlyHeaderBadge"><?= $jumlahNb ?> NB</span>
                            </h3>
                            <p id="monthlyHeaderSubtitle">Rincian tonase dan luasan berdasarkan Nota Beli (NB)</p>
                        </div>
                    </div>

                    <div class="period-header-summary-card">
                        <span>TOTAL NOMINAL</span>
                        <strong id="monthlySummaryTotal">Rp <?= number_format(array_sum(array_column($monthlyDetailList, 'nominal')), 0, ',', '.') ?>,00</strong>
                    </div>
                </div>

                <div class="period-header-controls">
                    <div class="period-controls-left">
                        <div class="period-search-wrap">
                            <i class="bi bi-search"></i>
                            <input
                                type="text"
                                id="monthlySearchInput"
                                placeholder="Cari No. NB, Nama Barang..."
                                oninput="filterMonthlyList()"
                            >
                        </div>
                        <button type="button" id="monthlyResetBtn" onclick="resetMonthlyFilter()" style="display:none; height:38px; padding:0 14px; background:#ffffff; border:none; border-radius:8px; font-size:12px; font-weight:700; color:#334155; gap:6px; cursor:pointer; align-items:center; transition:background-color .2s;">
                            <i class="bi bi-x-circle" style="color:#ef4444;"></i>
                            Reset Filter
                        </button>
                    </div>

                    <div class="period-controls-right">
                        <button type="button" class="period-btn-export" onclick="exportMonthlyList()">
                            <i class="bi bi-box-arrow-up"></i>
                            Export
                        </button>

                        <button type="button" class="period-btn-close-x" onclick="closeMonthlyDetailModal()" title="Tutup Modal">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Body Modal: Tabel Full Width -->
            <div class="period-modal-body">
                <table class="period-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>No. NB</th>
                            <th>Nama Barang</th>
                            <th style="text-align: right;">Tonase (Kg)</th>
                            <th style="text-align: right;">Luas (m²)</th>
                            <th style="text-align: right;">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody id="monthlyTableBody">
                        <!-- Rendered by JavaScript -->
                    </tbody>
                </table>
                <div id="monthlyEmptyMessage" style="display: none; padding: 40px 20px; text-align: center; color: #94a3b8;">
                    <i class="bi bi-inbox" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                    Tidak ada data yang sesuai dengan pencarian.
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="period-modal-bottom">
                <div class="period-bottom-info" id="monthlyFooterCount">
                    Menampilkan <?= $jumlahNb ?> NB
                </div>

                <div class="period-bottom-controls">
                    <button type="button" class="po-page-btn disabled">&lsaquo; Sebelumnya</button>
                    <button type="button" class="po-page-btn active">1</button>
                    <button type="button" class="po-page-btn disabled">Selanjutnya &rsaquo;</button>
                    <button type="button" class="period-btn-tutup" onclick="closeMonthlyDetailModal()">Tutup</button>
                </div>
            </div>

        </div>
    </div>
    <?php
}

/** JavaScript grafik batang + modal detail */
function renderBahanBakuScript(array $bahanBaku): void
{
    ?>
<script>
// ======================================
// BAR CHART: PEMBELIAN PER BULAN (+ KLIK POPUP)
// ======================================
// 'nb'          : tinggi bar & angka samping = jumlah NB
// 'tonase_luas' : 2 bar per bulan (Tonase & Luas), jumlah NB muncul di tooltip
const MONTHLY_CHART_MODE = 'nb';

const monthlyKeys     = <?= pembelian_json($bahanBaku['keys']) ?>;
const monthlyLabels   = <?= pembelian_json($bahanBaku['labels']) ?>;
const monthlyJumlahNb = <?= pembelian_json($bahanBaku['jumlah_nb']) ?>;
const monthlyTonase   = <?= pembelian_json($bahanBaku['tonase']) ?>;
const monthlyLuas     = <?= pembelian_json($bahanBaku['luas']) ?>;

const fmtMonthly = (n) => n.toLocaleString('id-ID', { maximumFractionDigits: 2 });

let monthlyChart = null;
const barEl = document.getElementById('monthlyBarChart');
if (barEl) {
    const modeNb = MONTHLY_CHART_MODE === 'nb';
    const barStyle = { borderRadius: 3, barPercentage: 0.65, categoryPercentage: 0.6 };

    const datasets = modeNb
        ? [{ ...barStyle, label: 'Jumlah Pembelian (NB)', data: monthlyJumlahNb, backgroundColor: '#7b77eb', yAxisID: 'yUtama' }]
        : [
            { ...barStyle, label: 'Tonase (Ton)', data: monthlyTonase, backgroundColor: '#7b77eb', yAxisID: 'yUtama' },
            { ...barStyle, label: 'Luas (m²)', data: monthlyLuas, backgroundColor: '#5ad8b9', yAxisID: 'yLuas' }
        ];

    const scales = {
        yUtama: {
            type: 'linear',
            position: 'left',
            beginAtZero: true,
            ticks: {
                font: { size: 11, weight: '600' },
                color: '#7b77eb',
                ...(modeNb ? { precision: 0 } : {})
            },
            grid: { color: '#eef2f6', borderDash: [3, 3], drawBorder: false }
        },
        x: {
            ticks: { font: { size: 11, weight: '600' }, color: '#64748b' },
            grid: { display: false, drawBorder: false }
        }
    };
    if (!modeNb) {
        scales.yLuas = {
            type: 'linear',
            position: 'right',
            beginAtZero: true,
            ticks: { display: false },
            grid: { drawOnChartArea: false, drawBorder: false }
        };
    }

    monthlyChart = new Chart(barEl.getContext('2d'), {
        type: 'bar',
        data: { labels: monthlyLabels, datasets: datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onHover: function(event, elements) {
                event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
            },
            onClick: function(event, elements) {
                if (elements.length > 0) {
                    openMonthlyDetailModal(monthlyKeys[elements[0].index]);
                }
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        boxHeight: 12,
                        usePointStyle: false,
                        padding: 16,
                        font: { size: 12, weight: '700' },
                        color: '#64748b'
                    }
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleFont: { weight: 'bold', size: 12 },
                    bodyFont: { size: 11 },
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        title: (context) => 'Pembelian ' + context[0].label,
                        afterBody: (context) => {
                            const i = context[0].dataIndex;
                            const info = modeNb
                                ? [`Tonase: ${fmtMonthly(monthlyTonase[i])} Ton`, `Luas: ${fmtMonthly(monthlyLuas[i])} m²`]
                                : [`Jumlah Pembelian: ${monthlyJumlahNb[i]} NB`];
                            return info.concat('🔍 Klik grafik untuk melihat rincian');
                        }
                    }
                }
            },
            scales: scales
        }
    });
}

// ======================================
// LOGIKA MODAL DETAIL (1 baris = 1 NB)
// ======================================
const monthlyDetailData = <?= pembelian_json($bahanBaku['detail']) ?>;

// Gabungkan barang-barang dengan NB yang sama (mengikuti filter ketebalan)
let activeTebal = '';
let monthlyNbList = [];

function buildMonthlyNbList() {
    const map = new Map();
    monthlyDetailData.forEach((item) => {
        if (activeTebal && item.tebal !== activeTebal) return;
        const key = item.bulan + '|' + item.nb_key;
        if (!map.has(key)) {
            map.set(key, { key: key, bulan: item.bulan, no_nb: item.no_nb, items: [], tonase: 0, luas: 0, nominal: 0 });
        }
        const nb = map.get(key);
        nb.items.push(item);
        nb.tonase  += item.tonase;
        nb.luas    += item.luas;
        nb.nominal += item.nominal;
    });
    monthlyNbList = Array.from(map.values());
}
buildMonthlyNbList();

function setMonthlyTebal(value) {
    activeTebal = value;
    buildMonthlyNbList();

    // Hitung ulang grafik; semua bulan tetap tampil
    const perBulan = monthlyKeys.map((k) => monthlyNbList.filter((nb) => nb.bulan === k));
    const total = (list, field) => list.reduce((t, nb) => t + nb[field], 0);
    perBulan.forEach((list, i) => {
        monthlyJumlahNb[i] = list.length;
        monthlyTonase[i]   = Math.round(total(list, 'tonase') / 10) / 100;
        monthlyLuas[i]     = Math.round(total(list, 'luas') * 100) / 100;
    });
    if (monthlyChart) monthlyChart.update();
}

const monthlyTebalSelect = document.getElementById('monthlyTebalSelect');
if (monthlyTebalSelect) {
    [...new Set(monthlyDetailData.map((item) => item.tebal))]
        .sort((x, y) => Number(x) - Number(y))
        .forEach((t) => monthlyTebalSelect.add(new Option(fmtMonthly(Number(t)) + ' mm', t)));
}

let filteredMonthlyNb = [];
let activeBulanFilter = null;
const expandedMonthlyNb = new Set();

function escapeMonthly(value) {
    return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function monthlyBulanLabel(key) {
    const i = monthlyKeys.indexOf(key);
    return i >= 0 ? monthlyLabels[i] : '';
}

function openMonthlyDetailModal(bulan) {
    const modal = document.getElementById('monthlyDetailModal');
    if (!modal) return;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';

    activeBulanFilter = bulan || null;
    expandedMonthlyNb.clear();

    const searchInput = document.getElementById('monthlySearchInput');
    if (searchInput) searchInput.value = '';

    const resetBtn = document.getElementById('monthlyResetBtn');
    if (resetBtn) resetBtn.style.display = activeBulanFilter ? 'inline-flex' : 'none';

    filterMonthlyList();
}

function closeMonthlyDetailModal() {
    const modal = document.getElementById('monthlyDetailModal');
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
    activeBulanFilter = null;
}

function handleMonthlyBackdropClick(e) {
    if (e.target.id === 'monthlyDetailModal') {
        closeMonthlyDetailModal();
    }
}

function resetMonthlyFilter() {
    activeBulanFilter = null;
    expandedMonthlyNb.clear();
    const resetBtn = document.getElementById('monthlyResetBtn');
    if (resetBtn) resetBtn.style.display = 'none';
    const searchInput = document.getElementById('monthlySearchInput');
    if (searchInput) searchInput.value = '';
    filterMonthlyList();
}

function toggleMonthlyNb(key) {
    if (expandedMonthlyNb.has(key)) {
        expandedMonthlyNb.delete(key);
    } else {
        expandedMonthlyNb.add(key);
    }
    renderMonthlyTable();
}

function monthlyValueCells(row) {
    return `
        <td style="text-align: right; font-weight: 700; color: #4f46e5;">${fmtMonthly(row.tonase)} Kg</td>
        <td style="text-align: right; font-weight: 700; color: #059669;">${fmtMonthly(row.luas)} m²</td>
        <td class="period-nominal-text" style="text-align: right;">${formatRupiah(row.nominal)}</td>
    `;
}

function renderMonthlyTable() {
    const tbody = document.getElementById('monthlyTableBody');
    const emptyMsg = document.getElementById('monthlyEmptyMessage');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (emptyMsg) emptyMsg.style.display = filteredMonthlyNb.length ? 'none' : 'block';

    filteredMonthlyNb.forEach((nb, loopIdx) => {
        const multi = nb.items.length > 1;
        const open = expandedMonthlyNb.has(nb.key);
        const more = multi
            ? ` <span style="color:#4f46e5; font-weight:700; white-space:nowrap;">+${nb.items.length - 1} barang lainnya ${open ? '▴' : '▾'}</span>`
            : '';

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="period-row-num">#${String(loopIdx + 1).padStart(2, '0')}</td>
            <td><span class="period-nb-badge">${escapeMonthly(nb.no_nb)}</span></td>
            <td class="period-barang-text">${escapeMonthly(nb.items[0].nama_barang)}${more}</td>
            ${monthlyValueCells(nb)}
        `;
        if (multi) {
            tr.style.cursor = 'pointer';
            tr.title = 'Klik untuk melihat semua barang dalam NB ini';
            tr.onclick = () => toggleMonthlyNb(nb.key);
        }
        tbody.appendChild(tr);

        // Rincian semua barang dalam NB yang sama (baris di atas = total NB)
        if (multi && open) {
            nb.items.forEach((item) => {
                const sub = document.createElement('tr');
                sub.style.background = '#f8fafc';
                sub.innerHTML = `
                    <td></td>
                    <td></td>
                    <td class="period-barang-text">↳ ${escapeMonthly(item.nama_barang)}</td>
                    ${monthlyValueCells(item)}
                `;
                tbody.appendChild(sub);
            });
        }
    });

    const sum = (field) => filteredMonthlyNb.reduce((total, nb) => total + nb[field], 0);
    const bulanLabel = activeBulanFilter ? monthlyBulanLabel(activeBulanFilter) : '';

    const subtitle = document.getElementById('monthlyHeaderSubtitle');
    if (subtitle) {
        subtitle.innerHTML = `${bulanLabel ? 'Pembelian ' + bulanLabel : 'Seluruh pembelian'}${activeTebal ? ' (' + fmtMonthly(Number(activeTebal)) + ' mm)' : ''} &mdash; Tonase <strong>${fmtMonthly(sum('tonase'))} Kg</strong> &middot; Luas <strong>${fmtMonthly(sum('luas'))} m²</strong>`;
    }

    const totalNb = monthlyNbList.length;
    const footerCount = document.getElementById('monthlyFooterCount');
    if (footerCount) {
        footerCount.innerText = `Menampilkan ${filteredMonthlyNb.length} dari ${totalNb} NB${bulanLabel ? ' (' + bulanLabel + ')' : ''}`;
    }

    const summaryTotal = document.getElementById('monthlySummaryTotal');
    if (summaryTotal) summaryTotal.innerText = formatRupiah(sum('nominal')) + ',00';

    const headerBadge = document.getElementById('monthlyHeaderBadge');
    if (headerBadge) headerBadge.innerText = filteredMonthlyNb.length + ' NB';
}

function filterMonthlyList() {
    const searchInput = document.getElementById('monthlySearchInput');
    const searchVal = searchInput ? searchInput.value.toLowerCase().trim() : '';

    filteredMonthlyNb = monthlyNbList.filter((nb) => {
        if (activeBulanFilter !== null && nb.bulan !== activeBulanFilter) return false;
        if (!searchVal || nb.no_nb.toLowerCase().includes(searchVal)) return true;

        const hit = nb.items.findIndex((item) => item.nama_barang.toLowerCase().includes(searchVal));
        if (hit > 0) expandedMonthlyNb.add(nb.key); // barang yang dicari ada di dalam NB
        return hit >= 0;
    });

    renderMonthlyTable();
}

function exportMonthlyList() {
    if (filteredMonthlyNb.length === 0) {
        alert('Tidak ada data untuk diexport!');
        return;
    }

    const quote = (v) => `"${String(v).replace(/"/g, '""')}"`;
    const angka = (v) => String(Math.round(v * 100) / 100).replace('.', ','); // desimal format Indonesia

    let csvContent = "\uFEFFNo;No. NB;Nama Barang;Ketebalan (mm);Tonase (Kg);Luas (m2);Nominal (Rp)\r\n";
    let no = 0;

    filteredMonthlyNb.forEach((nb) => {
        nb.items.forEach((item) => {
            csvContent += [
                ++no,
                quote(item.no_nb),
                quote(item.nama_barang),
                angka(Number(item.tebal)),
                angka(item.tonase),
                angka(item.luas),
                angka(item.nominal)
            ].join(";") + "\r\n";
        });
    });

    const fileName = 'Laporan_Bahan_Baku_Kaca'
        + (activeBulanFilter ? '_' + activeBulanFilter : '')
        + (activeTebal ? '_' + activeTebal + 'mm' : '')
        + '.csv';

    const url = URL.createObjectURL(new Blob([csvContent], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement("a");
    link.href = url;
    link.download = fileName;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}
</script>
    <?php
}