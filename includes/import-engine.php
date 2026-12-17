<?php
/**
 * Mesin import data Aquamate.
 *
 * Mendukung file CSV (pemisah , ; tab |) dan XLSX untuk seluruh tabel yang
 * ditampilkan di dashboard Penjualan, Pembelian, dan Produksi.
 *
 * Cara kerja per dataset:
 *   1. Baca file, petakan header ke kolom database.
 *   2. Validasi & normalisasi seluruh baris (tanggal, angka, enum, panjang teks).
 *   3. Tulis ke database dalam satu transaksi: baris baru di-INSERT, baris yang
 *      sudah ada di-UPDATE hanya bila nilainya berubah. Baris dicocokkan lewat
 *      kunci alami (mis. no_so, no_wo) dan nomor kemunculannya di dalam file,
 *      sehingga baris kembar yang memang sah (mis. beberapa baris PP/SB/produksi
 *      yang identik) tidak ikut hilang.
 */

// ---------------------------------------------------------------------------
// Helper pembuat spesifikasi kolom
// ---------------------------------------------------------------------------
function col_str(array $o = [])            { return $o + ['type' => 'str']; }
function col_int(array $o = [])            { return $o + ['type' => 'int']; }
function col_dec(int $p, int $s, array $o = []) { return $o + ['type' => 'dec', 'p' => $p, 's' => $s]; }
function col_date(array $o = [])           { return $o + ['type' => 'date']; }
function col_enum(array $values, array $o = []) { return $o + ['type' => 'enum', 'values' => $values]; }

// ---------------------------------------------------------------------------
// Definisi dataset
// ---------------------------------------------------------------------------
function import_datasets(): array
{
    $itemAlias = ['alias' => ['kode', 'kode_item', 'item_code']];

    return [

        // ===================== MASTER =====================
        'items' => [
            'group' => 'master', 'label' => 'Master Barang', 'icon' => 'bi-boxes',
            'table' => 'items', 'id' => null, 'pk' => 'kode_barang',
            'key' => ['kode_barang'], 'required' => ['kode_barang'],
            'noreplace' => true,
            'desc' => 'Daftar barang. Dipakai oleh semua dashboard (nama, satuan, ukuran).',
            'cols' => [
                'kode_barang' => col_str($itemAlias),
                'nama_barang' => col_str(),
                'satuan'      => col_str(),
                'lokasi'      => col_int(),
                'height'      => col_int(),
                'width'       => col_int(),
                'tebal'       => col_int(),
            ],
            'sample' => ['FL10', 'Float Glass 10mm', 'LBR', 0, 3660, 2440, 10],
        ],

        // ===================== PENJUALAN =====================
        'sales_order' => [
            'group' => 'penjualan', 'label' => 'Sales Order (SO)', 'icon' => 'bi-receipt',
            'table' => 'sales_order', 'id' => null, 'pk' => 'no_so',
            'key' => ['no_so'], 'required' => ['no_so'],
            'desc' => 'Header sales order: pelanggan, sales, qty, dan total rupiah.',
            'cols' => [
                'no_so'          => col_str(),
                'Inquiry_Date'   => col_date(),
                'Confirm_Date'   => col_date(),
                'Nama_Pelanggan' => col_str(),
                'Qty_order'      => col_int(),
                'Total_rp'       => col_dec(15, 2),
                'Sales'          => col_str(),
                'Alamat'         => col_str(),
                'Status'         => col_str(),
            ],
            'sample' => ['SO-2612-0001-00', '2026-12-01', '2026-12-02', 'PT Contoh', 10, 15000000, 'AI-R', 'Surabaya', 'Sudah Final'],
        ],
        'work_order' => [
            'group' => 'penjualan', 'label' => 'Work Order (WO)', 'icon' => 'bi-clipboard-check',
            'table' => 'work_order', 'id' => null, 'pk' => 'no_wo',
            'key' => ['no_wo'], 'required' => ['no_wo'],
            'refs' => [['col' => 'no_so', 'table' => 'sales_order', 'pcol' => 'no_so', 'label' => 'Sales Order', 'strict' => true]],
            'bp_prefix' => true, // kode barang WO tanpa awalan BP- otomatis dicocokkan ke kode ber-BP- di Master Barang
            'desc' => 'Detail pekerjaan per SO: bentuk, ukuran, qty, qty DO, status kirim.',
            'cols' => [
                'no_wo'                => col_str(),
                'no_so'                => col_str(),
                'tgl_trans_wo'         => col_date(),
                'tgl_estimasi_selesai' => col_date(),
                'kode_barang'          => col_str($itemAlias),
                'Bentuk'               => col_str(),
                'Height'               => col_int(),
                'Width'                => col_int(),
                'Qty'                  => col_int(),
                'qty_do'               => col_int(['default' => 0]),
                'Prioritas_Reguler'    => col_enum(['Prioritas', 'Reguler'], ['default' => 'Reguler']),
                'Status_Kirim'         => col_enum(['Terkirim', 'Kirim Parsial', 'Belum Terkirim']),
                'qty_optimasi'         => col_int(),
            ],
            'derive' => function (array &$v) {
                // Status kirim dihitung dari qty_do bila tidak ada di file.
                if (($v['Status_Kirim'] ?? null) === null && ($v['qty_do'] ?? null) !== null && ($v['Qty'] ?? null) !== null) {
                    $do = (int) $v['qty_do']; $q = (int) $v['Qty'];
                    $v['Status_Kirim'] = $do <= 0 ? 'Belum Terkirim' : ($do >= $q ? 'Terkirim' : 'Kirim Parsial');
                }
            },
            'ins' => function (array &$v) {
                if (($v['qty_optimasi'] ?? null) === null && ($v['Qty'] ?? null) !== null) $v['qty_optimasi'] = $v['Qty'];
                if (($v['Status_Kirim'] ?? null) === null) $v['Status_Kirim'] = 'Belum Terkirim';
            },
            'sample' => ['WO-2612-0001-01-00', 'SO-2612-0001-00', '2026-12-02', '2026-12-20', 'BP-FL10T', 'KOTAK', 1200, 800, 2, 0, 'Reguler', 'Belum Terkirim', 2],
        ],
        'status_do' => [
            'group' => 'penjualan', 'label' => 'Status DO / Pengiriman', 'icon' => 'bi-truck',
            'table' => 'status_do', 'id' => 'id_sdo',
            'key' => ['no_so', 'no_wo', 'no_do'], 'required' => ['no_so', 'no_wo'],
            'refs' => [
                ['col' => 'no_so', 'table' => 'sales_order', 'pcol' => 'no_so', 'label' => 'Sales Order', 'strict' => true],
                ['col' => 'no_wo', 'table' => 'work_order', 'pcol' => 'no_wo', 'label' => 'Work Order', 'strict' => true],
            ],
            'desc' => 'Pengiriman per WO: nomor DO, tanggal kirim/terima, nomor invoice.',
            'cols' => [
                'no_so'      => col_str(),
                'no_wo'      => col_str(),
                'no_do'      => col_str(),
                'tgl_kirim'  => col_date(),
                'tgl_terima' => col_date(),
                'no_invoice' => col_str(),
            ],
            'sample' => ['SO-2612-0001-00', 'WO-2612-0001-01-00', 'DO-26120001', '2026-12-10', '2026-12-11', 'NJ-26120001'],
        ],
        'invoice_per_so' => [
            'group' => 'penjualan', 'label' => 'Invoice per SO', 'icon' => 'bi-cash-coin',
            'table' => 'invoice_per_so', 'id' => 'id_ips',
            'key' => ['no_so'], 'required' => ['no_so'],
            'refs' => [['col' => 'no_so', 'table' => 'sales_order', 'pcol' => 'no_so', 'label' => 'Sales Order', 'strict' => true]],
            'desc' => 'Total yang sudah dan belum di-invoice untuk tiap SO.',
            'cols' => [
                'no_so'               => col_str(),
                'tgl_final'           => col_date(),
                'total_sudah_invoice' => col_dec(10, 0),
                'total_belum_invoice' => col_dec(10, 0),
            ],
            'sample' => ['SO-2612-0001-00', '2026-12-15', 15000000, 0],
        ],

        // ===================== PEMBELIAN =====================
        'purchase_request' => [
            'group' => 'pembelian', 'label' => 'Purchase Request (PR)', 'icon' => 'bi-journal-text',
            'table' => 'purchase_request', 'id' => null,
            'key' => ['no_pr', 'kode_barang'], 'required' => ['no_pr', 'kode_barang'],
            'desc' => 'Permintaan pembelian per divisi dan statusnya (Sudah PO / Belum PO).',
            'cols' => [
                'no_pr'          => col_str(),
                'divisi'         => col_str(),
                'tgl_permintaan' => col_date(),
                'deadline'       => col_date(),
                'kode_barang'    => col_str($itemAlias),
                'qty'            => col_int(),
                'status'         => col_enum(['Sudah PO', 'Belum PO'], ['default' => 'Belum PO']),
            ],
            'sample' => ['PR-2026-12-001', 'Produksi', '2026-12-01', '2026-12-10', 'FL10', 100, 'Belum PO'],
        ],
        'purchase_order' => [
            'group' => 'pembelian', 'label' => 'Purchase Order (PO)', 'icon' => 'bi-bag-check',
            'table' => 'purchase_order', 'id' => 'id_po',
            'key' => ['no_po', 'kode_barang'], 'required' => ['no_po', 'kode_barang'],
            'desc' => 'Item PO, qty, sisa qty, dan status penerimaan (dipakai juga untuk Outstanding PO).',
            'cols' => [
                'no_po'         => col_str(['alias' => ['no_trans']]),
                'tgl_trans'     => col_date(),
                'tgl_kirim'     => col_date(),
                'nama_supplier' => col_str(),
                'jumlah'        => col_int(['clamp' => true]),
                'kode_barang'   => col_str($itemAlias),
                'subtotal'      => col_dec(10, 0),
                'qty'           => col_int(),
                'sisa_qty'      => col_int(),
                'status'        => col_enum(['Belum Diterima', 'Diterima Sebagian', 'Diterima Penuh']),
                'keterangan'    => col_str(),
            ],
            'derive' => function (array &$v) {
                if (($v['status'] ?? null) === null && ($v['sisa_qty'] ?? null) !== null && ($v['qty'] ?? null) !== null) {
                    $s = (int) $v['sisa_qty']; $q = (int) $v['qty'];
                    $v['status'] = $s <= 0 ? 'Diterima Penuh' : ($s >= $q ? 'Belum Diterima' : 'Diterima Sebagian');
                }
            },
            'ins' => function (array &$v) {
                if (($v['sisa_qty'] ?? null) === null && ($v['qty'] ?? null) !== null) $v['sisa_qty'] = $v['qty'];
                if (($v['status'] ?? null) === null) $v['status'] = 'Belum Diterima';
            },
            'sample' => ['PO-26120001', '2026-12-02', '2026-12-09', 'MSA', 36000000, 'FL10', 36000000, 40, 40, 'Belum Diterima', ''],
        ],
        'mutasi_pembelian' => [
            'group' => 'pembelian', 'label' => 'Mutasi Pembelian (Nota Beli)', 'icon' => 'bi-cart-check',
            'table' => 'mutasi_pembelian', 'id' => 'id_pembelian', 'fk_items' => true,
            'key' => ['no_pembelian', 'no_po', 'kode_barang'], 'required' => ['no_pembelian', 'kode_barang'],
            'refs' => [['col' => 'no_po', 'table' => 'purchase_order', 'pcol' => 'no_po', 'label' => 'Purchase Order', 'strict' => false]],
            'desc' => 'Pembelian bahan baku per nota: supplier, qty, luas, berat, total harga.',
            'cols' => [
                'no_pembelian'     => col_str(['alias' => ['no_trans', 'no_nota', 'no_nb']]),
                'tgl_faktur_pajak' => col_date(),
                'no_po'            => col_str(),
                'nama_supplier'    => col_str(),
                'kode_barang'      => col_str($itemAlias),
                'qty'              => col_int(),
                'luas_m2'          => col_dec(10, 0),
                'berat'            => col_dec(10, 0),
                'total_harga_rp'   => col_dec(10, 0),
                'total_nominal_po' => col_dec(10, 0),
            ],
            'sample' => ['NB-00-26120001', '2026-12-05', 'PO-26120001', 'MSA', 'FL10', 20, 8930, 223260, 21611568, 21611568],
        ],
        'payable_aging' => [
            'group' => 'pembelian', 'label' => 'Hutang / Belum Dilunasi', 'icon' => 'bi-hourglass-split',
            'table' => 'payable_aging', 'id' => 'payable_id',
            'key' => ['no_pembelian'], 'required' => ['no_pembelian'],
            'refs' => [['col' => 'no_pembelian', 'table' => 'mutasi_pembelian', 'pcol' => 'no_pembelian', 'label' => 'Mutasi Pembelian', 'strict' => false]],
            'desc' => 'Nota pembelian beserta jatuh tempo dan kurang bayar.',
            'cols' => [
                'no_pembelian'        => col_str(),
                'no_pelunasan'        => col_str(),
                'tgl_pembelian'       => col_date(),
                'tgl_tempo_pembelian' => col_date(),
                'kurang_bayar_rp'     => col_dec(10, 0),
            ],
            'sample' => ['NB-00-26120001', '', '2026-12-05', '2027-01-09', 21611568],
        ],
        'kartu_stok' => [
            'group' => 'pembelian', 'label' => 'Kartu Stok', 'icon' => 'bi-archive',
            'table' => 'kartu_stok', 'id' => 'id_Kartu_Stok', 'fk_items' => true,
            'key' => ['kode_barang', 'awal', 'masuk', 'keluar', 'sisa'],
            'required' => ['kode_barang', 'awal', 'masuk', 'keluar'],
            'desc' => 'Stok awal, masuk, keluar, dan sisa per barang (sisa dihitung otomatis bila kosong).',
            'cols' => [
                'kode_barang' => col_str($itemAlias),
                'awal'        => col_int(),
                'masuk'       => col_int(),
                'keluar'      => col_int(),
                'sisa'        => col_int(),
            ],
            'derive' => function (array &$v) {
                if (($v['sisa'] ?? null) === null) {
                    $v['sisa'] = (int) ($v['awal'] ?? 0) + (int) ($v['masuk'] ?? 0) - (int) ($v['keluar'] ?? 0);
                }
            },
            'sample' => ['FL10', 135, 1150, 1015, 270],
        ],

        // ===================== PRODUKSI =====================
        'produksi' => [
            'group' => 'produksi', 'label' => 'Hasil Produksi per Mesin', 'icon' => 'bi-gear-wide-connected',
            'table' => 'produksi', 'id' => 'id_produksi',
            'key' => ['No_wo', 'Nama_Mesin', 'tgl_update', 'user_operator', 'Qty'],
            'required' => ['No_wo', 'Nama_Mesin', 'tgl_update'],
            'refs' => [['col' => 'No_wo', 'table' => 'work_order', 'pcol' => 'no_wo', 'label' => 'Work Order', 'strict' => true]],
            'ignore' => ['id_pp', 'm1_ok', 'm1_rjk', 'm3_ok', 'm3_rjk'],
            'desc' => 'Output produksi per WO, mesin, dan operator (OK vs reject). m² dan mm² saling dihitung otomatis.',
            'cols' => [
                'No_wo'         => col_str(),
                'Nama_Mesin'    => col_str(),
                'Qty'           => col_int(['round' => true]),
                'qty_reject'    => col_int(['default' => 0, 'round' => true]),
                'mm2_OK'        => col_dec(19, 0),
                'mm2_RJK'       => col_dec(19, 0, ['default' => 0]),
                'user_operator' => col_str(),
                'tgl_update'    => col_date(),
                'm2_OK'         => col_dec(15, 3),
                'm2_RJK'        => col_dec(15, 3, ['default' => 0]),
            ],
            'derive' => function (array &$v) {
                foreach ([['mm2_OK', 'm2_OK'], ['mm2_RJK', 'm2_RJK']] as [$mm, $m]) {
                    $hasMm = array_key_exists($mm, $v) && $v[$mm] !== null;
                    $hasM  = array_key_exists($m, $v) && $v[$m] !== null;
                    if ($hasMm && !$hasM) $v[$m]  = number_format(((float) $v[$mm]) / 1000000, 3, '.', '');
                    if ($hasM && !$hasMm) $v[$mm] = number_format(((float) $v[$m]) * 1000000, 0, '.', '');
                }
            },
            'ins' => function (array &$v) {
                foreach (['qty_reject' => 0, 'mm2_RJK' => 0, 'm2_RJK' => '0.000'] as $c => $d) {
                    if (!array_key_exists($c, $v) || $v[$c] === null) $v[$c] = $d;
                }
            },
            'sample' => ['WO-2612-0001-01-00', 'CUT', 2, 0, 4500000, 0, 'ZN', '2026-12-05', 4.5, 0],
        ],
        'pb' => [
            'group' => 'produksi', 'label' => 'PB – Permintaan Barang', 'icon' => 'bi-box-arrow-in-down',
            'table' => 'pb', 'id' => null, 'pk' => 'No_PB',
            'key' => ['No_PB'], 'required' => ['No_PB'],
            'desc' => 'Permintaan bahan dari produksi ke gudang.',
            'cols' => [
                'No_PB'       => col_str(),
                'kode_barang' => col_str($itemAlias),
                'Tgl_Trans'   => col_date(),
                'Jumlah_PB'   => col_int(),
            ],
            'sample' => ['PB-26120001', 'FL10', '2026-12-01', 21],
        ],
        'sb' => [
            'group' => 'produksi', 'label' => 'SB – Serah Barang', 'icon' => 'bi-box-arrow-up',
            'table' => 'sb', 'id' => 'id_sb',
            'key' => ['No_SB', 'No_PB', 'Tgl_Trans', 'Keluar'], 'required' => ['No_SB', 'No_PB', 'Tgl_Trans', 'Keluar'],
            'refs' => [['col' => 'No_PB', 'table' => 'pb', 'pcol' => 'No_PB', 'label' => 'PB', 'strict' => true]],
            'desc' => 'Barang yang diserahkan gudang untuk suatu PB.',
            'cols' => [
                'No_SB'     => col_str(),
                'Tgl_Trans' => col_date(),
                'No_PB'     => col_str(),
                'Keluar'    => col_int(),
            ],
            'sample' => ['SB-26120001', '2026-12-01', 'PB-26120001', 21],
        ],
        'pp' => [
            'group' => 'produksi', 'label' => 'PP – Proses Potong', 'icon' => 'bi-scissors',
            'table' => 'pp', 'id' => 'id_bahan_potong',
            'key' => ['No_PP', 'kode_barang', 'Tgl_Trans', 'Keluar'], 'required' => ['No_PP', 'kode_barang', 'Tgl_Trans', 'Keluar'],
            'desc' => 'Bahan yang dipakai pada proses potong.',
            'cols' => [
                'No_PP'       => col_str(['alias' => ['no_produksi']]),
                'Tgl_Trans'   => col_date(),
                'kode_barang' => col_str($itemAlias),
                'Keluar'      => col_int(),
            ],
            'sample' => ['PP-261200001', '2026-12-01', 'FL10', 7],
        ],
        'gabungan' => [
            'group' => 'produksi', 'label' => 'Gabungan PB / SB / PP (format lama)', 'icon' => 'bi-layers',
            'special' => 'gabungan',
            'cols_info' => ['jenis', 'nomor', 'tanggal', 'kode_barang', 'qty', 'referensi_pb'],
            'required_info' => ['jenis', 'nomor', 'tanggal', 'kode_barang', 'qty'],
            'desc' => 'Satu file berisi PB, SB, dan PP. Kolom jenis diisi PB, SB, atau PP; referensi_pb wajib untuk SB.',
            'sample' => ['PB', 'PB-26120001', '2026-12-01', 'FL10', 21, ''],
        ],
    ];
}

function import_groups(): array
{
    return [
        'penjualan' => ['label' => 'Penjualan', 'icon' => 'bi-graph-up-arrow'],
        'pembelian' => ['label' => 'Pembelian', 'icon' => 'bi-box-seam'],
        'produksi'  => ['label' => 'Produksi',  'icon' => 'bi-gear'],
        'master'    => ['label' => 'Master Barang', 'icon' => 'bi-boxes'],
    ];
}

/** Nama kolom yang ditampilkan / dipakai pada template. */
function import_dataset_columns(array $def): array
{
    return isset($def['special']) ? $def['cols_info'] : array_keys($def['cols']);
}

function import_dataset_required(array $def): array
{
    return isset($def['special']) ? $def['required_info'] : $def['required'];
}

// ---------------------------------------------------------------------------
// Pembacaan file
// ---------------------------------------------------------------------------
function import_norm_header(string $h): string
{
    $h = preg_replace('/^\xEF\xBB\xBF/', '', $h);
    $h = strtolower(trim($h));
    $h = preg_replace('/[^a-z0-9]+/', '_', $h);
    return trim($h, '_');
}

/** @return array{0: array<int,string>, 1: array<int,array<int,string>>} header, baris data */
function import_read_file(string $path, string $ext): array
{
    $records = $ext === 'xlsx' ? import_read_xlsx($path) : import_read_csv($path);

    // Buang baris kosong di awal agar header ditemukan.
    while ($records && import_row_empty($records[0])) array_shift($records);
    if (!$records) throw new RuntimeException('File kosong atau header tidak ditemukan.');

    $header = array_map(fn($v) => (string) $v, array_shift($records));
    return [$header, $records];
}

function import_row_empty(array $row): bool
{
    foreach ($row as $c) if (trim((string) $c) !== '') return false;
    return true;
}

function import_read_csv(string $path): array
{
    $raw = file_get_contents($path);
    if ($raw === false) throw new RuntimeException('File tidak dapat dibaca.');
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }

    // Deteksi pemisah dari baris pertama yang berisi.
    $firstLine = '';
    foreach (preg_split('/\r\n|\n|\r/', $raw, 20) as $l) {
        if (trim($l) !== '') { $firstLine = $l; break; }
    }
    $best = ','; $bestN = -1;
    foreach ([',', ';', "\t", '|'] as $d) {
        $n = substr_count($firstLine, $d);
        if ($n > $bestN) { $bestN = $n; $best = $d; }
    }

    $h = fopen('php://temp', 'r+');
    fwrite($h, $raw);
    rewind($h);
    $rows = [];
    while (($r = fgetcsv($h, 0, $best, '"', '')) !== false) {
        if ($r === [null]) { $rows[] = []; continue; } // baris kosong tetap dihitung agar nomor baris akurat
        $rows[] = $r;
    }
    fclose($h);
    return $rows;
}

function import_xlsx_col_index(string $ref): int
{
    preg_match('/^([A-Z]+)/', strtoupper($ref), $m);
    $n = 0;
    foreach (str_split($m[1] ?? 'A') as $ch) $n = $n * 26 + (ord($ch) - 64);
    return $n - 1;
}

function import_read_xlsx(string $path): array
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('Ekstensi PHP zip belum aktif, gunakan file CSV.');
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('File XLSX tidak valid.');

    $shared = [];
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $x = simplexml_load_string($ss);
        foreach ($x->si as $si) {
            if (isset($si->t)) { $shared[] = (string) $si->t; continue; }
            $t = '';
            foreach ($si->r as $r) $t .= (string) $r->t;
            $shared[] = $t;
        }
    }

    // Cari sheet pertama lewat workbook.xml + rels.
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wb = $zip->getFromName('xl/workbook.xml');
    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wb !== false && $rels !== false) {
        $wbx = simplexml_load_string($wb);
        $first = $wbx->sheets->sheet[0] ?? null;
        if ($first) {
            $rid = (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $rx = simplexml_load_string($rels);
            foreach ($rx->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $t = ltrim((string) $rel['Target'], '/');
                    $sheetPath = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
                    break;
                }
            }
        }
    }
    $xml = $zip->getFromName($sheetPath);
    $zip->close();
    if ($xml === false) throw new RuntimeException('Sheet pertama pada file XLSX tidak ditemukan.');

    $sx = simplexml_load_string($xml);
    $rows = [];
    $expected = 0;
    foreach ($sx->sheetData->row as $row) {
        $rNum = (int) $row['r'];
        while ($rNum > 0 && count($rows) < $rNum - 1) $rows[] = []; // jaga nomor baris
        $cells = [];
        $max = -1;
        foreach ($row->c as $c) {
            $idx = import_xlsx_col_index((string) $c['r']);
            $t = (string) $c['t'];
            if ($t === 's')               $val = $shared[(int) $c->v] ?? '';
            elseif ($t === 'inlineStr')   { $val = isset($c->is->t) ? (string) $c->is->t : ''; if ($val === '') foreach ($c->is->r as $r) $val .= (string) $r->t; }
            else                          $val = (string) $c->v;
            $cells[$idx] = $val;
            if ($idx > $max) $max = $idx;
        }
        $line = [];
        for ($i = 0; $i <= $max; $i++) $line[] = $cells[$i] ?? '';
        $rows[] = $line;
    }
    return $rows;
}

// ---------------------------------------------------------------------------
// Parsing nilai
// ---------------------------------------------------------------------------
function import_parse_date(string $v): ?string
{
    $v = trim($v);
    if ($v === '' || str_starts_with($v, '0000-00-00')) return null;

    if (preg_match('/^\d{5}(\.\d+)?$/', $v) && (float) $v > 20000 && (float) $v < 80000) { // serial Excel
        $d = new DateTime('1899-12-30');
        $d->modify('+' . (int) floor((float) $v) . ' days');
        return $d->format('Y-m-d');
    }

    $v = preg_replace('/[T\s].*$/', '', $v);
    if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $v, $m)) {
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $v, $m)) {
        [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2})$/', $v, $m)) {
        [$d, $mo, $y] = [(int) $m[1], (int) $m[2], 2000 + (int) $m[3]];
    } else {
        throw new InvalidArgumentException("format tanggal '$v' tidak dikenali (gunakan YYYY-MM-DD atau DD/MM/YYYY)");
    }
    if (!checkdate($mo, $d, $y)) throw new InvalidArgumentException("tanggal '$v' tidak valid");
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

function import_parse_number(string $v, bool $intLike): float
{
    $v = trim(str_replace(["\xC2\xA0", ' '], '', $v));
    $v = preg_replace('/^(rp\.?)/i', '', $v);
    if (preg_match('/^-?\d+(\.\d+)?[eE][+-]?\d+$/', $v)) return (float) $v;

    $hasDot = str_contains($v, '.');
    $hasComma = str_contains($v, ',');
    if ($hasDot && $hasComma) {
        if (strrpos($v, ',') > strrpos($v, '.')) $v = str_replace(',', '.', str_replace('.', '', $v));
        else $v = str_replace(',', '', $v);
    } elseif ($hasComma) {
        $v = substr_count($v, ',') > 1 ? str_replace(',', '', $v) : str_replace(',', '.', $v);
    } elseif ($hasDot) {
        if (substr_count($v, '.') > 1 || ($intLike && preg_match('/^-?\d{1,3}\.\d{3}$/', $v))) $v = str_replace('.', '', $v);
    }
    if (!preg_match('/^-?\d+(\.\d+)?$/', $v)) throw new InvalidArgumentException('bukan angka');
    return (float) $v;
}

/** Ubah satu sel mentah menjadi nilai siap simpan (atau null). */
function import_parse_value(string $name, array $spec, string $raw, bool &$rounded = false)
{
    $raw = trim($raw);
    if ($raw === '') return null;
    // Tanda strip di kolom angka (format akuntansi) berarti nol.
    if (in_array($raw, ['-', '–', '—'], true) && in_array($spec['type'], ['int', 'dec'], true)) {
        return $spec['type'] === 'int' ? 0 : number_format(0, $spec['s'], '.', '');
    }

    switch ($spec['type']) {
        case 'str':
            if (mb_strlen($raw) > 255) throw new InvalidArgumentException("teks terlalu panjang (maks 255 karakter)");
            return $raw;

        case 'date':
            return import_parse_date($raw);

        case 'enum':
            foreach ($spec['values'] as $allowed) {
                if (mb_strtolower($allowed) === mb_strtolower($raw)) return $allowed;
            }
            throw new InvalidArgumentException("nilai '$raw' tidak valid (pilihan: " . implode(', ', $spec['values']) . ')');

        case 'int':
            $n = import_parse_number($raw, empty($spec['round']));
            if (abs($n - round($n)) > 1e-9) {
                if (empty($spec['round'])) throw new InvalidArgumentException("'$raw' harus bilangan bulat");
                $rounded = true; // kolom di database bertipe integer, nilai pecahan dibulatkan
            }
            $n = (int) round($n);
            if ($n > 2147483647 || $n < -2147483648) {
                if (!empty($spec['clamp'])) return $n > 0 ? 2147483647 : -2147483648;
                throw new InvalidArgumentException("angka '$raw' melebihi batas kolom");
            }
            return $n;

        case 'dec':
            $n = round(import_parse_number($raw, $spec['s'] === 0), $spec['s']);
            if (abs($n) >= pow(10, $spec['p'] - $spec['s'])) throw new InvalidArgumentException("angka '$raw' melebihi batas kolom");
            return number_format($n, $spec['s'], '.', '');
    }
    return $raw;
}

/** Bentuk kanonik untuk perbandingan / pencocokan kunci. */
function import_canon(array $spec, $v): string
{
    if ($v === null) return '';
    switch ($spec['type']) {
        case 'int':  return (string) (int) $v;
        case 'dec':  return number_format((float) $v, $spec['s'], '.', '');
        case 'date': $s = substr((string) $v, 0, 10); return $s === '0000-00-00' ? '' : $s;
        default:     return mb_strtolower(trim((string) $v));
    }
}

// ---------------------------------------------------------------------------
// Pemetaan header
// ---------------------------------------------------------------------------
/** @return array{map: array<int,string>, ignored: string[]} indeks kolom file => nama kolom DB */
function import_map_header(array $def, array $header): array
{
    $lookup = [];
    foreach ($def['cols'] as $name => $spec) {
        $lookup[import_norm_header($name)] ??= $name;
        foreach ($spec['alias'] ?? [] as $a) $lookup[import_norm_header($a)] ??= $name;
    }
    $map = []; $ignored = []; $used = [];
    foreach ($header as $i => $h) {
        $n = import_norm_header($h);
        if ($n !== '' && isset($lookup[$n]) && !isset($used[$lookup[$n]])) {
            $map[$i] = $lookup[$n];
            $used[$lookup[$n]] = true;
        } elseif (trim($h) !== '' && $n !== import_norm_header((string) ($def['id'] ?? ''))
                  && !in_array($n, $def['ignore'] ?? [], true)) {
            $ignored[] = trim($h);
        }
    }
    return ['map' => $map, 'ignored' => $ignored];
}

// ---------------------------------------------------------------------------
// Menjalankan import untuk satu dataset
// ---------------------------------------------------------------------------
function import_new_result(string $label): array
{
    return [
        'label' => $label, 'total' => 0, 'inserted' => 0, 'updated' => 0, 'unchanged' => 0,
        'skipped' => 0, 'deleted' => 0, 'items_created' => 0,
        'errors' => [], 'error_count' => 0, 'refs' => [], 'notes' => [], 'aborted' => false, 'fatal' => null,
    ];
}

function import_add_error(array &$res, int $row, string $msg): void
{
    $res['error_count']++;
    if (count($res['errors']) < 100) $res['errors'][] = ['row' => $row, 'msg' => $msg];
}

/**
 * @param array<int,array{0:int,1:array<string,string>}> $rows  [nomorBarisFile, [kolomDB => nilaiMentah]]
 * @param string[] $present kolom DB yang ada di file
 * @param array{replace:bool,dry:bool,skip_errors:bool,auto_items:bool} $opt
 */
function import_run_set(PDO $conn, array $def, array $present, array $rows, array $opt, array $res): array
{
    $cols  = $def['cols'];
    $table = $def['table'];
    $idCol = $def['id'];
    $key   = $def['key'];
    $res['total'] += count($rows);

    // ---- Relasi yang harus ketemu ----
    $refs = [];
    foreach ($def['refs'] ?? [] as $rf) if (in_array($rf['col'], $present, true)) $refs[] = $rf;
    if (in_array('kode_barang', $present, true) && $table !== 'items' && !$opt['auto_items']) {
        $refs[] = ['col' => 'kode_barang', 'table' => 'items', 'pcol' => 'kode_barang', 'label' => 'Master Barang', 'strict' => true, 'items' => true];
    }
    $parents = [];
    foreach ($refs as $i => $rf) {
        $set = [];
        foreach ($conn->query("SELECT DISTINCT `{$rf['pcol']}` FROM `{$rf['table']}`")->fetchAll(PDO::FETCH_COLUMN) as $pv) {
            if ($pv !== null) $set[mb_strtolower(trim((string) $pv))] = (string) $pv;
        }
        $parents[$i] = $set;
    }

    // Kode barang tanpa awalan "BP-" dicocokkan ke kode ber-BP- di Master Barang (bila hanya versi BP- yang ada).
    $bpItems = [];
    $bpFixed = 0;
    if (!empty($def['bp_prefix']) && in_array('kode_barang', $present, true)) {
        foreach ($conn->query('SELECT kode_barang FROM items')->fetchAll(PDO::FETCH_COLUMN) as $k) {
            $bpItems[mb_strtolower(trim((string) $k))] = (string) $k;
        }
    }

    // ---- Tahap 1: validasi semua baris ----
    $parsed = [];
    $roundedCols = [];
    foreach ($rows as [$rowNo, $raw]) {
        $vals = []; $bad = false;
        foreach ($present as $c) {
            try {
                $wasRounded = false;
                $val = import_parse_value($c, $cols[$c], $raw[$c] ?? '', $wasRounded);
                if ($wasRounded) { $roundedCols[$c] = ($roundedCols[$c] ?? 0) + 1; }
                if ($val === null && array_key_exists('default', $cols[$c])) $val = $cols[$c]['default'];
                $vals[$c] = $val;
            } catch (InvalidArgumentException $e) {
                import_add_error($res, $rowNo, "kolom $c: " . $e->getMessage());
                $bad = true;
            }
        }
        if (!$bad) {
            foreach ($def['required'] as $rc) {
                if (!isset($vals[$rc]) || $vals[$rc] === '') {
                    import_add_error($res, $rowNo, "kolom $rc wajib diisi");
                    $bad = true;
                }
            }
        }
        if (!$bad && $bpItems && !empty($vals['kode_barang'])) {
            $lc = mb_strtolower($vals['kode_barang']);
            if (!isset($bpItems[$lc]) && isset($bpItems['bp-' . $lc])) {
                $vals['kode_barang'] = $bpItems['bp-' . $lc];
                $bpFixed++;
            }
        }
        if (!$bad) {
            foreach ($refs as $i => $rf) {
                $rv = $vals[$rf['col']] ?? null;
                if ($rv === null || $rv === '') continue;
                $lc = mb_strtolower($rv);
                if (isset($parents[$i][$lc])) continue;
                $hint = (!empty($rf['items']) && isset($parents[$i]['bp-' . $lc])) ? " – mungkin maksud Anda '{$parents[$i]['bp-' . $lc]}'?" : '';
                $sum = &$res['refs'][$rf['label']];
                $sum ??= ['strict' => $rf['strict'], 'col' => $rf['col'], 'rows' => 0, 'values' => []];
                $sum['rows']++;
                $sum['values'][$rv] = ($sum['values'][$rv] ?? 0) + 1;
                if ($hint !== '') $sum['suggest'][$rv] = $parents[$i]['bp-' . $lc];
                unset($sum);
                if ($rf['strict']) {
                    import_add_error($res, $rowNo, "{$rf['col']} '$rv' belum ada di {$rf['label']}$hint");
                    $bad = true;
                }
            }
        }
        if ($bad) { $res['skipped']++; continue; }
        if (isset($def['derive'])) ($def['derive'])($vals);
        $parsed[] = [$rowNo, $vals];
    }

    if ($bpFixed) {
        $res['notes'][] = number_format($bpFixed, 0, ',', '.') . " baris kode_barang diberi awalan 'BP-' agar cocok dengan Master Barang.";
    }
    foreach ($roundedCols as $c => $n) {
        $res['notes'][] = number_format($n, 0, ',', '.') . " nilai kolom $c berupa pecahan dan dibulatkan ke bilangan bulat (kolom di database bertipe integer).";
    }

    if ($res['error_count'] > 0 && !$opt['skip_errors']) {
        $res['aborted'] = true;
        $res['skipped'] = count($rows);
        $res['notes'][] = 'Tidak ada data yang disimpan karena ada baris error. Perbaiki file, atau centang "Lewati baris yang error".';
        $res['deleted'] = 0;
        return $res;
    }
    if (!$parsed) return $res;

    // ---- Tahap 2: tulis ke database ----
    $own = !$conn->inTransaction(); // saat simulasi banyak file, halaman membuka satu transaksi besar
    if ($own) $conn->beginTransaction();
    try {
        if ($opt['replace']) {
            $res['deleted'] = $conn->exec("DELETE FROM `$table`");
        }

        // Master barang yang sudah ada.
        $itemSet = [];
        $needItems = isset($cols['kode_barang']) && $table !== 'items';
        if ($needItems) {
            foreach ($conn->query('SELECT kode_barang FROM items')->fetchAll(PDO::FETCH_COLUMN) as $k) {
                $itemSet[mb_strtolower(trim($k))] = true;
            }
        }

        // Muat data yang sudah ada.
        $selCols = array_merge($idCol ? [$idCol] : [], array_keys($cols));
        $selCols = array_unique($selCols);
        $existing = [];
        $nextId = 0;
        if (!$opt['replace']) {
            $q = $conn->query('SELECT ' . implode(',', array_map(fn($c) => "`$c`", $selCols)) . " FROM `$table`" . ($idCol ? " ORDER BY `$idCol`" : ''));
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                $k = import_row_key($cols, $key, $r);
                $existing[$k][] = $r;
            }
        }
        if ($idCol) {
            $nextId = (int) $conn->query("SELECT COALESCE(MAX(`$idCol`),0) FROM `$table`")->fetchColumn();
        }

        $stmts = [];
        $run = function (string $sql, array $params) use ($conn, &$stmts) {
            ($stmts[$sql] ??= $conn->prepare($sql))->execute($params);
        };
        $single = $idCol === null; // tabel tanpa id: satu baris per kunci (update by kunci)
        $seen = [];

        foreach ($parsed as [$rowNo, $vals]) {
            // Pastikan barang ada di master.
            if ($needItems && !empty($vals['kode_barang'])) {
                $kk = mb_strtolower($vals['kode_barang']);
                if (!isset($itemSet[$kk])) {
                    if ($opt['auto_items']) {
                        $run('INSERT INTO items (kode_barang, nama_barang, lokasi, height, width, tebal) VALUES (?,?,0,0,0,0)', [$vals['kode_barang'], $vals['kode_barang']]);
                        $itemSet[$kk] = true;
                        $res['items_created']++;
                    }
                }
            }

            $k = import_row_key($cols, $key, $vals);
            $n = $seen[$k] = ($seen[$k] ?? 0) + 1;
            $idx = $single ? 0 : $n - 1;
            $match = $existing[$k][$idx] ?? null;
            // Tabel dengan PK alami: kemunculan kedua di file memperbarui baris yang sama.
            if ($match === null && !$idCol) $match = $existing[$k][0] ?? null;

            if ($match !== null) {
                $changes = [];
                foreach ($vals as $c => $v) {
                    if (import_canon($cols[$c], $v) !== import_canon($cols[$c], $match[$c] ?? null)) $changes[$c] = $v;
                }
                if (!$changes) { $res['unchanged']++; continue; }

                $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($changes)));
                if ($idCol) {
                    $run("UPDATE `$table` SET $set WHERE `$idCol` = ?", [...array_values($changes), $match[$idCol]]);
                } else {
                    $where = implode(' AND ', array_map(fn($c) => "`$c` = ?", $key));
                    $params = [...array_values($changes)];
                    foreach ($key as $c) $params[] = $match[$c];
                    $run("UPDATE `$table` SET $set WHERE $where", $params);
                }
                foreach ($changes as $c => $v) $existing[$k][$idx][$c] = $v;
                $res['updated']++;
            } else {
                $ins = $vals;
                if (isset($def['ins'])) ($def['ins'])($ins);
                foreach ($cols as $c => $spec) {
                    if (!array_key_exists($c, $ins) && array_key_exists('default', $spec)) $ins[$c] = $spec['default'];
                }
                $row = $ins;
                if ($idCol) { $nextId++; $row = [$idCol => $nextId] + $ins; }
                $names = implode(',', array_map(fn($c) => "`$c`", array_keys($row)));
                $ph = implode(',', array_fill(0, count($row), '?'));
                $run("INSERT INTO `$table` ($names) VALUES ($ph)", array_values($row));
                $existing[$k][] = $row;
                $res['inserted']++;
            }
        }

        if ($own) { if ($opt['dry']) $conn->rollBack(); else $conn->commit(); }
    } catch (Throwable $e) {
        if ($own && $conn->inTransaction()) $conn->rollBack();
        $res['fatal'] = $e->getMessage();
        $res['aborted'] = true;
        $res['inserted'] = $res['updated'] = $res['unchanged'] = $res['items_created'] = 0;
    }
    return $res;
}

function import_row_key(array $cols, array $key, array $row): string
{
    $parts = [];
    foreach ($key as $c) $parts[] = import_canon($cols[$c], $row[$c] ?? null);
    return implode("\x1F", $parts);
}

// ---------------------------------------------------------------------------
// Titik masuk: proses satu file untuk satu dataset (menghasilkan 1+ hasil)
// ---------------------------------------------------------------------------
/** @return array[] daftar hasil */
function import_process_file(PDO $conn, string $dsKey, array $def, string $path, string $ext, array $opt): array
{
    $res = import_new_result($def['label']);
    try {
        [$header, $records] = import_read_file($path, $ext);
    } catch (Throwable $e) {
        $res['fatal'] = $e->getMessage();
        return [$res];
    }

    if (isset($def['special'])) {
        return import_process_gabungan($conn, $def, $header, $records, $opt, $res);
    }

    $m = import_map_header($def, $header);
    $present = array_values(array_unique(array_values($m['map'])));
    $missing = array_values(array_diff($def['required'], $present));
    // Kolom turunan (mis. sisa) tidak wajib; hanya kolom required yang dicek.
    if ($missing) {
        $res['fatal'] = 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing)
                      . '. Header di file: ' . implode(', ', array_filter(array_map('trim', $header))) . '.';
        return [$res];
    }
    if ($m['ignored']) $res['notes'][] = 'Kolom diabaikan (tidak dikenal): ' . implode(', ', $m['ignored']) . '.';

    $rows = [];
    foreach ($records as $i => $r) {
        if (import_row_empty($r)) continue;
        $assoc = [];
        foreach ($m['map'] as $idx => $name) $assoc[$name] = (string) ($r[$idx] ?? '');
        $rows[] = [$i + 2, $assoc];
    }
    if (!$rows) { $res['notes'][] = 'File tidak berisi baris data.'; return [$res]; }

    return [import_run_set($conn, $def, $present, $rows, $opt, $res)];
}

function import_process_gabungan(PDO $conn, array $def, array $header, array $records, array $opt, array $res): array
{
    $idx = [];
    foreach ($header as $i => $h) $idx[import_norm_header($h)] ??= $i;
    $missing = array_values(array_diff($def['required_info'], array_keys($idx)));
    if ($missing) {
        $res['fatal'] = 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing) . '.';
        return [$res];
    }
    $get = fn(array $r, string $c) => isset($idx[$c]) ? trim((string) ($r[$idx[$c]] ?? '')) : '';

    $sets = ['pb' => [], 'sb' => [], 'pp' => []];
    foreach ($records as $i => $r) {
        if (import_row_empty($r)) continue;
        $rowNo = $i + 2;
        $res['total']++;
        $jenis = strtoupper($get($r, 'jenis'));
        $no = $get($r, 'nomor'); $tgl = $get($r, 'tanggal'); $kode = $get($r, 'kode_barang');
        $qty = $get($r, 'qty'); $ref = $get($r, 'referensi_pb');

        if (!in_array($jenis, ['PB', 'SB', 'PP'], true)) { import_add_error($res, $rowNo, "jenis '$jenis' tidak dikenal (harus PB, SB, atau PP)"); $res['skipped']++; continue; }
        if ($jenis === 'SB' && $ref === '') { import_add_error($res, $rowNo, 'referensi_pb wajib diisi untuk SB'); $res['skipped']++; continue; }

        if ($jenis === 'PB')      $sets['pb'][] = [$rowNo, ['No_PB' => $no, 'kode_barang' => $kode, 'Tgl_Trans' => $tgl, 'Jumlah_PB' => $qty]];
        elseif ($jenis === 'SB')  $sets['sb'][] = [$rowNo, ['No_SB' => $no, 'Tgl_Trans' => $tgl, 'No_PB' => $ref, 'Keluar' => $qty]];
        else                      $sets['pp'][] = [$rowNo, ['No_PP' => $no, 'Tgl_Trans' => $tgl, 'kode_barang' => $kode, 'Keluar' => $qty]];
    }

    $defs = import_datasets();
    $out = [];
    $parseRes = $res;
    $parseRes['label'] = $def['label'] . ' – validasi jenis';
    $blocked = $parseRes['error_count'] > 0 && !$opt['skip_errors'];
    if ($parseRes['error_count'] > 0) $out[] = $parseRes;
    foreach ($sets as $k => $rows) {
        if (!$rows) continue;
        $r = import_new_result($def['label'] . ' → ' . $defs[$k]['label']);
        if ($blocked) {
            $r['total'] = count($rows); $r['skipped'] = count($rows); $r['aborted'] = true;
            $r['notes'][] = 'Dibatalkan karena ada baris error pada file.';
            $out[] = $r;
            continue;
        }
        $out[] = import_run_set($conn, $defs[$k], array_keys($rows[0][1]), $rows, $opt, $r);
    }
    if (!$out) { $res['notes'][] = 'File tidak berisi baris data.'; $out[] = $res; }
    return $out;
}

// ---------------------------------------------------------------------------
// Template CSV
// ---------------------------------------------------------------------------
function import_send_template(string $dsKey): void
{
    $all = import_datasets();
    if (!isset($all[$dsKey])) { http_response_code(404); exit('Dataset tidak ditemukan.'); }
    $def = $all[$dsKey];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template-import-' . $dsKey . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, import_dataset_columns($def), ',', '"', '');
    fputcsv($out, $def['sample'], ',', '"', '');
    fclose($out);
    exit;
}
