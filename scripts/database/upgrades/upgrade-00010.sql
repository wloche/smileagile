USE `team_happiness` ;

CREATE TABLE `team_happiness`.`setting` (
                                            `setting_id` INT NOT NULL AUTO_INCREMENT,
                                            `domain` VARCHAR(36) NOT NULL,
                                            `key` VARCHAR(255) NOT NULL,
                                            `value` VARCHAR(255),
                                            `created_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            `updated_on` DATETIME NOT NULL  DEFAULT NOW(),
                                            PRIMARY KEY (`setting_id`),
                                            UNIQUE INDEX `setting_domain_key_UNIQUE` (`domain` ASC, `key` ASC)
);

insert into setting (`domain`, `key`, `value`) values ('database', 'version', '10');
insert into setting (`domain`, `key`, `value`) values ('env', 'is_under_maintenance', '0');
commit;
