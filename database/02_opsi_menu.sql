-- Jalankan setelah 01_katalog_dan_meja.sql di database tujuan yang sama.

CREATE TABLE grup_opsi (
    grup_opsi_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_id INT UNSIGNED NOT NULL,
    nama_grup VARCHAR(100) NOT NULL,
    -- Contoh: 1 sampai 1 berarti pelanggan wajib memilih tepat satu opsi.
    pilihan_min SMALLINT UNSIGNED NOT NULL,
    pilihan_maks SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (grup_opsi_id),
    CONSTRAINT chk_grup_opsi_batas_pilihan CHECK (pilihan_min <= pilihan_maks),
    CONSTRAINT fk_grup_opsi_menu FOREIGN KEY (menu_id) REFERENCES menu (menu_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pilihan_opsi (
    pilihan_opsi_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    grup_opsi_id INT UNSIGNED NOT NULL,
    nama_pilihan VARCHAR(100) NOT NULL,
    harga_tambahan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (pilihan_opsi_id),
    CONSTRAINT chk_pilihan_opsi_harga_nonnegatif CHECK (harga_tambahan >= 0),
    CONSTRAINT fk_pilihan_opsi_grup FOREIGN KEY (grup_opsi_id) REFERENCES grup_opsi (grup_opsi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
