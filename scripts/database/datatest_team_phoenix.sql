USE `team_happiness` ;

-- The demo team "Phoenix": 19 closed sprints, 123 votes and their comments, a good start, a dip around a
-- hard release, a recovery. The same data everywhere (dev, production) to compare the morale page and its chart.
-- Owned by the first administrator. Replayable: the team, if any, is deleted first (found by its uuid), its departments'
-- links too (datatest_organization_mythical-creatures.sql links it again).

-- The previous copy, if any
set @phoenix = (select team_id from team where uuid = 'demo0phoenix000000000000000000000000');
delete from organization_team where team_id = @phoenix;
delete from vote where survey_id in (select survey_id from survey where team_id = @phoenix);
delete from survey where team_id = @phoenix;
delete from ownership where team_id = @phoenix;
delete from team where team_id = @phoenix;

-- The team, its owner: the first administrator
set @owner = (select min(user_id) from role where role = 'USERS.ADMIN');
insert into team (user_id, uuid, name, survey_pattern, survey_wording)
    values (@owner, 'demo0phoenix000000000000000000000000', 'Phoenix', '%%TEAM%% Sprint %%LAST+1%%', 0);
set @phoenix = LAST_INSERT_ID();
-- No administrator (an empty database): the team without an owner, the upgrade doesn't fail
insert into ownership (user_id, resource, team_id) select @owner, 'teams', @phoenix from dual where @owner is not null;

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix100000000000000000000000', 'Phoenix Sprint 10', 1, 1, @phoenix, '2026-01-21');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 4, 'The new CI pipeline saves us time.'),
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 5, 'Best sprint in a while!'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 3, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix110000000000000000000000', 'Phoenix Sprint 11', 1, 1, @phoenix, '2026-02-04');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 5, 'Great demo, the client loved it.'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 3, NULL),
    (@survey, 4, 'Smooth sprint, good focus.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix120000000000000000000000', 'Phoenix Sprint 12', 1, 1, @phoenix, '2026-02-18');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 4, NULL),
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 5, 'Great demo, the client loved it.'),
    (@survey, 4, 'Smooth sprint, good focus.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix130000000000000000000000', 'Phoenix Sprint 13', 1, 1, @phoenix, '2026-03-04');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 3, NULL),
    (@survey, 4, NULL),
    (@survey, 2, 'Unclear priorities this sprint.'),
    (@survey, 3, NULL),
    (@survey, 4, 'The new CI pipeline saves us time.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix140000000000000000000000', 'Phoenix Sprint 14', 1, 1, @phoenix, '2026-03-18');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, 'Release pressure, long days.'),
    (@survey, 3, NULL),
    (@survey, 2, 'Release pressure, long days.'),
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 1, 'Weekend work again before the release.'),
    (@survey, 3, NULL),
    (@survey, 2, 'Unclear priorities this sprint.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix150000000000000000000000', 'Phoenix Sprint 15', 1, 1, @phoenix, '2026-04-01');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Weekend work again before the release.'),
    (@survey, 2, 'Release pressure, long days.'),
    (@survey, 2, 'Unclear priorities this sprint.'),
    (@survey, 0, 'Exhausted, we need a break.'),
    (@survey, 3, NULL),
    (@survey, 2, 'Release pressure, long days.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix160000000000000000000000', 'Phoenix Sprint 16', 1, 1, @phoenix, '2026-04-15');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, 'Release pressure, long days.'),
    (@survey, 3, NULL),
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 2, 'Unclear priorities this sprint.'),
    (@survey, 4, NULL),
    (@survey, 3, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix170000000000000000000000', 'Phoenix Sprint 17', 1, 1, @phoenix, '2026-04-29');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 3, NULL),
    (@survey, 2, 'Release pressure, long days.'),
    (@survey, 4, 'Smooth sprint, good focus.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix180000000000000000000000', 'Phoenix Sprint 18', 1, 1, @phoenix, '2026-05-13');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 3, NULL),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 5, 'Best sprint in a while!'),
    (@survey, 3, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix190000000000000000000000', 'Phoenix Sprint 19', 1, 1, @phoenix, '2026-05-27');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, 'Fine, but too many context switches.'),
    (@survey, 4, 'Smooth sprint, good focus.'),
    (@survey, 4, 'The new CI pipeline saves us time.'),
    (@survey, 3, NULL),
    (@survey, 4, 'The new CI pipeline saves us time.'),
    (@survey, 5, 'Great demo, the client loved it.'),
    (@survey, 4, 'The new CI pipeline saves us time.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix000000000000000000000000', 'Phoenix Sprint 20', 1, 1, @phoenix, '2026-06-10');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 4, NULL),
    (@survey, 3, NULL),
    (@survey, 2, 'Too many meetings.'),
    (@survey, 4, 'Good sprint, the refinement paid off.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix010000000000000000000000', 'Phoenix Sprint 21', 1, 1, @phoenix, '2026-06-24');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, 'Good sprint, the refinement paid off.'),
    (@survey, 5, 'Pairing with the new joiner was a blast.'),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 2, 'Too many meetings.'),
    (@survey, 3, NULL),
    (@survey, 4, 'Fewer interruptions this time.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix020000000000000000000000', 'Phoenix Sprint 22', 1, 1, @phoenix, '2026-07-08');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, 'The scope changed twice during the sprint.'),
    (@survey, 3, NULL),
    (@survey, 3, 'OK sprint, a few blockers on the API.'),
    (@survey, 4, NULL),
    (@survey, 2, 'The scope changed twice during the sprint.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix030000000000000000000000', 'Phoenix Sprint 23', 1, 1, @phoenix, '2026-07-22');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!'),
    (@survey, 3, NULL),
    (@survey, 3, 'OK sprint, a few blockers on the API.'),
    (@survey, 4, 'Good sprint, the refinement paid off.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix040000000000000000000000', 'Phoenix Sprint 24', 1, 1, @phoenix, '2026-08-05');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Production incident ate half the sprint.'),
    (@survey, 2, 'Too many meetings.'),
    (@survey, 3, NULL),
    (@survey, 3, NULL),
    (@survey, 2, 'The scope changed twice during the sprint.'),
    (@survey, 0, 'Burned out, overtime again.'),
    (@survey, 2, 'The scope changed twice during the sprint.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix050000000000000000000000', 'Phoenix Sprint 25', 1, 1, @phoenix, '2026-08-19');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 3, NULL),
    (@survey, 4, NULL),
    (@survey, 4, 'Good sprint, the refinement paid off.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!'),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 3, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix060000000000000000000000', 'Phoenix Sprint 26', 1, 1, @phoenix, '2026-09-02');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Good sprint, the refinement paid off.'),
    (@survey, 5, 'Pairing with the new joiner was a blast.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!'),
    (@survey, 4, NULL),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!'),
    (@survey, 3, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix070000000000000000000000', 'Phoenix Sprint 27', 1, 1, @phoenix, '2026-09-16');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 2, 'The scope changed twice during the sprint.'),
    (@survey, 3, NULL),
    (@survey, 4, 'Good sprint, the refinement paid off.'),
    (@survey, 4, NULL),
    (@survey, 3, 'OK sprint, a few blockers on the API.'),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 1, 'Production incident ate half the sprint.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0phoenix080000000000000000000000', 'Phoenix Sprint 28', 1, 1, @phoenix, '2026-09-30');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'Pairing with the new joiner was a blast.'),
    (@survey, 5, 'Pairing with the new joiner was a blast.'),
    (@survey, 3, NULL),
    (@survey, 4, 'Fewer interruptions this time.'),
    (@survey, 5, 'Shipped the release a day early, great teamwork!'),
    (@survey, 4, NULL);


commit;
