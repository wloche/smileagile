<?php return array (
  0 => 
  array (
    'GET' => 
    array (
      '/' => 'route0',
      '/views/guest/pricing' => 'route1',
      '/views/guest/about' => 'route2',
      '/views/guest/documentation' => 'route3',
      '/views/guest/documentation/ScrumMaster-StepByStep' => 'route4',
      '/views/guest/contact' => 'route5',
      '/views/guest/bugs' => 'route6',
      '/views/guest/changelog' => 'route7',
      '/views/teams' => 'route8',
      '/views/teams/new' => 'route9',
      '/views/users/auth' => 'route15',
      '/views/users/forgotten-password' => 'route16',
      '/views/users/signup' => 'route18',
      '/views/users/current' => 'route20',
      '/views/users' => 'route21',
      '/views/organizations' => 'route24',
      '/views/organizations/new' => 'route25',
      '/views/poker' => 'route28',
      '/health' => 'route30',
      '/backdoor/info' => 'route32',
      '/api/teams' => 'route33',
      '/api/organizations' => 'route56',
      '/api/locales' => 'route69',
      '/api/settings' => 'route70',
      '/api/messages' => 'route80',
    ),
    'POST' => 
    array (
      '/backdoor/password' => 'route31',
      '/api/teams' => 'route35',
      '/api/users/auth' => 'route44',
      '/api/users' => 'route46',
      '/api/users/email-validation' => 'route47',
      '/api/users/forgotten-password' => 'route49',
      '/api/organizations' => 'route59',
      '/api/settings' => 'route77',
      '/api/messages' => 'route82',
    ),
    'DELETE' => 
    array (
      '/api/users/auth' => 'route45',
    ),
    'PUT' => 
    array (
      '/api/users/current' => 'route50',
    ),
  ),
  1 => 
  array (
    'GET' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/views/teams/([0-9]+)|/views/teams/([0-9]+)/exportImport()|/views/teams/([0-9]+)/surveys()()|/views/teams/([0-9]+)/comments()()()|/views/teams/([0-9]+)/chart()()()()|/views/users/reset\\-password/([^/]+)()()()()()|/views/users/account\\-workflow/([^/]+)()()()()()()|/views/users/([0-9]+)()()()()()()()|/views/surveys/([^/]+)/votes()()()()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route10',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route11',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          4 => 
          array (
            0 => 'route12',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          5 => 
          array (
            0 => 'route13',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          6 => 
          array (
            0 => 'route14',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          7 => 
          array (
            0 => 'route17',
            1 => 
            array (
              'user_uuid' => 'user_uuid',
            ),
          ),
          8 => 
          array (
            0 => 'route19',
            1 => 
            array (
              'user_uuid' => 'user_uuid',
            ),
          ),
          9 => 
          array (
            0 => 'route22',
            1 => 
            array (
              'user_id' => 'user_id',
            ),
          ),
          10 => 
          array (
            0 => 'route23',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
        ),
      ),
      1 => 
      array (
        'regex' => '~^(?|/views/organizations/([0-9]+)|/views/organizations/([0-9]+)/chart()|/views/poker/room/([^/]+)()()|/api/teams/([0-9]+)()()()|/api/teams/([0-9]+)/export()()()()|/api/teams/([0-9]+)/surveys()()()()()|/surveys/([^/]+)/votes/count()()()()()()|/api/organizations/([0-9]+)()()()()()()()|/api/organizations/([0-9]+)/teams()()()()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route26',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          3 => 
          array (
            0 => 'route27',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          4 => 
          array (
            0 => 'route29',
            1 => 
            array (
              'room_uuid' => 'room_uuid',
            ),
          ),
          5 => 
          array (
            0 => 'route34',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          6 => 
          array (
            0 => 'route39',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          7 => 
          array (
            0 => 'route40',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          8 => 
          array (
            0 => 'route55',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          9 => 
          array (
            0 => 'route57',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          10 => 
          array (
            0 => 'route58',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
        ),
      ),
      2 => 
      array (
        'regex' => '~^(?|/api/teams/([0-9]+)/ownership|/api/teams/([0-9]+)/ownership/([^/]+)|/api/settings/([0-9]+)()()|/api/settings/([a-z_\\-]+)()()()|/api/settings/(env)/(is_under_maintenance)()()()|/api/settings/(database)/(version)()()()()|/api/settings/([a-z_\\-]+)/([a-z_\\-]+)()()()()()|/api/messages/([0-9]+)()()()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route63',
            1 => 
            array (
              'resource_id' => 'resource_id',
            ),
          ),
          3 => 
          array (
            0 => 'route64',
            1 => 
            array (
              'resource_id' => 'resource_id',
              'ownership_id' => 'ownership_id',
            ),
          ),
          4 => 
          array (
            0 => 'route71',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          5 => 
          array (
            0 => 'route72',
            1 => 
            array (
              'domain' => 'domain',
            ),
          ),
          6 => 
          array (
            0 => 'route73',
            1 => 
            array (
              'domain' => 'domain',
              'key' => 'key',
            ),
          ),
          7 => 
          array (
            0 => 'route74',
            1 => 
            array (
              'domain' => 'domain',
              'key' => 'key',
            ),
          ),
          8 => 
          array (
            0 => 'route76',
            1 => 
            array (
              'domain' => 'domain',
              'key' => 'key',
            ),
          ),
          9 => 
          array (
            0 => 'route81',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
        ),
      ),
    ),
    'DELETE' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([0-9]+)|/api/teams/([0-9]+)/surveys/([^/]+)|/surveys/([^/]+)/votes()()|/api/organizations/([0-9]+)()()()|/api/teams/([0-9]+)/ownership/([^/]+)()()()|/api/settings/([0-9]+)()()()()()|/api/messages/([0-9]+)()()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route36',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route43',
            1 => 
            array (
              'team_id' => 'team_id',
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          4 => 
          array (
            0 => 'route54',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          5 => 
          array (
            0 => 'route61',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          6 => 
          array (
            0 => 'route66',
            1 => 
            array (
              'resource_id' => 'resource_id',
              'ownership_id' => 'ownership_id',
            ),
          ),
          7 => 
          array (
            0 => 'route79',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          8 => 
          array (
            0 => 'route85',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
        ),
      ),
    ),
    'PUT' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([0-9]+)|/api/users/([0-9]+)()|/api/organizations/([0-9]+)()()|/api/teams/([0-9]+)/ownership()()()|/api/settings/([0-9]+)()()()()|/api/messages/([0-9]+)()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route37',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route51',
            1 => 
            array (
              'user_id' => 'user_id',
            ),
          ),
          4 => 
          array (
            0 => 'route60',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          5 => 
          array (
            0 => 'route68',
            1 => 
            array (
              'resource_id' => 'resource_id',
            ),
          ),
          6 => 
          array (
            0 => 'route78',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          7 => 
          array (
            0 => 'route84',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
        ),
      ),
    ),
    'POST' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([0-9]+)/picture|/api/teams/([0-9]+)/surveys()|/api/users/reset\\-password/([^/]+)()()|/surveys/([^/]+)/votes()()()|/api/organizations/([0-9]+)/teams()()()()|/api/teams/([0-9]+)/ownership()()()()()|/api/messages/([0-9]+)/send()()()()()()|/api/messages/([0-9]+)/send/([0-9]+)()()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route38',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route41',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          4 => 
          array (
            0 => 'route48',
            1 => 
            array (
              'user_uuid' => 'user_uuid',
            ),
          ),
          5 => 
          array (
            0 => 'route53',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          6 => 
          array (
            0 => 'route62',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          7 => 
          array (
            0 => 'route65',
            1 => 
            array (
              'resource_id' => 'resource_id',
            ),
          ),
          8 => 
          array (
            0 => 'route83',
            1 => 
            array (
              'id' => 'id',
            ),
          ),
          9 => 
          array (
            0 => 'route83',
            1 => 
            array (
              'id' => 'id',
              'user_id' => 'user_id',
            ),
          ),
        ),
      ),
    ),
    'PATCH' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([0-9]+)/surveys/([^/]+)|/api/users/([0-9]+)()()|/api/teams/([0-9]+)/ownership/([^/]+)()()|/api/settings/(env)/(is_under_maintenance)()()())$~',
        'routeMap' => 
        array (
          3 => 
          array (
            0 => 'route42',
            1 => 
            array (
              'team_id' => 'team_id',
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          4 => 
          array (
            0 => 'route52',
            1 => 
            array (
              'user_id' => 'user_id',
            ),
          ),
          5 => 
          array (
            0 => 'route67',
            1 => 
            array (
              'resource_id' => 'resource_id',
              'ownership_id' => 'ownership_id',
            ),
          ),
          6 => 
          array (
            0 => 'route75',
            1 => 
            array (
              'domain' => 'domain',
              'key' => 'key',
            ),
          ),
        ),
      ),
    ),
  ),
);