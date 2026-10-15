USE `team_happiness` ;

-- The demo data, the same in dev and production: the department "Mythical Creatures" and its teams Phoenix, Griffin and
-- Chimère. The scripts themselves (replayable, also run by hand in dev), with `source`: relative to the app's root, where
-- .ebextensions/24_update_database.sh runs the upgrades
source scripts/database/datatest_team_phoenix.sql
source scripts/database/datatest_team_griffin.sql
source scripts/database/datatest_team_chimere.sql
source scripts/database/datatest_organization_mythical-creatures.sql

update setting set value = 22, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
