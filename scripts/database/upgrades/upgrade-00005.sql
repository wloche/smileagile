USE `team_happiness` ;

alter table `team_happiness`.`user` add `is_sharing_teams_with_peers` BOOLEAN NOT NULL DEFAULT false after plan_expires;
alter table `team_happiness`.`user` add `is_sharing_teams_across_org` BOOLEAN NOT NULL DEFAULT false after is_sharing_teams_with_peers;

alter table `team_happiness`.`organization_team` add `is_shared_across_org` BOOLEAN NOT NULL DEFAULT false after team_id;
commit;
