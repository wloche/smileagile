USE `team_happiness` ;

alter table `team` add column `chart_filename` varchar(255) null after `survey_pattern`;
