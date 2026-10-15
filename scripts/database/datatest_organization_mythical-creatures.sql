USE `team_happiness` ;

-- The demo department "Mythical Creatures": the teams Phoenix, Griffin and Chimère (datatest_team_phoenix.sql,
-- datatest_team_griffin.sql, datatest_team_chimere.sql: run them first). The same data everywhere (dev, production) to
-- compare the department's morale page, cards and chart. Owned by the first administrator. Replayable: the previous copy,
-- if any, is deleted first (found by its uuid).

-- The previous copy, if any
set @organization = (select organization_id from organization where uuid = 'demo0mythical-creatures0000000000000');
delete from organization_team where organization_id = @organization;
delete from organization where organization_id = @organization;

set @owner = (select min(user_id) from role where role = 'USERS.ADMIN');
-- The department: 2 weeks per period (Phoenix and Chimère alternate), a day shift of 2 (the Wednesdays' surveys in
-- their sprint's week)
insert into organization (user_id, uuid, name, day_shift, aggregated_weeks)
    select @owner, 'demo0mythical-creatures0000000000000', 'Mythical Creatures', 2, 2 from dual where @owner is not null;
set @organization = LAST_INSERT_ID();
insert into organization_team (organization_id, team_id)
    select @organization, team_id from team where uuid in ('demo0phoenix000000000000000000000000', 'demo0griffin000000000000000000000000', 'demo0chimere000000000000000000000000') and @owner is not null;

commit;
