USE `team_happiness` ;

-- user.api_key dropped: written at the sign-up, never read (the personal access tokens authenticate the API and the
-- MCP server). Its index `api_key_UNIQUE` was on uuid, a copy of `uuid_UNIQUE`: dropped too
ALTER TABLE `team_happiness`.`user`
    DROP INDEX `api_key_UNIQUE`,
    DROP COLUMN `api_key`;

update setting set value = 28, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
