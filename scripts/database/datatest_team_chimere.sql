USE `team_happiness` ;
-- The accents: the client's text as UTF-8
SET NAMES utf8mb4;

-- The demo team "Chimère" (French): 15 people, a survey every 2 weeks, the week after Phoenix's, 45 surveys (Christmas,
-- Easter and August skipped); two blocks: the developers very happy, the support very unhappy, the comments say why.
-- Part of the demo department "Mythical Creatures", with Phoenix and Griffin.
-- Owned by the first administrator. Replayable: the previous copy, if any, is deleted first (found by its uuid),
-- its departments' links too (datatest_organization_mythical-creatures.sql links it again).

-- The previous copy, if any
set @chimere = (select team_id from team where uuid = 'demo0chimere000000000000000000000000');
delete from organization_team where team_id = @chimere;
delete from vote where survey_id in (select survey_id from survey where team_id = @chimere);
delete from survey where team_id = @chimere;
delete from ownership where team_id = @chimere;
delete from team where team_id = @chimere;

-- The owner: the first administrator; no administrator (an empty database): no owner, nothing fails
set @owner = (select min(user_id) from role where role = 'USERS.ADMIN');
insert into team (user_id, uuid, name, survey_pattern, survey_wording)
    values (@owner, 'demo0chimere000000000000000000000000', 'Chimère', '%%TEAM%% Sprint %%LAST+1%%', 0);
set @chimere = LAST_INSERT_ID();
insert into ownership (user_id, resource, team_id) select @owner, 'teams', @chimere from dual where @owner is not null;

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000100000000000000000000', 'Chimère Sprint 1', 1, 1, @chimere, '2024-10-09');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, NULL),
    (@survey, 0, NULL),
    (@survey, 4, NULL),
    (@survey, 4, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000200000000000000000000', 'Chimère Sprint 2', 1, 1, @chimere, '2024-10-23');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 4, NULL),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000300000000000000000000', 'Chimère Sprint 3', 1, 1, @chimere, '2024-11-06');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 0, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000400000000000000000000', 'Chimère Sprint 4', 1, 1, @chimere, '2024-11-20');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 4, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 0, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000500000000000000000000', 'Chimère Sprint 5', 1, 1, @chimere, '2024-12-04');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 1, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000600000000000000000000', 'Chimère Sprint 6', 1, 1, @chimere, '2024-12-18');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, NULL),
    (@survey, 5, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, NULL),
    (@survey, 1, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000700000000000000000000', 'Chimère Sprint 7', 1, 1, @chimere, '2025-01-15');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, NULL),
    (@survey, 5, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000800000000000000000000', 'Chimère Sprint 8', 1, 1, @chimere, '2025-01-29');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 0, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere000900000000000000000000', 'Chimère Sprint 9', 1, 1, @chimere, '2025-02-12');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001000000000000000000000', 'Chimère Sprint 10', 1, 1, @chimere, '2025-02-26');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001100000000000000000000', 'Chimère Sprint 11', 1, 1, @chimere, '2025-03-12');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001200000000000000000000', 'Chimère Sprint 12', 1, 1, @chimere, '2025-03-26');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'Fier de ce qu''on a livré.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001300000000000000000000', 'Chimère Sprint 13', 1, 1, @chimere, '2025-04-09');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, 'Les revues de code sont efficaces.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001400000000000000000000', 'Chimère Sprint 14', 1, 1, @chimere, '2025-05-07');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 0, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, NULL),
    (@survey, 5, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001500000000000000000000', 'Chimère Sprint 15', 1, 1, @chimere, '2025-05-21');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Bon sprint, objectifs atteints.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001600000000000000000000', 'Chimère Sprint 16', 1, 1, @chimere, '2025-06-04');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001700000000000000000000', 'Chimère Sprint 17', 1, 1, @chimere, '2025-06-18');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001800000000000000000000', 'Chimère Sprint 18', 1, 1, @chimere, '2025-07-02');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 5, NULL),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere001900000000000000000000', 'Chimère Sprint 19', 1, 1, @chimere, '2025-07-16');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, NULL),
    (@survey, 0, NULL),
    (@survey, 1, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'Fier de ce qu''on a livré.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002000000000000000000000', 'Chimère Sprint 20', 1, 1, @chimere, '2025-07-30');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002100000000000000000000', 'Chimère Sprint 21', 1, 1, @chimere, '2025-09-10');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002200000000000000000000', 'Chimère Sprint 22', 1, 1, @chimere, '2025-09-24');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 0, NULL),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002300000000000000000000', 'Chimère Sprint 23', 1, 1, @chimere, '2025-10-08');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, NULL),
    (@survey, 4, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002400000000000000000000', 'Chimère Sprint 24', 1, 1, @chimere, '2025-10-22');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 0, NULL),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, NULL),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002500000000000000000000', 'Chimère Sprint 25', 1, 1, @chimere, '2025-11-05');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002600000000000000000000', 'Chimère Sprint 26', 1, 1, @chimere, '2025-11-19');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 4, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002700000000000000000000', 'Chimère Sprint 27', 1, 1, @chimere, '2025-12-03');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 0, NULL),
    (@survey, 5, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002800000000000000000000', 'Chimère Sprint 28', 1, 1, @chimere, '2025-12-17');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 0, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere002900000000000000000000', 'Chimère Sprint 29', 1, 1, @chimere, '2026-01-14');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, NULL),
    (@survey, 5, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003000000000000000000000', 'Chimère Sprint 30', 1, 1, @chimere, '2026-01-28');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 1, NULL),
    (@survey, 5, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003100000000000000000000', 'Chimère Sprint 31', 1, 1, @chimere, '2026-02-11');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003200000000000000000000', 'Chimère Sprint 32', 1, 1, @chimere, '2026-02-25');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 4, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003300000000000000000000', 'Chimère Sprint 33', 1, 1, @chimere, '2026-03-11');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, NULL),
    (@survey, 5, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003400000000000000000000', 'Chimère Sprint 34', 1, 1, @chimere, '2026-03-25');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, NULL),
    (@survey, 5, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 1, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003500000000000000000000', 'Chimère Sprint 35', 1, 1, @chimere, '2026-04-22');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003600000000000000000000', 'Chimère Sprint 36', 1, 1, @chimere, '2026-05-06');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 0, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, NULL),
    (@survey, 5, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003700000000000000000000', 'Chimère Sprint 37', 1, 1, @chimere, '2026-05-20');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003800000000000000000000', 'Chimère Sprint 38', 1, 1, @chimere, '2026-06-03');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 0, NULL),
    (@survey, 0, NULL),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 4, NULL),
    (@survey, 1, NULL),
    (@survey, 5, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere003900000000000000000000', 'Chimère Sprint 39', 1, 1, @chimere, '2026-06-17');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 5, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, NULL),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004000000000000000000000', 'Chimère Sprint 40', 1, 1, @chimere, '2026-07-01');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 0, NULL),
    (@survey, 4, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 4, NULL),
    (@survey, 0, NULL),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, 'Les revues de code sont efficaces.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004100000000000000000000', 'Chimère Sprint 41', 1, 1, @chimere, '2026-07-15');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 4, 'Les revues de code sont efficaces.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004200000000000000000000', 'Chimère Sprint 42', 1, 1, @chimere, '2026-07-29');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 0, 'Encore des astreintes tout le week-end.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 1, NULL),
    (@survey, 1, NULL),
    (@survey, 4, NULL),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004300000000000000000000', 'Chimère Sprint 43', 1, 1, @chimere, '2026-09-09');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, NULL),
    (@survey, 1, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 0, 'On découvre les nouveautés en même temps que les clients.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, NULL);

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004400000000000000000000', 'Chimère Sprint 44', 1, 1, @chimere, '2026-09-23');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Super sprint, la démo s''est très bien passée !'),
    (@survey, 4, 'Bon sprint, objectifs atteints.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 1, NULL),
    (@survey, 1, 'Les devs livrent sans nous prévenir, on éteint les incendies.'),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.');

insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from)
    values ('demo0chimere004500000000000000000000', 'Chimère Sprint 45', 1, 1, @chimere, '2026-10-07');
set @survey = LAST_INSERT_ID();
insert into vote (survey_id, happiness, comment) values
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 1, NULL),
    (@survey, 0, 'Le support croule sous les tickets, personne ne nous écoute.'),
    (@survey, 5, NULL),
    (@survey, 1, 'Aucune visibilité sur la roadmap côté support.'),
    (@survey, 1, 'Trop de tickets, pas assez de monde au support.'),
    (@survey, 4, 'Les revues de code sont efficaces.'),
    (@survey, 4, NULL),
    (@survey, 5, 'Fier de ce qu''on a livré.'),
    (@survey, 5, 'Ambiance géniale chez les devs, on avance vite.'),
    (@survey, 5, 'On a livré la nouvelle API, l''équipe dev est au top.'),
    (@survey, 1, NULL),
    (@survey, 4, NULL);

commit;
