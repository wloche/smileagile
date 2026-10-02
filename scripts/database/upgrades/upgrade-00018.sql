USE `team_happiness` ;

-- #926: OAuth 2.1 for the web connectors (claude.ai, ChatGPT...)

-- Clients registered dynamically (RFC 7591): public clients, no secret
CREATE TABLE `team_happiness`.`oauth_client` (
    `client_id` VARCHAR(64) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `redirect_uris` TEXT NOT NULL,
    `created_ip` VARCHAR(45),

    `created_on` DATETIME NOT NULL  DEFAULT NOW(),

    PRIMARY KEY (`client_id`),
    INDEX `oauth_client_created_IDX` (`created_ip` ASC, `created_on` ASC)
);

-- A user's consent to a client: a row of api_token (same user, scope, revocation, rate limit and access log as the
-- personal access tokens), without a usable token value
ALTER TABLE `team_happiness`.`api_token`
    ADD COLUMN `oauth_client_id` VARCHAR(64) NULL AFTER `scope`,
    ADD CONSTRAINT api_token_oauth_client_FK
        FOREIGN KEY (oauth_client_id) REFERENCES `oauth_client`(`client_id`) ON DELETE CASCADE;

-- The codes and tokens issued for a consent (api_token_id), so they can be revoked
CREATE TABLE `team_happiness`.`oauth_auth_code` (
    `identifier` VARCHAR(100) NOT NULL,
    `api_token_id` INT NOT NULL,
    `expires_on` DATETIME NOT NULL,
    `revoked` BOOLEAN NOT NULL DEFAULT false,
    PRIMARY KEY (`identifier`),
    constraint oauth_auth_code_api_token_FK
        FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`oauth_access_token` (
    `identifier` VARCHAR(100) NOT NULL,
    `api_token_id` INT NOT NULL,
    `expires_on` DATETIME NOT NULL,
    `revoked` BOOLEAN NOT NULL DEFAULT false,
    PRIMARY KEY (`identifier`),
    constraint oauth_access_token_api_token_FK
        FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

CREATE TABLE `team_happiness`.`oauth_refresh_token` (
    `identifier` VARCHAR(100) NOT NULL,
    `access_token_identifier` VARCHAR(100) NOT NULL,
    `api_token_id` INT NOT NULL,
    `expires_on` DATETIME NOT NULL,
    `revoked` BOOLEAN NOT NULL DEFAULT false,
    PRIMARY KEY (`identifier`),
    constraint oauth_refresh_token_api_token_FK
        FOREIGN KEY (api_token_id) REFERENCES `api_token`(`api_token_id`) ON DELETE CASCADE
);

update setting set value = 18, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
