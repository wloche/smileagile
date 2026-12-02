USE `team_happiness` ;

-- Confidential OAuth clients (Gemini Enterprise): a client created by a site administrator, its secret hashed (shown
-- once, at its creation or its rotation), sent by the client at the token endpoint (HTTP Basic or the body). The
-- clients without a secret stay public (registered dynamically, or a metadata document). Never removed as unused
ALTER TABLE `team_happiness`.`oauth_client`
    ADD COLUMN `client_secret_hash` VARCHAR(255) NULL AFTER `redirect_uris`,
    ADD COLUMN `secret_created_on` DATETIME NULL AFTER `client_secret_hash`,
    ADD COLUMN `created_by` INT NULL AFTER `secret_created_on`,
    ADD CONSTRAINT oauth_client_created_by_FK
        FOREIGN KEY (created_by) REFERENCES `user`(`user_id`) ON DELETE SET NULL;

update setting set value = 27, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
