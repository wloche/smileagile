USE `team_happiness` ;

update `team` set `survey_pattern` = 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%';
commit;
