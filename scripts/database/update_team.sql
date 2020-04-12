USE `team_happiness` ;

alter table team add survey_wording int default 0 not null after chart_filename;
