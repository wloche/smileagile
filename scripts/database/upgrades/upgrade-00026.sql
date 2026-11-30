USE `team_happiness` ;

-- OAuth Client ID Metadata Documents (CIMD): a client's ID may be the https URL of its metadata, fetched and checked by
-- the server (OAuth\ClientMetadata), then kept in its oauth_client row until it expires: one row per client, not one
-- per session (Antigravity registered a client at each session)

-- The IDs as long as a URL (the dynamically registered ones stay 32 hexadecimal characters): the foreign key dropped,
-- both columns widened, then the key again
ALTER TABLE `team_happiness`.`api_token`
    DROP FOREIGN KEY api_token_oauth_client_FK;
ALTER TABLE `team_happiness`.`oauth_client`
    MODIFY `client_id` VARCHAR(255) NOT NULL,
    ADD COLUMN `metadata_expires_on` DATETIME NULL AFTER `created_ip`,
    ADD INDEX `oauth_client_created_on_IDX` (`created_on` ASC);
ALTER TABLE `team_happiness`.`api_token`
    MODIFY `oauth_client_id` VARCHAR(255) NULL,
    ADD CONSTRAINT api_token_oauth_client_FK
        FOREIGN KEY (oauth_client_id) REFERENCES `oauth_client`(`client_id`) ON DELETE CASCADE;

-- The metadata documents fetched, per IP: their rate limit (a request makes the server fetch a URL); kept a day
CREATE TABLE `team_happiness`.`oauth_client_fetch` (
    `client_id` VARCHAR(255) NOT NULL,
    `ip` VARCHAR(45),
    `fetched_on` DATETIME NOT NULL  DEFAULT NOW(),

    INDEX `oauth_client_fetch_ip_IDX` (`ip` ASC, `fetched_on` ASC),
    INDEX `oauth_client_fetch_on_IDX` (`fetched_on` ASC)
);

update setting set value = 26, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
