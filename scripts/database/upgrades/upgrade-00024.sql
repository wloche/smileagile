USE `team_happiness` ;

-- The directory reviewer (Anthropic's software directory): its account and its sample data, a copy of the demo
-- department. The script itself (replayable: also run by hand to reset the copy after a review), with `source`: relative
-- to the app's root, where .ebextensions/24_update_database.sh runs the upgrades
source scripts/database/datatest_organization_directory-review.sql

update setting set value = 24, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
