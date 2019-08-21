<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Slim\Middleware\ErrorMiddleware;
//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

//$config['db']['host']   = $_SERVER['RDS_HOSTNAME'];
//$config['db']['user']   = $_SERVER['RDS_DB_NAME'];
//$config['db']['pass']   = $_SERVER['RDS_PASSWORD'];
//$config['db']['dbname'] = $_SERVER['RDS_DB_NAME'];

// Instantiate app
$app = AppFactory::create();
global $container;
$container = $app->getContainer();

$container['logger'] = function($c) {
    $logger = new \Monolog\Logger('my_logger');

    $file_handler = new \Monolog\Handler\StreamHandler(__DIR__ . '/../logs/app.log');
    $logger->pushHandler($file_handler);

//    $php_console_handler = new \Monolog\Handler\PHPConsoleHandler();
//    $logger->pushHandler($php_console_handler);

    return $logger;
};

/**
 * @param $c
 * @return PDO
 */
$container['db'] = function ($c) {

    //$db = $c['settings']['db'];

    $db['host']   = array_key_exists('RDS_HOSTNAME', $_SERVER)
        ? $_SERVER['RDS_HOSTNAME']
        : '127.0.0.1';
    $db['port'] = array_key_exists('RDS_PORT', $_SERVER)
        ? (int) $_SERVER['RDS_PORT']
        : 3306;

    $db['user']   = array_key_exists('RDS_USERNAME', $_SERVER)
        ? $_SERVER['RDS_USERNAME']
        : 'th_user';
    $db['pass']   = array_key_exists('RDS_PASSWORD', $_SERVER)
        ? $_SERVER['RDS_PASSWORD']
        : 'MySDB4TH';
//    $db['dbname'] = array_key_exists('RDS_DB_NAME', $_SERVER)
//        ? $_SERVER['RDS_DB_NAME']
//        : 'team_happiness';
    $db['dbname'] = 'team_happiness';

    $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['dbname'],
        $db['user'], $db['pass']);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
};

$displayErrorDetails = array_key_exists('DISPLAY_ERROR_DETAILS', $_SERVER)
                     ? $_SERVER['DISPLAY_ERROR_DETAILS']
                     : true; // Env::isDev()

// Add error handling middleware
$callableResolver = $app->getCallableResolver();
$responseFactory = $app->getResponseFactory();
$errorMiddleware = new ErrorMiddleware($callableResolver, $responseFactory, $displayErrorDetails, false, false);
$app->add($errorMiddleware);

// Add route callbacks
$app->get('/', function (Request $request, Response $response, array $args) {
    global $container;
    $container['logger']($container)->addInfo('Hello Root');;
    $response->getBody()->write('Team happiness is happening :)');
    return $response;
});
$app->get('/hello/{name}', function (Request $request, Response $response, array $args) {
    $name = $args['name'];
    $response->getBody()->write("Hello '$name'");
    return $response;
});


$app->get('/teams/{team_id}/chart', function (Request $request, Response $response, array $args) {
    global $container;
    $team_id = (int) $args['team_id'];

    $container['logger']($container)->addInfo("GET chart for team #$team_id");
    //$this->logger->addInfo('GET surveys');

    $surveyMapper = new SurveyMapper($container['db']($container));
    $surveys = $surveyMapper->getByTeamId($team_id);

    $voteMapper = new VoteMapper($container['db']($container));
    $votes = new Votes(Settings::getInstance()->sprints->num);


    $surveysTemp = [];

    /* @var $survey SurveyEntity */
    foreach ($surveys as $rank => $survey) {

        $surveysTemp[] = $survey->toArray();

        /* @var $vote VoteEntity */
        foreach ($voteMapper->getBySurveyId($survey->getSurveyId()) as $vote) {
            //$votesPerSprint[$survey->getSurveyId()][] = $vote->getHappiness();
            $votes->add($rank+1, $vote->getHappiness());
        }

        //$res[] = $survey->toArray();
        //$votes[] = $voteMapper->getBySurveyId($survey->getSurveyId());
    }
    //$response->withHeader('Content-Type', 'application/json; charset=utf-8');
    //$response->getBody()->write(json_encode($votesPerSprint));

    header('surveys: ' . json_encode($surveysTemp));

    $grid = new Grid(Settings::getInstance(), $votes);

    // 'Sprint 2019 WK03 Kraftwerk'
    // /(20[1-2][0-9]) (WK ?[0-9]?)\w+/ig
    // ''
//    $grid->setAxisLabels();

    $grid->drawVotes();
    $grid->drawDeviation();
    $grid->drawAverage();

    //header('Content-Type: image/png');
    //unset($grid);

    //return $response->withHeader('Content-Type', 'image/png');

    //$response->withHeader('Content-Type', 'image/png');
    $response->getBody()->write($grid->getImage());

//    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
    return $response->withHeader('Content-Type', 'image/png');
});

//$app->get('/surveys', function (Request $request, Response $response) {
$app->get('/teams/{team_id}/surveys', function (Request $request, Response $response, array $args) {
    global $container;
    $team_id = (int) $args['team_id'];

    $container['logger']($container)->addInfo("GET surveys for team #$team_id");
    //$this->logger->addInfo('GET surveys');

    try {
        $mapper = new TeamMapper($container['db']($container));
        $team = $mapper->getById($team_id);
    } catch (RuntimeException $e) {
        $container['logger']($container)->addError("POST team #$team_id a new survey, team does not exist");
        throw new \Slim\Exception\HttpNotFoundException($request, "Team does not exist");
    }

    $mapper = new SurveyMapper($container['db']($container));
    $surveys = $mapper->getByTeamId($team_id);


//    $response->header('Content-Type', 'application/json; charset=utf-8');

    $res = [];
    /* @var $survey SurveyEntity */
    foreach ($surveys as $survey) {
        $res[] = $survey->toArray();
    }
    $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    $response->getBody()->write(json_encode($res));

//    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
    return $response->withHeader('Content-Type', 'application/json');
});

$app->post('/teams/{team_id}/surveys', function (Request $request, Response $response, array $args) {

    $team_id = (int) $args['team_id'];

    global $container;
    $container['logger']($container)->addInfo("POST team #$team_id a new survey");

    try {
        $mapper = new TeamMapper($container['db']($container));
        $team = $mapper->getById($team_id);
    } catch (RuntimeException $e) {
        $container['logger']($container)->addError("POST team #$team_id a new survey, team does not exist");
        throw new \Slim\Exception\HttpNotFoundException($request, "Team does not exist");
    }

    try {
        $survey = new SurveyEntity(['team_id' => $team->getTeamId()] + $request->getQueryParams());

        $mapper = new SurveyMapper($container['db']($container));
        $newSurvey = $mapper->save($survey);
    } catch (Exception $e) {
        $container['logger']($container)->addError($e->getMessage());
        throw new \Slim\Exception\HttpBadRequestException($request, 'Survey cannot be inserted');
    }

    $response->getBody()->write($newSurvey->toJson());

    return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
});

$app->post('/surveys/{survey_uuid}/votes', function (Request $request, Response $response, array $args) {
    global $container;
    $survey_uuid = $args['survey_uuid'];

    $container['logger']($container)->addInfo("POST vote for survey #$survey_uuid");

    try {
        $mapper = new SurveyMapper($container['db']($container));
        $survey = $mapper->getByUuid($survey_uuid);
    } catch (Exception $e) {
        $container['logger']($container)->addError("POST vote for survey #$survey_uuid does not exist");
        throw new \Slim\Exception\HttpNotFoundException($request, "Survey does not exist");
    }

    if ($survey->getIsClosed()) {
        // @todo valid_from / valid_to not taken yet
        // 405 Method Not Allowed
        $container['logger']($container)->addError("POST vote for survey #$survey_uuid is closedsafa");
        throw new RuntimeException("Survey is closed", 405);
    }

    try {
        $vote = new VoteEntity(['survey_id'     => $survey->getSurveyId()] + $request->getQueryParams());

        $mapper = new VoteMapper($container['db']($container));
        $newVote = $mapper->save($vote);
    } catch (Exception $e) {
        $container['logger']($container)->addError($e->getMessage());
        throw new \Slim\Exception\HttpBadRequestException($request, 'Vote cannot be inserted');
    }

    $response->getBody()->write($newVote->toJson());

    return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
});

$app->get('/teams', function (Request $request, Response $response) {
    global $container;
    $container['logger']($container)->addInfo('GET teams');;
    //$this->logger->addInfo('GET surveys');

    $mapper = new TeamMapper($container['db']($container));
    $teams = $mapper->get();

//    $response->header('Content-Type', 'application/json; charset=utf-8');

    $res = [];
    /* @var $team TeamEntity */
    foreach ($teams as $team) {
        $res[] = $team->toArray();
    }
    $response->getBody()->write(json_encode($res));
//    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
    return $response->withHeader('Content-Type', 'application/json');
});

$app->get('/teams/{team_id}', function (Request $request, Response $response, array $args) {

    $team_id = (int) $args['team_id'];

    global $container;
    $container['logger']($container)->addInfo("GET team #$team_id");;
    //$this->logger->addInfo('GET surveys');

    $mapper = new TeamMapper($container['db']($container));
    $team = $mapper->getById($team_id);

    $response->withAddedHeader('Content-Type', 'application/json; charset=utf-8');
    $response->getBody()->write($team->toJson());

//    $response = $this->view->render($response, "tickets.phtml", ["tickets" => $tickets, "router" => $this->router]);
    return $response->withHeader('Content-Type', 'application/json');
});


// https://rigor.com/blog/monitoring-application-health-over-http
$app->get('/health', function (Request $request, Response $response, array $args) {
    global $container;

    /* @var $container['db'] PDO */
    //$container['db']($container)->commit();


    try {
        $mapper = new HealthMapper($container['db']($container));

        if ($mapper->check()) {
            $dbHealth = [
                'status' => true,
                'message' => 'Database is connected'
            ];
        } else {
            $dbHealth = [
                'status' => false,
                'message' => $mapper->getError()->getCode() . ': ' . $mapper->getError()->getMessage()
            ];
        }

    } catch (PDOException $e) {
        $dbHealth = [
            'status' => false,
            'message' => $e->getCode() . ': ' . $e->getMessage()
        ];
    }

    $health = [
        'app' => [
            'message' => 'Application is running, version 0.3.50',
            'success' => true
        ],
        'database' => [
            'message' => $dbHealth['message'],
            'success' => $dbHealth['status']
        ]
    ];
    $response->getBody()->write(json_encode($health));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->get('/admin/database', function (Request $request, Response $response, array $args) {
    $response->getBody()->write(json_encode($request->getQueryParams()));
    return $response->withHeader('Content-Type', 'application/json');
});

// Run application
$app->run();