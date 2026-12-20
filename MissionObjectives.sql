-- =====================================================================
-- QUERY 7 TUJUAN & FITUR UPDATE HARGA WEB 
-- =====================================================================

-- ---------------------------------------------------------------------
-- TUJUAN 1: Manajemen Data Pelanggan
-- ---------------------------------------------------------------------

-- Profil pelanggan & klasifikasi tipe (Langganan / Umum)
SELECT
  pelangganid,
  nama_pelanggan,
  alamat,
  no_hp_pelanggan,
  tipe_pelanggan,
  tanggal_daftar
FROM pelanggan
ORDER BY pelangganid;

-- ---------------------------------------------------------------------
-- TUJUAN 2: Pengelolaan Pesanan
-- ---------------------------------------------------------------------

-- Daftar pesanan, detail item, dan total harga otomatis
SELECT
  p.pesananid,
  pl.nama_pelanggan,
  g.nama_gudang,
  p.tanggal_pesan,
  pr.nama_produk,
  d.jumlah,
  d.subtotal,
  p.total_harga,
  p.status_pesanan
FROM pesanan p
JOIN pelanggan pl           ON pl.pelangganid = p.pelangganid
JOIN gudang g               ON g.gudangid     = p.gudangid
LEFT JOIN detail_pesanan d  ON d.pesananid    = p.pesananid
LEFT JOIN produk pr         ON pr.produkid    = d.produkid
ORDER BY p.pesananid, d.detail_pesananid;

-- ---------------------------------------------------------------------
-- TUJUAN 3: Pemantauan Pengiriman
-- ---------------------------------------------------------------------

-- Lacak status pengiriman pesanan oleh kurir
SELECT
  pg.pengirimanid,
  pg.pesananid,
  pl.nama_pelanggan,
  k.nama_kurir,
  k.plat_kendaraan,
  pg.status_kirim,
  pg.tanggal_kirim,
  pg.tanggal_terima,
  p.status_pesanan
FROM pengiriman pg
JOIN pesanan p    ON p.pesananid    = pg.pesananid
JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
JOIN kurir k      ON k.kuririd      = pg.kuririd
ORDER BY pg.pengirimanid;

-- ---------------------------------------------------------------------
-- TUJUAN 4: Pencatatan Pembayaran dan Tagihan
-- ---------------------------------------------------------------------

-- Riwayat pembayaran (tunai, transfer, QRIS, cicilan) & sisa tagihan real-time
SELECT
  b.pembayaranid,
  b.pesananid,
  pl.nama_pelanggan,
  b.tanggal_pembayaran,
  b.metode_pembayaran,
  b.jumlah_pembayaran,
  b.status_pembayaran,
  p.total_harga,
  p.total_harga - COALESCE(SUM(b.jumlah_pembayaran) OVER (
    PARTITION BY b.pesananid
    ORDER BY b.tanggal_pembayaran, b.pembayaranid
  ), 0) AS sisa_tagihan
FROM pembayaran b
JOIN pesanan p    ON p.pesananid    = b.pesananid
JOIN pelanggan pl ON pl.pelangganid = p.pelangganid
ORDER BY b.pesananid, b.tanggal_pembayaran, b.pembayaranid;

-- Rekap penerimaan per metode pembayaran
SELECT
  metode_pembayaran,
  COUNT(*) AS jumlah_transaksi,
  SUM(jumlah_pembayaran) AS total_diterima
FROM pembayaran
GROUP BY metode_pembayaran
ORDER BY total_diterima DESC;

-- ---------------------------------------------------------------------
-- TUJUAN 5: Pengendalian Stok Gudang
-- ---------------------------------------------------------------------

-- Posisi stok per gudang, status alert minimum, & saran restok
SELECT
  s.stokid,
  g.nama_gudang,
  pr.nama_produk,
  s.jumlah_stok,
  s.stok_minimum,
  CASE
    WHEN s.jumlah_stok < s.stok_minimum THEN 'ALERT: DI BAWAH MINIMUM'
    ELSE 'AMAN'
  END AS status_stok,
  GREATEST(s.stok_minimum - s.jumlah_stok, 0) AS saran_restok,
  s.tanggal_update
FROM stok s
JOIN gudang g  ON g.gudangid  = s.gudangid
JOIN produk pr ON pr.produkid = s.produkid
ORDER BY g.nama_gudang, pr.nama_produk;

-- ---------------------------------------------------------------------
-- TUJUAN 6: Pengelolaan Sirkulasi Galon
-- ---------------------------------------------------------------------

-- Sirkulasi peminjaman galon, deposit, & kondisi pengembalian
SELECT
  pj.pinjamanid,
  pl.nama_pelanggan,
  pj.tanggal_pinjam,
  pj.jumlah_galon,
  pj.deposit,
  pj.status_pinjaman,
  COALESCE(SUM(kg.jumlah_kembali), 0) AS total_kembali,
  pj.jumlah_galon - COALESCE(SUM(kg.jumlah_kembali), 0) AS galon_beredar,
  COALESCE(STRING_AGG(DISTINCT kg.kondisi, ', '), 'Belum ada pengembalian') AS kondisi_kembali
FROM pinjaman_galon pj
JOIN pelanggan pl               ON pl.pelangganid = pj.pelangganid
LEFT JOIN pengembalian_galon kg ON kg.pinjamanid  = pj.pinjamanid
GROUP BY
  pj.pinjamanid,
  pl.nama_pelanggan,
  pj.tanggal_pinjam,
  pj.jumlah_galon,
  pj.deposit,
  pj.status_pinjaman
ORDER BY pj.pinjamanid;


-- ---------------------------------------------------------------------
-- TUJUAN 7: Pengelolaan Event dan Gift
-- ---------------------------------------------------------------------

-- Alokasi penerima gift khusus pelanggan Langganan + biaya gift
SELECT
  pg.pemberian_giftid,
  e.nama_event,
  e.tanggal_event,
  pl.nama_pelanggan,
  pl.tipe_pelanggan,
  gf.nama_gift,
  pg.jumlah,
  gf.harga_satuan,
  (pg.jumlah * gf.harga_satuan) AS total_biaya_gift,
  pg.tanggal_diberikan
FROM pemberian_gift pg
JOIN event e      ON e.eventid      = pg.eventid
JOIN pelanggan pl ON pl.pelangganid = pg.pelangganid
JOIN gift gf      ON gf.giftid      = pg.giftid
ORDER BY e.tanggal_event, pl.nama_pelanggan;

-- Kontrol biaya gift per event
SELECT
  e.eventid,
  e.nama_event,
  COUNT(pg.pemberian_giftid) AS jumlah_penerima,
  COALESCE(SUM(pg.jumlah * gf.harga_satuan), 0) AS total_biaya_event
FROM event e
LEFT JOIN pemberian_gift pg ON pg.eventid = e.eventid
LEFT JOIN gift gf           ON gf.giftid  = pg.giftid
GROUP BY e.eventid, e.nama_event
ORDER BY e.tanggal_event;

-- Cek pelanggan Langganan yang belum dapat gift pada event tertentu (misal eventid = 4)
SELECT
  pl.pelangganid,
  pl.nama_pelanggan
FROM pelanggan pl
WHERE pl.tipe_pelanggan = 'Langganan'
  AND NOT EXISTS (
    SELECT 1
    FROM pemberian_gift pg
    WHERE pg.pelangganid = pl.pelangganid
      AND pg.eventid = 4
  )
ORDER BY pl.pelangganid;


-- ---------------------------------------------------------------------
-- FITUR TAMBAHAN: UPDATE HARGA DI WEB (INFLASI / PENYESUAIAN HARGA)
-- ---------------------------------------------------------------------

-- Update harga produk di katalog (ganti angka harga & produkid sesuai input web)
UPDATE produk
SET harga = 22000.00
WHERE produkid = 1;

-- Hitung ulang subtotal & total_harga khusus pesanan yang masih berstatus 'Baru'
-- (pesanan yang sudah 'Diproses', 'Dikirim', atau 'Selesai' tidak ikut berubah)
UPDATE detail_pesanan d
SET jumlah = d.jumlah
FROM pesanan p
WHERE p.pesananid = d.pesananid
  AND d.produkid = 1
  AND p.status_pesanan = 'Baru';