USE `team_happiness` ;

-- #921: personal access tokens (MCP server). Only the SHA-256 hash of a token is stored.
CREATE TABLE `team_happiness`.`api_token` (
    `api_token_id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `token_prefix` VARCHAR(16) NOT NULL,
    `scope` ENUM('read', 'write') NOT NULL DEFAULT 'read',

    `expires_on` DATETIME NOT NULL,
    `last_used_on` DATETIME,
    `revoked_on` DATETIME,

    `rate_window_start` DATETIME,
    `rate_window_count` INT NOT NULL DEFAULT 0,

    `created_on` DATETIME NOT NULL  DEFAULT NOW(),
    `updated_on` DATETIME NOT NULL  DEFAULT NOW(),

    PRIMARY KEY (`api_token_id`),
    UNIQUE INDEX `token_hash_UNIQUE` (`token_hash` ASC),
    INDEX `api_token_user_IDX` (`user_id` ASC),

    constraint api_token_user_FK
        FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

update setting set value = 15, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
