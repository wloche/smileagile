USE `team_happiness` ;

-- #966: the database to utf8mb4 (utf8mb4_unicode_ci, as database.sql), repairing the double-encoded text.
--
-- Production was latin1. Before PHP 8.4 the connection was latin1 too: UTF-8 text went in as raw bytes (one latin1
-- character per byte) and came back the same way. Since PHP 8.4 the connection is utf8mb4, so MySQL converts: those
-- rows show double-encoded (f.e. `AmÃ©lie`), and what latin1 can't hold (Cyrillic, Devanagari, emoji…) is saved as `?`.
-- Rows with real latin1 accents exist too: the repair decides per row, from its bytes.
--
-- On a database already utf8mb4 (dev, a new install) it changes nothing: the rows are only noted from latin1 columns,
-- and the repair only applies to text that is still double-encoded.

-- 1. Note the rows whose latin1 column holds UTF-8 byte sequences (2, 3 or 4 bytes)
CREATE TABLE IF NOT EXISTS upgrade_00019_raw_utf8 (
    `tbl` VARCHAR(32) NOT NULL,
    `col` VARCHAR(32) NOT NULL,
    `id` INT NOT NULL,
    PRIMARY KEY (`tbl`, `col`, `id`)
);

SET @utf8_bytes = '^(..)*((C[2-9A-F]|D[0-9A-F])[89AB][0-9A-F]|E[0-9A-F]([89AB][0-9A-F]){2}|F[0-4]([89AB][0-9A-F]){3})';

INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'user', 'firstname', user_id FROM `user`
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'user' AND column_name = 'firstname') = 'latin1'
      AND hex(cast(firstname AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'user', 'middlename', user_id FROM `user`
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'user' AND column_name = 'middlename') = 'latin1'
      AND hex(cast(middlename AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'user', 'lastname', user_id FROM `user`
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'user' AND column_name = 'lastname') = 'latin1'
      AND hex(cast(lastname AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'team', 'name', team_id FROM team
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'team' AND column_name = 'name') = 'latin1'
      AND hex(cast(name AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'team', 'survey_pattern', team_id FROM team
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'team' AND column_name = 'survey_pattern') = 'latin1'
      AND hex(cast(survey_pattern AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'survey', 'name', survey_id FROM survey
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'survey' AND column_name = 'name') = 'latin1'
      AND hex(cast(name AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'organization', 'name', organization_id FROM organization
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'organization' AND column_name = 'name') = 'latin1'
      AND hex(cast(name AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'teammate', 'first_name', teammate_id FROM teammate
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'teammate' AND column_name = 'first_name') = 'latin1'
      AND hex(cast(first_name AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'teammate', 'last_name', teammate_id FROM teammate
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'teammate' AND column_name = 'last_name') = 'latin1'
      AND hex(cast(last_name AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'teammate', 'nickname', teammate_id FROM teammate
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'teammate' AND column_name = 'nickname') = 'latin1'
      AND hex(cast(nickname AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'vote', 'comment', vote_id FROM vote
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'vote' AND column_name = 'comment') = 'latin1'
      AND hex(cast(comment AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'message', 'subject', message_id FROM message
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'message' AND column_name = 'subject') = 'latin1'
      AND hex(cast(subject AS BINARY)) REGEXP @utf8_bytes;
INSERT IGNORE INTO upgrade_00019_raw_utf8 SELECT 'message', 'body', message_id FROM message
    WHERE (SELECT character_set_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'message' AND column_name = 'body') = 'latin1'
      AND hex(cast(body AS BINARY)) REGEXP @utf8_bytes;

-- 2. Convert: the latin1 accents become the same characters in utf8mb4; the noted rows become `Ã©`-like text, repaired
--    in step 3. The foreign keys are off during the conversion: api_token.oauth_client_id references a text column.
SET FOREIGN_KEY_CHECKS = 0;
ALTER DATABASE `team_happiness` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `setting` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `user` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `role` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `organization` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `team` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `organization_team` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `survey` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `teammate` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `vote` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `ownership` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `token` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `message` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `message_user` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `oauth_client` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `api_token` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `mcp_access_log` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `oauth_auth_code` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `oauth_access_token` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `oauth_refresh_token` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 1;

-- 3. Repair the noted rows: back to their latin1 bytes, read as UTF-8. Only text still double-encoded (its latin1 bytes
--    are UTF-8 sequences): a row already repaired (f.e. a second run) is left as is.
SET @repair_bytes = @utf8_bytes;

UPDATE `user` u JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'user' AND n.col = 'firstname' AND n.id = u.user_id
    SET u.firstname = convert(cast(convert(u.firstname USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(u.firstname USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE `user` u JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'user' AND n.col = 'middlename' AND n.id = u.user_id
    SET u.middlename = convert(cast(convert(u.middlename USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(u.middlename USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE `user` u JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'user' AND n.col = 'lastname' AND n.id = u.user_id
    SET u.lastname = convert(cast(convert(u.lastname USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(u.lastname USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE team t JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'team' AND n.col = 'name' AND n.id = t.team_id
    SET t.name = convert(cast(convert(t.name USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(t.name USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE team t JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'team' AND n.col = 'survey_pattern' AND n.id = t.team_id
    SET t.survey_pattern = convert(cast(convert(t.survey_pattern USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(t.survey_pattern USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE survey s JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'survey' AND n.col = 'name' AND n.id = s.survey_id
    SET s.name = convert(cast(convert(s.name USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(s.name USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE organization o JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'organization' AND n.col = 'name' AND n.id = o.organization_id
    SET o.name = convert(cast(convert(o.name USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(o.name USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE teammate m JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'teammate' AND n.col = 'first_name' AND n.id = m.teammate_id
    SET m.first_name = convert(cast(convert(m.first_name USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(m.first_name USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE teammate m JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'teammate' AND n.col = 'last_name' AND n.id = m.teammate_id
    SET m.last_name = convert(cast(convert(m.last_name USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(m.last_name USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE teammate m JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'teammate' AND n.col = 'nickname' AND n.id = m.teammate_id
    SET m.nickname = convert(cast(convert(m.nickname USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(m.nickname USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE vote v JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'vote' AND n.col = 'comment' AND n.id = v.vote_id
    SET v.comment = convert(cast(convert(v.comment USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(v.comment USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE message m JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'message' AND n.col = 'subject' AND n.id = m.message_id
    SET m.subject = convert(cast(convert(m.subject USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(m.subject USING latin1) AS BINARY)) REGEXP @repair_bytes;
UPDATE message m JOIN upgrade_00019_raw_utf8 n ON n.tbl = 'message' AND n.col = 'body' AND n.id = m.message_id
    SET m.body = convert(cast(convert(m.body USING latin1) AS BINARY) USING utf8mb4)
    WHERE hex(cast(convert(m.body USING latin1) AS BINARY)) REGEXP @repair_bytes;

DROP TABLE upgrade_00019_raw_utf8;

update setting set value = 19, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
