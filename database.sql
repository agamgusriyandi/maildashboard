-- Skema Database MailApp Dashboard

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password asli: admin123
INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$wB5E8K/M6uPQ.k1.E/6mpe4L3fXq0yUeGjX9hL8e1H4sL5kO4W3mS');

CREATE TABLE IF NOT EXISTS `mail_settings` (
  `user_id` int(11) NOT NULL,
  `imap_host` varchar(255) DEFAULT NULL,
  `imap_port` int(11) DEFAULT 993,
  `imap_user` varchar(255) DEFAULT NULL,
  `imap_pass` varchar(255) DEFAULT NULL,
  `smtp_host` varchar(255) DEFAULT NULL,
  `smtp_port` int(11) DEFAULT 465,
  `smtp_user` varchar(255) DEFAULT NULL,
  `smtp_pass` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_mail_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
