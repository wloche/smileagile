USE `team_happiness` ;

update `team` set `survey_pattern` = 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%';
commit;

alter table `team_happiness`.`user` add column `hash` VARCHAR(255) NOT NULL after `email`;
alter table `team_happiness`.`user` add UNIQUE INDEX `email_UNIQUE` (`email` ASC);
