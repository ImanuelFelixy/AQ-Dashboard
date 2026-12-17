<?php
require_once 'koneksi.php';
require_once 'includes/import-engine.php';

// Unduh template CSV: import-data.php?template=work_order
if (isset($_GET['template'])) {
    import_send_template((string) $_GET['template']);
}

@set_time_limit(0);
@ini_set('memory_limit', '1024M');

$datasets = import_datasets();
$groups   = import_groups();
$results  = [];
$globalError = '';
$opt = ['replace' => false, 'dry' => false, 'skip_errors' => false, 'auto_items' => false];
$simulated = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $opt['replace']     = ($_POST['mode'] ?? 'upsert') === 'replace';
    $opt['dry']         = !empty($_POST['dry_run']);
    $opt['skip_errors'] = !empty($_POST['skip_errors']);
    $opt['auto_items']  = !empty($_POST['auto_items']);
    $simulated = $opt['dry'];

    $uploads = [];
    foreach ($datasets as $key => $def) {
        $f = $_FILES['file_' . $key] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) continue;

        $res = import_new_result($def['label']);
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $res['fatal'] = $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran file melebihi batas server (upload_max_filesize = ' . ini_get('upload_max_filesize') . ').'
                : 'Upload gagal (kode ' . (int) $f['error'] . ').';
            $results[] = $res;
            continue;
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
            $res['fatal'] = 'Format file .' . $ext . ' tidak didukung. Gunakan CSV atau XLSX.';
            $results[] = $res;
            continue;
        }
        $uploads[$key] = [$f['tmp_name'], $ext === 'txt' ? 'csv' : $ext, $f['name']];
    }

    if (!$uploads && !$results) {
        $globalError = 'Pilih minimal satu file untuk diimport.';
    }

    // Master barang diproses lebih dulu agar kode barang tersedia untuk tabel lain.
    uksort($uploads, fn($a, $b) => ($a === 'items' ? -1 : 0) <=> ($b === 'items' ? -1 : 0));

    // Simulasi: satu transaksi besar agar file berikutnya "melihat" data file sebelumnya,
    // lalu semuanya dibatalkan di akhir.
    if ($opt['dry'] && $uploads) $conn->beginTransaction();
    foreach ($uploads as $key => [$tmp, $ext, $name]) {
        foreach (import_process_file($conn, $key, $datasets[$key], $tmp, $ext, $opt) as $r) {
            $r['file'] = $name;
            $results[] = $r;
        }
    }
    if ($conn->inTransaction()) $conn->rollBack();
}

// Ringkasan hasil untuk kartu statistik
$sum = ['files' => count($results), 'total' => 0, 'inserted' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0];
foreach ($results as $r) {
    $sum['total']     += (int) $r['total'];
    $sum['inserted']  += (int) $r['inserted'];
    $sum['updated']   += (int) $r['updated'];
    $sum['unchanged'] += (int) $r['unchanged'];
    $sum['skipped']   += (int) $r['skipped'];
    if ($r['fatal'] !== null || $r['aborted']) $sum['failed']++;
}

$pageTitle = 'Import Data';
$activePage = 'import';
$basePath = '';
require_once 'includes/header.php';

function imp_n($n) { return number_format((int) $n, 0, ',', '.'); }
?>

<style>
:root {
    --imp-primary:#0866c6; --imp-primary-d:#0754a3; --imp-primary-l:#eaf3ff;
    --imp-ink:#1f2f46; --imp-muted:#7b8798; --imp-line:#e5eaf2; --imp-bg:#f4f7fc;
    --imp-ok:#16a34a; --imp-warn:#d97706; --imp-err:#dc2626;
}
.import-page { background:var(--imp-bg); min-height:calc(100vh - 80px); padding:28px 32px 48px; color:var(--imp-ink); }

/* ===== Hero ===== */
.imp-hero {
    position:relative; overflow:hidden; border-radius:18px; padding:28px 32px; margin-bottom:24px; color:#fff;
    background:linear-gradient(120deg,#0a4f9e 0%,#0866c6 55%,#2b8cf0 100%);
    box-shadow:0 12px 30px rgba(8,102,198,.22);
}
.imp-hero::before, .imp-hero::after { content:""; position:absolute; border-radius:50%; background:rgba(255,255,255,.08); }
.imp-hero::before { width:260px; height:260px; right:-60px; top:-120px; }
.imp-hero::after  { width:180px; height:180px; right:140px; bottom:-110px; }
.imp-hero-inner { position:relative; z-index:1; display:flex; align-items:center; gap:18px; flex-wrap:wrap; }
.imp-hero-icon { width:58px; height:58px; border-radius:16px; background:rgba(255,255,255,.18); display:grid; place-items:center; font-size:28px; backdrop-filter:blur(4px); }
.import-page .imp-hero,
.import-page .imp-hero h1,
.import-page .imp-hero p,
.import-page .imp-hero i { color:#fff !important; }
.import-page .imp-hero h1 { font-size:26px; font-weight:800; margin:0 0 4px; letter-spacing:-.3px; line-height:1.2; text-shadow:0 1px 2px rgba(0,0,0,.15); }
.import-page .imp-hero p { margin:0; opacity:.92; font-size:14px; max-width:620px; line-height:1.5; }
.import-page .imp-hero .imp-step b { color:var(--imp-primary) !important; }
.import-page .imp-hero .imp-step { color:#fff !important; }
.import-page .imp-hero ::selection { background:#fff; color:var(--imp-primary); }
.imp-steps { position:relative; z-index:1; display:flex; gap:10px; flex-wrap:wrap; margin-top:20px; }
.imp-step { display:flex; align-items:center; gap:8px; background:rgba(255,255,255,.14); border-radius:30px; padding:6px 14px 6px 6px; font-size:12.5px; font-weight:600; }
.imp-step b { width:22px; height:22px; border-radius:50%; background:#fff; color:var(--imp-primary); display:grid; place-items:center; font-size:12px; }

/* ===== Cards ===== */
.import-card { background:#fff; border:1px solid var(--imp-line); border-radius:16px; padding:24px; box-shadow:0 4px 18px rgba(30,50,80,.04); margin-bottom:22px; }
.import-card-title { font-size:16.5px; font-weight:700; margin-bottom:6px; display:flex; align-items:center; gap:8px; }
.import-card-title i { color:var(--imp-primary); }
.import-card-desc { color:var(--imp-muted); font-size:13px; margin-bottom:18px; }
.import-alert { border-radius:12px; padding:13px 16px; margin-bottom:18px; border:0; }

/* ===== Stat tiles (hasil) ===== */
.imp-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:12px; margin:16px 0 18px; }
.imp-stat { border-radius:12px; padding:14px 16px; background:#f8fafc; border:1px solid var(--imp-line); }
.imp-stat span { display:block; font-size:11.5px; color:var(--imp-muted); text-transform:uppercase; letter-spacing:.4px; font-weight:600; }
.imp-stat strong { font-size:24px; font-weight:800; line-height:1.2; }
.imp-stat.ok strong { color:var(--imp-ok); } .imp-stat.up strong { color:var(--imp-primary); }
.imp-stat.err strong { color:var(--imp-err); } .imp-stat.mute strong { color:#64748b; }

.imp-table th { color:#64748b; font-size:11.5px; text-transform:uppercase; letter-spacing:.3px; background:#f8fafc; white-space:nowrap; border-bottom:1px solid var(--imp-line); }
.imp-table td { font-size:13.5px; vertical-align:middle; }
.imp-errlist { font-size:12.5px; max-height:220px; overflow:auto; background:#fff7f7; border:1px solid #f3d0d0; border-radius:10px; padding:10px 14px 10px 30px; margin:8px 0 0; }
.imp-badge { display:inline-flex; align-items:center; gap:5px; border-radius:20px; padding:4px 11px; font-size:12px; font-weight:700; }
.imp-badge.ok { background:#dcfce7; color:#15803d; } .imp-badge.warn { background:#fef3c7; color:#b45309; } .imp-badge.err { background:#fee2e2; color:#b91c1c; }
.imp-sim { background:#fef3c7; color:#92400e; border-radius:20px; padding:3px 12px; font-size:12px; font-weight:700; }

/* ===== Tabs ===== */
.imp-tabs { background:#f1f5fb; border-radius:12px; padding:5px; gap:4px; margin-bottom:20px; border:0; flex-wrap:nowrap; overflow-x:auto; }
.imp-tabs .nav-link { color:#64748b; font-weight:600; font-size:14px; border:0; border-radius:9px; padding:9px 16px; white-space:nowrap; display:flex; align-items:center; gap:7px; }
.imp-tabs .nav-link:hover { color:var(--imp-primary); }
.imp-tabs .nav-link.active { color:var(--imp-primary); background:#fff; box-shadow:0 2px 8px rgba(30,50,80,.08); }
.imp-tabs .badge-count { background:var(--imp-primary); color:#fff; border-radius:20px; font-size:11px; padding:1px 8px; display:none; }

/* ===== Dataset card ===== */
.imp-ds { border:1px solid var(--imp-line); border-radius:14px; padding:18px 20px; margin-bottom:16px; background:#fff; transition:all .18s; }
.imp-ds:hover { border-color:#c5d7ee; box-shadow:0 6px 18px rgba(30,50,80,.06); }
.imp-ds.has-file { border-color:var(--imp-primary); background:linear-gradient(180deg,#f5faff,#fff); box-shadow:0 6px 18px rgba(8,102,198,.10); }
.imp-ds-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:6px; }
.imp-ds-main { display:flex; gap:12px; align-items:flex-start; }
.imp-ds-ico { width:40px; height:40px; flex:0 0 40px; border-radius:11px; background:var(--imp-primary-l); color:var(--imp-primary); display:grid; place-items:center; font-size:18px; }
.imp-ds.has-file .imp-ds-ico { background:var(--imp-primary); color:#fff; }
.imp-ds-title { font-weight:700; font-size:15px; line-height:1.3; }
.imp-ds-desc { color:var(--imp-muted); font-size:12.5px; margin-top:2px; }
.imp-tpl { font-size:12.5px; font-weight:600; text-decoration:none; white-space:nowrap; color:var(--imp-primary); background:var(--imp-primary-l); padding:6px 12px; border-radius:8px; }
.imp-tpl:hover { background:var(--imp-primary); color:#fff; }

.imp-cols { margin:10px 0 12px; }
.imp-cols summary { cursor:pointer; font-size:12.5px; font-weight:600; color:#64748b; list-style:none; user-select:none; }
.imp-cols summary::-webkit-details-marker { display:none; }
.imp-cols summary i { transition:transform .2s; display:inline-block; }
.imp-cols[open] summary i { transform:rotate(90deg); }
.imp-chips { display:flex; flex-wrap:wrap; gap:5px; margin-top:8px; }
.imp-chip { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:11.5px; background:#eef2f8; color:#475569; border-radius:6px; padding:2px 8px; }
.imp-chip.req { background:#fff1e6; color:#b45309; font-weight:600; }

/* ===== Dropzone ===== */
.imp-drop { position:relative; display:flex; align-items:center; gap:14px; border:2px dashed #c9d6e8; border-radius:12px; padding:16px 18px; background:#fafcff; cursor:pointer; transition:all .15s; margin:0; }
.imp-drop:hover, .imp-drop.drag { border-color:var(--imp-primary); background:var(--imp-primary-l); }
.imp-drop input[type=file] { position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; }
.imp-drop-ico { font-size:26px; color:#8aa4c6; }
.imp-drop:hover .imp-drop-ico, .imp-drop.drag .imp-drop-ico { color:var(--imp-primary); }
.imp-drop-text { font-size:13.5px; font-weight:600; color:#475569; }
.imp-drop-text small { display:block; font-weight:400; color:var(--imp-muted); font-size:12px; }
.imp-drop.filled { border-style:solid; border-color:#9cc4f0; background:#fff; }
.imp-drop.filled .imp-drop-ico { color:var(--imp-ok); }
.imp-drop-clear { position:relative; z-index:2; margin-left:auto; border:0; background:#fee2e2; color:#b91c1c; width:30px; height:30px; border-radius:8px; display:none; }
.imp-drop.filled .imp-drop-clear { display:block; }
.imp-drop-clear:hover { background:#fecaca; }

/* ===== Sidebar ===== */
.imp-side { position:sticky; top:96px; }
.imp-mode { display:block; margin:0 0 10px; cursor:pointer; }
.imp-mode input { position:absolute; opacity:0; pointer-events:none; }
.imp-mode-box { display:flex; gap:12px; border:2px solid var(--imp-line); border-radius:12px; padding:13px 14px; transition:all .15s; }
.imp-mode-box > i { font-size:20px; color:#94a3b8; margin-top:1px; }
.imp-mode-box strong { display:block; font-size:14px; }
.imp-mode-box small { color:var(--imp-muted); font-size:12px; line-height:1.4; display:block; margin-top:2px; }
.imp-mode:hover .imp-mode-box { border-color:#bcd2ee; }
.imp-mode input:checked + .imp-mode-box { border-color:var(--imp-primary); background:var(--imp-primary-l); }
.imp-mode input:checked + .imp-mode-box > i { color:var(--imp-primary); }
.imp-mode.danger input:checked + .imp-mode-box { border-color:var(--imp-err); background:#fff5f5; }
.imp-mode.danger input:checked + .imp-mode-box > i { color:var(--imp-err); }

.imp-switch { display:flex; gap:12px; align-items:flex-start; padding:11px 0; border-top:1px solid #f0f3f8; }
.imp-switch:first-of-type { border-top:0; }
.imp-switch .form-check-input { width:2.4em; height:1.25em; margin:2px 0 0; flex:0 0 auto; cursor:pointer; }
.imp-switch .form-check-input:checked { background-color:var(--imp-primary); border-color:var(--imp-primary); }
.imp-switch label { cursor:pointer; font-size:13.5px; font-weight:700; }
.imp-switch small { display:block; font-weight:400; color:var(--imp-muted); font-size:12px; line-height:1.4; margin-top:2px; }

.imp-selected { display:flex; align-items:center; justify-content:space-between; background:#f8fafc; border:1px solid var(--imp-line); border-radius:10px; padding:10px 14px; margin:16px 0 12px; font-size:13px; color:#475569; }
.imp-selected b { color:var(--imp-primary); font-size:18px; }
.import-submit { background:linear-gradient(120deg,#0866c6,#2b8cf0); color:#fff; border:none; border-radius:11px; padding:13px 22px; font-weight:700; width:100%; font-size:15px; box-shadow:0 8px 18px rgba(8,102,198,.25); transition:all .15s; }
.import-submit:hover:not(:disabled) { transform:translateY(-1px); box-shadow:0 10px 22px rgba(8,102,198,.32); color:#fff; }
.import-submit:disabled { opacity:.7; }

.import-info { background:#f3f8ff; border:1px solid #d8e8fa; border-radius:12px; padding:14px 16px; font-size:12.8px; color:#40536d; line-height:1.65; }
.import-info code { background:#e3eefc; color:#0754a3; padding:1px 5px; border-radius:4px; font-size:12px; }
.import-info div { padding:5px 0; border-top:1px dashed #d3e2f5; }
.import-info div:first-child { border-top:0; padding-top:0; }
.import-info div:last-child { padding-bottom:0; }

/* ===== Loading overlay ===== */
.imp-overlay { position:fixed; inset:0; background:rgba(20,35,60,.55); backdrop-filter:blur(3px); z-index:2000; display:none; place-items:center; }
.imp-overlay.show { display:grid; }
.imp-overlay-box { background:#fff; border-radius:16px; padding:28px 36px; text-align:center; box-shadow:0 20px 50px rgba(0,0,0,.25); }
.imp-overlay-box .spinner-border { width:2.6rem; height:2.6rem; color:var(--imp-primary); }
.imp-overlay-box strong { display:block; margin-top:14px; }
.imp-overlay-box small { color:var(--imp-muted); }

@media(max-width:992px){ .imp-side{ position:static; } }
@media(max-width:768px){
    .import-page{ padding:16px 12px 36px; } .import-card{ padding:16px; }
    .imp-hero{ padding:20px; } .imp-hero h1{ font-size:21px; }
}
</style>

<main class="import-page">

    <!-- Hero -->
    <div class="imp-hero">
        <div class="imp-hero-inner">
            <div class="imp-hero-icon"><i class="bi bi-cloud-arrow-up-fill"></i></div>
            <div>
                <h1>Import Data ERP</h1>
                <p>Perbarui data dashboard Penjualan, Pembelian, dan Produksi dari file ekspor ERP (CSV atau XLSX).</p>
            </div>
        </div>
        <div class="imp-steps">
            <div class="imp-step"><b>1</b> Pilih file</div>
            <div class="imp-step"><b>2</b> Atur opsi</div>
            <div class="imp-step"><b>3</b> Simulasi / Import</div>
        </div>
    </div>

    <?php if ($globalError): ?>
        <div class="alert alert-danger import-alert"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($globalError) ?></div>
    <?php endif; ?>

    <?php if ($results): ?>
    <section class="import-card">
        <div class="import-card-title">
            <i class="bi bi-clipboard-data"></i> Hasil Import
            <?php if ($simulated): ?><span class="imp-sim ms-1"><i class="bi bi-eye"></i> Simulasi – tidak ada data yang disimpan</span><?php endif; ?>
        </div>

        <div class="imp-stats">
            <div class="imp-stat"><span>File</span><strong><?= imp_n($sum['files']) ?></strong></div>
            <div class="imp-stat"><span>Total baris</span><strong><?= imp_n($sum['total']) ?></strong></div>
            <div class="imp-stat ok"><span>Baru</span><strong><?= imp_n($sum['inserted']) ?></strong></div>
            <div class="imp-stat up"><span>Diperbarui</span><strong><?= imp_n($sum['updated']) ?></strong></div>
            <div class="imp-stat mute"><span>Tidak berubah</span><strong><?= imp_n($sum['unchanged']) ?></strong></div>
            <div class="imp-stat <?= $sum['skipped'] || $sum['failed'] ? 'err' : 'mute' ?>"><span>Dilewati</span><strong><?= imp_n($sum['skipped']) ?></strong></div>
        </div>

        <div class="table-responsive">
            <table class="table imp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Dataset</th><th class="text-end">Baris</th><th class="text-end">Baru</th>
                        <th class="text-end">Diperbarui</th><th class="text-end">Tidak berubah</th>
                        <th class="text-end">Dilewati</th><th class="text-end">Barang baru</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($results as $r):
                    $failed = $r['fatal'] !== null || $r['aborted'];
                    $hasErr = $r['error_count'] > 0;
                ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($r['label']) ?></strong>
                            <?php if (!empty($r['file'])): ?><div class="text-secondary small"><i class="bi bi-file-earmark-text"></i> <?= htmlspecialchars($r['file']) ?></div><?php endif; ?>
                        </td>
                        <td class="text-end"><?= imp_n($r['total']) ?></td>
                        <td class="text-end text-success fw-semibold"><?= imp_n($r['inserted']) ?></td>
                        <td class="text-end text-primary fw-semibold"><?= imp_n($r['updated']) ?></td>
                        <td class="text-end text-secondary"><?= imp_n($r['unchanged']) ?></td>
                        <td class="text-end <?= $r['skipped'] ? 'text-danger fw-semibold' : 'text-secondary' ?>"><?= imp_n($r['skipped']) ?></td>
                        <td class="text-end"><?= imp_n($r['items_created']) ?></td>
                        <td>
                            <?php if ($failed): ?>
                                <span class="imp-badge err"><i class="bi bi-x-circle-fill"></i> Gagal</span>
                            <?php elseif ($hasErr): ?>
                                <span class="imp-badge warn"><i class="bi bi-exclamation-triangle-fill"></i> Sebagian</span>
                            <?php else: ?>
                                <span class="imp-badge ok"><i class="bi bi-check-circle-fill"></i> <?= $simulated ? 'Lolos' : 'Berhasil' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($r['deleted'] || $r['fatal'] || $r['notes'] || $r['errors']): ?>
                    <tr>
                        <td colspan="8" class="border-top-0 pt-0">
                            <?php if ($r['fatal']): ?>
                                <div class="text-danger small" style="white-space:pre-wrap"><i class="bi bi-x-circle"></i> <?= htmlspecialchars($r['fatal']) ?></div>
                            <?php endif; ?>
                            <?php if ($r['deleted']): ?>
                                <div class="small text-secondary"><i class="bi bi-trash"></i> <?= imp_n($r['deleted']) ?> baris lama dihapus sebelum import (mode ganti seluruh data).</div>
                            <?php endif; ?>
                            <?php foreach ($r['notes'] as $n): ?>
                                <div class="small text-secondary"><i class="bi bi-info-circle"></i> <?= htmlspecialchars($n) ?></div>
                            <?php endforeach; ?>
                            <?php foreach ($r['refs'] as $label => $rf):
                                $vals = $rf['values']; arsort($vals);
                                $sample = array_slice(array_keys($vals), 0, 5);
                            ?>
                                <div class="small <?= $rf['strict'] ? 'text-danger' : 'text-warning-emphasis' ?>">
                                    <i class="bi <?= $rf['strict'] ? 'bi-link-45deg' : 'bi-exclamation-triangle' ?>"></i>
                                    <strong><?= htmlspecialchars($rf['col']) ?></strong> tidak ditemukan di <?= htmlspecialchars($label) ?>:
                                    <?= imp_n(count($vals)) ?> nilai (<?= imp_n($rf['rows']) ?> baris),
                                    contoh <?= htmlspecialchars(implode(', ', array_map(fn($v) => isset($rf['suggest'][$v]) ? "$v (mungkin {$rf['suggest'][$v]})" : $v, $sample))) ?>.
                                    <?= $rf['strict'] ? 'Import tabel induknya dulu.' : 'Hanya peringatan, baris tetap diimport.' ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($r['errors']): ?>
                                <details class="mt-1" <?= $failed ? 'open' : '' ?>>
                                    <summary class="small text-danger" style="cursor:pointer"><?= imp_n($r['error_count']) ?> baris bermasalah<?= $r['error_count'] > count($r['errors']) ? ' (100 pertama ditampilkan)' : '' ?></summary>
                                    <ul class="imp-errlist">
                                        <?php foreach ($r['errors'] as $e): ?>
                                            <li>Baris <?= (int) $e['row'] ?>: <?= htmlspecialchars($e['msg']) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="importForm">
    <div class="row g-4">

        <div class="col-lg-8">
            <section class="import-card">
                <div class="import-card-title"><i class="bi bi-file-earmark-spreadsheet"></i> Pilih File per Data</div>
                <div class="import-card-desc">
                    Pilih file hanya untuk data yang ingin diperbarui, beberapa file bisa diimport sekaligus.
                    Nama kolom tidak peka huruf besar/kecil dan urutannya bebas. Kolom <span class="imp-chip req">oranye</span> wajib ada.
                </div>

                <ul class="nav imp-tabs" role="tablist">
                    <?php $first = true; foreach ($groups as $gk => $g): ?>
                        <li class="nav-item">
                            <button type="button" class="nav-link <?= $first ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-<?= $gk ?>" data-group="<?= $gk ?>">
                                <i class="bi <?= $g['icon'] ?>"></i> <?= $g['label'] ?><span class="badge-count" id="cnt-<?= $gk ?>">0</span>
                            </button>
                        </li>
                    <?php $first = false; endforeach; ?>
                </ul>

                <div class="tab-content">
                <?php $first = true; foreach ($groups as $gk => $g): ?>
                    <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="tab-<?= $gk ?>">
                        <?php foreach ($datasets as $key => $def): if ($def['group'] !== $gk) continue;
                            $req  = import_dataset_required($def);
                            $cols = import_dataset_columns($def);
                        ?>
                        <div class="imp-ds" data-group="<?= $gk ?>">
                            <div class="imp-ds-head">
                                <div class="imp-ds-main">
                                    <div class="imp-ds-ico"><i class="bi <?= $def['icon'] ?>"></i></div>
                                    <div>
                                        <div class="imp-ds-title"><?= htmlspecialchars($def['label']) ?></div>
                                        <div class="imp-ds-desc"><?= htmlspecialchars($def['desc']) ?></div>
                                    </div>
                                </div>
                                <a class="imp-tpl" href="?template=<?= $key ?>"><i class="bi bi-download"></i> Template CSV</a>
                            </div>

                            <details class="imp-cols">
                                <summary><i class="bi bi-chevron-right"></i> Lihat <?= count($cols) ?> kolom (<?= count($req) ?> wajib)</summary>
                                <div class="imp-chips">
                                    <?php foreach ($cols as $c): ?>
                                        <span class="imp-chip <?= in_array($c, $req, true) ? 'req' : '' ?>"><?= htmlspecialchars($c) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </details>

                            <label class="imp-drop">
                                <i class="bi bi-cloud-arrow-up imp-drop-ico"></i>
                                <span class="imp-drop-text">
                                    <span class="imp-drop-name">Klik atau seret file ke sini</span>
                                    <small class="imp-drop-meta">CSV, TXT, atau XLSX</small>
                                </span>
                                <button type="button" class="imp-drop-clear" title="Hapus pilihan"><i class="bi bi-x-lg"></i></button>
                                <input type="file" class="imp-file" name="file_<?= $key ?>" accept=".csv,.txt,.xlsx">
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php $first = false; endforeach; ?>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="imp-side">
            <section class="import-card">
                <div class="import-card-title"><i class="bi bi-sliders"></i> Opsi Import</div>
                <div class="import-card-desc">Berlaku untuk semua file yang dipilih.</div>

                <label class="imp-mode">
                    <input type="radio" name="mode" id="modeUpsert" value="upsert" checked>
                    <span class="imp-mode-box">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><strong>Tambah &amp; perbarui</strong>
                        <small>Data baru ditambahkan, data yang sudah ada diperbarui bila berubah. Data lain tidak disentuh.</small></span>
                    </span>
                </label>
                <label class="imp-mode danger">
                    <input type="radio" name="mode" id="modeReplace" value="replace">
                    <span class="imp-mode-box">
                        <i class="bi bi-arrow-left-right"></i>
                        <span><strong>Ganti seluruh data</strong>
                        <small>Isi tabel dihapus dulu, lalu diisi sesuai file. Dipakai bila file adalah ekspor lengkap. Tidak berlaku untuk Master Barang.</small></span>
                    </span>
                </label>

                <div class="mt-3">
                    <div class="imp-switch form-check form-switch ps-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="dry_run" id="dryRun" value="1">
                        <label for="dryRun">Simulasi dulu
                            <small>Cek file dan lihat hasilnya tanpa menyimpan apa pun.</small></label>
                    </div>
                    <div class="imp-switch form-check form-switch ps-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="auto_items" id="autoItems" value="1">
                        <label for="autoItems">Buat otomatis barang yang belum ada
                            <small>Jika mati, kode barang yang tidak ada di Master Barang dianggap error. Aktifkan hanya bila kode barangnya memang baru.</small></label>
                    </div>
                    <div class="imp-switch form-check form-switch ps-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="skip_errors" id="skipErrors" value="1">
                        <label for="skipErrors">Lewati baris yang error
                            <small>Jika mati, satu baris error membatalkan seluruh file tersebut.</small></label>
                    </div>
                </div>

                <div class="imp-selected">
                    <span><i class="bi bi-files"></i> File dipilih</span>
                    <b id="selCount">0</b>
                </div>

                <button type="submit" class="import-submit" id="submitBtn">
                    <i class="bi bi-upload"></i> <span id="submitLabel">Import Sekarang</span>
                </button>
            </section>

            <section class="import-card">
                <div class="import-card-title"><i class="bi bi-info-circle"></i> Catatan Format</div>
                <div class="import-info">
                    <div><strong>Tanggal:</strong> YYYY-MM-DD atau DD/MM/YYYY.</div>
                    <div><strong>Angka:</strong> boleh <code>1500000</code>, <code>1.500.000</code>, atau <code>1500,50</code>.</div>
                    <div><strong>Pemisah CSV:</strong> koma, titik koma, tab (otomatis).</div>
                    <div><strong>Urutan &amp; relasi:</strong> data diproses dari induk ke turunan (Master Barang → SO → WO → Status DO / Invoice / Produksi; PB → SB; PO → Mutasi → Hutang). Baris yang induknya belum ada ditolak, kecuali PO/Mutasi yang hanya diberi peringatan.</div>
                    <div><strong>Kolom yang tidak ada di file</strong> tidak diubah pada data yang sudah ada.</div>
                    <div><strong>Batas upload server:</strong> <?= htmlspecialchars(ini_get('upload_max_filesize')) ?></div>
                </div>
            </section>
            </div>
        </div>

    </div>
    </form>

</main>

<div class="imp-overlay" id="impOverlay">
    <div class="imp-overlay-box">
        <div class="spinner-border" role="status"></div>
        <strong id="overlayTitle">Memproses file…</strong>
        <small>Jangan tutup atau muat ulang halaman ini.</small>
    </div>
</div>

<script>
(function () {
    const form  = document.getElementById('importForm');
    const files = form.querySelectorAll('.imp-file');

    function fmtSize(b) {
        if (b < 1024) return b + ' B';
        if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
        return (b / 1048576).toFixed(1) + ' MB';
    }

    function refresh() {
        const per = {};
        let total = 0;
        files.forEach(f => {
            const box  = f.closest('.imp-ds');
            const drop = f.closest('.imp-drop');
            const has  = f.files && f.files.length > 0;
            box.classList.toggle('has-file', has);
            drop.classList.toggle('filled', has);
            drop.querySelector('.imp-drop-ico').className = 'bi imp-drop-ico ' + (has ? 'bi-file-earmark-check-fill' : 'bi-cloud-arrow-up');
            drop.querySelector('.imp-drop-name').textContent = has ? f.files[0].name : 'Klik atau seret file ke sini';
            drop.querySelector('.imp-drop-meta').textContent = has ? fmtSize(f.files[0].size) : 'CSV, TXT, atau XLSX';
            if (has) { total++; per[box.dataset.group] = (per[box.dataset.group] || 0) + 1; }
        });
        document.querySelectorAll('.badge-count').forEach(b => {
            const g = b.id.replace('cnt-', '');
            b.textContent = per[g] || 0;
            b.style.display = per[g] ? 'inline-block' : 'none';
        });
        document.getElementById('selCount').textContent = total;
        const dry = document.getElementById('dryRun').checked;
        document.getElementById('submitLabel').textContent = dry ? 'Jalankan Simulasi' : 'Import Sekarang';
    }

    files.forEach(f => {
        f.addEventListener('change', refresh);
        const drop = f.closest('.imp-drop');
        ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, () => drop.classList.add('drag')));
        ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, () => drop.classList.remove('drag')));
        drop.querySelector('.imp-drop-clear').addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            f.value = ''; refresh();
        });
    });
    document.getElementById('dryRun').addEventListener('change', refresh);

    form.addEventListener('submit', (e) => {
        const any = Array.from(files).some(f => f.files && f.files.length);
        if (!any) { e.preventDefault(); alert('Pilih minimal satu file untuk diimport.'); return; }
        const replace = document.getElementById('modeReplace').checked;
        const dry = document.getElementById('dryRun').checked;
        if (replace && !dry && !confirm('Mode "Ganti seluruh data" akan MENGHAPUS isi tabel yang dipilih sebelum diisi ulang. Lanjutkan?')) {
            e.preventDefault(); return;
        }
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('submitLabel').textContent = 'Memproses…';
        document.getElementById('overlayTitle').textContent = dry ? 'Menjalankan simulasi…' : 'Mengimport data…';
        document.getElementById('impOverlay').classList.add('show');
    });
    refresh();
})();
</script>

<?php require_once 'includes/footer.php'; ?>