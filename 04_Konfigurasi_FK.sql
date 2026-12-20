BEGIN;
-- PESANAN
ALTER TABLE pesanan DROP CONSTRAINT IF EXISTS fk_pesanan_pelanggan;
ALTER TABLE pesanan ADD CONSTRAINT fk_pesanan_pelanggan
   FOREIGN KEY (pelangganid) REFERENCES pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pesanan DROP CONSTRAINT IF EXISTS fk_pesanan_gudang;
ALTER TABLE pesanan ADD CONSTRAINT fk_pesanan_gudang
   FOREIGN KEY (gudangid) REFERENCES gudang(gudangid) ON UPDATE CASCADE ON DELETE RESTRICT;
-- DETAIL PESANAN
ALTER TABLE detail_pesanan DROP CONSTRAINT IF EXISTS fk_detail_pesanan;
ALTER TABLE detail_pesanan ADD CONSTRAINT fk_detail_pesanan
   FOREIGN KEY (pesananid) REFERENCES pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE detail_pesanan DROP CONSTRAINT IF EXISTS fk_detail_produk;
ALTER TABLE detail_pesanan ADD CONSTRAINT fk_detail_produk
   FOREIGN KEY (produkid) REFERENCES produk(produkid) ON UPDATE CASCADE ON DELETE RESTRICT;
-- PENGIRIMAN
ALTER TABLE pengiriman DROP CONSTRAINT IF EXISTS fk_pengiriman_pesanan;
ALTER TABLE pengiriman ADD CONSTRAINT fk_pengiriman_pesanan
   FOREIGN KEY (pesananid) REFERENCES pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pengiriman DROP CONSTRAINT IF EXISTS fk_pengiriman_kurir;
ALTER TABLE pengiriman ADD CONSTRAINT fk_pengiriman_kurir
   FOREIGN KEY (kuririd) REFERENCES kurir(kuririd) ON UPDATE CASCADE ON DELETE RESTRICT;
-- PEMBAYARAN
ALTER TABLE pembayaran DROP CONSTRAINT IF EXISTS fk_pembayaran_pesanan;
ALTER TABLE pembayaran ADD CONSTRAINT fk_pembayaran_pesanan
   FOREIGN KEY (pesananid) REFERENCES pesanan(pesananid) ON UPDATE CASCADE ON DELETE CASCADE;
-- PINJAMAN GALON
ALTER TABLE pinjaman_galon DROP CONSTRAINT IF EXISTS fk_pinjaman_pelanggan;
ALTER TABLE pinjaman_galon ADD CONSTRAINT fk_pinjaman_pelanggan
   FOREIGN KEY (pelangganid) REFERENCES pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pinjaman_galon DROP CONSTRAINT IF EXISTS fk_pinjaman_pengiriman;
ALTER TABLE pinjaman_galon ADD CONSTRAINT fk_pinjaman_pengiriman
   FOREIGN KEY (pengirimanid) REFERENCES pengiriman(pengirimanid) ON UPDATE CASCADE ON DELETE CASCADE;
-- PENGEMBALIAN GALON
ALTER TABLE pengembalian_galon DROP CONSTRAINT IF EXISTS fk_pengembalian_pinjaman;
ALTER TABLE pengembalian_galon ADD CONSTRAINT fk_pengembalian_pinjaman
   FOREIGN KEY (pinjamanid) REFERENCES pinjaman_galon(pinjamanid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pengembalian_galon DROP CONSTRAINT IF EXISTS fk_pengembalian_kurir;
ALTER TABLE pengembalian_galon ADD CONSTRAINT fk_pengembalian_kurir
   FOREIGN KEY (kuririd) REFERENCES kurir(kuririd) ON UPDATE CASCADE ON DELETE SET NULL;
-- STOK
ALTER TABLE stok DROP CONSTRAINT IF EXISTS fk_stok_gudang;
ALTER TABLE stok ADD CONSTRAINT fk_stok_gudang
   FOREIGN KEY (gudangid) REFERENCES gudang(gudangid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE stok DROP CONSTRAINT IF EXISTS fk_stok_produk;
ALTER TABLE stok ADD CONSTRAINT fk_stok_produk
   FOREIGN KEY (produkid) REFERENCES produk(produkid) ON UPDATE CASCADE ON DELETE CASCADE;
-- PEMBERIAN GIFT
ALTER TABLE pemberian_gift DROP CONSTRAINT IF EXISTS fk_pg_event;
ALTER TABLE pemberian_gift ADD CONSTRAINT fk_pg_event
   FOREIGN KEY (eventid) REFERENCES event(eventid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pemberian_gift DROP CONSTRAINT IF EXISTS fk_pg_pelanggan;
ALTER TABLE pemberian_gift ADD CONSTRAINT fk_pg_pelanggan
   FOREIGN KEY (pelangganid) REFERENCES pelanggan(pelangganid) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE pemberian_gift DROP CONSTRAINT IF EXISTS fk_pg_gift;
ALTER TABLE pemberian_gift ADD CONSTRAINT fk_pg_gift
   FOREIGN KEY (giftid) REFERENCES gift(giftid) ON UPDATE CASCADE ON DELETE RESTRICT;
COMMIT;
-- Cek hasil: kolom confdeltype harus 'c' (cascade) untuk fk_pesanan_pelanggan
SELECT conname, confdeltype
FROM pg_constraint
WHERE conname IN ('fk_pesanan_pelanggan', 'fk_pinjaman_pelanggan', 'fk_pg_pelanggan');

