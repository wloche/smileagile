USE `team_happiness` ;

alter table `team_happiness`.`vote`
    add `undo_token` VARCHAR(36) after `comment`;
alter table `team_happiness`.`vote`
    add UNIQUE INDEX `survey_undo_token_UNIQUE` (`survey_id` ASC, `undo_token` ASC);

update setting set value = 12, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;