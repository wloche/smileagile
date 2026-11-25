USE `team_happiness` ;

-- The theme the user picked (the footer's switch), kept in their profile: it follows them to another browser at sign-in
-- (Auth\Session); null: none picked, the system's
ALTER TABLE `team_happiness`.`user`
    ADD `theme` ENUM('dark', 'light') NULL AFTER `language`;

update setting set value = 25, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
