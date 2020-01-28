USE `team_happiness` ;
delete from `team_happiness`.`role` where user_id > 1 and user_id not in (select user_id from team);
delete from `team_happiness`.`user` where user_id > 1 and user_id not in (select user_id from team);
commit ;
