USE `team_happiness` ;

DROP TABLE IF EXISTS `team_happiness`.`message_user`;
DROP TABLE IF EXISTS `team_happiness`.`message`;

CREATE TABLE `team_happiness`.`message` (
    `message_id` INT NOT NULL AUTO_INCREMENT,
    `roles` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` text NOT NULL,
    `owner_id` INT NOT NULL,
    `created_on` DATETIME NOT NULL  DEFAULT NOW(),
    `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
    `sent_on` DATETIME,
    PRIMARY KEY (`message_id`),
    FOREIGN KEY (owner_id) REFERENCES `user`(`user_id`)
);

CREATE TABLE `team_happiness`.`message_user` (
    `message_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `created_on` DATETIME NOT NULL  DEFAULT NOW(),
    `sent_on` DATETIME,
    FOREIGN KEY (message_id) REFERENCES `message`(`message_id`),
    FOREIGN KEY (user_id) REFERENCES `user`(`user_id`)
);

update setting set value = 11, updated_on = CURRENT_TIME
               where domain = 'database' and `key` = 'version';
commit;