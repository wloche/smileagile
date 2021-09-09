USE `team_happiness` ;

alter table `team_happiness`.`ownership` add `is_favorite` BOOLEAN NOT NULL DEFAULT false after organization_id;
commit;
