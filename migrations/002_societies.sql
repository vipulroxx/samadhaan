-- Run once in phpMyAdmin (export a backup first!). Adds societies and puts everyone already
-- on record into ACC. It deletes nothing and changes no login.
-- If it stops with "Duplicate column name", it has already been run.

ALTER TABLE `idtable` ADD COLUMN `society_id` int(11) DEFAULT NULL;

-- acc_houses = 1: residents pick from the ACC house list (lib/houses.php); 0: they type their house.
CREATE TABLE IF NOT EXISTS `societies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `acc_houses` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_society_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `societies` (`id`, `name`, `acc_houses`) VALUES (1, 'ACC Colony, Sindri', 1);

-- Accounts whose Employee ID is missing from the society list still belong to ACC.
INSERT INTO `idtable` (`employee_id`, `name`)
SELECT u.`employee_id`, MAX(u.`name`) FROM `users` u
WHERE NOT EXISTS (SELECT 1 FROM `idtable` i WHERE BINARY i.`employee_id` = BINARY u.`employee_id`)
GROUP BY u.`employee_id`;

UPDATE `idtable` SET `society_id` = 1 WHERE `society_id` IS NULL;
