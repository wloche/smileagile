################################################
# Grumpy s Surveys + Votes
# Demo team only
# Sprint pattern: 'Sprint %%LAST+1%% %%TEAM%%'
################################################

USE `team_happiness` ;

delete from vote where survey_id in (select survey_id from survey where team_id = 8);
delete from survey where team_id = 8;
delete from ownership where team_id = 8;
delete from team where team_id = 8;
commit;

INSERT INTO team (`team_id`, `name`, `uuid`, `user_id`, `survey_pattern`) VALUES (8, 'Grumpy''s',  uuid(), 8, 'Sprint %%LAST+1%% %%TEAM%%');
commit;

insert into ownership (`resource`, `team_id`, `user_id`) values ('teams', 8, 8);
commit;

INSERT INTO survey (`survey_id`, `name`, `team_id`, `uuid`, `is_anonymous`, `is_closed`)
VALUES
       (800, 'Sprint 1 Grumpy''s', 8, uuid(), true, true),
       (801, 'Sprint 2 Grumpy''s', 8, uuid(), true, true),
       (802, 'Sprint 3 Grumpy''s', 8, uuid(), true, true),
       (803, 'Sprint 4 Grumpy''s', 8, uuid(), true, true),
       (804, 'Sprint 5 Grumpy''s', 8, uuid(), true, true),
       (805, 'Sprint 6 Grumpy''s', 8, uuid(), true, true),
       (806, 'Sprint 7 Grumpy''s', 8, uuid(), true, true);
#        (707, 'Sprint 2019 WK40 Grumpy''s', 8, uuid(), true, true),
#        (708, 'Sprint 2019 WK42 Grumpy''s', 8, uuid(), true, true),
#        (709, 'Sprint 2019 WK44 Grumpy''s', 8, uuid(), true, true);
commit;

INSERT INTO vote (`survey_id`, `happiness`)
VALUES # SP 1 (team of 10)
    (800, 5),
    (800, 4),
    (800, 4),
    (800, 4),
    (800, 4),
    (800, 3),
    (800, 3),
    (800, 3),
    (800, 2);
INSERT INTO vote (`survey_id`, `happiness`)
VALUES # SP 2 (hearing about team reshuffle)
    (801, 4),
    (801, 4),
    (801, 4),
    (801, 4),
    (801, 3),
    (801, 3),
    (801, 3),
    (801, 3),
    (801, 2);
INSERT INTO vote (`survey_id`, `happiness`, `comment`)
VALUES # SP 3
    (802, 4, ''),
    (802, 4, ''),
    (802, 4, ''),
    (802, 3, ''),
    (802, 3, ''),
    (802, 3, ''),
    (802, 3, ''),
    (802, 2, 'Not the expected progress due to infrastructure impediments  :('),
    (802, 2, '');
INSERT INTO vote (`survey_id`, `happiness`, `comment`)
VALUES # SP 4 (-2 devs)
    (803, 4, 'I feel safer and happier WFH'),
    (803, 3, 'Met our sprint commitments!'),
    (803, 3, ''),
    (803, 3, ''),
    (803, 2, ''),
    (803, 2, ''),
    (803, 2, ''),
    (803, 1, '');
INSERT INTO vote (`survey_id`, `happiness`, `comment`)
VALUES # SP 5 (still shocked of team re-assignment)
    (804, 3, ''),
    (804, 3, '- Making great progress in completing the platform migration, \n- Not blocked by any UI components'),
    (804, 3, ''),
    (804, 2, ''),
    (804, 2, ''),
    (804, 2, ''),
    (804, 2, '');
INSERT INTO vote (`survey_id`, `happiness`)
VALUES # SP 6
    (805, 3),
    (805, 3),
    (805, 3),
    (805, 2),
    (805, 2),
    (805, 2),
    (805, 1);
INSERT INTO vote (`survey_id`, `happiness`)
VALUES # SP 7 (new dev is happy!)
    (806, 5),
    (806, 3),
    (806, 3),
    (806, 3),
    (806, 3),
    (806, 2),
    (806, 2);
# INSERT INTO vote (`survey_id`, `happiness`)
# VALUES # SP 8
#     (807, 4),
#     (807, 3),
#     (807, 2),
#     (807, 2),
#     (807, 2),
#     (807, 2);
# INSERT INTO vote (`survey_id`, `happiness`)
# VALUES # SP 9
#     (808, 4),
#     (808, 3),
#     (808, 3),
#     (808, 3),
#     (808, 2),
#     (808, 2);
# INSERT INTO vote (`survey_id`, `happiness`)
# VALUES # SP 10
#     (809, 3),
#     (809, 3),
#     (809, 3),
#     (809, 3),
#     (809, 3),
#     (809, 2);

COMMIT;
