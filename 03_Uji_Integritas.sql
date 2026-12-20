-- =====================================================================
-- FILE 3 (PostgreSQL) : UJI INTEGRITAS CONSTRAINT + TRIGGER
-- Jalankan SEKALIGUS dengan Alt+X (Execute Script) setelah file 1.
-- Setiap uji yang seharusnya ditolak ditangkap oleh fungsi pg_temp.fn_uji,
-- sehingga skrip TIDAK berhenti. Hasil akhir: satu tabel ringkasan.
-- Kolom hasil: "LULUS (ditolak)" = benar; "GAGAL ..." = aturan belum bekerja.
-- =====================================================================

DROP TABLE IF EXISTS pg_temp.hasil_uji;
CREATE TEMP TABLE hasil_uji (
  no          SERIAL,
  kode        VARCHAR(10),
  uji         TEXT,
  hasil       TEXT,
  pesan_error TEXT
);

CREATE OR REPLACE FUNCTION pg_temp.fn_uji(p_kode TEXT, p_uji TEXT, p_sql TEXT)
RETURNS VOID AS $$
BEGIN
  BEGIN
    EXECUTE p_sql;
    INSERT INTO hasil_uji (kode, uji, hasil, pesan_error)
    VALUES (p_kode, p_uji, 'GAGAL: seharusnya ditolak tetapi berhasil', NULL);
  EXCEPTION WHEN OTHERS THEN
    INSERT INTO hasil_uji (kode, uji, hasil, pesan_error)
    VALUES (p_kode, p_uji, 'LULUS (ditolak)', SQLERRM);
  END;
END;
$$ LANGUAGE plpgsql;

-- ---- Constraint dasar (CHECK / UNIQUE / FK) --------------------------
SELECT pg_temp.fn_uji('T01','Harga produk negatif (CHECK)',
 $q$INSERT INTO Produk (Nama_Produk, Jenis, Ukuran, Harga) VALUES ('Uji','Galon','19 L',-5000)$q$);
SELECT pg_temp.fn_uji('T02','Tipe pelanggan VIP (CHECK)',
 $q$INSERT INTO Pelanggan (Nama_Pelanggan, Alamat, No_Hp_Pelanggan, Tipe_Pelanggan) VALUES ('Uji','Bogor','081200000001','VIP')$q$);
SELECT pg_temp.fn_uji('T03','No HP kembar (UNIQUE)',
 $q$INSERT INTO Pelanggan (Nama_Pelanggan, Alamat, No_Hp_Pelanggan) VALUES ('Uji','Bogor','081234560001')$q$);
SELECT pg_temp.fn_uji('T04','Pesanan untuk pelanggan yang tidak ada (FK)',
 $q$INSERT INTO Pesanan (PelangganID, GudangID) VALUES (999, 1)$q$);
SELECT pg_temp.fn_uji('T05','Produk ganda dalam satu pesanan (UNIQUE)',
 $q$INSERT INTO Detail_Pesanan (PesananID, ProdukID, Jumlah) VALUES (1, 1, 1)$q$);
SELECT pg_temp.fn_uji('T06','Status pesanan tidak valid (CHECK)',
 $q$UPDATE Pesanan SET Status_Pesanan = 'Hilang' WHERE PesananID = 7$q$);
SELECT pg_temp.fn_uji('T07','Tanggal_Terima lebih awal dari Tanggal_Kirim (CHECK)',
 $q$UPDATE Pengiriman SET Tanggal_Terima = '2026-01-01 00:00:00' WHERE PengirimanID = 1$q$);
SELECT pg_temp.fn_uji('T08','Pembayaran bernilai 0 (CHECK)',
 $q$INSERT INTO Pembayaran (PesananID, Tanggal_Pembayaran, Metode_Pembayaran, Jumlah_Pembayaran) VALUES (7, CURRENT_DATE, 'Tunai', 0)$q$);
SELECT pg_temp.fn_uji('T09','Metode pembayaran Kartu (CHECK)',
 $q$INSERT INTO Pembayaran (PesananID, Tanggal_Pembayaran, Metode_Pembayaran, Jumlah_Pembayaran) VALUES (7, CURRENT_DATE, 'Kartu', 10000)$q$);
SELECT pg_temp.fn_uji('T10','Gift ganda pada event yang sama (UNIQUE)',
 $q$INSERT INTO Pemberian_Gift (EventID, PelangganID, GiftID, Jumlah, Tanggal_Diberikan) VALUES (1, 1, 2, 1, CURRENT_DATE)$q$);
SELECT pg_temp.fn_uji('T11','Stok negatif (CHECK)',
 $q$UPDATE Stok SET Jumlah_Stok = -1 WHERE StokID = 1$q$);
SELECT pg_temp.fn_uji('T12','Hapus pesanan yang sudah dibayar (FK NO ACTION)',
 $q$DELETE FROM Pesanan WHERE PesananID = 1$q$);

-- ---- Aturan bisnis lintas tabel (TRIGGER) ----------------------------
SELECT pg_temp.fn_uji('T13','Bayar melebihi total (pesanan 1 sudah lunas)',
 $q$INSERT INTO Pembayaran (PesananID, Tanggal_Pembayaran, Metode_Pembayaran, Jumlah_Pembayaran) VALUES (1, CURRENT_DATE, 'Tunai', 1000)$q$);
SELECT pg_temp.fn_uji('T14','Bayar pesanan yang dibatalkan (pesanan 9)',
 $q$INSERT INTO Pembayaran (PesananID, Tanggal_Pembayaran, Metode_Pembayaran, Jumlah_Pembayaran) VALUES (9, CURRENT_DATE, 'Tunai', 1000)$q$);
SELECT pg_temp.fn_uji('T15','Gift untuk pelanggan Umum (Budi Santoso)',
 $q$INSERT INTO Pemberian_Gift (EventID, PelangganID, GiftID, Jumlah, Tanggal_Diberikan) VALUES (1, 4, 2, 1, CURRENT_DATE)$q$);
SELECT pg_temp.fn_uji('T16','Stok gift tidak cukup',
 $q$INSERT INTO Pemberian_Gift (EventID, PelangganID, GiftID, Jumlah, Tanggal_Diberikan) VALUES (3, 2, 3, 1000, CURRENT_DATE)$q$);
SELECT pg_temp.fn_uji('T17','Pengembalian galon melebihi pinjaman (pinjaman 3: 2 galon sudah kembali 2)',
 $q$INSERT INTO Pengembalian_Galon (PinjamanID, KurirID, Tanggal_Kembali, Jumlah_Kembali, Kondisi) VALUES (3, 1, CURRENT_DATE, 1, 'Baik')$q$);
SELECT pg_temp.fn_uji('T18','Peminjam tidak sama dengan pelanggan pesanan (pengiriman 1 milik pelanggan 1)',
 $q$INSERT INTO Pinjaman_Galon (PelangganID, PengirimanID, Jumlah_Galon, Deposit, Tanggal_Pinjam) VALUES (2, 1, 1, 50000, CURRENT_DATE)$q$);
SELECT pg_temp.fn_uji('T19','Ubah status pesanan yang sudah final',
 $q$UPDATE Pesanan SET Status_Pesanan = 'Baru' WHERE PesananID = 1$q$);
SELECT pg_temp.fn_uji('T20','Kirim pesanan yang dibatalkan',
 $q$INSERT INTO Pengiriman (PesananID, KurirID) VALUES (9, 1)$q$);

-- T21: stok tidak cukup saat pesanan diproses (3 langkah)
INSERT INTO Detail_Pesanan (PesananID, ProdukID, Jumlah) VALUES (7, 4, 500);   -- langkah 1: berhasil
SELECT pg_temp.fn_uji('T21','Proses pesanan saat stok gudang kurang',
 $q$UPDATE Pesanan SET Status_Pesanan = 'Diproses' WHERE PesananID = 7$q$);    -- langkah 2: harus ditolak
DELETE FROM Detail_Pesanan WHERE PesananID = 7 AND ProdukID = 4;               -- langkah 3: bersihkan

-- =====================================================================
-- HASIL RINGKASAN (screenshot untuk Tabel 4 laporan)
-- =====================================================================
SELECT no, kode, uji, hasil, pesan_error FROM hasil_uji ORDER BY no;

-- Ringkasan: seharusnya 21 LULUS, 0 GAGAL
SELECT COUNT(*) FILTER (WHERE hasil LIKE 'LULUS%') AS lulus,
       COUNT(*) FILTER (WHERE hasil LIKE 'GAGAL%') AS gagal
FROM hasil_uji;

-- =====================================================================
-- UJI KEAMANAN (opsional, jalankan manual SATU PER SATU)
-- Sesuaikan nama role dengan bagian pembuatan role di file 1 kamu.
-- Jika memakai role/user kurir_air:
--   SET ROLE kurir_air;
--   SELECT * FROM Pengiriman;               -- harus berhasil
--   DELETE FROM Pelanggan WHERE PelangganID = 1;  -- harus ditolak (permission denied)
--   SELECT * FROM Gift;                     -- harus ditolak (permission denied)
--   RESET ROLE;
-- =====================================================================