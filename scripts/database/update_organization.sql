USE `team_happiness` ;
DROP TABLE IF EXISTS `team_happiness`.`organization_team`;

CREATE TABLE `team_happiness`.`organization_team` (
                                           `parent_team_id` INT NOT NULL,
                                           `team_id` INT NOT NULL,
                                           `user_id` INT NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`parent_team_id`, `team_id`),
                                           FOREIGN KEY (parent_team_id) REFERENCES `team`(`team_id`),
                                           FOREIGN KEY (team_id)        REFERENCES `team`(`team_id`),
                                           FOREIGN KEY (user_id) REFERENCES `user`(`user_id`));
