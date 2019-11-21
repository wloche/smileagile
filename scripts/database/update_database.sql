USE `team_happiness` ;

update `team` set `survey_pattern` = 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%';
commit;

alter table `team_happiness`.`user` add column `hash` VARCHAR(255) NOT NULL after `email`;
alter table `team_happiness`.`user` add UNIQUE INDEX `email_UNIQUE` (`email` ASC);

DROP TABLE IF EXISTS `team_happiness`.`role`;

CREATE TABLE `team_happiness`.`role` (
                                         `user_id` INT NOT NULL,
                                         `role` ENUM('USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER')  NOT NULL,
                                         `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                         PRIMARY KEY (`user_id`, `role`),
                                         FOREIGN KEY (user_id) REFERENCES `user`(`user_id`)
);

insert into role (user_id, role) values (1, 'TEAMS.ADMIN');
insert into role (user_id, role) values (1, 'USERS.ADMIN');
insert into role (user_id, role) values (1, 'TEAMS.OWNER');
commit;