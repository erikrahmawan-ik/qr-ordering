-- Jalankan sekali setelah 06_tagihan_pesanan.sql.
ALTER TABLE kategori
    ADD CONSTRAINT uq_kategori_outlet_nama UNIQUE (outlet_id, nama_kategori);
