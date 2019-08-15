/* CREATE USER 'th_user'@'localhost' IDENTIFIED BY 'MySDB4TH'; */
/* CREATE SCHEMA `team_happiness` ; */
/* GRANT ALL ON team_happiness.* TO 'th_user'@'localhost'; */
USE `team_happiness` ;

/* DROP THEM ALL */
DROP TABLE `team_happiness`.`vote`;
DROP TABLE `team_happiness`.`teammate`;
DROP TABLE `team_happiness`.`survey`;
DROP TABLE `team_happiness`.`team`;
DROP TABLE `team_happiness`.`user`;

/* CREATE THEM ALL */
CREATE TABLE `team_happiness`.`user` (
                                           `user_id` INT NOT NULL AUTO_INCREMENT,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `email` VARCHAR(255) NOT NULL,
                                           `api_key` VARCHAR(36) NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`user_id`),
                                           UNIQUE INDEX `api_key_UNIQUE` (`api_key` ASC),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC));

CREATE TABLE `team_happiness`.`team` (
                                           `team_id` INT NOT NULL AUTO_INCREMENT,
                                           `user_id` INT NOT NULL,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `name` VARCHAR(45) NOT NULL,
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
                                           `team_id` INT,
                                           `valid_from` DATE,
                                           `valid_to` DATE,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`survey_id`),
                                           UNIQUE INDEX `uuid_UNIQUE` (`uuid` ASC),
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

INSERT INTO `team_happiness`.`team` (`name`, `uuid`, `user_id`) VALUES ('99 Luftballons', uuid(), 1);
INSERT INTO `team_happiness`.`team` (`name`, `uuid`, `user_id`) VALUES ('Kraftwerk', uuid(), 1);

INSERT INTO `team_happiness`.`teammate` (`team_id`, `first_name`, `last_name`, `nickname`, `email`) VALUES (1, 'Wilfried', 'Loche', 'Wil', 'wloche@hotmail.com');

/* 99 LB Surveys + Votes */
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK32 99 Luftballons', 1, uuid(), true, true);

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`, `comment`) VALUES (1, 5, 'Everything is AWESOME!');
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`, `comment`) VALUES (1, 5, 'Everything is AWESOME bis!');
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`, `comment`) VALUES (1, 3, 'Everything is so so +');
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`, `comment`) VALUES (1, 2, 'Not happy!');
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`, `comment`) VALUES (1, 0, 'Nope, sorry, no comments!');

/* KW Surveys + Votes */
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK01 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK03 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK05 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK07 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK09 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK12 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK14 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK16 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK18 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK20 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK24 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK26 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK28 Kraftwerk', 2, uuid(), true, true);
INSERT INTO `team_happiness`.`survey` (`name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`) VALUES ('Sprint 2019 WK30 Kraftwerk', 2, uuid(), true, true);

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (2, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (3, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (4, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (5, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (6, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (6, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (6, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (6, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (6, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (7, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (7, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (7, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (7, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (7, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (8, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (9, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (10, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (10, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (10, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (10, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (10, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (11, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (12, 5);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (12, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (12, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (12, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (12, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (13, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (13, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (13, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (13, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (13, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (14, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (14, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (14, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (14, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (14, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (15, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (15, 4);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (15, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (15, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`) VALUES (15, 3);
COMMIT;
