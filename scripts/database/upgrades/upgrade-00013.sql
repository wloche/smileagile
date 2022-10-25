USE `team_happiness` ;

DROP TABLE IF EXISTS `team_happiness`.`token`;

CREATE TABLE `team_happiness`.`token` (
    `token_id` INT NOT NULL AUTO_INCREMENT,

    `resource` ENUM('teams', 'organizations')  NOT NULL,
    `team_id` INT,
    `organization_id` INT,
    `jwt` text NOT NULL,

    `created_on` DATETIME NOT NULL  DEFAULT NOW(),
    `updated_on` DATETIME NOT NULL  DEFAULT NOW(),

    PRIMARY KEY (`token_id`),

    constraint token_team_FK
        FOREIGN KEY (team_id) REFERENCES `team`(`team_id`),
    constraint token_organization_FK
        FOREIGN KEY (organization_id) REFERENCES `organization`(`organization_id`),

    constraint token_team_UNIQUE
        unique (resource, team_id),
    constraint token_organization_UNIQUE
        unique (resource, organization_id)
);

update setting set value = 13, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;