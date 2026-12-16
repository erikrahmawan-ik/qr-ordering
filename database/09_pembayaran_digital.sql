-- Jalankan sekali setelah 08_sederhanakan_meja.sql pada MySQL 8.
-- Order ID pesanan tetap menjadi referensi yang dikirim ke gateway.
ALTER TABLE pembayaran
    DROP CHECK chk_pembayaran_metode,
    DROP CHECK chk_pembayaran_status,
    DROP CHECK chk_pembayaran_konfirmasi,
    ADD COLUMN referensi_gateway VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD CONSTRAINT uq_pembayaran_referensi_gateway UNIQUE (referensi_gateway),
    ADD CONSTRAINT chk_pembayaran_konfirmasi CHECK (
        (
            metode_pembayaran = 'bayar_di_kasir'
            AND referensi_gateway IS NULL
            AND (
                (status_pembayaran = 'menunggu_kasir' AND lunas_pada IS NULL AND dikonfirmasi_oleh IS NULL)
                OR (status_pembayaran = 'lunas' AND lunas_pada IS NOT NULL AND dikonfirmasi_oleh IS NOT NULL)
            )
        )
        OR
        (
            metode_pembayaran IN ('qris', 'virtual_account')
            AND dikonfirmasi_oleh IS NULL
            AND (
                (status_pembayaran IN ('menunggu_digital', 'gagal', 'kedaluwarsa') AND lunas_pada IS NULL)
                OR (status_pembayaran = 'lunas' AND lunas_pada IS NOT NULL AND referensi_gateway IS NOT NULL)
            )
        )
    );
