<?php
// =====================================================================
// index.php  -  Dashboard Distribusi Air Minum (PHP + PostgreSQL)
// =====================================================================
session_start();
ob_start();
date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/db.php';

// ---------------------------------------------------------------------
// PILIHAN TETAP (dipakai untuk dropdown, harus sama dengan CHECK di DB)
// ---------------------------------------------------------------------
$opsi_tipe_pelanggan = ['Umum', 'Langganan'];
$opsi_status_pesanan = ['Baru', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
$opsi_status_kirim   = ['Diproses', 'Dikirim', 'Diterima', 'Gagal'];
$opsi_metode_bayar   = ['Tunai', 'Transfer', 'QRIS'];
$opsi_kondisi_galon  = ['Baik', 'Rusak', 'Hilang'];

// ---------------------------------------------------------------------
// MENU SIDEBAR
// ---------------------------------------------------------------------
$menu = [
    'RINGKASAN' => [
        ['dashboard', 'Dashboard'],
    ],
    'DATA MASTER' => [
        ['pelanggan', 'Pelanggan'],
        ['produk', 'Produk'],
        ['harga', 'Update Harga'],
    ],
    'SIKLUS TRANSAKSI' => [
        ['pesanan', 'Pesanan & Detail Pesanan'],
        ['pembayaran', 'Pembayaran & Tagihan'],
        ['pengiriman', 'Pengiriman'],
    ],
    'PERSEDIAAN & LAYANAN' => [
        ['stok', 'Stok Gudang'],
        ['galon', 'Peminjaman & Pengembalian Galon'],
    ],
    'PROGRAM PELANGGAN' => [
        ['event', 'Event & Gift'],
    ],
];
$judul_halaman = [];
foreach ($menu as $grup => $items) {
    foreach ($items as $it) {
        $judul_halaman[$it[0]] = $it[1];
    }
}

// ---------------------------------------------------------------------
// IKON (SVG sederhana, warnanya mengikuti warna teks)
// ---------------------------------------------------------------------
$subjudul = [
    'dashboard'  => 'Ringkasan operasional distribusi air minum',
    'pelanggan'  => 'Kelola data dan tipe pelanggan',
    'produk'     => 'Katalog produk air minum',
    'harga'      => 'Perbarui harga tiap produk',
    'pesanan'    => 'Buat pesanan dan pantau statusnya',
    'pembayaran' => 'Catat pembayaran dan pantau tagihan',
    'pengiriman' => 'Pantau pesanan yang belum dan sudah diterima',
    'stok'       => 'Persediaan per gudang dan batas minimum',
    'galon'      => 'Pinjaman, deposit, dan pengembalian galon',
    'event'      => 'Program event dan gift untuk pelanggan langganan',
];
function ikon($nama, $ukuran = 18)
{
    $path = [
        'menu'       => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'dashboard'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'pelanggan'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'produk'     => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'harga'      => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'pesanan'    => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><line x1="9" y1="12" x2="15" y2="12"/><line x1="9" y1="16" x2="13" y2="16"/>',
        'pembayaran' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'pengiriman' => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'stok'       => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
        'galon'      => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
        'event'      => '<polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>',
    ];
    $isi = isset($path[$nama]) ? $path[$nama] : '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

// ---------------------------------------------------------------------
// FUNGSI BANTU
// ---------------------------------------------------------------------
function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function rp($n)
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}
function angka($n)
{
    return number_format((float) $n, 0, ',', '.');
}
function tgl($s)
{
    if (!$s) {
        return '-';
    }
    $t = strtotime($s);
    return $t ? date('d/m/Y', $t) : h($s);
}
function tgl_jam($s)
{
    if (!$s) {
        return '-';
    }
    $t = strtotime($s);
    return $t ? date('d/m/Y H:i', $t) : h($s);
}
function tanggal_indonesia()
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $hari[(int) date('w')] . ', ' . date('j') . ' ' . $bulan[(int) date('n')] . ' ' . date('Y');
}
function flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}
function pindah($halaman)
{
    ob_end_clean();
    header('Location: index.php?page=' . urlencode($halaman));
    exit;
}
function wajib($v, $label)
{
    $v = trim((string) $v);
    if ($v === '') {
        throw new Exception($label . ' tidak boleh kosong.');
    }
    return $v;
}
function pilih($v, $opsi, $label)
{
    if (!in_array($v, $opsi, true)) {
        throw new Exception($label . ' tidak valid, silakan pilih dari daftar.');
    }
    return $v;
}
function bilangan($v, $label, $min = 1)
{
    if (!is_numeric($v) || (int) $v < $min) {
        throw new Exception($label . ' harus berupa angka bulat minimal ' . $min . '.');
    }
    return (int) $v;
}
function desimal($v, $label, $boleh_nol = false)
{
    if (!is_numeric($v)) {
        throw new Exception($label . ' harus berupa angka.');
    }
    $f = (float) $v;
    if ($f < 0 || (!$boleh_nol && $f == 0)) {
        throw new Exception($label . ($boleh_nol ? ' tidak boleh negatif.' : ' harus lebih besar dari 0.'));
    }
    return sprintf('%.2f', $f);
}
function tanggal_valid($v)
{
    $v = trim((string) $v);
    if ($v === '') {
        return date('Y-m-d');
    }
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) {
        throw new Exception('Format tanggal tidak valid.');
    }
    return $v;
}
function kosong_jadi_null($v)
{
    $v = trim((string) $v);
    return $v === '' ? null : $v;
}
function pesan_error($e)
{
    $m    = $e->getMessage();
    $kode = '';
    if ($e instanceof PDOException) {
        $kode = isset($e->errorInfo[0]) ? $e->errorInfo[0] : '';
        $inti = $m;
        if (preg_match('/ERROR:\s+(.+?)(?:\r?\n|$)/s', $m, $mm)) {
            $inti = trim($mm[1]);
        }
        if ($kode === 'P0001') {
            return $inti;
        }
        if ($kode === '23505') {
            return 'Data yang sama sudah ada (No. HP, plat kendaraan, nama, atau kombinasi data tidak boleh kembar).';
        }
        if ($kode === '23503') {
            return 'Data ini masih terhubung dengan data lain, atau data rujukannya tidak ditemukan.';
        }
        if ($kode === '23514') {
            return 'Nilai yang dimasukkan tidak memenuhi aturan database (cek angka dan pilihan).';
        }
        if ($kode === '22001') {
            return 'Teks yang dimasukkan terlalu panjang.';
        }
        if ($kode === '22P02' || $kode === '22007' || $kode === '22003') {
            return 'Format angka atau tanggal tidak valid.';
        }
        return $inti;
    }
    return $m;
}

// Nomor ID terkecil yang belum dipakai (nomor bekas data terhapus dipakai lagi)
function id_bebas($pdo, $tabel, $kolom)
{
    $izin = ['pelanggan' => 'pelangganid', 'pesanan' => 'pesananid'];
    if (!isset($izin[$tabel]) || $izin[$tabel] !== $kolom) {
        throw new Exception('Tabel tidak dikenali.');
    }
    $id = $pdo->query("SELECT s.n FROM generate_series(1, (SELECT COALESCE(MAX($kolom), 0) + 1 FROM $tabel)) AS s(n)
                       WHERE NOT EXISTS (SELECT 1 FROM $tabel x WHERE x.$kolom = s.n)
                       ORDER BY s.n LIMIT 1")->fetchColumn();
    return (int) $id;
}
// Samakan penghitung otomatis (sequence) dengan ID terbesar yang ada
function sinkron_sequence($pdo, $tabel, $kolom)
{
    $izin = ['pelanggan' => 'pelangganid', 'pesanan' => 'pesananid'];
    if (!isset($izin[$tabel]) || $izin[$tabel] !== $kolom) {
        throw new Exception('Tabel tidak dikenali.');
    }
    $pdo->query("SELECT setval(pg_get_serial_sequence('$tabel', '$kolom'),
                               COALESCE((SELECT MAX($kolom) FROM $tabel), 0) + 1, false)")->fetchColumn();
}
function id_pelanggan_bebas($pdo) { return id_bebas($pdo, 'pelanggan', 'pelangganid'); }
function sinkron_sequence_pelanggan($pdo) { sinkron_sequence($pdo, 'pelanggan', 'pelangganid'); }

// Hapus satu pesanan beserta semua data turunannya (urutan aman, tidak kena FK)
function hapus_pesanan_aman($pdo, $pesanan_id)
{
    // Pesanan yang stoknya sudah terpotong dibatalkan dulu supaya stok kembali
    $st = $pdo->prepare("UPDATE pesanan SET status_pesanan = 'Dibatalkan'
                         WHERE pesananid = :id AND status_pesanan IN ('Diproses','Dikirim')");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM pengembalian_galon WHERE pinjamanid IN (
                            SELECT pj.pinjamanid FROM pinjaman_galon pj
                            JOIN pengiriman pg ON pg.pengirimanid = pj.pengirimanid
                            WHERE pg.pesananid = :id)");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM pinjaman_galon WHERE pengirimanid IN (
                            SELECT pengirimanid FROM pengiriman WHERE pesananid = :id)");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM pengiriman WHERE pesananid = :id");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM pembayaran WHERE pesananid = :id");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM detail_pesanan WHERE pesananid = :id");
    $st->execute([':id' => $pesanan_id]);

    $st = $pdo->prepare("DELETE FROM pesanan WHERE pesananid = :id");
    $st->execute([':id' => $pesanan_id]);
}

// ---------------------------------------------------------------------
// PROSES FORM (semua aksi POST masuk ke sini)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi    = $_POST['aksi'] ?? '';
    $kembali = $_POST['kembali'] ?? 'dashboard';
    if (!isset($judul_halaman[$kembali])) {
        $kembali = 'dashboard';
    }

    try {
        switch ($aksi) {

            // ---------------- PELANGGAN ----------------
            case 'tambah_pelanggan':
                $nama   = wajib($_POST['nama_pelanggan'] ?? '', 'Nama pelanggan');
                $alamat = wajib($_POST['alamat'] ?? '', 'Alamat');
                $hp     = wajib($_POST['no_hp_pelanggan'] ?? '', 'No. HP');
                $tipe   = pilih($_POST['tipe_pelanggan'] ?? '', $opsi_tipe_pelanggan, 'Tipe pelanggan');
                $pdo->beginTransaction();
                $id_baru = id_pelanggan_bebas($pdo);
                $st = $pdo->prepare("INSERT INTO pelanggan (pelangganid, nama_pelanggan, alamat, no_hp_pelanggan, tipe_pelanggan)
                                     VALUES (:id, :nama, :alamat, :hp, :tipe)");
                $st->execute([':id' => $id_baru, ':nama' => $nama, ':alamat' => $alamat, ':hp' => $hp, ':tipe' => $tipe]);
                sinkron_sequence_pelanggan($pdo);
                $pdo->commit();
                flash('success', 'Pelanggan "' . $nama . '" berhasil disimpan dengan ID ' . $id_baru . '.');
                break;

            case 'edit_pelanggan':
                $id     = bilangan($_POST['pelangganid'] ?? 0, 'ID pelanggan');
                $nama   = wajib($_POST['nama_pelanggan'] ?? '', 'Nama pelanggan');
                $alamat = wajib($_POST['alamat'] ?? '', 'Alamat');
                $hp     = wajib($_POST['no_hp_pelanggan'] ?? '', 'No. HP');
                $tipe   = pilih($_POST['tipe_pelanggan'] ?? '', $opsi_tipe_pelanggan, 'Tipe pelanggan');
                $st = $pdo->prepare("UPDATE pelanggan
                                     SET nama_pelanggan = :nama, alamat = :alamat,
                                         no_hp_pelanggan = :hp, tipe_pelanggan = :tipe
                                     WHERE pelangganid = :id");
                $st->execute([':nama' => $nama, ':alamat' => $alamat, ':hp' => $hp, ':tipe' => $tipe, ':id' => $id]);
                flash('success', 'Data pelanggan #' . $id . ' berhasil diubah.');
                break;

            case 'hapus_pelanggan':
                $id = bilangan($_POST['pelangganid'] ?? 0, 'ID pelanggan');
                $pdo->beginTransaction();

                // 1) hapus semua pesanan milik pelanggan (beserta pembayaran, pengiriman, dst)
                $st = $pdo->prepare("SELECT pesananid FROM pesanan WHERE pelangganid = :id");
                $st->execute([':id' => $id]);
                foreach ($st->fetchAll() as $row) {
                    hapus_pesanan_aman($pdo, (int) $row['pesananid']);
                }
                // 2) pinjaman galon yang masih menempel langsung ke pelanggan
                $st = $pdo->prepare("DELETE FROM pengembalian_galon WHERE pinjamanid IN (
                                        SELECT pinjamanid FROM pinjaman_galon WHERE pelangganid = :id)");
                $st->execute([':id' => $id]);
                $st = $pdo->prepare("DELETE FROM pinjaman_galon WHERE pelangganid = :id");
                $st->execute([':id' => $id]);
                // 3) pemberian gift (stok gift otomatis kembali lewat trigger)
                $st = $pdo->prepare("DELETE FROM pemberian_gift WHERE pelangganid = :id");
                $st->execute([':id' => $id]);
                // 4) terakhir hapus pelanggan
                $st = $pdo->prepare("DELETE FROM pelanggan WHERE pelangganid = :id");
                $st->execute([':id' => $id]);
                sinkron_sequence_pelanggan($pdo);
                sinkron_sequence($pdo, 'pesanan', 'pesananid');
                $pdo->commit();
                flash('success', 'Pelanggan #' . $id . ' beserta seluruh data terkaitnya berhasil dihapus.');
                break;

            // ---------------- PRODUK & HARGA ----------------
            case 'tambah_produk':
                $nama   = wajib($_POST['nama_produk'] ?? '', 'Nama produk');
                $jenis  = wajib($_POST['jenis'] ?? '', 'Jenis');
                $ukuran = wajib($_POST['ukuran'] ?? '', 'Ukuran');
                $harga  = desimal($_POST['harga'] ?? '', 'Harga');
                $st = $pdo->prepare("INSERT INTO produk (nama_produk, jenis, ukuran, harga)
                                     VALUES (:nama, :jenis, :ukuran, :harga)");
                $st->execute([':nama' => $nama, ':jenis' => $jenis, ':ukuran' => $ukuran, ':harga' => $harga]);
                flash('success', 'Produk "' . $nama . '" berhasil ditambahkan.');
                break;

            case 'update_harga':
                $produk_id = bilangan($_POST['produkid'] ?? 0, 'Produk');
                $harga_baru = desimal($_POST['harga_baru'] ?? '', 'Harga baru');
                $st = $pdo->prepare("SELECT nama_produk, harga FROM produk WHERE produkid = :id");
                $st->execute([':id' => $produk_id]);
                $lama = $st->fetch();
                if (!$lama) {
                    throw new Exception('Produk tidak ditemukan.');
                }
                $pdo->beginTransaction();
                $st = $pdo->prepare("UPDATE produk SET harga = :harga WHERE produkid = :id");
                $st->execute([':harga' => $harga_baru, ':id' => $produk_id]);
                if ($st->rowCount() === 0) {
                    throw new Exception('Produk tidak ditemukan.');
                }
                $jumlah_sync = 0;
                if (!empty($_POST['sync_pesanan_baru'])) {
                    // "Sentuh" detail pesanan Baru agar trigger menghitung ulang subtotal & total
                    $st = $pdo->prepare("UPDATE detail_pesanan d
                                         SET jumlah = d.jumlah
                                         FROM pesanan p
                                         WHERE p.pesananid = d.pesananid
                                           AND d.produkid = :pid
                                           AND p.status_pesanan = 'Baru'");
                    $st->execute([':pid' => $produk_id]);
                    $jumlah_sync = $st->rowCount();
                }
                $pdo->commit();
                $info = 'Harga "' . $lama['nama_produk'] . '" berhasil diubah dari ' . rp($lama['harga']) . ' menjadi ' . rp($harga_baru) . '.';
                if (!empty($_POST['sync_pesanan_baru'])) {
                    $info .= ' Detail pesanan berstatus Baru yang dihitung ulang: ' . $jumlah_sync . '.';
                }
                flash('success', $info);
                break;

            // ---------------- PESANAN ----------------
            case 'buat_pesanan':
                $pelanggan_id = bilangan($_POST['pelangganid'] ?? 0, 'Pelanggan');
                $gudang_id    = bilangan($_POST['gudangid'] ?? 0, 'Gudang');
                $produk_id    = bilangan($_POST['produkid'] ?? 0, 'Produk');
                $jumlah       = bilangan($_POST['jumlah'] ?? 0, 'Jumlah');
                $pdo->beginTransaction();
                $pesanan_id = id_bebas($pdo, 'pesanan', 'pesananid');
                $st = $pdo->prepare("INSERT INTO pesanan (pesananid, pelangganid, gudangid, status_pesanan)
                                     VALUES (:id, :pel, :gud, 'Baru')");
                $st->execute([':id' => $pesanan_id, ':pel' => $pelanggan_id, ':gud' => $gudang_id]);
                sinkron_sequence($pdo, 'pesanan', 'pesananid');
                $st = $pdo->prepare("INSERT INTO detail_pesanan (pesananid, produkid, jumlah)
                                     VALUES (:pes, :prod, :jml)");
                $st->execute([':pes' => $pesanan_id, ':prod' => $produk_id, ':jml' => $jumlah]);
                $pdo->commit();
                flash('success', 'Pesanan #' . $pesanan_id . ' berhasil dibuat. Subtotal dan total dihitung otomatis.');
                break;

            case 'tambah_item':
                $pesanan_id = bilangan($_POST['pesananid'] ?? 0, 'Pesanan');
                $produk_id  = bilangan($_POST['produkid'] ?? 0, 'Produk');
                $jumlah     = bilangan($_POST['jumlah'] ?? 0, 'Jumlah');
                $st = $pdo->prepare("SELECT status_pesanan FROM pesanan WHERE pesananid = :id");
                $st->execute([':id' => $pesanan_id]);
                $status = $st->fetchColumn();
                if ($status !== 'Baru') {
                    throw new Exception('Item hanya bisa ditambah ke pesanan yang berstatus Baru.');
                }
                $st = $pdo->prepare("INSERT INTO detail_pesanan (pesananid, produkid, jumlah)
                                     VALUES (:pes, :prod, :jml)
                                     ON CONFLICT (pesananid, produkid)
                                     DO UPDATE SET jumlah = detail_pesanan.jumlah + EXCLUDED.jumlah");
                $st->execute([':pes' => $pesanan_id, ':prod' => $produk_id, ':jml' => $jumlah]);
                flash('success', 'Item berhasil ditambahkan ke pesanan #' . $pesanan_id . '.');
                break;

            case 'update_status_pesanan':
                $pesanan_id  = bilangan($_POST['pesananid'] ?? 0, 'Pesanan');
                $status_baru = pilih($_POST['status_pesanan'] ?? '', $opsi_status_pesanan, 'Status pesanan');
                $st = $pdo->prepare("UPDATE pesanan SET status_pesanan = :status WHERE pesananid = :id");
                $st->execute([':status' => $status_baru, ':id' => $pesanan_id]);
                flash('success', "Status pesanan #{$pesanan_id} diubah menjadi '{$status_baru}'.");
                break;

            case 'hapus_pesanan':
                $pesanan_id = bilangan($_POST['pesananid'] ?? 0, 'Pesanan');
                $pdo->beginTransaction();
                hapus_pesanan_aman($pdo, $pesanan_id);
                sinkron_sequence($pdo, 'pesanan', 'pesananid');
                $pdo->commit();
                flash('success', 'Pesanan #' . $pesanan_id . ' beserta data terkaitnya berhasil dihapus.');
                break;

            // ---------------- PEMBAYARAN ----------------
            case 'catat_pembayaran':
                $pesanan_id = bilangan($_POST['pesananid'] ?? 0, 'Pesanan');
                $metode     = pilih($_POST['metode_pembayaran'] ?? '', $opsi_metode_bayar, 'Metode pembayaran');
                $jumlah     = desimal($_POST['jumlah_pembayaran'] ?? '', 'Jumlah bayar');
                $tanggal    = tanggal_valid($_POST['tanggal_pembayaran'] ?? '');
                $st = $pdo->prepare("INSERT INTO pembayaran (pesananid, tanggal_pembayaran, metode_pembayaran, jumlah_pembayaran)
                                     VALUES (:pes, :tgl, :metode, :jml)");
                $st->execute([':pes' => $pesanan_id, ':tgl' => $tanggal, ':metode' => $metode, ':jml' => $jumlah]);
                flash('success', 'Pembayaran berhasil dicatat. Status Lunas/Sebagian diperbarui otomatis.');
                break;

            // ---------------- PENGIRIMAN ----------------
            case 'tambah_kurir':
                $nama  = wajib($_POST['nama_kurir'] ?? '', 'Nama kurir');
                $hp    = wajib($_POST['no_hp_kurir'] ?? '', 'No. HP kurir');
                $plat  = wajib($_POST['plat_kendaraan'] ?? '', 'Plat kendaraan');
                $st = $pdo->prepare("INSERT INTO kurir (nama_kurir, no_hp_kurir, plat_kendaraan)
                                     VALUES (:nama, :hp, :plat)");
                $st->execute([':nama' => $nama, ':hp' => $hp, ':plat' => $plat]);
                flash('success', 'Kurir "' . $nama . '" berhasil ditambahkan.');
                break;

            case 'simpan_pengiriman':
                $pesanan_id    = bilangan($_POST['pesananid'] ?? 0, 'Pesanan');
                $kurir_id      = bilangan($_POST['kuririd'] ?? 0, 'Kurir');
                $status_kirim  = pilih($_POST['status_kirim'] ?? '', $opsi_status_kirim, 'Status pengiriman');
                $st = $pdo->prepare("SELECT pengirimanid FROM pengiriman WHERE pesananid = :pid");
                $st->execute([':pid' => $pesanan_id]);
                $ada = $st->fetchColumn();
                if ($ada) {
                    $st = $pdo->prepare("UPDATE pengiriman SET kuririd = :kurir, status_kirim = :status
                                         WHERE pengirimanid = :id");
                    $st->execute([':kurir' => $kurir_id, ':status' => $status_kirim, ':id' => (int) $ada]);
                } else {
                    $st = $pdo->prepare("INSERT INTO pengiriman (pesananid, kuririd, status_kirim)
                                         VALUES (:pes, :kurir, :status)");
                    $st->execute([':pes' => $pesanan_id, ':kurir' => $kurir_id, ':status' => $status_kirim]);
                }
                flash('success', "Pengiriman pesanan #{$pesanan_id} disimpan dengan status '{$status_kirim}'.");
                break;

            case 'ubah_status_kirim':
                $pengiriman_id = bilangan($_POST['pengirimanid'] ?? 0, 'Pengiriman');
                $status_kirim  = pilih($_POST['status_kirim'] ?? '', $opsi_status_kirim, 'Status pengiriman');
                $st = $pdo->prepare("UPDATE pengiriman SET status_kirim = :status WHERE pengirimanid = :id");
                $st->execute([':status' => $status_kirim, ':id' => $pengiriman_id]);
                flash('success', "Status pengiriman #{$pengiriman_id} diubah menjadi '{$status_kirim}'.");
                break;

            // ---------------- GALON ----------------
            case 'pinjam_galon':
                $pengiriman_id = bilangan($_POST['pengirimanid'] ?? 0, 'Pengiriman');
                $jumlah        = bilangan($_POST['jumlah_galon'] ?? 0, 'Jumlah galon');
                $deposit       = desimal($_POST['deposit'] ?? '', 'Deposit', true);
                $tanggal       = tanggal_valid($_POST['tanggal_pinjam'] ?? '');
                // Peminjam otomatis = pelanggan pemilik pesanan (sesuai aturan trigger)
                $st = $pdo->prepare("SELECT p.pelangganid
                                     FROM pengiriman pg JOIN pesanan p ON p.pesananid = pg.pesananid
                                     WHERE pg.pengirimanid = :id");
                $st->execute([':id' => $pengiriman_id]);
                $pelanggan_id = $st->fetchColumn();
                if (!$pelanggan_id) {
                    throw new Exception('Data pengiriman tidak ditemukan.');
                }
                $st = $pdo->prepare("INSERT INTO pinjaman_galon (pelangganid, pengirimanid, jumlah_galon, deposit, tanggal_pinjam)
                                     VALUES (:pel, :kirim, :jml, :dep, :tgl)");
                $st->execute([
                    ':pel'   => (int) $pelanggan_id,
                    ':kirim' => $pengiriman_id,
                    ':jml'   => $jumlah,
                    ':dep'   => $deposit,
                    ':tgl'   => $tanggal,
                ]);
                flash('success', 'Peminjaman galon dan deposit berhasil dicatat.');
                break;

            case 'kembali_galon':
                $pinjaman_id = bilangan($_POST['pinjamanid'] ?? 0, 'Pinjaman');
                $jumlah      = bilangan($_POST['jumlah_kembali'] ?? 0, 'Jumlah kembali');
                $kondisi     = pilih($_POST['kondisi'] ?? '', $opsi_kondisi_galon, 'Kondisi galon');
                $tanggal     = tanggal_valid($_POST['tanggal_kembali'] ?? '');
                $kurir_id    = (!empty($_POST['kuririd'])) ? (int) $_POST['kuririd'] : null;
                $st = $pdo->prepare("INSERT INTO pengembalian_galon (pinjamanid, kuririd, tanggal_kembali, jumlah_kembali, kondisi)
                                     VALUES (:pin, :kurir, :tgl, :jml, :kond)");
                $st->execute([
                    ':pin'   => $pinjaman_id,
                    ':kurir' => $kurir_id,
                    ':tgl'   => $tanggal,
                    ':jml'   => $jumlah,
                    ':kond'  => $kondisi,
                ]);
                flash('success', 'Pengembalian galon berhasil dicatat. Status pinjaman diperbarui otomatis.');
                break;

            // ---------------- STOK ----------------
            case 'tambah_gudang':
                $nama = wajib($_POST['nama_gudang'] ?? '', 'Nama gudang');
                $st = $pdo->prepare("INSERT INTO gudang (nama_gudang, alamat, penanggung_jawab)
                                     VALUES (:nama, :alamat, :pj)");
                $st->execute([
                    ':nama'   => $nama,
                    ':alamat' => kosong_jadi_null($_POST['alamat'] ?? ''),
                    ':pj'     => kosong_jadi_null($_POST['penanggung_jawab'] ?? ''),
                ]);
                flash('success', 'Gudang "' . $nama . '" berhasil ditambahkan.');
                break;

            case 'update_stok':
                $gudang_id = bilangan($_POST['gudangid'] ?? 0, 'Gudang');
                $produk_id = bilangan($_POST['produkid'] ?? 0, 'Produk');
                $jumlah    = bilangan($_POST['jumlah_stok'] ?? '', 'Jumlah stok', 0);
                $minimum   = bilangan($_POST['stok_minimum'] ?? '', 'Stok minimum', 0);
                $st = $pdo->prepare("INSERT INTO stok (gudangid, produkid, jumlah_stok, stok_minimum, tanggal_update)
                                     VALUES (:gud, :prod, :jml, :min, CURRENT_TIMESTAMP)
                                     ON CONFLICT (gudangid, produkid) DO UPDATE
                                     SET jumlah_stok = EXCLUDED.jumlah_stok,
                                         stok_minimum = EXCLUDED.stok_minimum,
                                         tanggal_update = CURRENT_TIMESTAMP");
                $st->execute([':gud' => $gudang_id, ':prod' => $produk_id, ':jml' => $jumlah, ':min' => $minimum]);
                flash('success', 'Stok gudang dan batas minimum berhasil diperbarui.');
                break;

            // ---------------- EVENT & GIFT ----------------
            case 'tambah_event':
                $nama    = wajib($_POST['nama_event'] ?? '', 'Nama event');
                $tanggal = tanggal_valid($_POST['tanggal_event'] ?? '');
                $st = $pdo->prepare("INSERT INTO event (nama_event, tanggal_event, keterangan)
                                     VALUES (:nama, :tgl, :ket)");
                $st->execute([
                    ':nama' => $nama,
                    ':tgl'  => $tanggal,
                    ':ket'  => kosong_jadi_null($_POST['keterangan'] ?? ''),
                ]);
                flash('success', 'Event "' . $nama . '" berhasil ditambahkan.');
                break;

            case 'tambah_gift':
                $nama  = wajib($_POST['nama_gift'] ?? '', 'Nama gift');
                $stok  = bilangan($_POST['stok_gift'] ?? '', 'Stok gift', 0);
                $harga = desimal($_POST['harga_satuan'] ?? '', 'Harga satuan', true);
                $st = $pdo->prepare("INSERT INTO gift (nama_gift, stok_gift, harga_satuan)
                                     VALUES (:nama, :stok, :harga)");
                $st->execute([':nama' => $nama, ':stok' => $stok, ':harga' => $harga]);
                flash('success', 'Gift "' . $nama . '" berhasil ditambahkan.');
                break;

            case 'beri_gift':
                $event_id     = bilangan($_POST['eventid'] ?? 0, 'Event');
                $pelanggan_id = bilangan($_POST['pelangganid'] ?? 0, 'Pelanggan');
                $gift_id      = bilangan($_POST['giftid'] ?? 0, 'Gift');
                $jumlah       = bilangan($_POST['jumlah'] ?? 0, 'Jumlah');
                $tanggal      = tanggal_valid($_POST['tanggal_diberikan'] ?? '');
                $st = $pdo->prepare("INSERT INTO pemberian_gift (eventid, pelangganid, giftid, jumlah, tanggal_diberikan)
                                     VALUES (:ev, :pel, :gift, :jml, :tgl)");
                $st->execute([':ev' => $event_id, ':pel' => $pelanggan_id, ':gift' => $gift_id, ':jml' => $jumlah, ':tgl' => $tanggal]);
                flash('success', 'Alokasi gift untuk pelanggan Langganan berhasil dicatat.');
                break;

            case 'hapus_alokasi_gift':
                $id = bilangan($_POST['pemberian_giftid'] ?? 0, 'Alokasi gift');
                $st = $pdo->prepare("DELETE FROM pemberian_gift WHERE pemberian_giftid = :id");
                $st->execute([':id' => $id]);
                flash('success', 'Alokasi gift dihapus dan stok gift dikembalikan.');
                break;

            default:
                throw new Exception('Aksi tidak dikenali.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', 'Gagal memproses: ' . pesan_error($e));
    }
    pindah($kembali);
}

// ---------------------------------------------------------------------
// DATA UNTUK TAMPILAN
// ---------------------------------------------------------------------
$page = $_GET['page'] ?? 'dashboard';
if (!isset($judul_halaman[$page])) {
    $page = 'dashboard';
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Data master yang dipakai banyak halaman
$pelanggan_list = $pdo->query("SELECT pl.pelangganid, pl.nama_pelanggan, pl.alamat, pl.no_hp_pelanggan,
                                      pl.tipe_pelanggan, pl.tanggal_daftar,
                                      (SELECT COUNT(*) FROM pesanan p WHERE p.pelangganid = pl.pelangganid) AS jml_pesanan
                               FROM pelanggan pl ORDER BY pl.pelangganid")->fetchAll();
$produk_list    = $pdo->query("SELECT produkid, nama_produk, jenis, ukuran, harga FROM produk ORDER BY produkid")->fetchAll();
$gudang_list    = $pdo->query("SELECT gudangid, nama_gudang, alamat, penanggung_jawab FROM gudang ORDER BY gudangid")->fetchAll();
$kurir_list     = $pdo->query("SELECT kuririd, nama_kurir, no_hp_kurir, plat_kendaraan FROM kurir ORDER BY kuririd")->fetchAll();

$pelanggan_edit = null;
if ($page === 'pelanggan' && isset($_GET['edit'])) {
    foreach ($pelanggan_list as $pl) {
        if ((int) $pl['pelangganid'] === (int) $_GET['edit']) {
            $pelanggan_edit = $pl;
        }
    }
}

// Komponen kecil untuk dropdown
function opsi_list($daftar, $terpilih = '')
{
    $out = '';
    foreach ($daftar as $o) {
        $out .= '<option value="' . h($o) . '"' . ($o === $terpilih ? ' selected' : '') . '>' . h($o) . '</option>';
    }
    return $out;
}
function opsi_kosong($teks)
{
    return '<option value="" disabled selected>' . h($teks) . '</option>';
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Poppins:wght@600;700;800&amp;display=swap" rel="stylesheet">
    <script>
        try { if (localStorage.getItem('sidebarTutup') === '1' && window.innerWidth > 960) { document.documentElement.classList.add('sidebar-tutup'); } } catch (e) {}
    </script>
    <title><?= h($judul_halaman[$page]) ?> - Air Minum Rizvia</title>
    <style>
        :root {
            --sky: #8ecae6;
            --blue: #219ebc;
            --navy: #023047;
            --navy-2: #0a4560;
            --yellow: #ffb703;
            --orange: #fb8500;
            --bg-page: #eef7fb;
            --bg-card: #ffffff;
            --bg-soft: #f3f9fc;
            --blue-soft: #e1f3f9;
            --border: #d3e6ef;
            --text: #12334a;
            --muted: #5d7a8c;
            --green: #1f7a4d;
            --green-soft: #e3f4ea;
            --red: #c0392b;
            --red-soft: #fdecea;
            --amber-soft: #fff1d1;
            --font-judul: "Poppins", "Segoe UI", system-ui, sans-serif;
            --font-isi: "Inter", "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
            --bayang: 0 2px 10px rgba(2, 48, 71, .07);
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: var(--font-isi);
            background: var(--bg-page);
            color: var(--text);
            font-size: 13.5px;
            line-height: 1.5;
        }
        a { color: var(--blue); text-decoration: none; }
        h1, h2, h3 { font-family: var(--font-judul); }

        /* ---------- sidebar ---------- */
        .sidebar {
            position: fixed; top: 0; left: 0; bottom: 0; width: 260px;
            background: var(--navy);
            overflow-y: auto; padding: 16px 14px 24px; z-index: 30;
            transition: transform .25s ease;
        }
        .brand { display: flex; align-items: center; gap: 11px; padding: 6px 6px 16px; border-bottom: 1px solid rgba(142, 202, 230, .22); margin-bottom: 4px; }
        .brand-logo {
            width: 38px; height: 38px; border-radius: 11px; background: var(--orange); color: #fff;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .brand-text { color: #fff; font-family: var(--font-judul); font-weight: 700; font-size: 16px; line-height: 1.2; }
        .brand-text small { display: block; color: var(--sky); font-family: var(--font-isi); font-weight: 400; font-size: 11px; margin-top: 3px; }
        .nav-label { color: var(--sky); opacity: .75; font-size: 10px; letter-spacing: .1em; font-weight: 700; margin: 20px 8px 7px; }
        .nav-item {
            display: flex; align-items: center; gap: 11px;
            color: #d6ebf5; padding: 10px 10px; border-radius: 10px; margin-bottom: 3px;
            font-size: 13px; font-weight: 600; border-left: 3px solid transparent;
        }
        .nav-item .ico { display: flex; width: 20px; justify-content: center; color: var(--sky); flex-shrink: 0; }
        .nav-item .txt { flex: 1; line-height: 1.25; }
        .nav-item .arrow { opacity: .55; font-size: 17px; }
        .nav-item:hover { background: var(--navy-2); color: #fff; }
        .nav-item.active { background: var(--blue); color: #fff; border-left-color: var(--yellow); box-shadow: 0 3px 10px rgba(33, 158, 188, .35); }
        .nav-item.active .ico { color: #fff; }
        .versi { color: var(--sky); opacity: .55; font-size: 10px; padding: 20px 8px 0; }

        /* ---------- area utama ---------- */
        .main { margin-left: 260px; padding: 0 26px 44px; transition: margin-left .25s ease; }
        .sidebar-tutup .sidebar { transform: translateX(-100%); }
        .sidebar-tutup .main { margin-left: 0; }
        .topbar {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 16px 0; position: sticky; top: 0; background: var(--bg-page); z-index: 20;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .burger {
            background: var(--bg-card); border: 1px solid var(--border); color: var(--navy);
            border-radius: 11px; width: 42px; height: 42px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; box-shadow: var(--bayang);
        }
        .burger:hover { background: var(--blue); color: #fff; border-color: var(--blue); }
        .page-ico {
            width: 42px; height: 42px; border-radius: 11px; background: var(--yellow); color: var(--navy);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .page-title { font-family: var(--font-judul); font-weight: 700; font-size: 22px; color: var(--navy); line-height: 1.15; }
        .page-sub { color: var(--muted); font-size: 12px; margin-top: 2px; }
        .tanggal {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px;
            padding: 7px 14px; color: var(--navy); font-weight: 600; font-size: 12px; white-space: nowrap; box-shadow: var(--bayang);
        }

        /* ---------- hero dashboard ---------- */
        .hero {
            background: var(--navy); color: #fff; border-radius: 18px; padding: 22px 26px; margin-bottom: 18px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;
            border-bottom: 4px solid var(--orange);
        }
        .hero h2 { margin: 0 0 4px; font-size: 21px; font-weight: 700; color: #fff; }
        .hero p { margin: 0; color: var(--sky); font-size: 13px; }
        .hero-aksi { display: flex; flex-wrap: wrap; gap: 8px; }
        .hero-aksi a { background: rgba(142, 202, 230, .16); color: #fff; border: 1px solid rgba(142, 202, 230, .35); border-radius: 10px; padding: 8px 14px; font-weight: 600; font-size: 12.5px; }
        .hero-aksi a:hover { background: var(--yellow); color: var(--navy); border-color: var(--yellow); }

        /* ---------- kartu & grid ---------- */
        .card {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px;
            padding: 20px 22px; margin-bottom: 18px; box-shadow: var(--bayang);
        }
        .card h2 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: var(--navy); }
        .card .desc { margin: 0 0 14px; color: var(--muted); font-size: 12.5px; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 18px; align-items: start; }
        .grid-2 > .card { margin-bottom: 0; }
        .grid-2 { margin-bottom: 18px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 18px; }
        .stat {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px;
            padding: 16px 18px; display: flex; align-items: center; gap: 14px; box-shadow: var(--bayang);
        }
        .stat-ico { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat .lbl { font-size: 10.5px; letter-spacing: .06em; color: var(--muted); font-weight: 700; text-transform: uppercase; }
        .stat .val { font-family: var(--font-judul); font-size: 24px; font-weight: 700; color: var(--navy); margin-top: 2px; line-height: 1.2; }

        /* ---------- alur operasional ---------- */
        .alur { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        .alur a.step {
            display: block; border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px;
            background: var(--bg-soft); color: var(--text); border-top: 3px solid var(--sky);
        }
        .alur a.step:nth-child(2) { border-top-color: var(--blue); }
        .alur a.step:nth-child(3) { border-top-color: var(--yellow); }
        .alur a.step:nth-child(4) { border-top-color: var(--orange); }
        .alur a.step:hover { background: var(--blue-soft); }
        .alur .no { color: var(--blue); font-size: 11px; font-weight: 800; font-family: var(--font-judul); }
        .alur .jd { font-family: var(--font-judul); font-weight: 700; font-size: 14px; color: var(--navy); margin: 3px 0; }
        .alur .ks { font-size: 11.5px; color: var(--muted); }
        .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .chip {
            border: 1px solid var(--border); border-radius: 20px; padding: 7px 14px; font-size: 12px;
            font-weight: 600; color: var(--navy); background: var(--bg-soft);
        }
        .chip:hover { background: var(--blue-soft); }
        .chip.aktif { background: var(--blue); color: #fff; border-color: var(--blue); }

        /* ---------- form ---------- */
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 12px; }
        label { display: block; font-size: 11.5px; font-weight: 700; margin-bottom: 4px; color: var(--navy); }
        input, select {
            width: 100%; padding: 9px 11px; border: 1px solid var(--border); border-radius: 10px;
            background: #fff; color: var(--text); font-size: 13px; font-family: inherit;
        }
        input:focus, select:focus { outline: 3px solid rgba(142, 202, 230, .55); border-color: var(--blue); }
        .btn {
            display: inline-block; border: none; border-radius: 10px; padding: 9px 16px;
            font-size: 12.5px; font-weight: 700; cursor: pointer; background: var(--blue); color: #fff;
            font-family: inherit;
        }
        .btn:hover { background: var(--navy); }
        .btn-orange { background: var(--orange); }
        .btn-orange:hover { background: #d97300; }
        .btn-red { background: var(--red); }
        .btn-red:hover { background: #962d22; }
        .btn-light { background: var(--bg-soft); color: var(--navy); border: 1px solid var(--border); }
        .btn-light:hover { background: var(--blue-soft); }
        .btn-sm { padding: 6px 11px; font-size: 11.5px; }
        .sep { border-top: 1px dashed var(--border); margin: 16px 0; }
        .checkbox-line { display: flex; align-items: center; gap: 8px; font-weight: 400; font-size: 12.5px; margin: 6px 0 12px; }
        .checkbox-line input { width: auto; }
        details.card > summary { list-style: none; }
        details.card > summary::-webkit-details-marker { display: none; }
        details.card > summary::before { content: "+"; display: inline-block; width: 22px; height: 22px; line-height: 22px; text-align: center; border-radius: 7px; background: var(--yellow); color: var(--navy); margin-right: 10px; font-weight: 800; }
        details.card[open] > summary::before { content: "\2212"; }

        /* ---------- tabel ---------- */
        .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 12.5px; background: #fff; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #e4eff5; text-align: left; vertical-align: middle; white-space: nowrap; }
        td.wrap { white-space: normal; min-width: 160px; }
        th { background: var(--blue-soft); color: var(--navy); font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; font-weight: 800; }
        tbody tr:hover td { background: #f7fbfd; }
        tr:last-child td { border-bottom: none; }
        td.kosong { text-align: center; color: var(--muted); padding: 22px; }
        .kanan { text-align: right; }
        .inline-form { display: flex; gap: 6px; align-items: center; margin: 0; }
        .inline-form select { width: auto; min-width: 110px; padding: 6px 9px; }
        .aksi-grup { display: flex; gap: 6px; align-items: center; }
        .aksi-grup form { margin: 0; }

        .pill { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: #e8f0f4; color: #3d5a6c; }
        .pill-ok { background: var(--green-soft); color: var(--green); }
        .pill-warn { background: var(--amber-soft); color: #a85d00; }
        .pill-bad { background: var(--red-soft); color: var(--red); }
        .pill-info { background: var(--blue-soft); color: #137a94; }

        .alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; font-size: 13px; border: 1px solid transparent; font-weight: 500; }
        .alert-success { background: var(--green-soft); color: #14532d; border-color: #b9e0c9; }
        .alert-danger { background: var(--red-soft); color: #7f1d17; border-color: #f2c3be; }

        /* ---------- grafik sederhana ---------- */
        .stack { display: flex; height: 24px; border-radius: 8px; overflow: hidden; background: #e8f0f4; margin: 8px 0 14px; }
        .stack div { height: 100%; }
        .legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; }
        .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }
        .bar-row { margin-bottom: 12px; }
        .bar-row .top { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; }
        .bar-bg { background: #e8f0f4; border-radius: 6px; height: 12px; }
        .bar-fill { background: var(--blue); height: 12px; border-radius: 6px; }
        .kosong-info { color: var(--muted); font-size: 12.5px; padding: 6px 0; }

        @media (max-width: 960px) {
            .sidebar { transform: translateX(-100%); box-shadow: 4px 0 20px rgba(2, 48, 71, .35); }
            .sidebar.buka { transform: translateX(0); }
            .main { margin-left: 0; padding: 0 14px 34px; }
            .alur { grid-template-columns: repeat(2, 1fr); }
            .grid-2 { grid-template-columns: 1fr; }
            .page-sub, .tanggal { display: none; }
        }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <span class="brand-logo"><?= ikon('galon', 20) ?></span>
        <span class="brand-text">Air Minum Rizvia<small>Laporan operasional &amp; distribusi</small></span>
    </div>
    <?php foreach ($menu as $grup => $items): ?>
        <div class="nav-label"><?= h($grup) ?></div>
        <?php foreach ($items as $it): ?>
            <a class="nav-item <?= $page === $it[0] ? 'active' : '' ?>" href="index.php?page=<?= h($it[0]) ?>">
                <span class="ico"><?= ikon($it[0], 18) ?></span>
                <span class="txt"><?= h($it[1]) ?></span>
                <span class="arrow">&rsaquo;</span>
            </a>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="versi">Versi 16 Des 2026 (rev. 4)</div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <button type="button" class="burger" onclick="toggleSidebar()" title="Tampilkan / sembunyikan menu" aria-label="Tampilkan atau sembunyikan menu"><?= ikon('menu', 20) ?></button>
            <span class="page-ico"><?= ikon($page, 20) ?></span>
            <div>
                <div class="page-title"><?= h($judul_halaman[$page]) ?></div>
                <div class="page-sub"><?= h($subjudul[$page]) ?></div>
            </div>
        </div>
        <div class="tanggal"><?= h(tanggal_indonesia()) ?></div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['tipe']) ?>"><?= h($flash['pesan']) ?></div>
    <?php endif; ?>

<?php
// =====================================================================
// HALAMAN: DASHBOARD
// =====================================================================
if ($page === 'dashboard'):
    $total_pelanggan = (int) $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
    $total_pesanan   = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
    $total_dana      = (float) $pdo->query("SELECT COALESCE(SUM(jumlah_pembayaran), 0) FROM pembayaran")->fetchColumn();
    $total_beredar   = (int) $pdo->query("SELECT COALESCE((SELECT SUM(jumlah_galon) FROM pinjaman_galon), 0)
                                                - COALESCE((SELECT SUM(jumlah_kembali) FROM pengembalian_galon), 0)")->fetchColumn();

    $rows = $pdo->query("
        SELECT x.st AS status, COUNT(*) AS jumlah FROM (
            SELECT CASE
                     WHEN p.status_pesanan = 'Dibatalkan' THEN 'Dibatalkan'
                     WHEN COALESCE(b.bayar, 0) = 0 THEN 'Belum Bayar'
                     WHEN b.bayar >= p.total_harga THEN 'Lunas'
                     ELSE 'Sebagian'
                   END AS st
            FROM pesanan p
            LEFT JOIN (SELECT pesananid, SUM(jumlah_pembayaran) AS bayar FROM pembayaran GROUP BY pesananid) b
                   ON b.pesananid = p.pesananid
        ) x GROUP BY x.st")->fetchAll();
    $status_bayar = ['Lunas' => 0, 'Sebagian' => 0, 'Belum Bayar' => 0, 'Dibatalkan' => 0];
    foreach ($rows as $r) {
        $status_bayar[$r['status']] = (int) $r['jumlah'];
    }
    $warna_status = ['Lunas' => '#219ebc', 'Sebagian' => '#ffb703', 'Belum Bayar' => '#fb8500', 'Dibatalkan' => '#8ecae6'];
    $total_status = array_sum($status_bayar);

    $metode_rows = $pdo->query("SELECT metode_pembayaran, COUNT(*) AS jumlah_transaksi, SUM(jumlah_pembayaran) AS total_diterima
                                FROM pembayaran GROUP BY metode_pembayaran ORDER BY total_diterima DESC")->fetchAll();
    $max_metode = 0;
    foreach ($metode_rows as $m) {
        $max_metode = max($max_metode, (float) $m['total_diterima']);
    }

    $pesanan_terbaru = $pdo->query("SELECT p.pesananid, pl.nama_pelanggan, p.tanggal_pesan, p.total_harga, p.status_pesanan
                                    FROM pesanan p JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
                                    ORDER BY p.pesananid DESC LIMIT 5")->fetchAll();
    $stok_alert = $pdo->query("SELECT g.nama_gudang, pr.nama_produk, s.jumlah_stok, s.stok_minimum
                               FROM stok s JOIN gudang g ON g.gudangid = s.gudangid
                               JOIN produk pr ON pr.produkid = s.produkid
                               WHERE s.jumlah_stok < s.stok_minimum
                               ORDER BY g.nama_gudang, pr.nama_produk")->fetchAll();
?>
    <div class="hero">
        <div>
            <h2>Selamat datang di Air Minum Rizvia</h2>
            <p>Pantau pelanggan, pesanan, pembayaran, pengiriman, dan galon dalam satu tempat.</p>
        </div>
        <div class="hero-aksi">
            <a href="index.php?page=pesanan">Buat Pesanan</a>
            <a href="index.php?page=pembayaran">Catat Pembayaran</a>
            <a href="index.php?page=harga">Update Harga</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat"><div class="stat-ico" style="background: #e1f3f9; color: #219ebc;"><?= ikon('pelanggan', 24) ?></div><div><div class="lbl">Total Pelanggan</div><div class="val"><?= angka($total_pelanggan) ?></div></div></div>
        <div class="stat"><div class="stat-ico" style="background: #fff1d1; color: #c98a00;"><?= ikon('pesanan', 24) ?></div><div><div class="lbl">Total Pesanan</div><div class="val"><?= angka($total_pesanan) ?></div></div></div>
        <div class="stat"><div class="stat-ico" style="background: #ffe8d1; color: #fb8500;"><?= ikon('pembayaran', 24) ?></div><div><div class="lbl">Total Dana Diterima</div><div class="val"><?= rp($total_dana) ?></div></div></div>
        <div class="stat"><div class="stat-ico" style="background: #dbe9f0; color: #023047;"><?= ikon('galon', 24) ?></div><div><div class="lbl">Total Galon Beredar</div><div class="val"><?= angka($total_beredar) ?> Galon</div></div></div>
    </div>

    <div class="card">
        <h2>Alur Operasional</h2>
        <p class="desc">Urutan pengelolaan utama sesuai kebutuhan sistem distribusi air minum.</p>
        <div class="alur">
            <a class="step" href="index.php?page=pelanggan"><div class="no">01</div><div class="jd">Data Pelanggan</div><div class="ks">Identitas &amp; tipe pelanggan</div></a>
            <a class="step" href="index.php?page=pesanan"><div class="no">02</div><div class="jd">Pesanan</div><div class="ks">Produk, jumlah &amp; total</div></a>
            <a class="step" href="index.php?page=pembayaran"><div class="no">03</div><div class="jd">Pembayaran</div><div class="ks">Metode &amp; riwayat bayar</div></a>
            <a class="step" href="index.php?page=pengiriman"><div class="no">04</div><div class="jd">Pengiriman</div><div class="ks">Kurir &amp; status kirim</div></a>
        </div>
        <div class="chips">
            <a class="chip" href="index.php?page=stok">Persediaan Stok</a>
            <a class="chip" href="index.php?page=galon">Peminjaman &amp; Pengembalian Galon</a>
            <a class="chip" href="index.php?page=event">Event &amp; Gift</a>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>Status Pembayaran</h2>
            <p class="desc">Proporsi transaksi per status pelunasan.</p>
            <?php if ($total_status > 0): ?>
                <div class="stack">
                    <?php foreach ($status_bayar as $nama => $jml): if ($jml > 0): ?>
                        <div style="width: <?= round($jml / $total_status * 100, 2) ?>%; background: <?= $warna_status[$nama] ?>;" title="<?= h($nama) ?>: <?= $jml ?>"></div>
                    <?php endif; endforeach; ?>
                </div>
                <div class="legend">
                    <?php foreach ($status_bayar as $nama => $jml): ?>
                        <span><i style="background: <?= $warna_status[$nama] ?>;"></i><?= h($nama) ?>: <strong><?= $jml ?></strong></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="kosong-info">Belum ada pesanan.</div>
            <?php endif; ?>
        </div>
        <div class="card">
            <h2>Metode Pembayaran</h2>
            <p class="desc">Total dana masuk tiap metode bayar.</p>
            <?php if ($metode_rows): foreach ($metode_rows as $m):
                $lebar = $max_metode > 0 ? round((float) $m['total_diterima'] / $max_metode * 100, 1) : 0; ?>
                <div class="bar-row">
                    <div class="top"><span><?= h($m['metode_pembayaran']) ?> (<?= (int) $m['jumlah_transaksi'] ?> transaksi)</span><strong><?= rp($m['total_diterima']) ?></strong></div>
                    <div class="bar-bg"><div class="bar-fill" style="width: <?= $lebar ?>%;"></div></div>
                </div>
            <?php endforeach; else: ?>
                <div class="kosong-info">Belum ada pembayaran.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>Pesanan Terbaru</h2>
            <p class="desc">Lima pesanan terakhir yang masuk.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>ID</th><th>Pelanggan</th><th>Tanggal</th><th class="kanan">Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($pesanan_terbaru as $p): ?>
                    <tr>
                        <td>#<?= (int) $p['pesananid'] ?></td>
                        <td><?= h($p['nama_pelanggan']) ?></td>
                        <td><?= tgl($p['tanggal_pesan']) ?></td>
                        <td class="kanan"><?= rp($p['total_harga']) ?></td>
                        <td><span class="pill"><?= h($p['status_pesanan']) ?></span></td>
                    </tr>
                <?php endforeach; if (!$pesanan_terbaru): ?>
                    <tr><td colspan="5" class="kosong">Belum ada pesanan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <h2>Peringatan Stok Minimum</h2>
            <p class="desc">Produk yang stoknya sudah di bawah batas minimum.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Gudang</th><th>Produk</th><th class="kanan">Stok</th><th class="kanan">Minimum</th></tr></thead>
                <tbody>
                <?php foreach ($stok_alert as $s): ?>
                    <tr>
                        <td><?= h($s['nama_gudang']) ?></td>
                        <td><?= h($s['nama_produk']) ?></td>
                        <td class="kanan"><span class="pill pill-warn"><?= (int) $s['jumlah_stok'] ?></span></td>
                        <td class="kanan"><?= (int) $s['stok_minimum'] ?></td>
                    </tr>
                <?php endforeach; if (!$stok_alert): ?>
                    <tr><td colspan="4" class="kosong">Semua stok aman.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>

<?php
// =====================================================================
// HALAMAN: PELANGGAN
// =====================================================================
elseif ($page === 'pelanggan'):
    $edit = $pelanggan_edit;
?>
    <div class="card">
        <h2><?= $edit ? 'Ubah Data Pelanggan #' . (int) $edit['pelangganid'] : 'Tambah Pelanggan Baru' ?></h2>
        <p class="desc">Catat identitas pelanggan dan tipenya (Langganan atau Umum).</p>
        <form method="post">
            <input type="hidden" name="aksi" value="<?= $edit ? 'edit_pelanggan' : 'tambah_pelanggan' ?>">
            <input type="hidden" name="kembali" value="pelanggan">
            <?php if ($edit): ?><input type="hidden" name="pelangganid" value="<?= (int) $edit['pelangganid'] ?>"><?php endif; ?>
            <div class="form-row">
                <div><label>Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" maxlength="100" required value="<?= h($edit['nama_pelanggan'] ?? '') ?>" placeholder="Contoh: Warung Bu Sari"></div>
                <div><label>No. HP</label>
                    <input type="text" name="no_hp_pelanggan" maxlength="15" required value="<?= h($edit['no_hp_pelanggan'] ?? '') ?>" placeholder="0812xxxxxxxx"></div>
                <div><label>Tipe</label>
                    <select name="tipe_pelanggan"><?= opsi_list($opsi_tipe_pelanggan, $edit['tipe_pelanggan'] ?? 'Umum') ?></select></div>
            </div>
            <div class="form-row">
                <div><label>Alamat</label>
                    <input type="text" name="alamat" maxlength="255" required value="<?= h($edit['alamat'] ?? '') ?>" placeholder="Alamat lengkap"></div>
            </div>
            <button type="submit" class="btn"><?= $edit ? 'Simpan Perubahan' : 'Simpan Pelanggan' ?></button>
            <?php if ($edit): ?><a class="btn btn-light" href="index.php?page=pelanggan">Batal</a><?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Klasifikasi Pelanggan</h2>
        <p class="desc">Ringkasan jumlah pelanggan berdasarkan segmen umum dan langganan.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Tipe Pelanggan</th><th>Jumlah Pelanggan</th></tr></thead>
            <tbody>
            <?php foreach ($opsi_tipe_pelanggan as $tp):
                $jml_tipe = 0;
                foreach ($pelanggan_list as $pl) { if ($pl['tipe_pelanggan'] === $tp) { $jml_tipe++; } } ?>
                <tr><td><?= h($tp) ?></td><td><?= $jml_tipe ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h2>Daftar Pelanggan</h2>
        <p class="desc">Menghapus pelanggan juga menghapus pesanan, pembayaran, pengiriman, pinjaman galon, dan gift miliknya.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Nama</th><th>Alamat</th><th>No. HP</th><th>Tipe</th><th>Terdaftar</th><th class="kanan">Pesanan</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($pelanggan_list as $pl):
                $pesan_hapus = 'Hapus pelanggan "' . $pl['nama_pelanggan'] . '"? Sebanyak ' . (int) $pl['jml_pesanan']
                             . ' pesanan beserta pembayaran, pengiriman, pinjaman galon, dan gift miliknya ikut terhapus permanen.'; ?>
                <tr>
                    <td>#<?= (int) $pl['pelangganid'] ?></td>
                    <td><?= h($pl['nama_pelanggan']) ?></td>
                    <td class="wrap"><?= h($pl['alamat']) ?></td>
                    <td><?= h($pl['no_hp_pelanggan']) ?></td>
                    <td><span class="pill <?= $pl['tipe_pelanggan'] === 'Langganan' ? 'pill-info' : '' ?>"><?= h($pl['tipe_pelanggan']) ?></span></td>
                    <td><?= tgl($pl['tanggal_daftar']) ?></td>
                    <td class="kanan"><?= (int) $pl['jml_pesanan'] ?></td>
                    <td>
                        <div class="aksi-grup">
                            <a class="btn btn-light btn-sm" href="index.php?page=pelanggan&amp;edit=<?= (int) $pl['pelangganid'] ?>">Edit</a>
                            <form method="post" onsubmit="return confirm(<?= h(json_encode($pesan_hapus)) ?>);">
                                <input type="hidden" name="aksi" value="hapus_pelanggan">
                                <input type="hidden" name="kembali" value="pelanggan">
                                <input type="hidden" name="pelangganid" value="<?= (int) $pl['pelangganid'] ?>">
                                <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; if (!$pelanggan_list): ?>
                <tr><td colspan="8" class="kosong">Belum ada pelanggan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: PRODUK & HARGA
// =====================================================================
elseif ($page === 'produk'):
?>
    <div class="grid-2">
        <div class="card">
            <h2>Ubah Harga?</h2>
            <p class="desc">Perubahan harga sekarang punya menu sendiri supaya lebih mudah.</p>
            <a class="btn btn-orange" href="index.php?page=harga">Buka Menu Update Harga</a>
        </div>
        <div class="card">
            <h2>Tambah Produk</h2>
            <p class="desc">Tambahkan galon atau produk air minum baru ke katalog.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah_produk">
                <input type="hidden" name="kembali" value="produk">
                <div class="form-row">
                    <div><label>Nama Produk</label><input type="text" name="nama_produk" maxlength="100" required placeholder="Contoh: Galon Isi Ulang"></div>
                    <div><label>Jenis</label><input type="text" name="jenis" maxlength="30" required placeholder="Contoh: Galon"></div>
                </div>
                <div class="form-row">
                    <div><label>Ukuran</label><input type="text" name="ukuran" maxlength="20" required placeholder="Contoh: 19 L"></div>
                    <div><label>Harga (Rp)</label><input type="number" name="harga" min="1" step="any" required></div>
                </div>
                <button type="submit" class="btn">Simpan Produk</button>
            </form>
        </div>
    </div>
    <div class="card">
        <h2>Katalog Produk</h2>
        <p class="desc">Harga aktif yang dipakai untuk pesanan baru.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Nama Produk</th><th>Jenis</th><th>Ukuran</th><th class="kanan">Harga Aktif</th></tr></thead>
            <tbody>
            <?php foreach ($produk_list as $pr): ?>
                <tr>
                    <td>#<?= (int) $pr['produkid'] ?></td>
                    <td><?= h($pr['nama_produk']) ?></td>
                    <td><?= h($pr['jenis']) ?></td>
                    <td><?= h($pr['ukuran']) ?></td>
                    <td class="kanan"><strong><?= rp($pr['harga']) ?></strong></td>
                </tr>
            <?php endforeach; if (!$produk_list): ?>
                <tr><td colspan="5" class="kosong">Belum ada produk.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: UPDATE HARGA
// =====================================================================
elseif ($page === 'harga'):
?>
    <div class="card">
        <h2>Update Harga Produk</h2>
        <p class="desc">Ubah angka di kolom Harga Baru pada produk yang ingin diganti, lalu klik Simpan di baris itu. Pesanan berstatus Baru otomatis dihitung ulang dengan harga baru. Pesanan yang sudah Diproses, Dikirim, atau Selesai tidak berubah.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Produk</th><th>Jenis / Ukuran</th><th class="kanan">Harga Saat Ini</th><th>Harga Baru (Rp)</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($produk_list as $pr): ?>
                <tr>
                    <td>#<?= (int) $pr['produkid'] ?></td>
                    <td><?= h($pr['nama_produk']) ?></td>
                    <td><?= h($pr['jenis']) ?> / <?= h($pr['ukuran']) ?></td>
                    <td class="kanan"><strong><?= rp($pr['harga']) ?></strong></td>
                    <td>
                        <form method="post" class="inline-form" id="f-harga-<?= (int) $pr['produkid'] ?>">
                            <input type="hidden" name="aksi" value="update_harga">
                            <input type="hidden" name="kembali" value="harga">
                            <input type="hidden" name="produkid" value="<?= (int) $pr['produkid'] ?>">
                            <input type="hidden" name="sync_pesanan_baru" value="1">
                            <input type="number" name="harga_baru" min="1" step="any" required style="width: 150px;" value="<?= h((string) (float) $pr['harga']) ?>">
                            <button type="submit" class="btn btn-orange btn-sm">Simpan</button>
                        </form>
                    </td>
                    <td></td>
                </tr>
            <?php endforeach; if (!$produk_list): ?>
                <tr><td colspan="6" class="kosong">Belum ada produk. Tambahkan dulu di menu Produk.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: PESANAN & DETAIL
// =====================================================================
elseif ($page === 'pesanan'):
    $pesanan_list = $pdo->query("
        SELECT p.pesananid, pl.nama_pelanggan, g.nama_gudang, p.tanggal_pesan, p.total_harga, p.status_pesanan,
               COALESCE((SELECT SUM(b.jumlah_pembayaran) FROM pembayaran b WHERE b.pesananid = p.pesananid), 0) AS total_bayar,
               COALESCE((SELECT STRING_AGG(pr.nama_produk || ' x' || d.jumlah, ', ' ORDER BY d.detail_pesananid)
                         FROM detail_pesanan d JOIN produk pr ON pr.produkid = d.produkid
                         WHERE d.pesananid = p.pesananid), '-') AS item
        FROM pesanan p
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        JOIN gudang g ON g.gudangid = p.gudangid
        ORDER BY p.pesananid DESC")->fetchAll();
    $detail_list = $pdo->query("
        SELECT d.detail_pesananid, d.pesananid, pl.nama_pelanggan, pr.nama_produk, d.jumlah, pr.harga, d.subtotal, p.status_pesanan
        FROM detail_pesanan d
        JOIN pesanan p ON p.pesananid = d.pesananid
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        JOIN produk pr ON pr.produkid = d.produkid
        ORDER BY d.pesananid DESC, d.detail_pesananid LIMIT 60")->fetchAll();
?>
    <div class="grid-2">
        <div class="card">
            <h2>Buat Pesanan Baru</h2>
            <p class="desc">Subtotal dan total harga dihitung otomatis oleh database dari harga produk saat ini.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="buat_pesanan">
                <input type="hidden" name="kembali" value="pesanan">
                <div class="form-row">
                    <div><label>Pelanggan</label>
                        <select name="pelangganid" required>
                            <?php if (!$pelanggan_list) echo opsi_kosong('Belum ada pelanggan'); ?>
                            <?php foreach ($pelanggan_list as $pl): ?>
                                <option value="<?= (int) $pl['pelangganid'] ?>"><?= h($pl['nama_pelanggan']) ?> (<?= h($pl['tipe_pelanggan']) ?>)</option>
                            <?php endforeach; ?>
                        </select></div>
                    <div><label>Gudang</label>
                        <select name="gudangid" required>
                            <?php if (!$gudang_list) echo opsi_kosong('Belum ada gudang (tambah di Stok Gudang)'); ?>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g['gudangid'] ?>"><?= h($g['nama_gudang']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                </div>
                <div class="form-row">
                    <div><label>Produk</label>
                        <select name="produkid" required>
                            <?php if (!$produk_list) echo opsi_kosong('Belum ada produk'); ?>
                            <?php foreach ($produk_list as $pr): ?>
                                <option value="<?= (int) $pr['produkid'] ?>"><?= h($pr['nama_produk']) ?> - <?= rp($pr['harga']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div><label>Jumlah</label><input type="number" name="jumlah" min="1" step="1" value="1" required></div>
                </div>
                <button type="submit" class="btn">Buat Pesanan</button>
            </form>
        </div>
        <div class="card">
            <h2>Tambah Item ke Pesanan</h2>
            <p class="desc">Hanya untuk pesanan berstatus Baru. Jika produk sudah ada, jumlahnya ditambahkan.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah_item">
                <input type="hidden" name="kembali" value="pesanan">
                <div class="form-row">
                    <div><label>Pesanan (status Baru)</label>
                        <select name="pesananid" required>
                            <?php $ada_baru = false;
                            foreach ($pesanan_list as $ps) { if ($ps['status_pesanan'] === 'Baru') { $ada_baru = true; ?>
                                <option value="<?= (int) $ps['pesananid'] ?>">#<?= (int) $ps['pesananid'] ?> - <?= h($ps['nama_pelanggan']) ?></option>
                            <?php } }
                            if (!$ada_baru) echo opsi_kosong('Tidak ada pesanan Baru'); ?>
                        </select></div>
                    <div><label>Produk</label>
                        <select name="produkid" required>
                            <?php if (!$produk_list) echo opsi_kosong('Belum ada produk'); ?>
                            <?php foreach ($produk_list as $pr): ?>
                                <option value="<?= (int) $pr['produkid'] ?>"><?= h($pr['nama_produk']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div><label>Jumlah</label><input type="number" name="jumlah" min="1" step="1" value="1" required></div>
                </div>
                <button type="submit" class="btn">Tambah Item</button>
            </form>
        </div>
    </div>

    <details class="card">
        <summary style="cursor: pointer; font-weight: 700; color: var(--navy);">Atur kurir dan kirim pesanan (dibutuhkan untuk catatan pinjaman galon)</summary>
        <p class="desc" style="margin-top: 10px;">Pilih pesanan, kurir, dan status kirim. Saat status Diterima, pesanan otomatis menjadi Selesai dan tampil Diterima di menu Pengiriman.</p>
        <form method="post">
            <input type="hidden" name="aksi" value="simpan_pengiriman">
            <input type="hidden" name="kembali" value="pesanan">
            <div class="form-row">
                <div><label>Pesanan</label>
                    <select name="pesananid" required>
                        <?php $ada_kirim = false;
                        foreach ($pesanan_list as $ps) { if (in_array($ps['status_pesanan'], ['Baru', 'Diproses', 'Dikirim'], true)) { $ada_kirim = true; ?>
                            <option value="<?= (int) $ps['pesananid'] ?>">#<?= (int) $ps['pesananid'] ?> - <?= h($ps['nama_pelanggan']) ?> (<?= h($ps['status_pesanan']) ?>)</option>
                        <?php } }
                        if (!$ada_kirim) echo opsi_kosong('Tidak ada pesanan'); ?>
                    </select></div>
                <div><label>Kurir</label>
                    <select name="kuririd" required>
                        <?php if (!$kurir_list) echo opsi_kosong('Belum ada kurir'); ?>
                        <?php foreach ($kurir_list as $k): ?>
                            <option value="<?= (int) $k['kuririd'] ?>"><?= h($k['nama_kurir']) ?> (<?= h($k['plat_kendaraan']) ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label>Status Kirim</label>
                    <select name="status_kirim" required><?= opsi_list($opsi_status_kirim) ?></select></div>
            </div>
            <button type="submit" class="btn">Simpan</button>
        </form>
        <div class="sep"></div>
        <form method="post">
            <input type="hidden" name="aksi" value="tambah_kurir">
            <input type="hidden" name="kembali" value="pesanan">
            <div class="form-row">
                <div><label>Nama Kurir Baru</label><input type="text" name="nama_kurir" maxlength="100" required></div>
                <div><label>No. HP</label><input type="text" name="no_hp_kurir" maxlength="15" required></div>
                <div><label>Plat Kendaraan</label><input type="text" name="plat_kendaraan" maxlength="12" required placeholder="F 1234 AB"></div>
            </div>
            <button type="submit" class="btn btn-light">Tambah Kurir</button>
        </form>
    </details>

    <div class="card">
        <h2>Riwayat Pesanan</h2>
        <p class="desc">Status dipilih dari daftar. Mengubah ke Diproses atau Dikirim memotong stok gudang otomatis; pesanan Selesai atau Dibatalkan tidak bisa diubah lagi.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Gudang</th><th>Item</th><th class="kanan">Total</th><th class="kanan">Dibayar</th><th>Status</th><th>Ubah Status</th><th>Hapus</th></tr></thead>
            <tbody>
            <?php foreach ($pesanan_list as $ps):
                $final = in_array($ps['status_pesanan'], ['Selesai', 'Dibatalkan'], true);
                $pesan_hapus = 'Hapus pesanan #' . (int) $ps['pesananid'] . ' beserta pembayaran, pengiriman, dan pinjaman galonnya?'; ?>
                <tr>
                    <td>#<?= (int) $ps['pesananid'] ?></td>
                    <td><?= tgl_jam($ps['tanggal_pesan']) ?></td>
                    <td><?= h($ps['nama_pelanggan']) ?></td>
                    <td><?= h($ps['nama_gudang']) ?></td>
                    <td class="wrap"><?= h($ps['item']) ?></td>
                    <td class="kanan"><?= rp($ps['total_harga']) ?></td>
                    <td class="kanan"><?= rp($ps['total_bayar']) ?></td>
                    <td><span class="pill <?= $ps['status_pesanan'] === 'Selesai' ? 'pill-ok' : ($ps['status_pesanan'] === 'Dibatalkan' ? 'pill-bad' : 'pill-info') ?>"><?= h($ps['status_pesanan']) ?></span></td>
                    <td>
                        <?php if ($final): ?>
                            <span class="pill">Status final</span>
                        <?php else: ?>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="aksi" value="update_status_pesanan">
                                <input type="hidden" name="kembali" value="pesanan">
                                <input type="hidden" name="pesananid" value="<?= (int) $ps['pesananid'] ?>">
                                <select name="status_pesanan"><?= opsi_list($opsi_status_pesanan, $ps['status_pesanan']) ?></select>
                                <button type="submit" class="btn btn-sm">Simpan</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" class="inline-form" onsubmit="return confirm(<?= h(json_encode($pesan_hapus)) ?>);">
                            <input type="hidden" name="aksi" value="hapus_pesanan">
                            <input type="hidden" name="kembali" value="pesanan">
                            <input type="hidden" name="pesananid" value="<?= (int) $ps['pesananid'] ?>">
                            <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; if (!$pesanan_list): ?>
                <tr><td colspan="10" class="kosong">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <h2>Detail Item Pesanan</h2>
        <p class="desc">Rincian produk per pesanan (60 baris terakhir).</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Produk</th><th class="kanan">Jumlah</th><th class="kanan">Harga Aktif</th><th class="kanan">Subtotal</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($detail_list as $d): ?>
                <tr>
                    <td>#<?= (int) $d['pesananid'] ?></td>
                    <td><?= h($d['nama_pelanggan']) ?></td>
                    <td><?= h($d['nama_produk']) ?></td>
                    <td class="kanan"><?= (int) $d['jumlah'] ?></td>
                    <td class="kanan"><?= rp($d['harga']) ?></td>
                    <td class="kanan"><?= rp($d['subtotal']) ?></td>
                    <td><span class="pill"><?= h($d['status_pesanan']) ?></span></td>
                </tr>
            <?php endforeach; if (!$detail_list): ?>
                <tr><td colspan="7" class="kosong">Belum ada detail pesanan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: PEMBAYARAN & TAGIHAN
// =====================================================================
elseif ($page === 'pembayaran'):
    $tagihan_list = $pdo->query("
        SELECT p.pesananid, pl.nama_pelanggan, p.total_harga, p.status_pesanan,
               COALESCE(SUM(b.jumlah_pembayaran), 0) AS total_bayar,
               p.total_harga - COALESCE(SUM(b.jumlah_pembayaran), 0) AS sisa_tagihan
        FROM pesanan p
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        LEFT JOIN pembayaran b ON b.pesananid = p.pesananid
        GROUP BY p.pesananid, pl.nama_pelanggan, p.total_harga, p.status_pesanan
        ORDER BY p.pesananid DESC")->fetchAll();
    $pembayaran_list = $pdo->query("
        SELECT b.pembayaranid, b.pesananid, pl.nama_pelanggan, b.tanggal_pembayaran, b.metode_pembayaran,
               b.jumlah_pembayaran, b.status_pembayaran, p.total_harga,
               p.total_harga - COALESCE(SUM(b.jumlah_pembayaran) OVER (
                   PARTITION BY b.pesananid ORDER BY b.tanggal_pembayaran, b.pembayaranid), 0) AS sisa_tagihan
        FROM pembayaran b
        JOIN pesanan p ON p.pesananid = b.pesananid
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        ORDER BY b.pembayaranid DESC")->fetchAll();
?>
    <div class="card">
        <h2>Catat Pembayaran</h2>
        <p class="desc">Tunai, Transfer, atau QRIS. Boleh dicicil; status Lunas atau Sebagian ditentukan otomatis.</p>
        <form method="post">
            <input type="hidden" name="aksi" value="catat_pembayaran">
            <input type="hidden" name="kembali" value="pembayaran">
            <div class="form-row">
                <div><label>Pesanan (yang masih ada sisa tagihan)</label>
                    <select name="pesananid" id="sel-pesanan-bayar" required onchange="isiSisa()">
                        <?php $ada_tagihan = false;
                        foreach ($tagihan_list as $t) {
                            if ($t['status_pesanan'] !== 'Dibatalkan' && (float) $t['sisa_tagihan'] > 0) { $ada_tagihan = true; ?>
                            <option value="<?= (int) $t['pesananid'] ?>" data-sisa="<?= h(round((float) $t['sisa_tagihan'], 2)) ?>">
                                #<?= (int) $t['pesananid'] ?> - <?= h($t['nama_pelanggan']) ?> (sisa <?= rp($t['sisa_tagihan']) ?>)
                            </option>
                        <?php } }
                        if (!$ada_tagihan) echo opsi_kosong('Tidak ada tagihan'); ?>
                    </select></div>
                <div><label>Metode Bayar</label>
                    <select name="metode_pembayaran" required><?= opsi_list($opsi_metode_bayar) ?></select></div>
                <div><label>Jumlah Bayar (Rp)</label>
                    <input type="number" name="jumlah_pembayaran" id="jumlah-bayar" min="1" step="any" required></div>
                <div><label>Tanggal Bayar</label>
                    <input type="date" name="tanggal_pembayaran" value="<?= date('Y-m-d') ?>" required></div>
            </div>
            <button type="submit" class="btn">Catat Pembayaran</button>
        </form>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>Tagihan per Pesanan</h2>
            <p class="desc">Total harga, yang sudah dibayar, dan sisa tagihan.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Pesanan</th><th>Pelanggan</th><th class="kanan">Total</th><th class="kanan">Dibayar</th><th class="kanan">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($tagihan_list as $t):
                    if ($t['status_pesanan'] === 'Dibatalkan') { $lbl = 'Dibatalkan'; $cls = 'pill-bad'; }
                    elseif ((float) $t['total_bayar'] == 0) { $lbl = 'Belum Bayar'; $cls = 'pill-info'; }
                    elseif ((float) $t['sisa_tagihan'] <= 0) { $lbl = 'Lunas'; $cls = 'pill-ok'; }
                    else { $lbl = 'Sebagian'; $cls = 'pill-warn'; } ?>
                    <tr>
                        <td>#<?= (int) $t['pesananid'] ?></td>
                        <td><?= h($t['nama_pelanggan']) ?></td>
                        <td class="kanan"><?= rp($t['total_harga']) ?></td>
                        <td class="kanan"><?= rp($t['total_bayar']) ?></td>
                        <td class="kanan"><?= rp($t['sisa_tagihan']) ?></td>
                        <td><span class="pill <?= $cls ?>"><?= $lbl ?></span></td>
                    </tr>
                <?php endforeach; if (!$tagihan_list): ?>
                    <tr><td colspan="6" class="kosong">Belum ada pesanan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <h2>Riwayat Pembayaran</h2>
            <p class="desc">Seluruh transaksi pembayaran beserta sisa tagihan setelah tiap pembayaran.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="kanan">Nominal</th><th class="kanan">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($pembayaran_list as $b): ?>
                    <tr>
                        <td><?= tgl($b['tanggal_pembayaran']) ?></td>
                        <td>#<?= (int) $b['pesananid'] ?></td>
                        <td><?= h($b['nama_pelanggan']) ?></td>
                        <td><?= h($b['metode_pembayaran']) ?></td>
                        <td class="kanan"><?= rp($b['jumlah_pembayaran']) ?></td>
                        <td class="kanan"><?= rp($b['sisa_tagihan']) ?></td>
                        <td><span class="pill <?= $b['status_pembayaran'] === 'Lunas' ? 'pill-ok' : 'pill-warn' ?>"><?= h($b['status_pembayaran']) ?></span></td>
                    </tr>
                <?php endforeach; if (!$pembayaran_list): ?>
                    <tr><td colspan="7" class="kosong">Belum ada pembayaran.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <script>
        function isiSisa() {
            var sel = document.getElementById('sel-pesanan-bayar');
            var isi = document.getElementById('jumlah-bayar');
            if (!sel || !isi || sel.selectedIndex < 0) { return; }
            var opt = sel.options[sel.selectedIndex];
            if (opt && opt.getAttribute('data-sisa')) { isi.value = opt.getAttribute('data-sisa'); }
        }
        isiSisa();
    </script>

<?php
// =====================================================================
// HALAMAN: PENGIRIMAN
// =====================================================================
elseif ($page === 'pengiriman'):
    // Status pengiriman: Belum Diterima (statusnya belum Selesai) selalu di paling atas
    $kirim_list = $pdo->query("
        SELECT p.pesananid, pl.nama_pelanggan, p.tanggal_pesan, p.status_pesanan,
               k.nama_kurir, k.plat_kendaraan, pg.status_kirim
        FROM pesanan p
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        LEFT JOIN pengiriman pg ON pg.pesananid = p.pesananid
        LEFT JOIN kurir k ON k.kuririd = pg.kuririd
        WHERE p.status_pesanan <> 'Dibatalkan'
        ORDER BY CASE WHEN p.status_pesanan = 'Selesai' THEN 1 ELSE 0 END, p.pesananid DESC")->fetchAll();
    $jml_belum = 0;
    $jml_sudah = 0;
    foreach ($kirim_list as $r) {
        if ($r['status_pesanan'] === 'Selesai') { $jml_sudah++; } else { $jml_belum++; }
    }
?>
    <div class="card">
        <h2>Status Pengiriman</h2>
        <p class="desc"><strong><?= $jml_belum ?></strong> pesanan Belum Diterima (paling atas) dan <strong><?= $jml_sudah ?></strong> pesanan sudah Diterima.</p>
        <p class="desc">Alur: pesanan dibuat, lalu kurir dan status kirim diatur di menu <a href="index.php?page=pesanan" style="color: var(--navy); font-weight: 700;">Pesanan &amp; Detail Pesanan</a>. Saat status kirim Diterima, pesanan otomatis Selesai. Pesanan yang belum punya kurir ditandai Belum ada kurir.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Pesanan ID</th><th>Nama Pelanggan</th><th>Tanggal Pesan</th><th>Kurir</th><th>Status Pengiriman</th></tr></thead>
            <tbody>
            <?php foreach ($kirim_list as $r): $sudah = $r['status_pesanan'] === 'Selesai'; ?>
                <tr>
                    <td><?= (int) $r['pesananid'] ?></td>
                    <td><?= h($r['nama_pelanggan']) ?></td>
                    <td><?= tgl_jam($r['tanggal_pesan']) ?></td>
                    <td>
                        <?php if ($r['nama_kurir'] !== null): ?>
                            <?= h($r['nama_kurir']) ?> (<?= h($r['plat_kendaraan']) ?>)
                        <?php else: ?>
                            <span class="pill pill-bad">Belum ada kurir</span>
                            <?php if (!$sudah): ?><a class="btn btn-light btn-sm" href="index.php?page=pesanan">Atur Kurir</a><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($sudah): ?>
                            <span class="pill pill-ok">Diterima</span>
                        <?php elseif ($r['status_kirim'] === null): ?>
                            <span class="pill pill-warn">Belum Diterima (belum dikirim)</span>
                        <?php else: ?>
                            <span class="pill <?= $r['status_kirim'] === 'Gagal' ? 'pill-bad' : 'pill-warn' ?>">Belum Diterima (<?= h($r['status_kirim']) ?>)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; if (!$kirim_list): ?>
                <tr><td colspan="5" class="kosong">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: STOK GUDANG
// =====================================================================
elseif ($page === 'stok'):
    $stok_list = $pdo->query("
        SELECT s.stokid, s.gudangid, g.nama_gudang, s.produkid, pr.nama_produk,
               s.jumlah_stok, s.stok_minimum, s.tanggal_update
        FROM stok s
        JOIN gudang g ON g.gudangid = s.gudangid
        JOIN produk pr ON pr.produkid = s.produkid
        ORDER BY g.nama_gudang, pr.nama_produk")->fetchAll();
?>
    <div class="grid-2">
        <div class="card">
            <h2>Atur Stok Gudang</h2>
            <p class="desc">Jika kombinasi gudang dan produk sudah ada, stok dan batas minimumnya diperbarui.</p>
            <form method="post" id="form-stok">
                <input type="hidden" name="aksi" value="update_stok">
                <input type="hidden" name="kembali" value="stok">
                <div class="form-row">
                    <div><label>Gudang</label>
                        <select name="gudangid" required>
                            <?php if (!$gudang_list) echo opsi_kosong('Belum ada gudang'); ?>
                            <?php foreach ($gudang_list as $g): ?>
                                <option value="<?= (int) $g['gudangid'] ?>"><?= h($g['nama_gudang']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div><label>Produk</label>
                        <select name="produkid" required>
                            <?php if (!$produk_list) echo opsi_kosong('Belum ada produk'); ?>
                            <?php foreach ($produk_list as $pr): ?>
                                <option value="<?= (int) $pr['produkid'] ?>"><?= h($pr['nama_produk']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                </div>
                <div class="form-row">
                    <div><label>Jumlah Stok</label><input type="number" name="jumlah_stok" min="0" step="1" required></div>
                    <div><label>Stok Minimum</label><input type="number" name="stok_minimum" min="0" step="1" required></div>
                </div>
                <button type="submit" class="btn">Simpan Stok</button>
            </form>
        </div>
        <div class="card">
            <h2>Tambah Gudang</h2>
            <p class="desc">Gudang dibutuhkan sebelum pesanan dan stok bisa dicatat.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah_gudang">
                <input type="hidden" name="kembali" value="stok">
                <div class="form-row">
                    <div><label>Nama Gudang</label><input type="text" name="nama_gudang" maxlength="100" required></div>
                    <div><label>Penanggung Jawab</label><input type="text" name="penanggung_jawab" maxlength="100"></div>
                </div>
                <div class="form-row">
                    <div><label>Alamat</label><input type="text" name="alamat" maxlength="255"></div>
                </div>
                <button type="submit" class="btn">Simpan Gudang</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Posisi Stok &amp; Alert Minimum</h2>
        <p class="desc">Tombol Isi Form menyalin data baris ke form di atas.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>Gudang</th><th>Produk</th><th class="kanan">Stok</th><th class="kanan">Minimum</th><th>Status</th><th class="kanan">Saran Restok</th><th>Update Terakhir</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($stok_list as $s):
                $rendah = (int) $s['jumlah_stok'] < (int) $s['stok_minimum']; ?>
                <tr>
                    <td><?= h($s['nama_gudang']) ?></td>
                    <td><?= h($s['nama_produk']) ?></td>
                    <td class="kanan"><?= (int) $s['jumlah_stok'] ?></td>
                    <td class="kanan"><?= (int) $s['stok_minimum'] ?></td>
                    <td><?= $rendah ? '<span class="pill pill-warn">DI BAWAH MINIMUM</span>' : '<span class="pill pill-ok">AMAN</span>' ?></td>
                    <td class="kanan"><?= $rendah ? (int) $s['stok_minimum'] - (int) $s['jumlah_stok'] : 0 ?></td>
                    <td><?= tgl_jam($s['tanggal_update']) ?></td>
                    <td><button type="button" class="btn btn-light btn-sm"
                            data-gudang="<?= (int) $s['gudangid'] ?>" data-produk="<?= (int) $s['produkid'] ?>"
                            data-stok="<?= (int) $s['jumlah_stok'] ?>" data-min="<?= (int) $s['stok_minimum'] ?>"
                            onclick="isiFormStok(this)">Isi Form</button></td>
                </tr>
            <?php endforeach; if (!$stok_list): ?>
                <tr><td colspan="8" class="kosong">Belum ada data stok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>
    <script>
        function isiFormStok(btn) {
            var f = document.getElementById('form-stok');
            f.elements['gudangid'].value = btn.getAttribute('data-gudang');
            f.elements['produkid'].value = btn.getAttribute('data-produk');
            f.elements['jumlah_stok'].value = btn.getAttribute('data-stok');
            f.elements['stok_minimum'].value = btn.getAttribute('data-min');
            f.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    </script>

<?php
// =====================================================================
// HALAMAN: GALON
// =====================================================================
elseif ($page === 'galon'):
    $pengiriman_pilih = $pdo->query("
        SELECT pg.pengirimanid, pg.pesananid, pl.nama_pelanggan
        FROM pengiriman pg
        JOIN pesanan p ON p.pesananid = pg.pesananid
        JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
        ORDER BY pg.pengirimanid DESC")->fetchAll();
    $galon_list = $pdo->query("
        SELECT pj.pinjamanid, pl.nama_pelanggan, pj.tanggal_pinjam, pj.jumlah_galon, pj.deposit, pj.status_pinjaman,
               COALESCE(SUM(kg.jumlah_kembali), 0) AS total_kembali,
               pj.jumlah_galon - COALESCE(SUM(kg.jumlah_kembali), 0) AS galon_beredar,
               COALESCE(STRING_AGG(DISTINCT kg.kondisi, ', '), '-') AS kondisi_kembali
        FROM pinjaman_galon pj
        JOIN pelanggan pl ON pl.pelangganid = pj.pelangganid
        LEFT JOIN pengembalian_galon kg ON kg.pinjamanid = pj.pinjamanid
        GROUP BY pj.pinjamanid, pl.nama_pelanggan, pj.tanggal_pinjam, pj.jumlah_galon, pj.deposit, pj.status_pinjaman
        ORDER BY pj.pinjamanid DESC")->fetchAll();
?>
    <div class="grid-2">
        <div class="card">
            <h2>Catat Peminjaman Galon &amp; Deposit</h2>
            <p class="desc">Peminjam otomatis sama dengan pelanggan pemilik pesanan yang dikirim.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="pinjam_galon">
                <input type="hidden" name="kembali" value="galon">
                <div class="form-row">
                    <div><label>Pengiriman</label>
                        <select name="pengirimanid" required>
                            <?php if (!$pengiriman_pilih) echo opsi_kosong('Belum ada pengiriman'); ?>
                            <?php foreach ($pengiriman_pilih as $pg): ?>
                                <option value="<?= (int) $pg['pengirimanid'] ?>">Kirim #<?= (int) $pg['pengirimanid'] ?> - Pesanan #<?= (int) $pg['pesananid'] ?> (<?= h($pg['nama_pelanggan']) ?>)</option>
                            <?php endforeach; ?>
                        </select></div>
                </div>
                <div class="form-row">
                    <div><label>Jumlah Galon</label><input type="number" name="jumlah_galon" min="1" step="1" value="1" required></div>
                    <div><label>Deposit (Rp)</label><input type="number" name="deposit" min="0" step="any" value="50000" required></div>
                    <div><label>Tanggal Pinjam</label><input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <button type="submit" class="btn">Catat Pinjaman</button>
            </form>
        </div>
        <div class="card">
            <h2>Catat Pengembalian Galon</h2>
            <p class="desc">Hanya pinjaman yang masih memiliki galon beredar yang muncul di daftar.</p>
            <form method="post">
                <input type="hidden" name="aksi" value="kembali_galon">
                <input type="hidden" name="kembali" value="galon">
                <div class="form-row">
                    <div><label>Pinjaman</label>
                        <select name="pinjamanid" required>
                            <?php $ada_beredar = false;
                            foreach ($galon_list as $gl) { if ((int) $gl['galon_beredar'] > 0) { $ada_beredar = true; ?>
                                <option value="<?= (int) $gl['pinjamanid'] ?>">Pinjam #<?= (int) $gl['pinjamanid'] ?> - <?= h($gl['nama_pelanggan']) ?> (beredar <?= (int) $gl['galon_beredar'] ?>)</option>
                            <?php } }
                            if (!$ada_beredar) echo opsi_kosong('Tidak ada galon beredar'); ?>
                        </select></div>
                    <div><label>Kurir (opsional)</label>
                        <select name="kuririd">
                            <option value="">Tanpa kurir</option>
                            <?php foreach ($kurir_list as $k): ?>
                                <option value="<?= (int) $k['kuririd'] ?>"><?= h($k['nama_kurir']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                </div>
                <div class="form-row">
                    <div><label>Jumlah Kembali</label><input type="number" name="jumlah_kembali" min="1" step="1" value="1" required></div>
                    <div><label>Kondisi</label><select name="kondisi" required><?= opsi_list($opsi_kondisi_galon) ?></select></div>
                    <div><label>Tanggal Kembali</label><input type="date" name="tanggal_kembali" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <button type="submit" class="btn">Catat Pengembalian</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Sirkulasi Galon</h2>
        <p class="desc">Peminjaman, deposit, jumlah yang sudah kembali, dan galon yang masih beredar.</p>
        <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Tanggal Pinjam</th><th class="kanan">Dipinjam</th><th class="kanan">Kembali</th><th class="kanan">Beredar</th><th class="kanan">Deposit</th><th>Kondisi Kembali</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($galon_list as $gl): ?>
                <tr>
                    <td>#<?= (int) $gl['pinjamanid'] ?></td>
                    <td><?= h($gl['nama_pelanggan']) ?></td>
                    <td><?= tgl($gl['tanggal_pinjam']) ?></td>
                    <td class="kanan"><?= (int) $gl['jumlah_galon'] ?></td>
                    <td class="kanan"><?= (int) $gl['total_kembali'] ?></td>
                    <td class="kanan"><strong><?= (int) $gl['galon_beredar'] ?></strong></td>
                    <td class="kanan"><?= rp($gl['deposit']) ?></td>
                    <td><?= h($gl['kondisi_kembali']) ?></td>
                    <td><span class="pill <?= $gl['status_pinjaman'] === 'Lunas' ? 'pill-ok' : ($gl['status_pinjaman'] === 'Sebagian' ? 'pill-warn' : 'pill-info') ?>"><?= h($gl['status_pinjaman']) ?></span></td>
                </tr>
            <?php endforeach; if (!$galon_list): ?>
                <tr><td colspan="9" class="kosong">Belum ada pinjaman galon.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

<?php
// =====================================================================
// HALAMAN: EVENT & GIFT
// =====================================================================
elseif ($page === 'event'):
    $event_list = $pdo->query("SELECT eventid, nama_event, tanggal_event, keterangan FROM event ORDER BY tanggal_event DESC, eventid DESC")->fetchAll();
    $gift_list  = $pdo->query("SELECT giftid, nama_gift, stok_gift, harga_satuan FROM gift ORDER BY giftid")->fetchAll();
    $gift_alokasi_list = $pdo->query("
        SELECT pg.pemberian_giftid, e.nama_event, pl.nama_pelanggan, gf.nama_gift, pg.jumlah,
               (pg.jumlah * gf.harga_satuan) AS biaya_gift, pg.tanggal_diberikan
        FROM pemberian_gift pg
        JOIN event e ON e.eventid = pg.eventid
        JOIN pelanggan pl ON pl.pelangganid = pg.pelangganid
        JOIN gift gf ON gf.giftid = pg.giftid
        ORDER BY pg.pemberian_giftid DESC")->fetchAll();
    $biaya_event_list = $pdo->query("
        SELECT e.nama_event, COUNT(pg.pemberian_giftid) AS jumlah_penerima,
               COALESCE(SUM(pg.jumlah * gf.harga_satuan), 0) AS total_biaya
        FROM event e
        LEFT JOIN pemberian_gift pg ON pg.eventid = e.eventid
        LEFT JOIN gift gf ON gf.giftid = pg.giftid
        GROUP BY e.eventid, e.nama_event, e.tanggal_event
        ORDER BY e.tanggal_event DESC, e.eventid DESC")->fetchAll();
    $pelanggan_langganan = array_values(array_filter($pelanggan_list, function ($p) {
        return $p['tipe_pelanggan'] === 'Langganan';
    }));
?>
    <div class="card">
        <h2>Catat Penerima Gift</h2>
        <p class="desc">Gift hanya untuk pelanggan Langganan, dan satu pelanggan hanya boleh menerima satu kali per event.</p>
        <form method="post">
            <input type="hidden" name="aksi" value="beri_gift">
            <input type="hidden" name="kembali" value="event">
            <div class="form-row">
                <div><label>Event</label>
                    <select name="eventid" required>
                        <?php if (!$event_list) echo opsi_kosong('Belum ada event'); ?>
                        <?php foreach ($event_list as $ev): ?>
                            <option value="<?= (int) $ev['eventid'] ?>"><?= h($ev['nama_event']) ?> (<?= tgl($ev['tanggal_event']) ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label>Pelanggan (Langganan)</label>
                    <select name="pelangganid" required>
                        <?php if (!$pelanggan_langganan) echo opsi_kosong('Belum ada pelanggan Langganan'); ?>
                        <?php foreach ($pelanggan_langganan as $pl): ?>
                            <option value="<?= (int) $pl['pelangganid'] ?>"><?= h($pl['nama_pelanggan']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div><label>Gift</label>
                    <select name="giftid" required>
                        <?php if (!$gift_list) echo opsi_kosong('Belum ada gift'); ?>
                        <?php foreach ($gift_list as $gf): ?>
                            <option value="<?= (int) $gf['giftid'] ?>"><?= h($gf['nama_gift']) ?> (stok <?= (int) $gf['stok_gift'] ?>, <?= rp($gf['harga_satuan']) ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
            </div>
            <div class="form-row">
                <div><label>Jumlah</label><input type="number" name="jumlah" min="1" step="1" value="1" required></div>
                <div><label>Tanggal Diberikan</label><input type="date" name="tanggal_diberikan" value="<?= date('Y-m-d') ?>" required></div>
            </div>
            <button type="submit" class="btn">Catat Penerima Gift</button>
        </form>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>Tambah Event</h2>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah_event">
                <input type="hidden" name="kembali" value="event">
                <div class="form-row">
                    <div><label>Nama Event</label><input type="text" name="nama_event" maxlength="100" required></div>
                    <div><label>Tanggal Event</label><input type="date" name="tanggal_event" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="form-row">
                    <div><label>Keterangan</label><input type="text" name="keterangan" maxlength="255"></div>
                </div>
                <button type="submit" class="btn">Simpan Event</button>
            </form>
        </div>
        <div class="card">
            <h2>Tambah Gift</h2>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah_gift">
                <input type="hidden" name="kembali" value="event">
                <div class="form-row">
                    <div><label>Nama Gift</label><input type="text" name="nama_gift" maxlength="100" required></div>
                    <div><label>Stok</label><input type="number" name="stok_gift" min="0" step="1" value="0" required></div>
                    <div><label>Harga Satuan (Rp)</label><input type="number" name="harga_satuan" min="0" step="any" value="0" required></div>
                </div>
                <button type="submit" class="btn">Simpan Gift</button>
            </form>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>Alokasi Gift</h2>
            <div class="table-wrap"><table>
                <thead><tr><th>Event</th><th>Penerima</th><th>Gift</th><th class="kanan">Biaya</th><th>Tanggal</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($gift_alokasi_list as $ga):
                    $pesan_hapus = 'Hapus alokasi gift untuk ' . $ga['nama_pelanggan'] . '? Stok gift akan dikembalikan.'; ?>
                    <tr>
                        <td><?= h($ga['nama_event']) ?></td>
                        <td><?= h($ga['nama_pelanggan']) ?></td>
                        <td><?= h($ga['nama_gift']) ?> (<?= (int) $ga['jumlah'] ?>)</td>
                        <td class="kanan"><?= rp($ga['biaya_gift']) ?></td>
                        <td><?= tgl($ga['tanggal_diberikan']) ?></td>
                        <td>
                            <form method="post" class="inline-form" onsubmit="return confirm(<?= h(json_encode($pesan_hapus)) ?>);">
                                <input type="hidden" name="aksi" value="hapus_alokasi_gift">
                                <input type="hidden" name="kembali" value="event">
                                <input type="hidden" name="pemberian_giftid" value="<?= (int) $ga['pemberian_giftid'] ?>">
                                <button type="submit" class="btn btn-red btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; if (!$gift_alokasi_list): ?>
                    <tr><td colspan="6" class="kosong">Belum ada alokasi gift.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <h2>Rekap Biaya per Event</h2>
            <div class="table-wrap" style="margin-bottom: 14px;"><table>
                <thead><tr><th>Event</th><th class="kanan">Penerima</th><th class="kanan">Total Biaya</th></tr></thead>
                <tbody>
                <?php foreach ($biaya_event_list as $be): ?>
                    <tr>
                        <td><?= h($be['nama_event']) ?></td>
                        <td class="kanan"><?= (int) $be['jumlah_penerima'] ?></td>
                        <td class="kanan"><?= rp($be['total_biaya']) ?></td>
                    </tr>
                <?php endforeach; if (!$biaya_event_list): ?>
                    <tr><td colspan="3" class="kosong">Belum ada event.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
            <h2>Stok Gift</h2>
            <div class="table-wrap"><table>
                <thead><tr><th>Gift</th><th class="kanan">Stok</th><th class="kanan">Harga Satuan</th></tr></thead>
                <tbody>
                <?php foreach ($gift_list as $gf): ?>
                    <tr>
                        <td><?= h($gf['nama_gift']) ?></td>
                        <td class="kanan"><?= (int) $gf['stok_gift'] ?></td>
                        <td class="kanan"><?= rp($gf['harga_satuan']) ?></td>
                    </tr>
                <?php endforeach; if (!$gift_list): ?>
                    <tr><td colspan="3" class="kosong">Belum ada gift.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
<?php endif; ?>

</div>
<script>
    function toggleSidebar() {
        var sb = document.getElementById('sidebar');
        if (window.innerWidth <= 960) {
            sb.classList.toggle('buka');
            return;
        }
        var tutup = document.documentElement.classList.toggle('sidebar-tutup');
        try { localStorage.setItem('sidebarTutup', tutup ? '1' : '0'); } catch (e) {}
    }
</script>
</body>
</html>
<?php ob_end_flush(); ?>
