-- Jalankan setelah 04_staf_dan_pembayaran.sql di database tujuan yang sama.

CREATE TABLE catatan_pembatalan (
    pembatalan_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pesanan_id INT UNSIGNED NOT NULL,
    staf_id INT UNSIGNED NOT NULL,
    alasan TEXT NOT NULL,
    dibatalkan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pembatalan_id),
    CONSTRAINT uq_catatan_pembatalan_pesanan UNIQUE (pesanan_id),
    CONSTRAINT chk_catatan_pembatalan_alasan CHECK (CHAR_LENGTH(TRIM(alasan)) > 0),
    CONSTRAINT fk_catatan_pembatalan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (pesanan_id),
    CONSTRAINT fk_catatan_pembatalan_staf FOREIGN KEY (staf_id) REFERENCES akun_staf (staf_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
