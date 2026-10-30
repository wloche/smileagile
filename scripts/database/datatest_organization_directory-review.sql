USE `team_happiness` ;

-- The directory reviewer's sample data (Anthropic's software directory): a copy of the demo department "Mythical
-- Creatures" and its teams Phoenix, Griffin and Chimère, owned by the reviewer's account, so the write tools tried on it
-- (create, close, reopen a survey, a chart link) leave the public demo as it is. Copied from the demo's rows (run
-- datatest_team_*.sql and datatest_organization_mythical-creatures.sql first), never written twice: the copy's uuids are
-- the demo's, `demo0` turned into `demo1`.
-- Replayable, also to reset the copy after a review: the previous copy, and all the reviewer added to it (surveys,
-- votes, chart links), is deleted first; the account is kept, its password and its AI connections too.

-- The reviewer: an active account, a Scrum Master and a department owner (no administrator role), created without a
-- password: the maintainer sets it ("Forgot password": the email lands in the service's mailbox) and gives it in the
-- directory's submission form only, never here
insert into user (email, uuid, api_key, firstname, lastname, language, hash, is_active, is_email_validated, validated_on)
    select 'smileagile.io+directory-review@gmail.com', uuid(), uuid(), 'Directory', 'Reviewer', 'en', '###', 1, 1, NOW()
    from dual where not exists (select 1 from user where email = 'smileagile.io+directory-review@gmail.com');
set @reviewer = (select user_id from user where email = 'smileagile.io+directory-review@gmail.com');
insert ignore into role (user_id, role) values (@reviewer, 'TEAMS.OWNER'), (@reviewer, 'ORGANIZATIONS.OWNER');

-- The previous copy, if any (the temporary tables of a replay stopped by an error, in the same session, dropped first)
drop temporary table if exists review_team, review_organization;
create temporary table review_team as select team_id from team where uuid like 'demo1%';
create temporary table review_organization as select organization_id from organization where uuid like 'demo1%';
delete from organization_team where team_id in (select team_id from review_team)
                                 or organization_id in (select organization_id from review_organization);
delete from token where team_id in (select team_id from review_team)
                     or organization_id in (select organization_id from review_organization);
delete from ownership where team_id in (select team_id from review_team)
                         or organization_id in (select organization_id from review_organization);
delete from vote where survey_id in (select survey_id from survey where team_id in (select team_id from review_team));
delete from survey where team_id in (select team_id from review_team);
delete from teammate where team_id in (select team_id from review_team);
delete from team where team_id in (select team_id from review_team);
delete from organization where organization_id in (select organization_id from review_organization);
drop temporary table review_team;
drop temporary table review_organization;

-- The teams, their surveys (the demo's only, not the ones added since), their votes and comments
insert into team (user_id, uuid, name, survey_pattern, survey_wording)
    select @reviewer, concat('demo1', substring(uuid, 6)), name, survey_pattern, survey_wording
    from team where uuid in ('demo0phoenix000000000000000000000000', 'demo0griffin000000000000000000000000', 'demo0chimere000000000000000000000000')
                and @reviewer is not null;
insert into ownership (user_id, resource, team_id)
    select @reviewer, 'teams', team_id from team where uuid like 'demo1%' and @reviewer is not null;
insert into survey (uuid, name, is_anonymous, is_closed, team_id, valid_from, valid_to, created_on)
    select concat('demo1', substring(s.uuid, 6)), s.name, s.is_anonymous, s.is_closed, copy.team_id, s.valid_from, s.valid_to, s.created_on
    from survey s
        join team demo on demo.team_id = s.team_id
        join team copy on copy.uuid = concat('demo1', substring(demo.uuid, 6))
    where s.uuid like 'demo0%';
insert into vote (survey_id, happiness, comment, created_on)
    select copy.survey_id, v.happiness, v.comment, v.created_on
    from vote v
        join survey s on s.survey_id = v.survey_id
        join survey copy on copy.uuid = concat('demo1', substring(s.uuid, 6))
    where s.uuid like 'demo0%'
    order by v.vote_id;

-- The department, as the demo's (its periods, its day shift)
insert into organization (user_id, uuid, name, day_shift, aggregated_weeks)
    select @reviewer, concat('demo1', substring(uuid, 6)), name, day_shift, aggregated_weeks
    from organization where uuid = 'demo0mythical-creatures0000000000000' and @reviewer is not null;
insert into ownership (user_id, resource, organization_id)
    select @reviewer, 'organizations', organization_id from organization where uuid like 'demo1%' and @reviewer is not null;
insert into organization_team (organization_id, team_id)
    select o.organization_id, t.team_id from organization o, team t where o.uuid like 'demo1%' and t.uuid like 'demo1%';

commit;
