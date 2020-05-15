USE `team_happiness` ;

update team set picture_name = null where picture_name is not null;
update team set picture_name = '99lb.jpg' where team_id = 1;
update team set picture_name = 'kw.jpg' where team_id = 2;
update team set picture_name = 'koalas.jpg' where team_id = 4;

update team set picture_name = 'aftersales.jpg' where team_id = 10;
update team set picture_name = 'bmw-chicago.jpg' where team_id in (13, 20, 24);
update team set picture_name = 'flutter.jpg' where team_id = 30;

commit;
