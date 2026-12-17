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

$pageTitle = 'Import Data';
$activePage = 'import';
$basePath = '';
require_once 'includes/header.php';

function imp_n($n) { return number_format((int) $n, 0, ',', '.'); }
?>

<style>
.import-page { background:#f5f7fc; min-height:calc(100vh - 80px); padding:28px; color:#25364d; }
.import-heading { margin-bottom:24px; }
.import-heading h1 { font-size:24px; font-weight:800; margin-bottom:8px; color:#25364d; }
.import-heading p { color:#718096; margin:0; font-size:14px; }
.import-card { background:#fff; border:1px solid #e5eaf2; border-radius:14px; padding:24px; box-shadow:0 4px 15px rgba(30,50,80,.04); margin-bottom:22px; }
.import-card-title { font-size:17px; font-weight:700; margin-bottom:7px; }
.import-card-desc { color:#7b8798; font-size:13px; margin-bottom:18px; }    
.import-alert { border-radius:9px; padding:13px 16px; margin-bottom:18px; }
.import-submit { background:#0866c6; color:#fff; border:none; border-radius:8px; padding:11px 22px; font-weight:600; width:100%; }
.import-submit:hover { background:#0754a3; color:#fff; }
.import-info { background:#eff6ff; border:1px solid #d8e8fa; border-radius:10px; padding:16px; font-size:13px; color:#40536d; }

.imp-tabs { border-bottom:1px solid #e5eaf2; gap:6px; margin-bottom:18px; }
.imp-tabs .nav-link { color:#64748b; font-weight:600; font-size:14px; border:0; border-bottom:3px solid transparent; border-radius:0; padding:10px 14px; }
.imp-tabs .nav-link.active { color:#0866c6; border-bottom-color:#0866c6; background:transparent; }
.imp-tabs .badge-count { background:#0866c6; color:#fff; border-radius:20px; font-size:11px; padding:2px 7px; margin-left:6px; display:none; }

.imp-ds { border:1px solid #e5eaf2; border-radius:12px; padding:16px 18px; margin-bottom:14px; background:#fbfcff; transition:border-color .15s, background .15s; }
.imp-ds.has-file { border-color:#0866c6; background:#f2f8ff; }
.imp-ds-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; }
.imp-ds-title { font-weight:700; font-size:15px; }
.imp-ds-title i { color:#0866c6; margin-right:6px; }
.imp-ds-desc { color:#7b8798; font-size:12.5px; margin:3px 0 10px; }
.imp-chips { display:flex; flex-wrap:wrap; gap:5px; margin-bottom:12px; }
.imp-chip { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:11.5px; background:#eef2f8; color:#475569; border-radius:6px; padding:2px 7px; }
.imp-chip.req { background:#fff1e6; color:#b45309; font-weight:600; }
.imp-tpl { font-size:12.5px; text-decoration:none; white-space:nowrap; }

.imp-table th { color:#64748b; font-size:12px; text-transform:uppercase; background:#f8fafc; white-space:nowrap; }
.imp-table td { font-size:13.5px; vertical-align:middle; }
.imp-errlist { font-size:12.5px; max-height:220px; overflow:auto; background:#fff7f7; border:1px solid #f3d0d0; border-radius:8px; padding:10px 14px; margin:8px 0 0; }

@media(max-width:768px){ .import-page{padding:18px 12px;} .import-card{padding:16px;} .import-heading h1{font-size:20px;} }
</style>

<main class="import-page">

    <div class="import-heading">
        <h1><i class="bi bi-cloud-arrow-up-fill text-primary"></i> Import Data ERP</h1>
        <p>Perbarui data dashboard Penjualan, Pembelian, dan Produksi dari file ekspor ERP (CSV atau XLSX).</p>
    </div>

    <?php if ($globalError): ?>
        <div class="alert alert-danger import-alert"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($globalError) ?></div>
    <?php endif; ?>

    <?php if ($results): ?>
    <section class="import-card">
        <div class="import-card-title">
            <i class="bi bi-clipboard-data text-primary"></i> Hasil Import
            <?php if ($simulated): ?><span class="badge text-bg-warning ms-2">Simulasi – tidak ada data yang disimpan</span><?php endif; ?>
        </div>
        <div class="table-responsive mt-3">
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
                            <?php if (!empty($r['file'])): ?><div class="text-secondary small"><?= htmlspecialchars($r['file']) ?></div><?php endif; ?>
                        </td>
                        <td class="text-end"><?= imp_n($r['total']) ?></td>
                        <td class="text-end text-success fw-semibold"><?= imp_n($r['inserted']) ?></td>
                        <td class="text-end text-primary fw-semibold"><?= imp_n($r['updated']) ?></td>
                        <td class="text-end text-secondary"><?= imp_n($r['unchanged']) ?></td>
                        <td class="text-end <?= $r['skipped'] ? 'text-danger' : 'text-secondary' ?>"><?= imp_n($r['skipped']) ?></td>
                        <td class="text-end"><?= imp_n($r['items_created']) ?></td>
                        <td>
                            <?php if ($failed): ?>
                                <span class="badge text-bg-danger">Gagal</span>
                            <?php elseif ($hasErr): ?>
                                <span class="badge text-bg-warning">Sebagian</span>
                            <?php else: ?>
                                <span class="badge text-bg-success"><?= $simulated ? 'Lolos' : 'Berhasil' ?></span>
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
                                    <summary class="small text-danger"><?= imp_n($r['error_count']) ?> baris bermasalah<?= $r['error_count'] > count($r['errors']) ? ' (100 pertama ditampilkan)' : '' ?></summary>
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
                <div class="import-card-title"><i class="bi bi-file-earmark-spreadsheet text-primary"></i> Pilih File per Data</div>
                <div class="import-card-desc">
                    Pilih file hanya untuk data yang ingin diperbarui. Beberapa file bisa diimport sekaligus.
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
                            $req = import_dataset_required($def);
                        ?>
                        <div class="imp-ds" data-group="<?= $gk ?>">
                            <div class="imp-ds-head">
                                <div>
                                    <div class="imp-ds-title"><i class="bi <?= $def['icon'] ?>"></i><?= htmlspecialchars($def['label']) ?></div>
                                    <div class="imp-ds-desc"><?= htmlspecialchars($def['desc']) ?></div>
                                </div>
                                <a class="imp-tpl" href="?template=<?= $key ?>"><i class="bi bi-download"></i> Template CSV</a>
                            </div>
                            <div class="imp-chips">
                                <?php foreach (import_dataset_columns($def) as $c): ?>
                                    <span class="imp-chip <?= in_array($c, $req, true) ? 'req' : '' ?>"><?= htmlspecialchars($c) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <input type="file" class="form-control imp-file" name="file_<?= $key ?>" accept=".csv,.txt,.xlsx">
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php $first = false; endforeach; ?>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="import-card">
                <div class="import-card-title"><i class="bi bi-sliders text-primary"></i> Opsi Import</div>
                <div class="import-card-desc">Berlaku untuk semua file yang dipilih.</div>

                <div class="mb-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="mode" id="modeUpsert" value="upsert" checked>
                        <label class="form-check-label" for="modeUpsert">
                            <strong>Tambah &amp; perbarui</strong>
                            <div class="small text-secondary">Data baru ditambahkan, data yang sudah ada diperbarui bila berubah. Data lain tidak disentuh.</div>
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="mode" id="modeReplace" value="replace">
                        <label class="form-check-label" for="modeReplace">
                            <strong>Ganti seluruh data</strong>
                            <div class="small text-secondary">Isi tabel dihapus dulu, lalu diisi sesuai file. Dipakai bila file adalah ekspor lengkap. Tidak berlaku untuk Master Barang.</div>
                        </label>
                    </div>
                </div>

                <hr>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="dry_run" id="dryRun" value="1">
                    <label class="form-check-label" for="dryRun"><strong>Simulasi dulu</strong>
                        <div class="small text-secondary">Cek file dan lihat hasilnya tanpa menyimpan apa pun.</div></label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="auto_items" id="autoItems" value="1">
                    <label class="form-check-label" for="autoItems"><strong>Buat otomatis barang yang belum ada</strong>
                        <div class="small text-secondary">Jika tidak dicentang, kode barang yang tidak ada di Master Barang dianggap error. Centang hanya bila kode barangnya memang baru.</div></label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="skip_errors" id="skipErrors" value="1">
                    <label class="form-check-label" for="skipErrors"><strong>Lewati baris yang error</strong>
                        <div class="small text-secondary">Jika tidak dicentang, satu baris error membatalkan seluruh file tersebut.</div></label>
                </div>

                <button type="submit" class="import-submit" id="submitBtn">
                    <i class="bi bi-upload"></i> <span id="submitLabel">Import Sekarang</span>
                </button>
            </section>

            <section class="import-card">
                <div class="import-card-title"><i class="bi bi-info-circle text-primary"></i> Catatan Format</div>
                <div class="import-info">
                    <strong>Tanggal:</strong> YYYY-MM-DD atau DD/MM/YYYY.<br>
                    <strong>Angka:</strong> boleh <code>1500000</code>, <code>1.500.000</code>, atau <code>1500,50</code>.<br>
                    <strong>Pemisah CSV:</strong> koma, titik koma, tab (otomatis).<br>
                    <strong>Urutan &amp; relasi:</strong> data diproses dari induk ke turunan (Master Barang → SO → WO → Status DO / Invoice / Produksi; PB → SB; PO → Mutasi → Hutang). Baris yang induknya belum ada ditolak, kecuali PO/Mutasi yang hanya diberi peringatan.<br>
                    <strong>Kolom yang tidak ada di file</strong> tidak diubah pada data yang sudah ada.<br>
                    <strong>Batas upload server:</strong> <?= htmlspecialchars(ini_get('upload_max_filesize')) ?>
                </div>
            </section>
        </div>

    </div>
    </form>

</main>

<script>
(function () {
    const form = document.getElementById('importForm');
    const files = form.querySelectorAll('.imp-file');
    const counters = {};

    function refresh() {
        const per = {};
        files.forEach(f => {
            const box = f.closest('.imp-ds');
            const has = f.files && f.files.length > 0;
            box.classList.toggle('has-file', has);
            if (has) per[box.dataset.group] = (per[box.dataset.group] || 0) + 1;
        });
        document.querySelectorAll('.badge-count').forEach(b => {
            const g = b.id.replace('cnt-', '');
            b.textContent = per[g] || 0;
            b.style.display = per[g] ? 'inline-block' : 'none';
        });
        const dry = document.getElementById('dryRun').checked;
        document.getElementById('submitLabel').textContent = dry ? 'Jalankan Simulasi' : 'Import Sekarang';
    }
    files.forEach(f => f.addEventListener('change', refresh));
    document.getElementById('dryRun').addEventListener('change', refresh);

    form.addEventListener('submit', (e) => {
        const any = Array.from(files).some(f => f.files && f.files.length);
        if (!any) { e.preventDefault(); alert('Pilih minimal satu file untuk diimport.'); return; }
        const replace = document.getElementById('modeReplace').checked;
        const dry = document.getElementById('dryRun').checked;
        if (replace && !dry && !confirm('Mode "Ganti seluruh data" akan MENGHAPUS isi tabel yang dipilih sebelum diisi ulang. Lanjutkan?')) {
            e.preventDefault(); return;
        }
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        document.getElementById('submitLabel').textContent = 'Memproses…';
    });
    refresh();
})();
</script>

<?php require_once 'includes/footer.php'; ?>
