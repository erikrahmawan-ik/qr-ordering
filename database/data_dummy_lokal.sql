-- Data contoh pengembangan lokal. Impor sekali pada database dengan katalog kosong.
-- Jalankan setelah skema bernomor 01 sampai 08 di database tujuan yang sama.

START TRANSACTION;

INSERT INTO outlet (nama_outlet)
VALUES ('Vion Coffee Karawang (Demo)');
SET @demo_outlet_id = LAST_INSERT_ID();

INSERT INTO meja (outlet_id, nomor_meja)
VALUES
    (@demo_outlet_id, 1),
    (@demo_outlet_id, 2),
    (@demo_outlet_id, 3),
    (@demo_outlet_id, 4),
    (@demo_outlet_id, 5);

INSERT INTO kategori (outlet_id, nama_kategori, urutan_tampil)
VALUES (@demo_outlet_id, 'Kopi', 1);
SET @demo_kategori_kopi_id = LAST_INSERT_ID();

INSERT INTO kategori (outlet_id, nama_kategori, urutan_tampil)
VALUES (@demo_outlet_id, 'Non-Kopi', 2);
SET @demo_kategori_non_kopi_id = LAST_INSERT_ID();

-- Menu ini dipakai untuk menguji varian wajib dan add-on berbayar.
INSERT INTO menu (kategori_id, nama_menu, deskripsi, harga, jalur_foto)
VALUES (@demo_kategori_kopi_id, 'Kopi Susu Gula Aren', 'Espresso, susu, dan gula aren.', 20000.00, 'assets/img/menu/kopi-susu-gula-aren.webp');
SET @demo_menu_kopi_susu_id = LAST_INSERT_ID();

INSERT INTO menu (kategori_id, nama_menu, deskripsi, harga, jalur_foto, is_aktif, is_habis)
VALUES
    (@demo_kategori_kopi_id, 'Americano', 'Espresso dengan tambahan air.', 18000.00, 'assets/img/menu/americano.webp', TRUE, FALSE),
    (@demo_kategori_non_kopi_id, 'Cokelat', 'Minuman cokelat dengan susu.', 22000.00, 'assets/img/menu/cokelat.webp', TRUE, FALSE),
    (@demo_kategori_non_kopi_id, 'Matcha Latte', 'Matcha dengan susu.', 24000.00, 'assets/img/menu/matcha-latte.webp', TRUE, TRUE),
    (@demo_kategori_non_kopi_id, 'Teh Lemon', 'Teh dengan perasan lemon.', 15000.00, 'assets/img/menu/teh-lemon.webp', FALSE, FALSE);

INSERT INTO grup_opsi (menu_id, nama_grup, pilihan_min, pilihan_maks)
VALUES (@demo_menu_kopi_susu_id, 'Suhu', 1, 1);
SET @demo_grup_suhu_id = LAST_INSERT_ID();

INSERT INTO grup_opsi (menu_id, nama_grup, pilihan_min, pilihan_maks)
VALUES (@demo_menu_kopi_susu_id, 'Add-on', 0, 1);
SET @demo_grup_addon_id = LAST_INSERT_ID();

INSERT INTO pilihan_opsi (grup_opsi_id, nama_pilihan, harga_tambahan)
VALUES
    (@demo_grup_suhu_id, 'Hot', 0.00),
    (@demo_grup_suhu_id, 'Ice', 0.00),
    (@demo_grup_addon_id, 'Extra Shot', 5000.00);

COMMIT;
