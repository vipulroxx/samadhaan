-- Run once against an existing Samadhaan database (back it up first!).

-- Brute-force login throttling
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `employee_id` varchar(64) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip`, `attempted_at`),
  KEY `idx_emp_time` (`employee_id`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- bcrypt/argon hashes need more than 32 chars (no-op if already 255)
ALTER TABLE `users` MODIFY `password` varchar(255) NOT NULL;

-- "After" photos were silently truncated at 64 KB
ALTER TABLE `concern` MODIFY `completed` longblob DEFAULT NULL;

-- Optional but recommended: prevent duplicate accounts.
-- Check first for duplicates:  SELECT employee_id, COUNT(*) FROM users GROUP BY employee_id HAVING COUNT(*) > 1;
-- ALTER TABLE `users` ADD UNIQUE KEY `uniq_employee_id` (`employee_id`);
-- ALTER TABLE `users` ADD UNIQUE KEY `uniq_email` (`email`);
