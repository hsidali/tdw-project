-- TDW: national platform for tracking university projects
-- Schema. Import this file first in phpMyAdmin, then seed.sql.
-- The test runner rebuilds the TDW_test database from this same file.

CREATE DATABASE IF NOT EXISTS `TDW` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
USE `TDW`;

SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- Importing this file again resets the tables (and their data).

-- Platform settings: texts shown on public pages and tunable thresholds.
DROP TABLE IF EXISTS `setting`;
CREATE TABLE `setting` (
    `key`         VARCHAR(64)  NOT NULL,
    `value`       TEXT         NOT NULL,
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
