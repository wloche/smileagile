USE `team_happiness` ;

-- The demo team "Griffin": a survey every 3 weeks, 10 surveys (Easter and the summer skipped), 0 to 8 votes, an average around 3.
-- Part of the demo department "Mythical Creatures", with Phoenix and Chimère.
-- Owned by the first administrator. Replayable: the previous copy, if any, is deleted first (found by its uuid),
-- its departments' links too (datatest_organization_mythical-creatures.sql links it again).

-- The previous copy, if any
set @griffin = (select team_id from team where uuid = 'demo0griffin000000000000000000000000');
delete from organization_team where team_id = @griffin;
delete from vote where survey_id in (select survey_id from survey where team_id = @griffin);
delete from survey where team_id = @griffin;
delete from ownership where team_id = @griffin;
delete from team where team_id = @griffin;

-- The owner: the first administrator; no administrator (an empty database): no owner, nothing fails
set @owner = (select min(user_id) from role where role = 'USERS.ADMIN');
insert into team (user_id, uuid, name, survey_pattern, survey_wording)
    values (@owner, 'demo0griffin000000000000000000000000', 'Griffin', '%%TEAM%% Sprint %%LAST+1%%', 0);
set @griffin = LAST_INSERT_ID();
insert into ownership (user_id, resource, team_id) select @owner, 'teams', @griffin from dual where @owner is not null;

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000100000000000000000000', 'Griffin Sprint 1', 1, 1, @griffin, '2026-02-11');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Finally some time for the tech debt!'),
    (@survey, 3, 'A bit too many meetings.'),
    (@survey, 5, 'Smooth release, great teamwork.'),
    (@survey, 2, 'Scope creep again mid-sprint.'),
    (@survey, 4, 'Good sprint, clear goals.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000200000000000000000000', 'Griffin Sprint 2', 1, 1, @griffin, '2026-03-04');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, 'A bit too many meetings.'),
    (@survey, 3, 'A bit too many meetings.'),
    (@survey, 3, 'OK sprint, nothing special.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000300000000000000000000', 'Griffin Sprint 3', 1, 1, @griffin, '2026-03-25');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, NULL),
    (@survey, 4, 'Good sprint, clear goals.'),
    (@survey, 3, NULL),
    (@survey, 2, NULL),
    (@survey, 3, 'OK sprint, nothing special.'),
    (@survey, 2, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000400000000000000000000', 'Griffin Sprint 4', 1, 1, @griffin, '2026-05-06');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000500000000000000000000', 'Griffin Sprint 5', 1, 1, @griffin, '2026-05-27');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'Smooth release, great teamwork.'),
    (@survey, 3, 'OK sprint, nothing special.'),
    (@survey, 3, 'OK sprint, nothing special.'),
    (@survey, 5, 'Smooth release, great teamwork.'),
    (@survey, 2, 'Waiting on the other team blocked us for days.'),
    (@survey, 2, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000600000000000000000000', 'Griffin Sprint 6', 1, 1, @griffin, '2026-06-17');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 2, 'Scope creep again mid-sprint.'),
    (@survey, 2, 'Waiting on the other team blocked us for days.'),
    (@survey, 4, 'Good sprint, clear goals.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000700000000000000000000', 'Griffin Sprint 7', 1, 1, @griffin, '2026-07-08');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'The deadline was unrealistic.'),
    (@survey, 2, 'Scope creep again mid-sprint.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000800000000000000000000', 'Griffin Sprint 8', 1, 1, @griffin, '2026-08-19');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, 'OK sprint, nothing special.'),
    (@survey, 5, 'Smooth release, great teamwork.'),
    (@survey, 5, 'Finally some time for the tech debt!'),
    (@survey, 4, 'The pairing sessions helped a lot.'),
    (@survey, 2, 'Waiting on the other team blocked us for days.'),
    (@survey, 2, 'Scope creep again mid-sprint.'),
    (@survey, 2, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin000900000000000000000000', 'Griffin Sprint 9', 1, 1, @griffin, '2026-09-09');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, 'A bit too many meetings.'),
    (@survey, 2, 'Scope creep again mid-sprint.'),
    (@survey, 2, 'Waiting on the other team blocked us for days.'),
    (@survey, 3, 'A bit too many meetings.'),
    (@survey, 5, 'Finally some time for the tech debt!');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0griffin001000000000000000000000', 'Griffin Sprint 10', 1, 1, @griffin, '2026-09-30');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, NULL),
    (@survey, 4, 'Good sprint, clear goals.'),
    (@survey, 4, 'The pairing sessions helped a lot.'),
    (@survey, 3, NULL),
    (@survey, 2, 'Waiting on the other team blocked us for days.'),
    (@survey, 4, 'Good sprint, clear goals.');

commit;
