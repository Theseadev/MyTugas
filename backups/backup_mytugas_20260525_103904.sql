-- MY_TUGAS SYSTEM ENGINE BACKUP
-- GENERATED AT: 2026-05-25 10:39:04 WIB
-- OPERATOR: Ketua
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `kategori_matkul`;
CREATE TABLE `kategori_matkul` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_matkul` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_matkul` (`nama_matkul`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `kategori_matkul` VALUES("2","Pemrograman Web");

DROP TABLE IF EXISTS `pj_matkul`;
CREATE TABLE `pj_matkul` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `matkul_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `matkul_id` (`matkul_id`),
  CONSTRAINT `pj_matkul_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pj_matkul_ibfk_2` FOREIGN KEY (`matkul_id`) REFERENCES `kategori_matkul` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pj_matkul` VALUES("6","5","2");

DROP TABLE IF EXISTS `tugas`;
CREATE TABLE `tugas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `matkul_id` int(11) DEFAULT NULL,
  `judul_tugas` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `lampiran` varchar(255) DEFAULT NULL,
  `link_pengumpulan` varchar(255) DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `matkul_id` (`matkul_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `tugas_ibfk_1` FOREIGN KEY (`matkul_id`) REFERENCES `kategori_matkul` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tugas_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `tugas` VALUES("9","2","rgeegegrre","gergreggeg","1779698142_BAZ__11_.png","https://sqff8q.com","2026-05-25 16:39:00","5");

DROP TABLE IF EXISTS `tugas_selesai`;
CREATE TABLE `tugas_selesai` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tugas_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `waktu_selesai` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tugas_id` (`tugas_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `tugas_selesai_ibfk_1` FOREIGN KEY (`tugas_id`) REFERENCES `tugas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tugas_selesai_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `tugas_trash`;
CREATE TABLE `tugas_trash` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `matkul_id` int(11) DEFAULT NULL,
  `judul_tugas` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `lampiran` varchar(255) DEFAULT NULL,
  `link_pengumpulan` varchar(255) DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `matkul_id` (`matkul_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Ketua','Mahasiswa') DEFAULT 'Mahasiswa',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` VALUES("1","Ketua","$2y$10$3EO74ptmP6ML0nTjPtAFI.F1/29A1yV7w6iFZok9BfNvM40h.BeXe","Ketua");
INSERT INTO `users` VALUES("5","Bahri","$2y$10$ceAP1IwpfuMbo0U0cruCBuWp14jgbsBKS/NtgQklWDzc076l1JhoC","Mahasiswa");

SET FOREIGN_KEY_CHECKS=1;
