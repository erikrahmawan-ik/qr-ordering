-- Pilih database tujuan sebelum menjalankan skema ini.
-- Tabel induk dibuat lebih dahulu karena dirujuk oleh foreign key.

CREATE TABLE outlet (
    outlet_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_outlet VARCHAR(100) NOT NULL,
    is_menerima_pesanan BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT chk_outlet_menerima_pesanan CHECK (is_menerima_pesanan IN (0, 1)),
    PRIMARY KEY (outlet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE meja (
    meja_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    outlet_id INT UNSIGNED NOT NULL,
    nomor_meja SMALLINT UNSIGNED NOT NULL,
    is_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (meja_id),
    -- Nomor meja dapat digunakan kembali oleh outlet yang berbeda.
    CONSTRAINT uq_meja_outlet_nomor UNIQUE (outlet_id, nomor_meja),
    CONSTRAINT chk_meja_nomor_positif CHECK (nomor_meja > 0),
    CONSTRAINT fk_meja_outlet FOREIGN KEY (outlet_id) REFERENCES outlet (outlet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori (
    kategori_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    outlet_id INT UNSIGNED NOT NULL,
    nama_kategori VARCHAR(100) NOT NULL,
    urutan_tampil SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (kategori_id),
    CONSTRAINT fk_kategori_outlet FOREIGN KEY (outlet_id) REFERENCES outlet (outlet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menu (
    menu_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kategori_id INT UNSIGNED NOT NULL,
    nama_menu VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    jalur_foto VARCHAR(255) NULL,
    is_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    is_habis BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (menu_id),
    CONSTRAINT chk_menu_harga_nonnegatif CHECK (harga >= 0),
    CONSTRAINT fk_menu_kategori FOREIGN KEY (kategori_id) REFERENCES kategori (kategori_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
