USE `team_happiness` ;

alter table role modify role enum('GUEST', 'USERS.ADMIN', 'TEAMS.ADMIN', 'TEAMS.OWNER', 'ORGANIZATIONS.ADMIN', 'ORGANIZATIONS.OWNER', 'ADMIN') not null;
