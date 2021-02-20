################################################
# Happy Organization based on the Grumpy, Undecided and Happy teams :)
# Demo organization only
################################################

USE `team_happiness` ;

delete from ownership where organization_id = 100;
delete from organization where organization_id = 100;
commit;

INSERT INTO organization (organization_id, user_id, uuid, name, chart_filename, day_shift) VALUES (100, 1, '5b884c120980525a93b97f9200fa808feb43', 'Happy Org', '%%NAME%% Happiness.png', 3);

INSERT INTO organization_team (organization_id, team_id) VALUES (100, 7);
INSERT INTO organization_team (organization_id, team_id) VALUES (100, 8);
INSERT INTO organization_team (organization_id, team_id) VALUES (100, 9);

COMMIT;
