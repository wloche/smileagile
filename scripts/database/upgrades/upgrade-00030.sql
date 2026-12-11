USE `team_happiness` ;

-- The MCP access log by date: its purge past a year (at each entry logged), the access log page's dates filters
CREATE INDEX `mcp_access_log_created_IDX` ON `team_happiness`.`mcp_access_log` (`created_on` ASC);

update setting set value = 30, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
