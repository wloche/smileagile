USE `team_happiness` ;

-- #985: users delete their own account. The messages an administrator wrote are kept, without their author.
ALTER TABLE `team_happiness`.`message` MODIFY `owner_id` INT NULL;

update setting set value = 21, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
