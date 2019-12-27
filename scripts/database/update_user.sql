USE `team_happiness` ;

alter table `team_happiness`.`user` add column `firstname` VARCHAR(255) NOT NULL after `email`;
alter table `team_happiness`.`user` add column `middlename` VARCHAR(255) after `firstname`;
alter table `team_happiness`.`user` add column `lastname` VARCHAR(255) NOT NULL after `middlename`;
alter table `team_happiness`.`user` add column `plan` VARCHAR(20) NOT NULL default 'trial' after `lastname`;
alter table `team_happiness`.`user` add column `plan_expires` date after `plan`;
alter table `team_happiness`.`user` add column `is_email_validated` tinyint NOT NULL default 0 after `plan`;
alter table `team_happiness`.`user` add column `is_active` tinyint NOT NULL default 0 after `is_email_validated`;
alter table `team_happiness`.`user` add column `validated_on` DATETIME after `updated_on`;
alter table `team_happiness`.`user` add CONSTRAINT `is_email_validated_CHECK` CHECK (is_email_validated = 0 or is_email_validated = 1);
alter table `team_happiness`.`user` add CONSTRAINT `is_active_CHECK` CHECK (is_active = 0 or (is_active = 1 and is_email_validated = 1));

update `user`
set `firstname` = 'Wilfried', `lastname` = 'Loche', is_active = 1, is_email_validated = 1, `plan` = 'beta'
where user_id in (1, 2);
commit;