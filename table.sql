-- Fresh install schema for Samadhaan.
-- For an EXISTING database, run the files in migrations/ instead.

CREATE TABLE `idtable` (
  `employee_id` varchar(64) NOT NULL,
  `name` varchar(255) NOT NULL,
  `society_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `societies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `acc_houses` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_society_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `societies` (`id`, `name`, `acc_houses`) VALUES (1, 'ACC Colony, Sindri', 1);

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` varchar(64) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_employee_id` (`employee_id`),
  UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `concern` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(11) NOT NULL,
  `concernid` varchar(255) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `houseid` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `concern` varchar(2000) NOT NULL,
  `image` longblob DEFAULT NULL,
  `issuedon` datetime NOT NULL,
  `attendedon` datetime DEFAULT NULL,
  `attendedby` varchar(255) DEFAULT NULL,
  `agency` varchar(255) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `completed` longblob DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`),
  CONSTRAINT `concern_ibfk_1` FOREIGN KEY (`userid`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `employee_id` varchar(64) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip`, `attempted_at`),
  KEY `idx_emp_time` (`employee_id`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
