USE `team_happiness` ;

update setting set value = 0, updated_on = CURRENT_TIME
       where domain = 'env' and `key` = 'is_under_maintenance';

update setting set value = 14, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;