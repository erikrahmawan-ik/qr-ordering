-- Jalankan setelah 05_pembatalan.sql di database tujuan yang sama.
-- Pesanan lama boleh memiliki kunci checkout NULL.

ALTER TABLE pesanan
    ADD COLUMN kunci_checkout CHAR(64) NULL AFTER kode_pesanan,
    ADD COLUMN pajak_persen TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER subtotal,
    ADD COLUMN pajak DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER pajak_persen,
    ADD CONSTRAINT uq_pesanan_checkout UNIQUE (kunci_checkout),
    ADD CONSTRAINT chk_pesanan_pajak CHECK (pajak_persen <= 100 AND pajak >= 0),
    ADD CONSTRAINT chk_pesanan_tagihan_checkout CHECK (
        kunci_checkout IS NULL OR total_tagihan = subtotal + pajak
    );
