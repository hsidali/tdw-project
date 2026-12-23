-- TDW: national platform for tracking university projects
-- Schema. Import this file first in phpMyAdmin, then seed.sql.
-- The test runner rebuilds the TDW_test database from this same file.

CREATE DATABASE IF NOT EXISTS `TDW` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
USE `TDW`;

SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- Importing this file again resets the database: EVERY table in it is dropped
-- first (the new ones and any left by an older attempt), then recreated.
-- Foreign keys are switched off while this happens.
SET FOREIGN_KEY_CHECKS = 0;
SET @drop_all = (SELECT GROUP_CONCAT(CONCAT('`', `table_name`, '`')) FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_type` = 'BASE TABLE');
SET @drop_all = IF(@drop_all IS NULL, 'DO 0', CONCAT('DROP TABLE ', @drop_all));
PREPARE `drop_all_stmt` FROM @drop_all;
EXECUTE `drop_all_stmt`;
DEALLOCATE PREPARE `drop_all_stmt`;

-- Platform settings: texts shown on public pages and tunable thresholds.
DROP TABLE IF EXISTS `setting`;
CREATE TABLE `setting` (
    `key`         VARCHAR(64)  NOT NULL,
    `value`       TEXT         NOT NULL,
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------------
-- Reference data. Every table here is logically deleted: `deleted_at`
-- and `deleted_by` are set instead of removing the row, and every read
-- for ordinary users filters on `deleted_at IS NULL`.
-- `deleted_by` and `created_by` point to the `account` table; those
-- foreign keys are added after it, at the end of this file.
-- ---------------------------------------------------------------------

-- Administrative grouping of institutions (Centre, Est, Ouest: the CRU).
DROP TABLE IF EXISTS `region`;
CREATE TABLE `region` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`       VARCHAR(16)  NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME     NULL DEFAULT NULL,
    `deleted_by` INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_region_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Province where an institution is located (address only, never grouping).
DROP TABLE IF EXISTS `wilaya`;
CREATE TABLE `wilaya` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`       CHAR(2)      NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME     NULL DEFAULT NULL,
    `deleted_by` INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_wilaya_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Algerian higher-education establishment. Its region and its wilaya are
-- independent: one wilaya can hold institutions of different regions.
-- validation_mode: 'auto' activates new holders once their email is
-- confirmed, 'manager' waits for the manager's approval.
DROP TABLE IF EXISTS `institution`;
CREATE TABLE `institution` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(255)  NOT NULL,
    `acronym`         VARCHAR(32)   NOT NULL DEFAULT '',
    `type`            ENUM('university', 'school', 'research_center', 'other') NOT NULL DEFAULT 'university',
    `region_id`       INT UNSIGNED  NOT NULL,
    `wilaya_id`       INT UNSIGNED  NOT NULL,
    `city`            VARCHAR(100)  NOT NULL DEFAULT '',
    `address`         VARCHAR(255)  NOT NULL DEFAULT '',
    `lat`             DECIMAL(9,6)  NULL DEFAULT NULL,
    `lng`             DECIMAL(9,6)  NULL DEFAULT NULL,
    `logo_path`       VARCHAR(255)  NULL DEFAULT NULL,
    `validation_mode` ENUM('auto', 'manager') NOT NULL DEFAULT 'manager',
    `is_active`       TINYINT(1)    NOT NULL DEFAULT 1,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`      DATETIME      NULL DEFAULT NULL,
    `deleted_by`      INT UNSIGNED  NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_institution_region` (`region_id`),
    KEY `ix_institution_wilaya` (`wilaya_id`),
    CONSTRAINT `fk_institution_region` FOREIGN KEY (`region_id`) REFERENCES `region` (`id`),
    CONSTRAINT `fk_institution_wilaya` FOREIGN KEY (`wilaya_id`) REFERENCES `wilaya` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Partner countries. The continent is a fixed list, so it is an ENUM and
-- not a table. lat/lng is the centre used by the map.
DROP TABLE IF EXISTS `country`;
CREATE TABLE `country` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `iso2`       CHAR(2)      NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `continent`  ENUM('AF', 'EU', 'AS', 'NA', 'SA', 'OC') NOT NULL,
    `lat`        DECIMAL(9,6) NOT NULL,
    `lng`        DECIMAL(9,6) NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME     NULL DEFAULT NULL,
    `deleted_by` INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_country_iso2` (`iso2`),
    KEY `ix_country_continent` (`continent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- A funder's scheme. budget_mode: 'none' when the program fixes the
-- amounts itself (ICM / Erasmus+ KA171, Erasmus Mundus), 'estimate' when
-- the holder gives a budget estimate.
DROP TABLE IF EXISTS `funding_program`;
CREATE TABLE `funding_program` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(255) NOT NULL,
    `acronym`     VARCHAR(32)  NOT NULL DEFAULT '',
    `description` TEXT         NULL,
    `funder`      VARCHAR(255) NOT NULL DEFAULT '',
    `scope_hint`  ENUM('national', 'international') NULL DEFAULT NULL,
    `budget_mode` ENUM('none', 'estimate') NOT NULL DEFAULT 'estimate',
    `website`     VARCHAR(255) NULL DEFAULT NULL,
    `logo_path`   VARCHAR(255) NULL DEFAULT NULL,
    `created_by`  INT UNSIGNED NULL DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`  DATETIME     NULL DEFAULT NULL,
    `deleted_by`  INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- One round of a funding program. `call` is a reserved word in MySQL:
-- always write it with backticks. Open or closed is computed from the
-- deadline (a DATE, open until the end of that day); NULL = always open.
DROP TABLE IF EXISTS `call`;
CREATE TABLE `call` (
    `id`                  INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `program_id`          INT UNSIGNED      NOT NULL,
    `title`               VARCHAR(255)      NOT NULL,
    `year`                SMALLINT UNSIGNED NOT NULL,
    `opens_at`            DATE              NULL DEFAULT NULL,
    `deadline`            DATE              NULL DEFAULT NULL,
    `results_expected_at` DATE              NULL DEFAULT NULL,
    `description`         TEXT              NULL,
    `created_by`          INT UNSIGNED      NULL DEFAULT NULL,
    `created_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`          DATETIME          NULL DEFAULT NULL,
    `deleted_by`          INT UNSIGNED      NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_call_program` (`program_id`),
    KEY `ix_call_deadline` (`deadline`),
    CONSTRAINT `fk_call_program` FOREIGN KEY (`program_id`) REFERENCES `funding_program` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- The nature of a project (research, cooperation, mobility, training).
DROP TABLE IF EXISTS `project_type`;
CREATE TABLE `project_type` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `label`       VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`  DATETIME     NULL DEFAULT NULL,
    `deleted_by`  INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Shared list of failure causes. The flags say where a cause may be
-- chosen: abandoning an intention, archiving a never-submitted project,
-- or a refusal. is_other marks the "Other" entry, which takes free text.
DROP TABLE IF EXISTS `failure_cause`;
CREATE TABLE `failure_cause` (
    `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`                   VARCHAR(32)  NOT NULL,
    `label`                  VARCHAR(100) NOT NULL,
    `description`            VARCHAR(255) NOT NULL DEFAULT '',
    `applies_abandon`        TINYINT(1)   NOT NULL DEFAULT 0,
    `applies_non_submission` TINYINT(1)   NOT NULL DEFAULT 0,
    `applies_refusal`        TINYINT(1)   NOT NULL DEFAULT 0,
    `is_other`               TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`             DATETIME     NULL DEFAULT NULL,
    `deleted_by`             INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_failure_cause_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------------
-- Accounts and security
-- ---------------------------------------------------------------------

-- A login on the platform, with one role and one account status.
-- Holders and managers belong to an institution; ministry, admin and
-- superadmin accounts have none (checked in PHP, MySQL can't say it).
-- status: pending_email -> (pending_manager) -> active; a manager can set
-- rejected (with rejection_reason) or suspended. Only active accounts log in.
-- Accounts are logically deleted, like reference data.
-- An institution has one manager: managed_institution_id is computed by MySQL
-- (the institution for a manager's account that is not deleted, NULL for any
-- other account) and its unique key refuses a second one.
DROP TABLE IF EXISTS `account`;
CREATE TABLE `account` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`          VARCHAR(50)  NOT NULL,
    `email`             VARCHAR(255) NOT NULL,
    `password_hash`     VARCHAR(255) NOT NULL,
    `full_name`         VARCHAR(255) NOT NULL,
    `phone`             VARCHAR(32)  NULL DEFAULT NULL,
    `role`              ENUM('holder', 'manager', 'ministry', 'admin', 'superadmin') NOT NULL,
    `institution_id`    INT UNSIGNED NULL DEFAULT NULL,
    `status`            ENUM('pending_email', 'pending_manager', 'active', 'rejected', 'suspended') NOT NULL DEFAULT 'pending_email',
    `rejection_reason`  VARCHAR(500) NULL DEFAULT NULL,
    `email_verified_at` DATETIME     NULL DEFAULT NULL,
    `approved_by`       INT UNSIGNED NULL DEFAULT NULL,
    `approved_at`       DATETIME     NULL DEFAULT NULL,
    `last_login_at`     DATETIME     NULL DEFAULT NULL,
    `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`        DATETIME     NULL DEFAULT NULL,
    `deleted_by`        INT UNSIGNED NULL DEFAULT NULL,
    `managed_institution_id` INT UNSIGNED GENERATED ALWAYS AS (IF(`role` = 'manager' AND `deleted_at` IS NULL, `institution_id`, NULL)) STORED,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_account_username` (`username`),
    UNIQUE KEY `uq_account_email` (`email`),
    UNIQUE KEY `uq_account_managed_institution` (`managed_institution_id`),
    KEY `ix_account_institution` (`institution_id`),
    -- The unconfirmed-account cleanup deletes on (status, created_at).
    KEY `ix_account_status_created` (`status`, `created_at`),
    CONSTRAINT `fk_account_institution` FOREIGN KEY (`institution_id`) REFERENCES `institution` (`id`),
    CONSTRAINT `fk_account_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_account_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Email confirmation links. Only the SHA-256 hash of the random token is
-- kept; the token itself travels by email. A link is valid until
-- expires_at and works once (used_at is then set). The row goes with its
-- account when the unconfirmed-account cleanup deletes it.
DROP TABLE IF EXISTS `email_verification`;
CREATE TABLE `email_verification` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64)     NOT NULL,
    `expires_at` DATETIME     NOT NULL,
    `used_at`    DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_verification_token` (`token_hash`),
    KEY `ix_email_verification_account` (`account_id`),
    CONSTRAINT `fk_email_verification_account` FOREIGN KEY (`account_id`) REFERENCES `account` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Append-only record of every write and security event (login, failed
-- login, logout, account actions...). Never updated, never deleted; only
-- the superadmin reads it. account_id is NULL when nobody is logged in
-- (a failed login); account_role is copied so the row stays true even if
-- the account's role changes later. old_values/new_values hold JSON.
DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_id`   INT UNSIGNED    NULL DEFAULT NULL,
    `account_role` VARCHAR(20)     NULL DEFAULT NULL,
    `action`       VARCHAR(32)     NOT NULL,
    `entity_type`  VARCHAR(32)     NULL DEFAULT NULL,
    `entity_id`    INT UNSIGNED    NULL DEFAULT NULL,
    `old_values`   JSON            NULL DEFAULT NULL,
    `new_values`   JSON            NULL DEFAULT NULL,
    `ip`           VARCHAR(45)     NOT NULL DEFAULT '',
    `created_at`   DATETIME        NOT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_audit_entity` (`entity_type`, `entity_id`),
    KEY `ix_audit_account` (`account_id`),
    KEY `ix_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_account` FOREIGN KEY (`account_id`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------------
-- Intentions: "I have an idea and need help". status: open ->
-- converted | abandoned. Archiving is a separate flag (archived_at), kept
-- apart from the status. scope, type, program and call are optional.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `intention`;
CREATE TABLE `intention` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `holder_id`       INT UNSIGNED NOT NULL,
    `institution_id`  INT UNSIGNED NOT NULL,
    `title`           VARCHAR(255) NOT NULL,
    `idea`            TEXT         NOT NULL,
    `scope`           ENUM('national', 'international') NULL DEFAULT NULL,
    `project_type_id` INT UNSIGNED NULL DEFAULT NULL,
    `program_id`      INT UNSIGNED NULL DEFAULT NULL,
    `call_id`         INT UNSIGNED NULL DEFAULT NULL,
    `status`          ENUM('open', 'converted', 'abandoned') NOT NULL DEFAULT 'open',
    `abandoned_at`    DATETIME     NULL DEFAULT NULL,
    `abandon_note`    TEXT         NULL DEFAULT NULL,
    `archived_at`     DATETIME     NULL DEFAULT NULL,
    `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `ix_intention_holder` (`holder_id`),
    KEY `ix_intention_institution` (`institution_id`),
    KEY `ix_intention_created` (`created_at`),
    CONSTRAINT `fk_intention_holder` FOREIGN KEY (`holder_id`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_intention_institution` FOREIGN KEY (`institution_id`) REFERENCES `institution` (`id`),
    CONSTRAINT `fk_intention_type` FOREIGN KEY (`project_type_id`) REFERENCES `project_type` (`id`),
    CONSTRAINT `fk_intention_program` FOREIGN KEY (`program_id`) REFERENCES `funding_program` (`id`),
    CONSTRAINT `fk_intention_call` FOREIGN KEY (`call_id`) REFERENCES `call` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------------
-- Projects: "I have a project", recorded at draft or preparation for now.
-- status: draft -> preparation -> submitted -> evaluation -> accepted |
-- refused; archiving is a separate flag. Only title, scope and type are
-- required at creation. intention_id is set when the project was converted
-- from an intention (UNIQUE: one conversion only). institution_id is copied
-- from the holder at creation. The budget estimate is kept only for a
-- program whose budget_mode is 'estimate'. other_call_name is the typed name
-- of a call that is not listed. submitted_at and decision_date are copies of
-- the history, for fast filtering.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `project`;
CREATE TABLE `project` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `intention_id`     INT UNSIGNED  NULL DEFAULT NULL,
    `holder_id`        INT UNSIGNED  NOT NULL,
    `institution_id`   INT UNSIGNED  NOT NULL,
    `title`            VARCHAR(255)  NOT NULL,
    `summary`          TEXT          NULL DEFAULT NULL,
    `scope`            ENUM('national', 'international') NOT NULL,
    `project_type_id`  INT UNSIGNED  NOT NULL,
    `program_id`       INT UNSIGNED  NULL DEFAULT NULL,
    `call_id`          INT UNSIGNED  NULL DEFAULT NULL,
    `other_call_name`  VARCHAR(255)  NULL DEFAULT NULL,
    `status`           ENUM('draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused') NOT NULL DEFAULT 'draft',
    `estimated_budget` DECIMAL(14,2) NULL DEFAULT NULL,
    `currency`         ENUM('DZD', 'EUR', 'USD') NULL DEFAULT NULL,
    `start_date`       DATE          NULL DEFAULT NULL,
    `end_date`         DATE          NULL DEFAULT NULL,
    `team_note`        TEXT          NULL DEFAULT NULL,
    `submitted_at`     DATE          NULL DEFAULT NULL,
    `decision_date`    DATE          NULL DEFAULT NULL,
    `archived_at`      DATETIME      NULL DEFAULT NULL,
    `archived_by`      INT UNSIGNED  NULL DEFAULT NULL,
    `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_project_intention` (`intention_id`),
    KEY `ix_project_holder` (`holder_id`),
    KEY `ix_project_institution` (`institution_id`),
    KEY `ix_project_status` (`status`),
    KEY `ix_project_program` (`program_id`),
    KEY `ix_project_submitted` (`submitted_at`),
    CONSTRAINT `fk_project_intention` FOREIGN KEY (`intention_id`) REFERENCES `intention` (`id`),
    CONSTRAINT `fk_project_holder` FOREIGN KEY (`holder_id`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_project_institution` FOREIGN KEY (`institution_id`) REFERENCES `institution` (`id`),
    CONSTRAINT `fk_project_type` FOREIGN KEY (`project_type_id`) REFERENCES `project_type` (`id`),
    CONSTRAINT `fk_project_program` FOREIGN KEY (`program_id`) REFERENCES `funding_program` (`id`),
    CONSTRAINT `fk_project_call` FOREIGN KEY (`call_id`) REFERENCES `call` (`id`),
    CONSTRAINT `fk_project_archived_by` FOREIGN KEY (`archived_by`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- The history of intentions and of projects, one table for both: each row
-- belongs to exactly one of the two (the CHECK). project_id points to the
-- project table. event_date is the day
-- declared, recorded_at the moment it was recorded.
DROP TABLE IF EXISTS `status_history`;
CREATE TABLE `status_history` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `project_id`   INT UNSIGNED NULL DEFAULT NULL,
    `intention_id` INT UNSIGNED NULL DEFAULT NULL,
    `action`       ENUM('create', 'transition', 'cancel_declaration', 'archive', 'unarchive', 'convert', 'abandon', 'correction') NOT NULL,
    `from_status`  VARCHAR(20)  NULL DEFAULT NULL,
    `to_status`    VARCHAR(20)  NULL DEFAULT NULL,
    `event_date`   DATE         NOT NULL,
    `recorded_at`  DATETIME     NOT NULL,
    `recorded_by`  INT UNSIGNED NOT NULL,
    `comment`      TEXT         NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_history_intention` (`intention_id`),
    KEY `ix_history_project` (`project_id`),
    CONSTRAINT `fk_status_history_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_history_intention` FOREIGN KEY (`intention_id`) REFERENCES `intention` (`id`),
    CONSTRAINT `fk_history_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `account` (`id`),
    CONSTRAINT `ck_history_one_parent` CHECK ((`project_id` IS NULL) <> (`intention_id` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- The causes of an abandoned intention: several, exactly one primary
-- (checked in PHP). other_text is the free text of the "Other" cause.
DROP TABLE IF EXISTS `intention_failure_cause`;
CREATE TABLE `intention_failure_cause` (
    `intention_id` INT UNSIGNED NOT NULL,
    `cause_id`     INT UNSIGNED NOT NULL,
    `is_primary`   TINYINT(1)   NOT NULL DEFAULT 0,
    `other_text`   VARCHAR(500) NULL DEFAULT NULL,
    PRIMARY KEY (`intention_id`, `cause_id`),
    CONSTRAINT `fk_ifc_intention` FOREIGN KEY (`intention_id`) REFERENCES `intention` (`id`),
    CONSTRAINT `fk_ifc_cause` FOREIGN KEY (`cause_id`) REFERENCES `failure_cause` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- The causes of a refused project, or of a project archived without ever
-- being submitted (context). Several per project, exactly one primary per
-- context (checked in PHP). other_text is the free text of the "Other" cause.
DROP TABLE IF EXISTS `project_failure_cause`;
CREATE TABLE `project_failure_cause` (
    `project_id` INT UNSIGNED NOT NULL,
    `cause_id`   INT UNSIGNED NOT NULL,
    `context`    ENUM('refusal', 'non_submission') NOT NULL,
    `is_primary` TINYINT(1)   NOT NULL DEFAULT 0,
    `other_text` VARCHAR(500) NULL DEFAULT NULL,
    PRIMARY KEY (`project_id`, `cause_id`, `context`),
    CONSTRAINT `fk_pfc_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_pfc_cause` FOREIGN KEY (`cause_id`) REFERENCES `failure_cause` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- What an evaluator said about a project, written down by the holder.
DROP TABLE IF EXISTS `evaluation_feedback`;
CREATE TABLE `evaluation_feedback` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `project_id`  INT UNSIGNED NOT NULL,
    `kind`        ENUM('comment', 'recommendation') NOT NULL,
    `body`        TEXT         NOT NULL,
    `received_on` DATE         NOT NULL,
    `recorded_by` INT UNSIGNED NOT NULL,
    `recorded_at` DATETIME     NOT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_feedback_project` (`project_id`),
    CONSTRAINT `fk_feedback_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_feedback_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Partner organisations (foreign or Algerian) that projects work with.
-- normalized_name is the name stripped by Partner::normalise() (lowercase,
-- no accents or punctuation, no filler words): it is what the duplicate
-- check and the search compare. logo is a file name kept for the map
-- tickets; lat/lng, when known, place the partner on the map.
DROP TABLE IF EXISTS `partner`;
CREATE TABLE `partner` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(255)  NOT NULL,
    `normalized_name` VARCHAR(255)  NOT NULL,
    `country_id`      INT UNSIGNED  NOT NULL,
    `city`            VARCHAR(100)  NOT NULL,
    `type`            ENUM('university', 'research_center', 'company', 'public_body', 'other') NOT NULL,
    `website`         VARCHAR(255)  NULL DEFAULT NULL,
    `lat`             DECIMAL(9,6)  NULL DEFAULT NULL,
    `lng`             DECIMAL(9,6)  NULL DEFAULT NULL,
    `logo`            VARCHAR(255)  NULL DEFAULT NULL,
    `created_by`      INT UNSIGNED  NULL DEFAULT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`      DATETIME      NULL DEFAULT NULL,
    `deleted_by`      INT UNSIGNED  NULL DEFAULT NULL,
    -- For a duplicate, the partner it was merged into: whoever types its name is offered that one.
    `merged_into_id`  INT UNSIGNED  NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_partner_name_country` (`normalized_name`, `country_id`),
    CONSTRAINT `fk_partner_merged_into` FOREIGN KEY (`merged_into_id`) REFERENCES `partner` (`id`),
    CONSTRAINT `fk_partner_country` FOREIGN KEY (`country_id`) REFERENCES `country` (`id`),
    CONSTRAINT `fk_partner_created_by` FOREIGN KEY (`created_by`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_partner_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- The partners of a project, each coordinator or simple partner. At most
-- one coordinator per project (checked in PHP).
DROP TABLE IF EXISTS `project_partner`;
CREATE TABLE `project_partner` (
    `project_id` INT UNSIGNED NOT NULL,
    `partner_id` INT UNSIGNED NOT NULL,
    `role`       ENUM('coordinator', 'partner') NOT NULL,
    PRIMARY KEY (`project_id`, `partner_id`),
    CONSTRAINT `fk_project_partner_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_project_partner_partner` FOREIGN KEY (`partner_id`) REFERENCES `partner` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Files attached to a project. The file itself lives in the upload folder
-- under stored_name (random, no extension); original_name is shown to people.
-- file_type is the real type found by reading the file. Removal is logical:
-- deleted_at / deleted_by, the file stays on disk.
DROP TABLE IF EXISTS `project_document`;
CREATE TABLE `project_document` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `project_id`    INT UNSIGNED NOT NULL,
    `doc_type`      ENUM('application', 'budget', 'partner_letter', 'evaluation_report', 'decision_letter', 'other') NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `stored_name`   CHAR(32)     NOT NULL,
    `file_type`     VARCHAR(100) NOT NULL,
    `size`          INT UNSIGNED NOT NULL,
    `uploaded_by`   INT UNSIGNED NOT NULL,
    `uploaded_at`   DATETIME     NOT NULL,
    `deleted_at`    DATETIME     NULL DEFAULT NULL,
    `deleted_by`    INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_document_stored` (`stored_name`),
    KEY `ix_document_project` (`project_id`),
    CONSTRAINT `fk_document_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_document_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_document_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------------
-- Help requests: a holder asks for support on one intention OR one project
-- (the CHECK refuses both and neither). status: open -> contacted -> closed,
-- closed_at is set when it closes. institution_id is copied from the parent
-- so a manager sees their institution's requests; handler_note says who helped.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `help_request`;
CREATE TABLE `help_request` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `intention_id`   INT UNSIGNED NULL DEFAULT NULL,
    `project_id`     INT UNSIGNED NULL DEFAULT NULL,
    `holder_id`      INT UNSIGNED NOT NULL,
    `institution_id` INT UNSIGNED NOT NULL,
    `help_need`      ENUM('finding_partners', 'writing_application', 'budget', 'finding_call', 'other') NOT NULL,
    `message`        TEXT         NOT NULL,
    `status`         ENUM('open', 'contacted', 'closed') NOT NULL DEFAULT 'open',
    `handler_note`   TEXT         NULL DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL,
    `closed_at`      DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ix_help_intention` (`intention_id`),
    KEY `ix_help_project` (`project_id`),
    KEY `ix_help_institution` (`institution_id`, `status`),
    CONSTRAINT `ck_help_one_parent` CHECK ((`intention_id` IS NULL) <> (`project_id` IS NULL)),
    CONSTRAINT `fk_help_intention` FOREIGN KEY (`intention_id`) REFERENCES `intention` (`id`),
    CONSTRAINT `fk_help_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`id`),
    CONSTRAINT `fk_help_holder` FOREIGN KEY (`holder_id`) REFERENCES `account` (`id`),
    CONSTRAINT `fk_help_institution` FOREIGN KEY (`institution_id`) REFERENCES `institution` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Now that `account` exists: who created and who deleted reference rows.
ALTER TABLE `region`          ADD CONSTRAINT `fk_region_deleted_by`          FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `wilaya`          ADD CONSTRAINT `fk_wilaya_deleted_by`          FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `institution`     ADD CONSTRAINT `fk_institution_deleted_by`     FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `country`         ADD CONSTRAINT `fk_country_deleted_by`         FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `funding_program` ADD CONSTRAINT `fk_funding_program_created_by` FOREIGN KEY (`created_by`) REFERENCES `account` (`id`),
                              ADD CONSTRAINT `fk_funding_program_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `call`            ADD CONSTRAINT `fk_call_created_by`            FOREIGN KEY (`created_by`) REFERENCES `account` (`id`),
                              ADD CONSTRAINT `fk_call_deleted_by`            FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `project_type`    ADD CONSTRAINT `fk_project_type_deleted_by`    FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);
ALTER TABLE `failure_cause`   ADD CONSTRAINT `fk_failure_cause_deleted_by`   FOREIGN KEY (`deleted_by`) REFERENCES `account` (`id`);

SET FOREIGN_KEY_CHECKS = 1;
