USE `team_happiness` ;

DROP TABLE IF EXISTS `team_happiness`.`organization_team`;
DROP TABLE IF EXISTS `team_happiness`.`organization`;

CREATE INDEX `IDX_org_team_id` ON `team_happiness`.`survey` (`team_id` ASC, `is_closed`);

alter table survey drop key uuid_UNIQUE;
alter table survey add constraint IDU_org_uuid unique (uuid);
drop index name_UNIQUE on survey;
create unique index IDU_org_name on survey (team_id, name);

CREATE TABLE `team_happiness`.`organization` (
                                           `organization_id` INT NOT NULL AUTO_INCREMENT,
                                           `user_id` INT NOT NULL,
                                           `uuid` VARCHAR(36) NOT NULL,
                                           `name` VARCHAR(45) NOT NULL,
                                           `chart_filename` VARCHAR(255),
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`organization_id`),
                                           UNIQUE INDEX `organization_name_UNIQUE` (`name` ASC, `user_id`),
                                           UNIQUE INDEX `organization_uuid_UNIQUE` (`uuid` ASC),
                                           FOREIGN KEY (user_id) REFERENCES `user`(`user_id`));

CREATE TABLE `team_happiness`.`organization_team` (
                                           `organization_id` INT NOT NULL,
                                           `team_id` INT NOT NULL,
                                           `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                           PRIMARY KEY (`organization_id`, `team_id`),
                                           FOREIGN KEY (organization_id) REFERENCES `organization`(`organization_id`),
                                           FOREIGN KEY (team_id) REFERENCES `team`(`team_id`));

INSERT INTO team_happiness.organization (organization_id, user_id, uuid, name, chart_filename) VALUES (1, 1, '5b884c120981526093ba7ff2cdfa808feb43', 'DE-85', '%%NAME%% Happiness.png');

INSERT INTO team_happiness.organization_team (organization_id, team_id) VALUES (1, (select team_id from team_happiness.team where name = 'DE-851'));
INSERT INTO team_happiness.organization_team (organization_id, team_id) VALUES (1, (select team_id from team_happiness.team where name = 'DE-852'));
INSERT INTO team_happiness.organization_team (organization_id, team_id) VALUES (1, (select team_id from team_happiness.team where name = 'DE-853'));
