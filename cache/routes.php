<?php return array (
  0 => 
  array (
    'GET' => 
    array (
      '/views/users/auth' => 'route2',
      '/views/users/check' => 'route3',
      '/' => 'route9',
      '/health' => 'route10',
      '/api/teams' => 'route15',
    ),
    'POST' => 
    array (
      '/api/users/auth' => 'route4',
      '/api/teams' => 'route17',
    ),
  ),
  1 => 
  array (
    'GET' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/views/teams/([^/]+)/surveys|/views/surveys/([^/]+)/votes()|/api/teams/([^/]+)/surveys()()|/views/teams/([^/]+)/chart()()()|/surveys/([^/]+)/votes/count()()()()|/api/teams/([^/]+)()()()()())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route0',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route1',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          4 => 
          array (
            0 => 'route5',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          5 => 
          array (
            0 => 'route11',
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
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          7 => 
          array (
            0 => 'route16',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
        ),
      ),
    ),
    'POST' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([^/]+)/surveys|/surveys/([^/]+)/votes())$~',
        'routeMap' => 
        array (
          2 => 
          array (
            0 => 'route6',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
          3 => 
          array (
            0 => 'route12',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
        ),
      ),
    ),
    'PATCH' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([^/]+)/surveys/([^/]+))$~',
        'routeMap' => 
        array (
          3 => 
          array (
            0 => 'route7',
            1 => 
            array (
              'team_id' => 'team_id',
              'survey_uuid' => 'survey_uuid',
            ),
          ),
        ),
      ),
    ),
    'DELETE' => 
    array (
      0 => 
      array (
        'regex' => '~^(?|/api/teams/([^/]+)/surveys/([^/]+)|/surveys/([^/]+)/votes()()|/api/teams/([^/]+)()()())$~',
        'routeMap' => 
        array (
          3 => 
          array (
            0 => 'route8',
            1 => 
            array (
              'team_id' => 'team_id',
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          4 => 
          array (
            0 => 'route13',
            1 => 
            array (
              'survey_uuid' => 'survey_uuid',
            ),
          ),
          5 => 
          array (
            0 => 'route18',
            1 => 
            array (
              'team_id' => 'team_id',
            ),
          ),
        ),
      ),
    ),
  ),
);