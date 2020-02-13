USE `team_happiness` ;
alter table `team_happiness`.`user` add `connected_on` datetime null;
alter table `team_happiness`.`user` add `language` VARCHAR(5) null after plan_expires;
