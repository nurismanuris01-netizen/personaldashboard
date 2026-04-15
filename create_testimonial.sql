CREATE TABLE IF NOT EXISTS `testimonial` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `role` varchar(50) NOT NULL,
  `text` text NOT NULL,
  `avatar` varchar(10) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `testimonial` (`nama`, `role`, `text`, `avatar`) VALUES
('Andi Pratama', 'Mahasiswa', 'Aplikasi ini sangat membantu saya mengatur keuangan. Progress bar-nya memotivasi saya untuk terus menabung!', 'A'),
('Budi Santoso', 'Freelancer', 'To-do list-nya sangat membantu produktivitas saya. Deadline tracker-nya bikin saya tidak pernah telat lagi.', 'B'),
('Citra Dewi', 'Manajer', 'Sebagai admin, fitur laporannya sangat lengkap. Bisa pantau semua user dan statistik dengan mudah.', 'C') ON DUPLICATE KEY UPDATE `nama`=`nama`;

SELECT '✅ Testimonial table created successfully with 3 records!' as status;

