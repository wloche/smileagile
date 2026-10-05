USE `team_happiness` ;

-- #978: social login (Google, then Apple and Microsoft). A user is identified by the provider's subject (`sub`),
-- never by the email: an email can change, and be reused. One account per provider and per user.
CREATE TABLE `team_happiness`.`user_identity` (
    `user_identity_id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `provider` VARCHAR(20) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255),

    `created_on` DATETIME NOT NULL  DEFAULT NOW(),
    `last_used_on` DATETIME,

    PRIMARY KEY (`user_identity_id`),
    UNIQUE INDEX `user_identity_provider_subject_UNIQUE` (`provider` ASC, `subject` ASC),
    UNIQUE INDEX `user_identity_user_provider_UNIQUE` (`user_id` ASC, `provider` ASC),

    constraint user_identity_user_FK
        FOREIGN KEY (user_id) REFERENCES `user`(`user_id`) ON DELETE CASCADE
);

update setting set value = 20, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;
