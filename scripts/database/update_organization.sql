USE `team_happiness` ;

CREATE TABLE `team_happiness`.`organization_team` (
                                           `parent_team_id` INT NOT NULL,
                                           `team_id` INT NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`parent_team_id`, `team_id`),
                                           FOREIGN KEY (parent_team_id) REFERENCES `team`(`team_id`),
                                           FOREIGN KEY (team_id)        REFERENCES `team`(`team_id`));
