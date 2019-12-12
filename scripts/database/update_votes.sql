USE `team_happiness` ;
delete `team_happiness`.vote where survey_id in (333, 337, 338, 339);
delete `team_happiness`.survey where survey_id in (333, 337, 338, 339);
commit ;
