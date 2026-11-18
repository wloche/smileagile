<?php
/**
 * Class SurveyStartTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class SurveyStartTest
 *
 * Start a survey, from My teams: a modal (teams.html), not a page.
 * - the modal: the name, its hint (the pattern's tokens, the team's settings), the errors, its buttons
 * - a card's Start button: the next survey's name and the team's pattern (the demo team Phoenix, its next sprint)
 * - the former page, `/views/teams/{id}/surveys`: gone (404)
 * Its name's computation: {@see \Tests\UnitTests\NextSurveyNameTest}; the survey created: the API ({@see SurveyTest}).
 *
 * @package Tests\IntegrationTests
 */
class SurveyStartTest extends IntegrationTest
{

    /** @var int The demo team's owner: the first administrator */
    private const ADMIN = 1;

    /**
     * My teams: the modal, and Phoenix's Start button with its next sprint's name and its pattern
     */
    #[Test]
    public function modal(): void
    {
        $phoenix = self::phoenix();
        $page = (string) self::client()->get('/views/teams?lang=en')->getBody();

        //--- The modal: built as the closing one
        foreach ([
            'id="modal-start-survey"', 'id="start-survey-name"', 'maxlength="45"', 'id="start-survey-pattern-value"',
            '<code>%%LAST+n%%</code>', 'class="start-survey-settings"', 'id="start-survey-no-pattern"',
            'data-error="required"', 'data-error="409"', 'data-error="429"', 'data-error="other"',
            'class="button start is-primary"', 'Start the survey',
        ] as $expected) {
            $this->assertStringContainsString($expected, $page, $expected);
        }

        //--- Phoenix's next sprint: its last survey's number plus one (%%TEAM%% Sprint %%LAST+1%%)
        $this->assertNull($phoenix['open'], 'The demo team has no open survey: its card offers Start');
        $this->assertMatchesRegularExpression('/^Phoenix Sprint (\d+)$/', $phoenix['last']);
        $next = 'Phoenix Sprint ' . ((int) substr($phoenix['last'], strlen('Phoenix Sprint ')) + 1);
        $this->assertMatchesRegularExpression(
            '#<article class="box team-card[^"]*"[^>]*data-id="' . $phoenix['team_id'] . '".*?class="button is-primary add-survey" data-survey-name="'
                . preg_quote($next, '#') . '" data-survey-pattern="' . preg_quote($phoenix['survey_pattern'], '#') . '"#s',
            $page
        );
    }

    /**
     * The former page: gone
     */
    #[Test]
    public function formerPage(): void
    {
        $response = self::client()->get('/views/teams/' . self::phoenix()['team_id'] . '/surveys');

        $this->assertEquals(404, $response->getStatusCode());
    }

    /**
     * The demo team Phoenix: its ID, its pattern, its last closed survey, an open one
     *
     * @return array
     */
    private static function phoenix(): array
    {
        $db = Env::getDb();
        $team = $db->query("SELECT team_id, survey_pattern FROM team WHERE uuid = 'demo0phoenix000000000000000000000000'")->fetch(\PDO::FETCH_ASSOC);
        $last = $db->prepare('SELECT name FROM survey WHERE team_id = ? AND is_closed = 1
            ORDER BY COALESCE(valid_from, created_on) DESC, survey_id DESC LIMIT 1');
        $last->execute([$team['team_id']]);
        $open = $db->prepare('SELECT name FROM survey WHERE team_id = ? AND is_closed = 0 LIMIT 1');
        $open->execute([$team['team_id']]);

        return $team + ['last' => $last->fetchColumn() ?: null, 'open' => $open->fetchColumn() ?: null];
    }

    /**
     * The first administrator signed in, no redirect followed, no exception on an error
     *
     * @return Client
     */
    private static function client(): Client
    {
        $jwt = (string) (new \Auth\Jwt(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/')))
            ->withUser((new \Users\Mapper(Env::getDb()))->getById(self::ADMIN));

        return new Client(['base_uri' => 'http://localhost/', 'allow_redirects' => false, 'http_errors' => false,
            'headers' => ['Cookie' => 'token=' . $jwt]]);
    }

}
