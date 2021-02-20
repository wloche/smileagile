################################################
# Make the initial user powerful!
################################################

USE `team_happiness` ;

update team_happiness.user set is_email_validated = 1, is_active = 1;

insert into `team_happiness`.`role` (user_id, role) values (1, 'USERS.ADMIN');
insert into `team_happiness`.`role` (user_id, role) values (1, 'TEAMS.ADMIN');
insert into `team_happiness`.`role` (user_id, role) values (1, 'ORGANIZATIONS.ADMIN');


delete from vote where survey_id in (select survey_id from survey where team_id = 8);
delete from survey where team_id = 8;
delete from ownership where team_id = 8;
delete from team where team_id = 8;
commit;
