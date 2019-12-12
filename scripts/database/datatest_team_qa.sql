################################################
# QA user + team
# Demo team only
# Sprint pattern: '%%TEAM%%-%%YEAR%% Sp %%LAST+1%%'
################################################

USE `team_happiness` ;

/* INSERT Initial User*/
INSERT INTO `team_happiness`.`user` (`user_id`, `email`, `uuid`, `api_key`, `hash`) VALUES (2, 'wloche@gmail.com', uuid(), uuid(), '$2y$10$.891BFpHP9szUGicO/nEeOTCUeYdrhiwe8z9W3crC8H/gUIqVuItS');
insert into role (user_id, role) values (2, 'TEAMS.OWNER');

delete from `team_happiness`.`vote` where survey_id >= 600 and survey_id <= 609;
delete from `team_happiness`.`survey` where team_id = 6;
delete from `team_happiness`.`team` where team_id = 6;
commit;

INSERT INTO `team_happiness`.`team` (`name`, `uuid`, `user_id`, `survey_pattern`) VALUES ('QA',  uuid(), 2, '%%TEAM%%-%%YEAR%% Sp %%LAST+1%%');
commit;
