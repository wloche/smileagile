################################################
# Undecided's Surveys + Votes
# Demo team only
# Sprint pattern: 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%'
################################################

USE `team_happiness` ;

delete from `team_happiness`.`vote` where survey_id >= 700 and survey_id <= 709;
delete from `team_happiness`.`survey` where team_id = 7;
delete from `team_happiness`.`team` where team_id = 7;
commit;

INSERT INTO `team_happiness`.`team` (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (7, 'Undecided',  uuid(), 1, 'Sprint %%YEAR%% WK%%LAST+2%% %%TEAM%%');
commit;

INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`)
VALUES
       (700, 'Sprint 2019 WK26 Undecided', 7, uuid(), true, true),
       (701, 'Sprint 2019 WK28 Undecided', 7, uuid(), true, true),
       (702, 'Sprint 2019 WK30 Undecided', 7, uuid(), true, true),
       (703, 'Sprint 2019 WK32 Undecided', 7, uuid(), true, true),
       (704, 'Sprint 2019 WK34 Undecided', 7, uuid(), true, true),
       (705, 'Sprint 2019 WK36 Undecided', 7, uuid(), true, true),
       (706, 'Sprint 2019 WK38 Undecided', 7, uuid(), true, true),
       (707, 'Sprint 2019 WK40 Undecided', 7, uuid(), true, true),
       (708, 'Sprint 2019 WK42 Undecided', 7, uuid(), true, true),
       (709, 'Sprint 2019 WK44 Undecided', 7, uuid(), true, true);
commit;

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 1
    (700, 5),
    (700, 4),
    (700, 4),
    (700, 4),
    (700, 3),
    (700, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 2
    (701, 4),
    (701, 4),
    (701, 3),
    (701, 3),
    (701, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 3
    (702, 4),
    (702, 4),
    (702, 4),
    (702, 3),
    (702, 3),
    (702, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 4
    (703, 4),
    (703, 3),
    (703, 3),
    (703, 2),
    (703, 2),
    (703, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 5
    (704, 4),
    (704, 4),
    (704, 3),
    (704, 3),
    (704, 3),
    (704, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 6
    (705, 4),
    (705, 3),
    (705, 3),
    (705, 3),
    (705, 3),
    (705, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 7
    (706, 4),
    (706, 4),
    (706, 4),
    (706, 3),
    (706, 3),
    (706, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 8
    (707, 4),
    (707, 3),
    (707, 2),
    (707, 2),
    (707, 2),
    (707, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 9
    (708, 4),
    (708, 3),
    (708, 3),
    (708, 3),
    (708, 2),
    (708, 2);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 10
    (709, 3),
    (709, 3),
    (709, 3),
    (709, 3),
    (709, 3),
    (709, 2);

COMMIT;
