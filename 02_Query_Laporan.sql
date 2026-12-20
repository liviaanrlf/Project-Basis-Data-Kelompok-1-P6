-- #####################################################################
-- TUJUAN 1 & 2: Otomatisasi Pencatatan Transaksi Penjualan & Pembayaran
-- (Profil pelanggan, detail pesanan, metode bayar: tunai/transfer/QRIS, cicilan)
-- #####################################################################

-- 1. Profil & Klasifikasi Pelanggan (Umum vs Langganan)
SELECT Tipe_Pelanggan, COUNT(*) AS Jumlah_Pelanggan
FROM pelanggan
GROUP BY Tipe_Pelanggan;

-- 2. Daftar Seluruh Pesanan Beserta Pelanggan, Gudang, dan Status Real-Time
SELECT p.PesananID, pl.Nama_Pelanggan, g.Nama_Gudang, p.Tanggal_Pesan, p.Total_Harga, p.Status_Pesanan
FROM Pesanan p
JOIN Pelanggan pl ON pl.PelangganID = p.PelangganID
JOIN Gudang g     ON g.GudangID     = p.GudangID
ORDER BY p.Tanggal_Pesan;

-- 3. Rincian Item Produk dalam Satu Pesanan Tertentu
SELECT d.PesananID, pr.Nama_Produk, d.Jumlah, pr.Harga, d.Subtotal
FROM Detail_Pesanan d
JOIN Produk pr ON pr.ProdukID = d.ProdukID
WHERE d.PesananID = 3;

-- 4. Riwayat Pembayaran Bertahap/Cicilan + Saldo Piutang Berjalan (View v_piutang & Window Function)
SELECT b.PesananID, pl.Nama_Pelanggan, b.Tanggal_Pembayaran, b.Metode_Pembayaran,
       b.Jumlah_Pembayaran,
       SUM(b.Jumlah_Pembayaran) OVER (PARTITION BY b.PesananID ORDER BY b.Tanggal_Pembayaran, b.PembayaranID) AS Akumulasi_Bayar,
       p.Total_Harga - SUM(b.Jumlah_Pembayaran) OVER (PARTITION BY b.PesananID ORDER BY b.Tanggal_Pembayaran, b.PembayaranID) AS Sisa_Tagihan,
       b.Status_Pembayaran
FROM Pembayaran b
JOIN Pesanan p    ON p.PesananID    = b.PesananID
JOIN Pelanggan pl ON pl.PelangganID = p.PelangganID
ORDER BY b.PesananID, b.Tanggal_Pembayaran;

-- 5. Rekap Total Penerimaan Berdasarkan Metode Pembayaran (Tunai / Transfer / QRIS)
SELECT Metode_Pembayaran, COUNT(*) AS Jumlah_Transaksi, SUM(Jumlah_Pembayaran) AS Total_Diterima
FROM Pembayaran 
GROUP BY Metode_Pembayaran;


-- #####################################################################
-- TUJUAN 3 & 4: Pencatatan Digital Pengiriman & Sirkulasi Galon
-- (Lacak status kurir, peminjaman, deposit, & kondisi pengembalian)
-- #####################################################################

-- 6. Monitoring Pesanan yang Belum Terkirim / Masih Diproses Kurir
SELECT p.PesananID, pl.Nama_Pelanggan, p.Tanggal_Pesan, p.Status_Pesanan,
       COALESCE(g.Status_Kirim,'Belum ada penugasan kurir') AS Status_Kirim
FROM Pesanan p
JOIN Pelanggan pl ON pl.PelangganID = p.PelangganID
LEFT JOIN Pengiriman g ON g.PesananID = p.PesananID
WHERE p.Status_Pesanan NOT IN ('Dibatalkan','Selesai')
  AND (g.PengirimanID IS NULL OR g.Status_Kirim IN ('Diproses','Gagal'));

-- 7. Status Pengiriman Lengkap Beserta Kurir dan Plat Kendaraan (View v_status_pesanan)
SELECT PesananID, Nama_Pelanggan, Nama_Kurir, Status_Kirim, Tanggal_Kirim, Tanggal_Terima, Status_Bayar
FROM v_status_pesanan
WHERE Status_Kirim IS NOT NULL
ORDER BY PesananID;

-- 8. Analisis Kinerja & Kecepatan Pengiriman Kurir
SELECT k.Nama_Kurir,
       COUNT(g.PengirimanID) AS Total_Tugas,
       COALESCE(SUM(CASE WHEN g.Status_Kirim = 'Diterima' THEN 1 ELSE 0 END),0) AS Diterima,
       COALESCE(SUM(CASE WHEN g.Status_Kirim = 'Dikirim' THEN 1 ELSE 0 END),0)  AS Dalam_Perjalanan,
       ROUND(AVG(EXTRACT(EPOCH FROM (g.Tanggal_Terima - g.Tanggal_Kirim))/60),0) AS Rata2_Menit_Antar
FROM Kurir k
LEFT JOIN Pengiriman g ON g.KurirID = k.KurirID
GROUP BY k.KurirID, k.Nama_Kurir
ORDER BY Total_Tugas DESC;

-- 9. Monitoring Sirkulasi Galon Beredar per Pelanggan & Total Deposit yang Ditahan (View v_galon_beredar)
SELECT Nama_Pelanggan, Total_Dipinjam, Total_Kembali, Galon_Beredar, Deposit_Ditahan
FROM v_galon_beredar
ORDER BY Galon_Beredar DESC;

-- 10. Rekapitulasi Kondisi Galon yang Dikembalikan (Baik / Rusak / Hilang)
SELECT Kondisi, COUNT(*) AS Jumlah_Transaksi, SUM(Jumlah_Kembali) AS Total_Galon
FROM Pengembalian_Galon 
GROUP BY Kondisi;


-- #####################################################################
-- TUJUAN 5 & 6: Integrasi Manajemen Stok Gudang
-- (Kelola persediaan per gudang & alert batas minimum stok)
-- #####################################################################

-- 11. Posisi Stok Keseluruhan per Gudang Lengkap dengan Indikator Keamanan
SELECT g.Nama_Gudang, pr.Nama_Produk, s.Jumlah_Stok, s.Stok_Minimum,
       CASE WHEN s.Jumlah_Stok < s.Stok_Minimum THEN 'DI BAWAH MINIMUM' ELSE 'Aman' END AS Indikator
FROM Stok s
JOIN Gudang g  ON g.GudangID  = s.GudangID
JOIN Produk pr ON pr.ProdukID = s.ProdukID
ORDER BY g.Nama_Gudang, pr.Nama_Produk;

-- 12. Peringatan Otomatis (Alert) Stok di Bawah Batas Minimum (View v_stok_alert)
SELECT Nama_Gudang, Nama_Produk, Jumlah_Stok, Stok_Minimum, Kekurangan
FROM v_stok_alert
ORDER BY Kekurangan DESC;


-- #####################################################################
-- TUJUAN 7 & 8: Pengelolaan Program Event dan Gift
-- (Alokasi gift transparan khusus langganan, cegah duplikasi, kontrol biaya)
-- #####################################################################

-- 13. Daftar Alokasi Penerima Gift per Event (Filter Khusus Pelanggan Langganan)
SELECT e.Nama_Event, pl.Nama_Pelanggan, pl.Tipe_Pelanggan, gf.Nama_Gift, pg.Jumlah,
       pg.Jumlah * gf.Harga_Satuan AS Total_Biaya_Gift, pg.Tanggal_Diberikan
FROM Pemberian_Gift pg
JOIN Event e      ON e.EventID      = pg.EventID
JOIN Pelanggan pl ON pl.PelangganID = pg.PelangganID
JOIN Gift gf      ON gf.GiftID      = pg.GiftID
ORDER BY e.Tanggal_Event, pl.Nama_Pelanggan;

-- 14. Rekapitulasi Total Anggaran / Biaya Gift Berdasarkan Event
SELECT e.Nama_Event, COUNT(pg.Pemberian_GiftID) AS Jumlah_Penerima,
       COALESCE(SUM(pg.Jumlah * gf.Harga_Satuan),0) AS Total_Biaya_Event
FROM Event e
LEFT JOIN Pemberian_Gift pg ON pg.EventID = e.EventID
LEFT JOIN Gift gf           ON gf.GiftID  = pg.GiftID
GROUP BY e.EventID, e.Nama_Event
ORDER BY e.Tanggal_Event;

-- 15. Audit Pencegahan Duplikasi: Daftar Pelanggan Langganan yang Belum Menerima Gift pada Event Tertentu
SELECT pl.PelangganID, pl.Nama_Pelanggan
FROM Pelanggan pl
WHERE pl.Tipe_Pelanggan = 'Langganan'
  AND NOT EXISTS (SELECT 1 FROM Pemberian_Gift pg WHERE pg.PelangganID = pl.PelangganID AND pg.EventID = 4);