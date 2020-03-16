USE `team_happiness` ;

alter table team add picture_name varchar(48) null after name;
create unique index team_picture_name_uindex on team (picture_name);