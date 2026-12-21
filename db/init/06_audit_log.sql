CREATE TABLE IF NOT EXISTS `audit_log` (
    `audit_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT NULL,
    `user_name` VARCHAR(150) NOT NULL,
    `user_role` VARCHAR(30) NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `section` VARCHAR(80) NOT NULL,
    `record_id` BIGINT NULL,
    `created_at` DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),

    PRIMARY KEY (`audit_id`),

    INDEX `idx_audit_user` (`user_id`),
    INDEX `idx_audit_date` (`created_at`),
    INDEX `idx_audit_action` (`action`),
    INDEX `idx_audit_section` (`section`),

    CONSTRAINT `fk_audit_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `user` (`user_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;