-- Jalankan satu kali SETELAH database-multi-cabang.sql.
-- Menambahkan status streak hadiah per permainan/cabang.
ALTER TABLE tb_permainan
    ADD COLUMN utama_beruntun TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN sisa_non_utama_wajib TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER utama_beruntun;
