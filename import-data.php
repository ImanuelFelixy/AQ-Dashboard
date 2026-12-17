<?php
require_once 'koneksi.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_FILES['file_csv']) ||
            $_FILES['file_csv']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Silakan pilih file CSV terlebih dahulu.');
        }

        $file = $_FILES['file_csv']['tmp_name'];
        $handle = fopen($file, 'r');

        if (!$handle) {
            throw new Exception('File tidak dapat dibaca.');
        }

        // Membaca header CSV
        $header = fgetcsv($handle, 0, ',');
        if (!$header) {
            throw new Exception('Header CSV tidak ditemukan.');
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map(function ($v) {
            return strtolower(trim($v));
        }, $header);

        $required = [
            'jenis', 'nomor', 'tanggal',
            'kode_barang', 'qty', 'referensi_pb'
        ];

        foreach ($required as $col) {
            if (!in_array($col, $header)) {
                throw new Exception("Kolom '$col' tidak ditemukan.");
            }
        }

        $index = array_flip($header);
        $conn->beginTransaction();

        $inserted = 0;
        $updated = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if (count($row) < count($header)) {
                $skipped++;
                continue;
            }

            $jenis = strtoupper(trim($row[$index['jenis']]));
            $nomor = trim($row[$index['nomor']]);
            $tanggal = trim($row[$index['tanggal']]);
            $kode = trim($row[$index['kode_barang']]);
            $qty = (int) $row[$index['qty']];
            $referensi = trim($row[$index['referensi_pb']]);

            if (!$nomor || !$kode || !$tanggal) {
                $skipped++;
                continue;
            }

            // Validasi tanggal
            $date = DateTime::createFromFormat('Y-m-d', $tanggal);
            if (!$date || $date->format('Y-m-d') !== $tanggal) {
                throw new Exception("Format tanggal salah pada nomor $nomor. Gunakan YYYY-MM-DD.");
            }

            if (!in_array($jenis, ['PB', 'SB', 'PP'])) {
                throw new Exception("Jenis data '$jenis' tidak dikenal.");
            }

            if ($jenis === 'PB') {
                // PB menggunakan No_PB sebagai primary key
                $check = $conn->prepare(
                    "SELECT No_PB FROM pb WHERE No_PB = ?"
                );
                $check->execute([$nomor]);

                if ($check->fetch()) {
                    $sql = "UPDATE pb
                            SET kode_barang = ?,
                                Tgl_Trans = ?,
                                Jumlah_PB = ?
                            WHERE No_PB = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$kode, $tanggal, $qty, $nomor]);
                    $updated++;
                } else {
                    $sql = "INSERT INTO pb
                            (No_PB, kode_barang, Tgl_Trans, Jumlah_PB)
                            VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$nomor, $kode, $tanggal, $qty]);
                    $inserted++;
                }

            } elseif ($jenis === 'SB') {
                // Hindari import ulang data SB yang sama
                $check = $conn->prepare(
                    "SELECT id_sb FROM sb
                     WHERE No_SB = ? AND No_PB = ?
                     AND Tgl_Trans = ? AND Keluar = ?"
                );
                $check->execute([
                    $nomor, $referensi, $tanggal, $qty
                ]);

                if ($check->fetch()) {
                    $skipped++;
                    continue;
                }

                $id = (int) $conn->query(
                    "SELECT COALESCE(MAX(id_sb), 0) + 1 FROM sb"
                )->fetchColumn();

                $stmt = $conn->prepare(
                    "INSERT INTO sb
                     (id_sb, No_SB, Tgl_Trans, No_PB, Keluar)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $id, $nomor, $tanggal, $referensi, $qty
                ]);
                $inserted++;

            } elseif ($jenis === 'PP') {
                // Hindari import ulang data PP yang sama
                $check = $conn->prepare(
                    "SELECT id_bahan_potong FROM pp
                     WHERE No_PP = ? AND kode_barang = ?
                     AND Tgl_Trans = ? AND Keluar = ?"
                );
                $check->execute([
                    $nomor, $kode, $tanggal, $qty
                ]);

                if ($check->fetch()) {
                    $skipped++;
                    continue;
                }

                $id = (int) $conn->query(
                    "SELECT COALESCE(MAX(id_bahan_potong), 0) + 1 FROM pp"
                )->fetchColumn();

                $stmt = $conn->prepare(
                    "INSERT INTO pp
                     (id_bahan_potong, No_PP, Tgl_Trans,
                      kode_barang, Keluar)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $id, $nomor, $tanggal, $kode, $qty
                ]);
                $inserted++;
            }
        }

        fclose($handle);
        $conn->commit();

        $message = "Import berhasil! Data baru: $inserted, diperbarui: $updated, dilewati: $skipped.";

    } catch (Throwable $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }

        if (isset($handle) && is_resource($handle)) {
            fclose($handle);
        }

        $error = $e->getMessage();
    }
}
?>


<?php
$pageTitle = 'Import Data';
$activePage = 'import';
$basePath = '';

require_once 'includes/header.php';
?>

<style>
.import-page {
    background: #f5f7fc;
    min-height: calc(100vh - 80px);
    padding: 28px;
    color: #25364d;
}

.import-heading {
    margin-bottom: 24px;
}

.import-heading h1 {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 8px;
    color: #25364d;
}

.import-heading p {
    color: #718096;
    margin: 0;
    font-size: 14px;
}

.import-card {
    background: #fff;
    border: 1px solid #e5eaf2;
    border-radius: 14px;
    padding: 26px;
    box-shadow: 0 4px 15px rgba(30, 50, 80, .04);
    margin-bottom: 22px;
}

.import-card-title {
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 7px;
}

.import-card-desc {
    color: #7b8798;
    font-size: 13px;
    margin-bottom: 22px;
}

.import-upload {
    border: 2px dashed #cbd8e8;
    background: #f8faff;
    border-radius: 12px;
    padding: 30px 20px;
    text-align: center;
}

.import-upload i {
    font-size: 38px;
    color: #0866c6;
}

.import-upload input {
    max-width: 100%;
    margin: 18px auto 0;
}

.import-submit {
    background: #0866c6;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 11px 22px;
    font-weight: 600;
    margin-top: 20px;
}

.import-submit:hover {
    background: #0754a3;
    color: white;
}

.import-info {
    background: #eff6ff;
    border: 1px solid #d8e8fa;
    border-radius: 10px;
    padding: 17px;
    font-size: 13px;
    color: #40536d;
}

.import-alert {
    border-radius: 9px;
    padding: 13px 16px;
    margin-bottom: 18px;
}

.import-table th {
    color: #64748b;
    font-size: 12px;
    text-transform: uppercase;
    background: #f8fafc;
}

.import-table td {
    font-size: 14px;
    vertical-align: middle;
}

@media(max-width: 768px) {
    .import-page {
        padding: 18px 12px;
    }

    .import-card {
        padding: 18px;
    }

    .import-heading h1 {
        font-size: 20px;
    }
}
</style>

<main class="import-page">

    <div class="import-heading">
        <h1>
            <i class="bi bi-cloud-arrow-up-fill text-primary"></i>
            Import Data ERP
        </h1>
        <p>
            Perbarui data dashboard Aquamate melalui file ekspor dari sistem ERP.
        </p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-success import-alert">
            <i class="bi bi-check-circle-fill"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger import-alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <div class="col-lg-8">
            <section class="import-card">

                <div class="import-card-title">
                    <i class="bi bi-file-earmark-spreadsheet text-primary"></i>
                    Upload File Data
                </div>

                <div class="import-card-desc">
                    Pilih file CSV yang diekspor dari ERP untuk dimasukkan ke database.
                </div>

                <form method="POST" enctype="multipart/form-data">

                    <div class="import-upload">
                        <i class="bi bi-cloud-arrow-up"></i>

                        <h6 class="fw-bold mt-3">
                            Pilih File untuk Diimport
                        </h6>

                        <p class="text-secondary small mb-0">
                            Format yang didukung saat ini: CSV
                        </p>

                        <input
                            type="file"
                            name="file_csv"
                            class="form-control"
                            accept=".csv"
                            required
                        >
                    </div>

                    <button type="submit" class="import-submit">
                        <i class="bi bi-upload"></i>
                        Import Sekarang
                    </button>

                </form>

            </section>
        </div>

        <div class="col-lg-4">
            <section class="import-card">

                <div class="import-card-title">
                    <i class="bi bi-info-circle text-primary"></i>
                    Informasi Import
                </div>

                <div class="import-card-desc">
                    Perhatikan format data sebelum melakukan import.
                </div>

                <div class="import-info">
                    <strong>Kolom yang diperlukan:</strong>
                    <p class="mt-2 mb-2">
                        jenis, nomor, tanggal, kode_barang, qty, referensi_pb
                    </p>

                    <hr>

                    <strong>Jenis transaksi:</strong>
                    <ul class="mt-2 mb-2">
                        <li>PB - Permintaan Barang</li>
                        <li>SB - Serah Barang</li>
                        <li>PP - Proses Potong</li>
                    </ul>

                    <strong>Format tanggal:</strong>
                    <p class="mb-0 mt-1">YYYY-MM-DD</p>
                </div>

            </section>
        </div>

    </div>

</main>

<?php require_once 'includes/footer.php'; ?>
