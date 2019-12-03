################################################
# Happy s Surveys + Votes
# Demo team only
# Sprint pattern: '%%TEAM%% Sprint %%LAST+1%%'
################################################

USE `team_happiness` ;

delete from `team_happiness`.`vote` where survey_id >= 900 and survey_id <= 909;
delete from `team_happiness`.`survey` where team_id = 9;
delete from `team_happiness`.`team` where team_id = 9;
commit;

INSERT INTO `team_happiness`.`team` (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (9, 'Happy\'s',  uuid(), 1, '%%TEAM%% Sprint %%LAST+1%%');
commit;

INSERT INTO `team_happiness`.`survey` (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`)
VALUES
       (900, 'Happy\'s Sprint 12', 9, uuid(), true, true),
       (901, 'Happy\'s Sprint 13', 9, uuid(), true, true),
       (902, 'Happy\'s Sprint 14', 9, uuid(), true, true),
       (903, 'Happy\'s Sprint 15', 9, uuid(), true, true),
       (904, 'Happy\'s Sprint 16', 9, uuid(), true, true),
       (905, 'Happy\'s Sprint 17', 9, uuid(), true, true),
       (906, 'Happy\'s Sprint 18', 9, uuid(), true, true),
       (907, 'Happy\'s Sprint 19', 9, uuid(), true, true),
       (908, 'Happy\'s Sprint 20', 9, uuid(), true, true),
       (909, 'Happy\'s Sprint 21', 9, uuid(), true, true);
commit;

INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 1
    (900, 4),
    (900, 4),
    (900, 3),
    (900, 3),
    (900, 3),
    (900, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 2
    (901, 4),
    (901, 4),
    (901, 4),
    (901, 3),
    (901, 3),
    (901, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 3
    (902, 5),
    (902, 4),
    (902, 4),
    (902, 4),
    (902, 3),
    (902, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 4
    (903, 4),
    (903, 4),
    (903, 4),
    (903, 3),
    (903, 3),
    (903, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 5, +1 dev
    (904, 4),
    (904, 4),
    (904, 4),
    (904, 4),
    (904, 3),
    (904, 3),
    (904, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 6
    (905, 5),
    (905, 4),
    (905, 4),
    (905, 4),
    (905, 3),
    (905, 3),
    (905, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 7
    (906, 5),
    (906, 5),
    (906, 4),
    (906, 4),
    (906, 3),
    (906, 3),
    (906, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 8
    (907, 5),
    (907, 4),
    (907, 4),
    (907, 4),
    (907, 3),
    (907, 3),
    (907, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 9
    (908, 5),
    (908, 4),
    (908, 4),
    (908, 4),
    (908, 4),
    (908, 3),
    (908, 3);
INSERT INTO `team_happiness`.`vote` (`survey_id`, `happiness`)
VALUES # SP 10
    (909, 5),
    (909, 5),
    (909, 4),
    (909, 4),
    (909, 4),
    (909, 3),
    (909, 2);

COMMIT;
