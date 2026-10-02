USE `team_happiness` ;

-- #925: the team of an MCP access, f.e. a public chart link created or revoked (no survey)
ALTER TABLE `team_happiness`.`mcp_access_log`
    ADD COLUMN `team_id` INT NULL AFTER `survey_id`,
    ADD CONSTRAINT mcp_access_log_team_FK
        FOREIGN KEY (team_id) REFERENCES `team`(`team_id`) ON DELETE CASCADE;

update setting set value = 17, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
