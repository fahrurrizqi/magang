CREATE TABLE IF NOT EXISTS `test_package_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` varchar(50) NOT NULL,
  `section` enum('listening','structure','reading') NOT NULL,
  `question_id` int(11) NOT NULL,
  `sequence_num` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pkg_sec_q` (`package_id`,`section`,`question_id`),
  FOREIGN KEY (`package_id`) REFERENCES `test_packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
