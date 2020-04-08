USE `team_happiness` ;
INSERT INTO team_happiness.organization_team (organization_id, team_id) VALUES (1, (select team_id from team_happiness.team where name = 'AfterSales'));
