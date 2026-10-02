USE `team_happiness` ;

-- #923: access log of the MCP server, f.e. every read of the vote comments
CREATE TABLE `team_happiness`.`mcp_access_log` (
    `mcp_access_log_id` INT NOT NULL AUTO_INCREMENT,
    `api_token_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `tool` VARCHAR(64) NOT NULL,
    `survey_id` INT,

    `created_on` DATETIME NOT NULL  DEFAULT NOW(),

    PRIMARY KEY (`mcp_access_log_id`),
    INDEX `mcp_access_log_user_IDX` (`user_id` ASC, `created_on` ASC),

    constraint mcp_access_log_api_token_FK
        FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE,
    constraint mcp_access_log_user_FK
        FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE,
    constraint mcp_access_log_survey_FK
        FOREIGN KEY (survey_id) REFERENCES `survey`(`survey_id`) ON DELETE CASCADE
);

update setting set value = 16, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
