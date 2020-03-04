USE `team_happiness` ;

--alter table `team` add column `chart_filename` varchar(255) null after `survey_pattern`;

alter table team add picture_name varchar(48) null after name;
create unique index team_picture_name_uindex on team (picture_name);