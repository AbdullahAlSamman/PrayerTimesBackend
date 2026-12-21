-- Brings an existing database up to date for CACHE_STORE=database (rate-limit counters).
-- Run in phpMyAdmin > SQL on the target database. Safe to run more than once; it never touches
-- the prayers table. Same tables as migrations/2026_12_21_000001_create_cache_table.php.

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
);

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
);

-- OPTIONAL: row cap done inside MySQL (keeps the newest 1000 cache rows, deletes the rest).
-- MySQL does not allow a trigger to delete from its own table, so this uses a scheduled event.
-- It needs the EVENT privilege and event_scheduler=ON; many free hosts disable both. If this
-- part errors, ignore it: the app already trims the table to CACHE_MAX_ROWS (default 1000) and
-- removes expired rows on about 1 API request in 200.

DROP EVENT IF EXISTS `cache_cap_1000`;

CREATE EVENT `cache_cap_1000`
ON SCHEDULE EVERY 10 MINUTE
DO
BEGIN
  DELETE FROM `cache` WHERE `expiration` <= UNIX_TIMESTAMP();
  DELETE FROM `cache` WHERE `key` NOT IN (
    SELECT `key` FROM (SELECT `key` FROM `cache` ORDER BY `expiration` DESC LIMIT 1000) AS newest
  );
END;
