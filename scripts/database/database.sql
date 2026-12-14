################################################
# Database to be used for initial setup
# No more test data: refer one of these:
# - datatest_team_grumpy.sql
# - datatest_team_happy.sql
# - datatest_team_undecided.sql
################################################

CREATE USER IF NOT EXISTS 'thUser' IDENTIFIED BY 'MySDB4TH';

-- utf8mb4_unicode_ci, as the upgrades (upgrade-00019.sql): the tables, created below, take it
CREATE DATABASE IF NOT EXISTS team_happiness CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE team_happiness CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON *.* TO 'thUser'@'%';
USE `team_happiness` ;

/* DROP THEM ALL */
DROP TABLE IF EXISTS `team_happiness`.`auth_attempt`;
DROP TABLE IF EXISTS `team_happiness`.`user_daily_count`;
DROP TABLE IF EXISTS `team_happiness`.`user_identity`;
DROP TABLE IF EXISTS `team_happiness`.`mcp_access_log`;
DROP TABLE IF EXISTS `team_happiness`.`oauth_refresh_token`;
DROP TABLE IF EXISTS `team_happiness`.`oauth_access_token`;
DROP TABLE IF EXISTS `team_happiness`.`oauth_auth_code`;
DROP TABLE IF EXISTS `team_happiness`.`api_token`;
DROP TABLE IF EXISTS `team_happiness`.`oauth_client_fetch`;
DROP TABLE IF EXISTS `team_happiness`.`oauth_client`;
DROP TABLE IF EXISTS `team_happiness`.`token`;
DROP TABLE IF EXISTS `team_happiness`.`message_user`;
DROP TABLE IF EXISTS `team_happiness`.`message`;
DROP TABLE IF EXISTS `team_happiness`.`ownership`;
DROP TABLE IF EXISTS `team_happiness`.`vote`;
DROP TABLE IF EXISTS `team_happiness`.`teammate`;
DROP TABLE IF EXISTS `team_happiness`.`survey`;
DROP TABLE IF EXISTS `team_happiness`.`organization_team`;
DROP TABLE IF EXISTS `team_happiness`.`team`;
DROP TABLE IF EXISTS `team_happiness`.`organization`;
DROP TABLE IF EXISTS `team_happiness`.`role`;
DROP TABLE IF EXISTS `team_happiness`.`user`;
DROP TABLE IF EXISTS `team_happiness`.`setting`;

/* CREATE THEM ALL */
CREATE TABLE `team_happiness`.`setting` (
                                            `setting_id` INT NOT NULL AUTO_INCREMENT,
                                            `domain` VARCHAR(36) NOT NULL,
                                            `key` VARCHAR(255) NOT NULL,
                                            `value` VARCHAR(255),
                                            `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            PRIMARY KEY (`setting_id`),
                                            UNIQUE INDEX `setting_domain_key_UNIQUE` (`domain` ASC, `key` ASC)
);

insert into setting (`domain`, `key`, `value`) values ('database', 'version', '32');
insert into setting (`domain`, `key`, `value`) values ('env', 'is_under_maintenance', '0');
commit;

CREATE TABLE `team_happiness`.`user` (
                                           `user_id` INT NOT NULL AUTO_INCREMENT,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `email` VARCHAR(255) NOT NULL,
                                           `firstname` VARCHAR(255) NOT NULL,
                                           `middlename` VARCHAR(255),
                                           `lastname` VARCHAR(255) NOT NULL,
                                           `language` VARCHAR(5),
                                           `theme` ENUM('dark', 'light'),
                                           `plan` VARCHAR(20) NOT NULL DEFAULT 'trial',
                                           `plan_expires` date,
                                           `is_sharing_teams_with_peers` BOOLEAN NOT NULL DEFAULT false,
                                           `is_sharing_teams_across_org` BOOLEAN NOT NULL DEFAULT false,
                                           `is_email_validated` tinyint NOT NULL default 0,
                                           `is_active` tinyint NOT NULL default 0,
                                           `hash` VARCHAR(255) NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `validated_on` DATETIME,
                                           `connected_on` DATETIME,
                                           `auto_activated_on` DATETIME,
                                           `confirmed_on` DATETIME,
                                           PRIMARY KEY (`user_id`),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
                                           UNIQUE INDEX `email_UNIQUE` (`email` ASC),
                                           CONSTRAINT `is_email_validated_CHECK` CHECK (is_email_validated = 0 or is_email_validated = 1),
                                           CONSTRAINT `is_active_CHECK` CHECK (is_active = 0 or (is_active = 1 and is_email_validated = 1))
                                           );

CREATE TABLE `team_happiness`.`role` (
                                         `user_id` INT NOT NULL,
                                         `role` ENUM('GUEST', 'USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER', 'ORGANIZATIONS.ADMIN', 'ORGANIZATIONS.OWNER', 'ADMIN')  NOT NULL,
                                         `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         PRIMARY KEY (`user_id`, `role`),
                                         FOREIGN KEY (user_id) REFERENCES `user`(`user_id`)
                                    );

CREATE TABLE `team_happiness`.`organization` (
                                                 `organization_id` INT NOT NULL AUTO_INCREMENT,
                                                 `user_id` INT NOT NULL,
                                                 `uuid` VARCHAR(36) NOT NULL,
                                                 `name` VARCHAR(45) NOT NULL,
                                                 `day_shift` INT NOT NULL DEFAULT 0,
                                                 `aggregated_weeks` INT NOT NULL DEFAULT 1,
                                                 `chart_filename` VARCHAR(255),
                                                 `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                                 `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                                 PRIMARY KEY (`organization_id`),
                                                 UNIQUE INDEX `organization_name_UNIQUE` (`name` ASC, `user_id`),
                                                 UNIQUE INDEX `organization_uuid_UNIQUE` (`uuid` ASC),
                                                 FOREIGN KEY (user_id) REFERENCES `user`(`user_id`));

CREATE TABLE `team_happiness`.`team` (
                                           `team_id` INT NOT NULL AUTO_INCREMENT,
                                           `user_id` INT,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `name` VARCHAR(45) NOT NULL,
                                           `picture_name` varchar(48),
                                           `survey_pattern` VARCHAR(255),
                                           `chart_filename` VARCHAR(255),
                                           `survey_wording` INT NOT NULL DEFAULT 0,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`team_id`),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
                                           FOREIGN KEY (user_id) REFERENCES `user`(`user_id`));

CREATE TABLE `team_happiness`.`organization_team` (
                                                      `organization_id` INT NOT NULL,
                                                      `team_id` INT NOT NULL,
                                                      `is_shared_across_org` BOOLEAN NOT NULL DEFAULT false,
                                                      `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                                      PRIMARY KEY (`organization_id`, `team_id`),
                                                      FOREIGN KEY (organization_id) REFERENCES `organization`(`organization_id`),
                                                      FOREIGN KEY (team_id) REFERENCES `team`(`team_id`));

CREATE TABLE `team_happiness`.`survey` (
                                           `survey_id` INT NOT NULL AUTO_INCREMENT,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `name` VARCHAR(45) NOT NULL,
                                           `is_anonymous` BOOLEAN NOT NULL,
                                           `is_closed` BOOLEAN NOT NULL DEFAULT false,
                                           `team_id` INT NOT NULL,
                                           `valid_from` DATE,
                                           `valid_to` DATE,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`survey_id`),
                                           UNIQUE INDEX `IDU_org_uuid` (`uuid` ASC),
                                           UNIQUE INDEX `IDU_org_name` (`team_id`, `name`),
                                           FOREIGN KEY (team_id) REFERENCES `team`(`team_id`),
                                           INDEX `IDX_org_team_id` (`team_id` ASC, `is_closed`));

CREATE TABLE `team_happiness`.`teammate` (
                                           `teammate_id` INT NOT NULL AUTO_INCREMENT,
                                           `team_id` INT NOT NULL,
                                           `first_name` VARCHAR(45) NOT NULL,
                                           `last_name` VARCHAR(45) NOT NULL,
                                           `nickname` VARCHAR(45),
                                           `email` VARCHAR(255) NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`teammate_id`),
                                           FOREIGN KEY (team_id) REFERENCES `team`(`team_id`));

CREATE TABLE `team_happiness`.`vote` (
                                           `vote_id` INT NOT NULL AUTO_INCREMENT,
                                           `survey_id` INT NOT NULL,
                                           `teammate_id` INT,
                                           `happiness` INT NOT NULL,
                                           `comment` VARCHAR(500),
                                           `undo_token` VARCHAR(36),
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`vote_id`),
                                           FOREIGN KEY (survey_id) REFERENCES `survey`(`survey_id`),
                                           FOREIGN KEY (teammate_id) REFERENCES `teammate`(`teammate_id`),
                                           UNIQUE INDEX `survey_undo_token_UNIQUE` (`survey_id` ASC, `undo_token` ASC));

CREATE TABLE `team_happiness`.`ownership` (
                                              `ownership_id` INT NOT NULL AUTO_INCREMENT,
                                              `user_id` INT NOT NULL,
                                              `resource` ENUM('teams', 'organizations')  NOT NULL,
                                              `team_id` INT,
                                              `organization_id` INT,
                                              `is_favorite` BOOLEAN NOT NULL DEFAULT false,
                                              `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                              `updated_on` DATETIME NOT NULL  DEFAULT NOW(),

                                              PRIMARY KEY (`ownership_id`),
                                              constraint ownership_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`),
                                              constraint ownership_team_FK
                                                  FOREIGN KEY (team_id) REFERENCES `team`(`team_id`),
                                              constraint ownership_organization_FK
                                                  FOREIGN KEY (organization_id) REFERENCES `organization`(`organization_id`),

                                              constraint ownership_team_UNIQUE
                                                  unique (resource, team_id, user_id),
                                              constraint ownership_organization_UNIQUE
                                                  unique (resource, organization_id, user_id)

);

CREATE TABLE `team_happiness`.`message` (
                                            `message_id` INT NOT NULL AUTO_INCREMENT,
                                            `roles` VARCHAR(255) NOT NULL,
                                            `subject` VARCHAR(255) NOT NULL,
                                            `body` text NOT NULL,
                                            `owner_id` INT,
                                            `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            `sent_on` DATETIME,
                                            PRIMARY KEY (`message_id`),
                                            FOREIGN KEY (owner_id) REFERENCES `user`(`user_id`)
);

CREATE TABLE `team_happiness`.`message_user` (
                                             `message_id` INT NOT NULL,
                                             `user_id` INT NOT NULL,
                                             `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                             `sent_on` DATETIME,
                                             FOREIGN KEY (message_id) REFERENCES `message`(`message_id`),
                                             FOREIGN KEY (user_id) REFERENCES `user`(`user_id`)
);

CREATE TABLE `team_happiness`.`token` (
                                          `token_id` INT NOT NULL AUTO_INCREMENT,

                                          `resource` ENUM('teams', 'organizations')  NOT NULL,
                                          `team_id` INT,
                                          `organization_id` INT,
                                          `user_id` INT, -- who published it (a department's link: its teams still theirs)
                                          `jwt` text NOT NULL,

                                          `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                          `updated_on` DATETIME NOT NULL  DEFAULT NOW(),

                                          PRIMARY KEY (`token_id`),

                                          constraint token_team_FK
                                              FOREIGN KEY (team_id) REFERENCES `team`(`team_id`),
                                          constraint token_organization_FK
                                              FOREIGN KEY (organization_id) REFERENCES `organization`(`organization_id`),
                                          constraint token_user_FK
                                              FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE SET NULL,

                                          constraint token_team_UNIQUE
                                              unique (resource, team_id),
                                          constraint token_organization_UNIQUE
                                              unique (resource, organization_id)
);

CREATE TABLE `team_happiness`.`oauth_client` (
                                              `client_id` VARCHAR(255) NOT NULL,
                                              `name` VARCHAR(100) NOT NULL,
                                              `redirect_uris` TEXT NOT NULL,
                                              `client_secret_hash` VARCHAR(255),
                                              `secret_created_on` DATETIME,
                                              `created_by` INT,
                                              `created_ip` VARCHAR(45),
                                              `metadata_expires_on` DATETIME,

                                              `created_on` DATETIME NOT NULL  DEFAULT NOW(),

                                              PRIMARY KEY (`client_id`),
                                              INDEX `oauth_client_created_IDX` (`created_ip` ASC, `created_on` ASC),
                                              INDEX `oauth_client_created_on_IDX` (`created_on` ASC),
                                              CONSTRAINT oauth_client_created_by_FK
                                                  FOREIGN KEY (created_by) REFERENCES `user`(`user_id`) ON DELETE SET NULL
);

CREATE TABLE `team_happiness`.`oauth_client_fetch` (
                                              `client_id` VARCHAR(255) NOT NULL,
                                              `ip` VARCHAR(45),
                                              `fetched_on` DATETIME NOT NULL  DEFAULT NOW(),

                                              INDEX `oauth_client_fetch_ip_IDX` (`ip` ASC, `fetched_on` ASC),
                                              INDEX `oauth_client_fetch_on_IDX` (`fetched_on` ASC)
);

CREATE TABLE `team_happiness`.`api_token` (
                                              `api_token_id` INT NOT NULL AUTO_INCREMENT,
                                              `user_id` INT NOT NULL,
                                              `name` VARCHAR(100) NOT NULL,
                                              `token_hash` CHAR(64) NOT NULL,
                                              `token_prefix` VARCHAR(16) NOT NULL,
                                              `scope` ENUM('read', 'write') NOT NULL DEFAULT 'read',
                                              `oauth_client_id` VARCHAR(255),

                                              `expires_on` DATETIME NOT NULL,
                                              `last_used_on` DATETIME,
                                              `revoked_on` DATETIME,

                                              `rate_window_start` DATETIME,
                                              `rate_window_count` INT NOT NULL DEFAULT 0,

                                              `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                              `updated_on` DATETIME NOT NULL  DEFAULT NOW(),

                                              PRIMARY KEY (`api_token_id`),
                                              UNIQUE INDEX `token_hash_UNIQUE` (`token_hash` ASC),
                                              INDEX `api_token_user_IDX` (`user_id` ASC),

                                              constraint api_token_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE,
                                              constraint api_token_oauth_client_FK
                                                  FOREIGN KEY (oauth_client_id) REFERENCES `oauth_client`(`client_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`oauth_auth_code` (
                                              `identifier` VARCHAR(100) NOT NULL,
                                              `api_token_id` INT NOT NULL,
                                              `expires_on` DATETIME NOT NULL,
                                              `revoked` BOOLEAN NOT NULL DEFAULT false,
                                              PRIMARY KEY (`identifier`),
                                              constraint oauth_auth_code_api_token_FK
                                                  FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`oauth_access_token` (
                                              `identifier` VARCHAR(100) NOT NULL,
                                              `api_token_id` INT NOT NULL,
                                              `expires_on` DATETIME NOT NULL,
                                              `revoked` BOOLEAN NOT NULL DEFAULT false,
                                              PRIMARY KEY (`identifier`),
                                              constraint oauth_access_token_api_token_FK
                                                  FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`oauth_refresh_token` (
                                              `identifier` VARCHAR(100) NOT NULL,
                                              `access_token_identifier` VARCHAR(100) NOT NULL,
                                              `api_token_id` INT NOT NULL,
                                              `expires_on` DATETIME NOT NULL,
                                              `revoked` BOOLEAN NOT NULL DEFAULT false,
                                              PRIMARY KEY (`identifier`),
                                              constraint oauth_refresh_token_api_token_FK
                                                  FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`mcp_access_log` (
                                              `mcp_access_log_id` INT NOT NULL AUTO_INCREMENT,
                                              `api_token_id` INT NOT NULL,
                                              `user_id` INT NOT NULL,
                                              `tool` VARCHAR(64) NOT NULL,
                                              `survey_id` INT,
                                              `team_id` INT,

                                              `created_on` DATETIME NOT NULL  DEFAULT NOW(),

                                              PRIMARY KEY (`mcp_access_log_id`),
                                              INDEX `mcp_access_log_user_IDX` (`user_id` ASC, `created_on` ASC),
                                              INDEX `mcp_access_log_created_IDX` (`created_on` ASC), -- the purge past a year, the dates filters

                                              constraint mcp_access_log_api_token_FK
                                                  FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE,
                                              constraint mcp_access_log_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE,
                                              constraint mcp_access_log_survey_FK
                                                  FOREIGN KEY (survey_id) REFERENCES `survey`(`survey_id`) ON DELETE CASCADE,
                                              constraint mcp_access_log_team_FK
                                                  FOREIGN KEY (team_id) REFERENCES `team`(`team_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`user_identity` (
                                              `user_identity_id` INT NOT NULL AUTO_INCREMENT,
                                              `user_id` INT NOT NULL,
                                              `provider` VARCHAR(20) NOT NULL,
                                              `subject` VARCHAR(255) NOT NULL,
                                              `email` VARCHAR(255),

                                              `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                              `last_used_on` DATETIME,

                                              PRIMARY KEY (`user_identity_id`),
                                              UNIQUE INDEX `user_identity_provider_subject_UNIQUE` (`provider` ASC, `subject` ASC),
                                              UNIQUE INDEX `user_identity_user_provider_UNIQUE` (`user_id` ASC, `provider` ASC),

                                              constraint user_identity_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`user_daily_count` (
                                              `user_id` INT NOT NULL,
                                              `action` VARCHAR(20) NOT NULL,
                                              `day` DATE NOT NULL,
                                              `count` INT NOT NULL DEFAULT 0,

                                              PRIMARY KEY (`user_id`, `action`, `day`),

                                              constraint user_daily_count_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`email_confirmation` (
                                              `user_id` INT NOT NULL,
                                              `token_hash` CHAR(64) NOT NULL, -- the email's token, SHA-256: a token per sending, single use, a week
                                              `sent_on` DATETIME NOT NULL DEFAULT NOW(),

                                              PRIMARY KEY (`user_id`),

                                              constraint email_confirmation_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`auth_attempt` (
                                              `attempt_id` BIGINT NOT NULL AUTO_INCREMENT,
                                              `kind` ENUM('sign-in', 'reset') NOT NULL, -- a failed sign-in, a forgotten password's email
                                              `account_hash` CHAR(64) NOT NULL, -- the email's HMAC: an address tried not stored readable
                                              `ip` VARCHAR(45) NULL,
                                              `created_on` DATETIME NOT NULL DEFAULT NOW(), -- kept a day (Users\SignInAttempts)

                                              PRIMARY KEY (`attempt_id`),
                                              INDEX `auth_attempt_account_IDX` (`kind`, `account_hash`, `created_on`),
                                              INDEX `auth_attempt_ip_IDX` (`kind`, `ip`, `created_on`),
                                              INDEX `auth_attempt_created_IDX` (`created_on`)
);

/* INSERT Initial User*/
INSERT INTO `team_happiness`.`user` (`email`, `uuid`, `firstname`, `lastname`, `hash`, `is_active`, `is_email_validated`) VALUES ('wilfried.wl.loche+smileagile@gmail.com', uuid(), 'Wilfried', 'Loche', '###', 1, 1);
COMMIT;


insert into `team_happiness`.`role` (user_id, role) values (
                                                               (select user_id from `team_happiness`.`user`
                                                                where email = 'wilfried.wl.loche+smileagile@gmail.com'),
                                                               'USERS.ADMIN');
insert into `team_happiness`.`role` (user_id, role) values (
                                                               (select user_id from `team_happiness`.`user`
                                                                where email = 'wilfried.wl.loche+smileagile@gmail.com'),
                                                               'TEAMS.ADMIN');
insert into `team_happiness`.`role` (user_id, role) values (
                                                               (select user_id from `team_happiness`.`user`
                                                                where email = 'wilfried.wl.loche+smileagile@gmail.com'),
                                                               'ORGANIZATIONS.ADMIN');
insert into `team_happiness`.`role` (user_id, role) values (
                                                               (select user_id from `team_happiness`.`user`
                                                                where email = 'wilfried.wl.loche+smileagile@gmail.com'),
                                                               'ADMIN');

/* INSERT Initial User*/
INSERT INTO `team_happiness`.`user` (`email`, `uuid`, `firstname`, `lastname`, `hash`, `is_active`, `is_email_validated`)
 VALUES ('unit-tests@smileagile.com', uuid(), 'Wilfried', 'Loche', '###', 1, 1);
insert into `team_happiness`.`role` (user_id, role) values (
                                                               (select user_id from `team_happiness`.`user`
                                                                where email = 'unit-tests@smileagile.com'),
                                                               'TEAMS.OWNER');

COMMIT;

-- The demo data, the same in dev and production: the department "Mythical Creatures" and its teams Phoenix, Griffin and
-- Chimère, owned by the first administrator. With `source`: relative to the app's root, the containers' working
-- directory (mysql … < /var/www/src/scripts/database/database.sql)
source scripts/database/datatest_team_phoenix.sql
source scripts/database/datatest_team_griffin.sql
source scripts/database/datatest_team_chimere.sql
source scripts/database/datatest_organization_mythical-creatures.sql

-- The directory reviewer (Anthropic's software directory): its account, without a password, and its copy of the demo
-- department (the script deletes its previous copy first)
source scripts/database/datatest_organization_directory-review.sql
