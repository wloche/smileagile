CREATE DATABASE IF NOT EXISTS team_happiness;
GRANT ALL ON team_happiness.* TO 'thUser'@'*';
USE `team_happiness` ;

/* DROP THEM ALL */
DROP TABLE IF EXISTS `team_happiness`.`vote`;
DROP TABLE IF EXISTS `team_happiness`.`teammate`;
DROP TABLE IF EXISTS `team_happiness`.`survey`;
DROP TABLE IF EXISTS `team_happiness`.`team`;
DROP TABLE IF EXISTS `team_happiness`.`role`;
DROP TABLE IF EXISTS `team_happiness`.`user`;

/* CREATE THEM ALL */
CREATE TABLE `team_happiness`.`user` (
                                           `user_id` INT NOT NULL AUTO_INCREMENT,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `email` VARCHAR(255) NOT NULL,
                                           `hash` VARCHAR(255) NOT NULL,
                                           `api_key` VARCHAR(36) NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`user_id`),
                                           UNIQUE INDEX `api_key_UNIQUE` (`uuid` ASC),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
                                           UNIQUE INDEX `email_UNIQUE` (`email` ASC)
                                           );

CREATE TABLE `team_happiness`.`role` (
                                         `user_id` INT NOT NULL,
                                         `role` ENUM('USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER')  NOT NULL,
                                         `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         PRIMARY KEY (`user_id`, `role`),
                                         FOREIGN KEY (user_id) REFERENCES `user`(`user_id`)
                                    );

CREATE TABLE `team_happiness`.`team` (
                                           `team_id` INT NOT NULL AUTO_INCREMENT,
                                           `user_id` INT NOT NULL,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `name` VARCHAR(45) NOT NULL,
                                           `survey_pattern` VARCHAR(255),
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`team_id`),
                                           UNIQUE INDEX `team_name_UNIQUE` (`name` ASC),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
                                           FOREIGN KEY (user_id) REFERENCES `user`(`user_id`));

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
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
                                           UNIQUE INDEX `name_UNIQUE` (`team_id`, `name`),
                                           FOREIGN KEY (team_id) REFERENCES `team`(`team_id`));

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
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`vote_id`),
                                           FOREIGN KEY (survey_id) REFERENCES `survey`(`survey_id`),
                                           FOREIGN KEY (teammate_id) REFERENCES `teammate`(`teammate_id`));

/* INSERT THEM ALL */
INSERT INTO `team_happiness`.`user` (`email`, `uuid`, `api_key`) VALUES ('wloche@hotmail.com', uuid(), uuid());

INSERT INTO `team_happiness`.`team` (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (1, '99 Luftballons', uuid(), 1, 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%');
INSERT INTO `team_happiness`.`team` (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (2, 'Kraftwerk', uuid(), 1, 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%');
INSERT INTO `team_happiness`.`team` (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (3, 'F/Bender', uuid(), 1, 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%');

INSERT INTO `team_happiness`.`teammate` (`team_id`, `first_name`, `last_name`, `nickname`, `email`) VALUES (1, 'Wilfried', 'Loche', 'Wil', 'wloche@hotmail.com');

/* 99 LB Surveys + Votes */

/*
delete from `team_happiness`.`vote`;
delete from `team_happiness`.`survey`;
*/
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (100, 'Sprint 2019 WK01 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (101, 'Sprint 2019 WK03 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (102, 'Sprint 2019 WK05 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (103, 'Sprint 2019 WK07 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (104, 'Sprint 2019 WK09 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (105, 'Sprint 2019 WK12 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (106, 'Sprint 2019 WK14 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (107, 'Sprint 2019 WK16 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (108, 'Sprint 2019 WK18 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (109, 'Sprint 2019 WK20 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (110, 'Sprint 2019 WK24 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (111, 'Sprint 2019 WK26 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (112, 'Sprint 2019 WK28 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (113, 'Sprint 2019 WK30 99 Luftballons', 1, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (114, 'Sprint 2019 WK32 99 Luftballons', 1, uuid(), true, false);

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (100, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (101, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (102, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (103, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (103, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (103, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (103, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (103, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (104, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (104, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (104, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (104, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (105, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (105, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (105, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (105, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (105, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (106, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (106, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (106, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (106, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (106, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (107, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (108, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (108, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (108, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (108, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (108, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (109, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (110, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (111, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (111, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (111, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (111, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (111, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (112, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (112, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (112, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (112, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (112, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (113, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (113, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (113, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (113, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (113, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (114, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (114, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (114, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (114, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (114, 2);

/* KW Surveys + Votes */
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (200, 'Sprint 2019 WK01 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (201, 'Sprint 2019 WK03 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (202, 'Sprint 2019 WK05 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (203, 'Sprint 2019 WK07 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (204, 'Sprint 2019 WK09 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (205, 'Sprint 2019 WK12 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (206, 'Sprint 2019 WK14 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (207, 'Sprint 2019 WK16 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (208, 'Sprint 2019 WK18 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (209, 'Sprint 2019 WK20 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (210, 'Sprint 2019 WK24 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (211, 'Sprint 2019 WK26 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (212, 'Sprint 2019 WK28 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (213, 'Sprint 2019 WK30 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (214, 'Sprint 2019 WK32 Kraftwerk', 2, uuid(), true, true);

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (200, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (201, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (202, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (203, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (204, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (204, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (204, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (204, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (204, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (205, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (205, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (205, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (205, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (205, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (206, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (207, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (208, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (208, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (208, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (208, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (208, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (209, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (210, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (210, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (210, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (210, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (210, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (211, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (211, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (211, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (211, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (211, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (212, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (212, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (212, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (212, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (212, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (213, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (213, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (213, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (213, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (213, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (214, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (214, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (214, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (214, 3);

/* F/Bender Surveys + Votes */
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (301, 'Sprint 2019 WK03 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (302, 'Sprint 2019 WK05 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (303, 'Sprint 2019 WK07 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (304, 'Sprint 2019 WK09 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (305, 'Sprint 2019 WK11 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (306, 'Sprint 2019 WK13 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (307, 'Sprint 2019 WK17 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (308, 'Sprint 2019 WK19 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (309, 'Sprint 2019 WK25 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (310, 'Sprint 2019 WK27 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (311, 'Sprint 2019 WK29 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (312, 'Sprint 2019 WK31 F/Bender', 3, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES (313, 'Sprint 2019 WK33 F/Bender', 3, uuid(), true, true);

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (301, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (302, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (303, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (304, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (305, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (305, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (305, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (305, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (305, 0);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (306, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (307, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (308, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (308, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (308, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (308, 0);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (309, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (309, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (309, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (309, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (310, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (310, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (310, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (310, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (310, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (311, 1);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (312, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (312, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (312, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (312, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (313, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (313, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (313, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (313, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (313, 2);

COMMIT;
