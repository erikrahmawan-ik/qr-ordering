-- Jalankan setelah 02_opsi_menu.sql di database tujuan yang sama.

CREATE TABLE pesanan (
    pesanan_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_pesanan VARCHAR(32) NOT NULL,
    outlet_id INT UNSIGNED NOT NULL,
    meja_id INT UNSIGNED NULL,
    jenis_layanan VARCHAR(12) NOT NULL,
    nama_pemesan VARCHAR(100) NOT NULL,
    email_pemesan VARCHAR(254) NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    total_tagihan DECIMAL(12,2) NOT NULL,
    status_pesanan VARCHAR(20) NOT NULL DEFAULT 'baru',
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pesanan_id),
    CONSTRAINT uq_pesanan_kode UNIQUE (kode_pesanan),
    CONSTRAINT chk_pesanan_layanan CHECK (jenis_layanan IN ('dine_in', 'takeaway')),
    -- Takeaway boleh tanpa meja. PHP juga memeriksa outlet dan status meja.
    CONSTRAINT chk_pesanan_meja_dine_in CHECK (jenis_layanan <> 'dine_in' OR meja_id IS NOT NULL),
    CONSTRAINT chk_pesanan_nominal CHECK (subtotal >= 0 AND total_tagihan >= 0),
    CONSTRAINT chk_pesanan_status CHECK (status_pesanan IN ('baru', 'diproses', 'selesai', 'dibatalkan')),
    CONSTRAINT fk_pesanan_outlet FOREIGN KEY (outlet_id) REFERENCES outlet (outlet_id),
    CONSTRAINT fk_pesanan_meja FOREIGN KEY (meja_id) REFERENCES meja (meja_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE item_pesanan (
    item_pesanan_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pesanan_id INT UNSIGNED NOT NULL,
    menu_id INT UNSIGNED NOT NULL,
    -- Simpan nama dan harga yang berlaku saat pesanan dibuat.
    nama_menu_saat_pesan VARCHAR(150) NOT NULL,
    harga_dasar_saat_pesan DECIMAL(12,2) NOT NULL,
    kuantitas SMALLINT UNSIGNED NOT NULL,
    catatan TEXT NULL,
    PRIMARY KEY (item_pesanan_id),
    CONSTRAINT chk_item_pesanan_harga CHECK (harga_dasar_saat_pesan >= 0),
    CONSTRAINT chk_item_pesanan_kuantitas CHECK (kuantitas > 0),
    CONSTRAINT fk_item_pesanan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (pesanan_id),
    CONSTRAINT fk_item_pesanan_menu FOREIGN KEY (menu_id) REFERENCES menu (menu_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pilihan_item_pesanan (
    pilihan_item_pesanan_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_pesanan_id INT UNSIGNED NOT NULL,
    pilihan_opsi_id INT UNSIGNED NOT NULL,
    nama_grup_saat_pesan VARCHAR(100) NOT NULL,
    nama_pilihan_saat_pesan VARCHAR(100) NOT NULL,
    harga_tambahan_saat_pesan DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (pilihan_item_pesanan_id),
    CONSTRAINT chk_pilihan_item_pesanan_harga CHECK (harga_tambahan_saat_pesan >= 0),
    CONSTRAINT fk_pilihan_item_pesanan_item FOREIGN KEY (item_pesanan_id) REFERENCES item_pesanan (item_pesanan_id),
    CONSTRAINT fk_pilihan_item_pesanan_opsi FOREIGN KEY (pilihan_opsi_id) REFERENCES pilihan_opsi (pilihan_opsi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
