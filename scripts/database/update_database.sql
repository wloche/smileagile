USE `team_happiness` ;

ALTER TABLE `team`
ADD COLUMN `survey_pattern` VARCHAR(255) AFTER `name`;

update `team` set `survey_pattern` = 'Sprint %%YEAR%% WK%%WEEK-1%% %%TEAM%%';
commit;
