USE `team_happiness` ;

-- The sign-in's failed attempts and the forgotten password's emails, to limit them (Users\SignInAttempts): the account
-- as an HMAC of its email (an address tried, known or not, not stored readable), the IP; kept a day
CREATE TABLE `team_happiness`.`auth_attempt` (
                                              `attempt_id` BIGINT NOT NULL AUTO_INCREMENT,
                                              `kind` ENUM('sign-in', 'reset') NOT NULL,
                                              `account_hash` CHAR(64) NOT NULL,
                                              `ip` VARCHAR(45) NULL,
                                              `created_on` DATETIME NOT NULL DEFAULT NOW(),

                                              PRIMARY KEY (`attempt_id`),
                                              INDEX `auth_attempt_account_IDX` (`kind`, `account_hash`, `created_on`),
                                              INDEX `auth_attempt_ip_IDX` (`kind`, `ip`, `created_on`),
                                              INDEX `auth_attempt_created_IDX` (`created_on`)
);

update setting set value = 32, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
