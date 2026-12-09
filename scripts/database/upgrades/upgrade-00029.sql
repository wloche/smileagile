USE `team_happiness` ;

-- Who published a chart link: a department's link works while its publisher owns every team of the department
-- (checked on each view), never used to draw the chart. Their account deleted: none, a department's link refused
ALTER TABLE `team_happiness`.`token`
    ADD COLUMN `user_id` INT NULL AFTER `organization_id`,
    ADD CONSTRAINT `token_user_FK` FOREIGN KEY (`user_id`) REFERENCES `user`(`user_id`) ON DELETE SET NULL;

update setting set value = 29, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
