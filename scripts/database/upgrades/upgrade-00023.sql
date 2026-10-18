USE `team_happiness` ;

-- The Google Workspace sign-ups activated at once, with guardrails: when an account was auto-activated, when an
-- administrator confirmed it (its quota lifted); each account's creations per day (its daily limits)
ALTER TABLE `team_happiness`.`user`
    ADD `auto_activated_on` DATETIME NULL AFTER `connected_on`,
    ADD `confirmed_on` DATETIME NULL AFTER `auto_activated_on`;

CREATE TABLE `team_happiness`.`user_daily_count` (
    `user_id` INT NOT NULL,
    `action` VARCHAR(20) NOT NULL,
    `day` DATE NOT NULL,
    `count` INT NOT NULL DEFAULT 0,

    PRIMARY KEY (`user_id`, `action`, `day`),

    CONSTRAINT `user_daily_count_user_FK`
        FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

update setting set value = 23, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
