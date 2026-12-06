-- Tabel covid19_cluster — dibuat dari covid19_cluster.csv oleh docker/csv_ke_sql.py
-- Tanggal pembuatan: 2026-12-06 · 34 baris
SET NAMES utf8mb4;

DROP TABLE IF EXISTS `covid19_cluster`;
CREATE TABLE `covid19_cluster` (
  `id` INT NOT NULL,
  `province` VARCHAR(32) NULL,
  `totalCases` INT NULL,
  `totalDeaths` INT NULL,
  `totalRecovered` INT NULL,
  `cluster` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `covid19_cluster` (`id`, `province`, `totalCases`, `totalDeaths`, `totalRecovered`, `cluster`) VALUES
  (0, 'Aceh', 80, 3, 26, 1),
  (1, 'Bali', 1484, 12, 791, 2),
  (2, 'Banten', 1388, 78, 639, 2),
  (3, 'Bengkulu', 125, 12, 89, 1),
  (4, 'DKI Jakarta', 10940, 612, 6473, 4),
  (5, 'Daerah Istimewa Yogyakarta', 298, 8, 263, 1),
  (6, 'Gorontalo', 249, 10, 210, 1),
  (7, 'Jambi', 116, 0, 69, 1),
  (8, 'Jawa Barat', 3215, 171, 1603, 3),
  (9, 'Jawa Tengah', 3822, 142, 1152, 3),
  (10, 'Jawa Timur', 12087, 892, 4000, 4),
  (11, 'Kalimantan Barat', 318, 2, 267, 1),
  (12, 'Kalimantan Selatan', 3147, 189, 766, 3),
  (13, 'Kalimantan Tengah', 890, 54, 346, 2),
  (14, 'Kalimantan Timur', 515, 7, 383, 1),
  (15, 'Kalimantan Utara', 206, 2, 157, 1),
  (16, 'Kepulauan Bangka Belitung', 152, 2, 133, 1),
  (17, 'Kepulauan Riau', 288, 15, 248, 1),
  (18, 'Lampung', 189, 12, 143, 1),
  (19, 'Maluku', 742, 16, 263, 1),
  (20, 'Maluku Utara', 718, 31, 105, 1),
  (21, 'Nusa Tenggara Barat', 1232, 60, 816, 2),
  (22, 'Nusa Tenggara Timur', 113, 1, 40, 1),
  (23, 'Papua', 1749, 15, 856, 2),
  (24, 'Papua Barat', 239, 3, 153, 1),
  (25, 'Riau', 225, 10, 176, 1),
  (26, 'Sulawesi Barat', 114, 2, 84, 1),
  (27, 'Sulawesi Selatan', 5083, 167, 1838, 3),
  (28, 'Sulawesi Tengah', 189, 5, 153, 1),
  (29, 'Sulawesi Tenggara', 363, 6, 234, 1),
  (30, 'Sulawesi Utara', 1121, 81, 186, 2),
  (31, 'Sumatera Barat', 726, 31, 600, 1),
  (32, 'Sumatera Selatan', 2048, 88, 1024, 2),
  (33, 'Sumatera Utara', 1544, 92, 406, 2);
