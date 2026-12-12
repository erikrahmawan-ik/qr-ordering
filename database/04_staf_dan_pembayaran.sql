-- Jalankan setelah 03_pesanan.sql di database tujuan yang sama.

CREATE TABLE akun_staf (
    staf_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    outlet_id INT UNSIGNED NOT NULL,
    nama_staf VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    peran VARCHAR(20) NOT NULL,
    is_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (staf_id),
    CONSTRAINT uq_akun_staf_username UNIQUE (username),
    CONSTRAINT chk_akun_staf_peran CHECK (peran IN ('kasir', 'admin')),
    CONSTRAINT fk_akun_staf_outlet FOREIGN KEY (outlet_id) REFERENCES outlet (outlet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pembayaran (
    pembayaran_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pesanan_id INT UNSIGNED NOT NULL,
    metode_pembayaran VARCHAR(30) NOT NULL,
    status_pembayaran VARCHAR(20) NOT NULL DEFAULT 'menunggu_kasir',
    lunas_pada DATETIME NULL,
    dikonfirmasi_oleh INT UNSIGNED NULL,
    PRIMARY KEY (pembayaran_id),
    -- Ambil nominal tagihan dari pesanan agar nilainya konsisten.
    CONSTRAINT uq_pembayaran_pesanan UNIQUE (pesanan_id),
    CONSTRAINT chk_pembayaran_metode CHECK (metode_pembayaran = 'bayar_di_kasir'),
    CONSTRAINT chk_pembayaran_status CHECK (status_pembayaran IN ('menunggu_kasir', 'lunas')),
    CONSTRAINT chk_pembayaran_konfirmasi CHECK (
        (status_pembayaran = 'menunggu_kasir' AND lunas_pada IS NULL AND dikonfirmasi_oleh IS NULL)
        OR (status_pembayaran = 'lunas' AND lunas_pada IS NOT NULL AND dikonfirmasi_oleh IS NOT NULL)
    ),
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (pesanan_id),
    CONSTRAINT fk_pembayaran_staf FOREIGN KEY (dikonfirmasi_oleh) REFERENCES akun_staf (staf_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
