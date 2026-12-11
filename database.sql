-- Catat Kas: jalankan satu kali melalui HeidiSQL atau phpMyAdmin.
-- Aman dijalankan ulang: tidak menghapus transaksi yang sudah ada.
CREATE DATABASE IF NOT EXISTS db_kas_umkm
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_kas_umkm;

CREATE TABLE IF NOT EXISTS transaksi (
    id INT NOT NULL AUTO_INCREMENT,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    nominal INT NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_tanggal (tanggal, id),
    CONSTRAINT chk_nominal_positif CHECK (nominal > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
