USE `team_happiness` ;

-- The email confirmation's link: a token per sending (its SHA-256 here, the token only in the email), single use,
-- valid for a week; a new sending replaces it
CREATE TABLE `team_happiness`.`email_confirmation` (
                                              `user_id` INT NOT NULL,
                                              `token_hash` CHAR(64) NOT NULL,
                                              `sent_on` DATETIME NOT NULL DEFAULT NOW(),

                                              PRIMARY KEY (`user_id`),

                                              constraint email_confirmation_user_FK
                                                  FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

update setting set value = 31, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
