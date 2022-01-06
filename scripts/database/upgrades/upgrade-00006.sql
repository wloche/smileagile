USE `team_happiness` ;

alter table `team_happiness`.`organization` add `aggregated_weeks` INT NOT NULL DEFAULT 1 after day_shift;
commit;
