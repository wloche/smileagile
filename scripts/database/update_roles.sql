USE `team_happiness` ;

alter table role modify role enum('GUEST', 'USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER', 'ORGANIZATIONS.ADMIN', 'ORGANIZATIONS.OWNER') not null;

alter table organization add day_shift int default 0 not null after name;
