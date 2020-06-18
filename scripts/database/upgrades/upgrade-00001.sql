USE `team_happiness` ;

DROP TABLE IF EXISTS `team_happiness`.`ownership`;

CREATE TABLE `team_happiness`.`ownership` (
                                              `ownership_id` INT NOT NULL AUTO_INCREMENT,
                                              `user_id` INT NOT NULL,
                                              `resource` ENUM('teams', 'organizations')  NOT NULL,
                                              `team_id` INT,
                                              `organization_id` INT,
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

alter table team modify user_id int null;
drop index team_name_UNIQUE on team;

truncate table ownership;
insert into ownership (user_id, resource, team_id, created_on, updated_on)
select user_id, 'teams', team_id, created_on, updated_on from team;
# insert into ownership (user_id, resource, organization_id, created_on, updated_on)
# select user_id, 'organizations', organization_id, created_on, updated_on from organization;
commit;
