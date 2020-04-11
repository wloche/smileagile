USE `team_happiness` ;

alter table survey add survey_wording int default 0 not null after team_id;
