<?php
/**
 * Class VotesDeletionTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Fig\Http\Message\StatusCodeInterface;
use GuzzleHttp\Client;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class VotesDeletionTest
 *
 * Deleting an open survey's votes, all of them (DELETE /api/teams/{team_id}/surveys/{survey_uuid}/votes): its team's
 * owners only. Refused to a guest, to a voter (the voting link only: no route there anymore), to another user, and
 * under another team's path; a closed survey's votes read only
 *
 * Fixtures: two teams of user 1 (named after this class), a survey each, a vote; deleted at the end
 *
 * @package Tests\IntegrationTests
 */
class VotesDeletionTest extends IntegrationTest
{

    /** User Id to be used for the tests: the teams' owner */
    protected ?int $userId = 1;

    /** @var int Another user, owner of neither team */
    private const USER_2 = 2;

    /**
     * Two teams of user 1, a survey each, a vote on the first
     *
     * @return array{team: int, other_team: int, survey: string, other_survey: string}
     */
    #[Test]
    public function fixtures(): array
    {
        $suffix = bin2hex(random_bytes(4));
        $fixtures = [];
        foreach (['team' => 'survey', 'other_team' => 'other_survey'] as $team => $survey) {
            $created = $this->json($this->getHttp()->post('/api/teams', ['json' => ['name' => "VotesDeletionTest $team $suffix"]]));
            $fixtures[$team] = (int) $created['team_id'];
            $created = $this->json($this->getHttp()->post("/api/teams/{$fixtures[$team]}/surveys", ['json' => ['name' => "VotesDeletionTest $survey"]]));
            $fixtures[$survey] = (string) $created['uuid'];
        }

        $vote = self::guest()->post("/surveys/{$fixtures['survey']}/votes", ['json' => ['happiness' => 4, 'comment' => 'VotesDeletionTest']]);
        $this->assertSame(StatusCodeInterface::STATUS_CREATED, $vote->getStatusCode());
        $this->assertSame(1, self::votes($fixtures['survey']));

        return $fixtures;
    }

    /**
     * A guest, a voter: not from the voting link (no such route anymore), not signed in
     *
     * @param array{team: int, other_team: int, survey: string, other_survey: string} $fixtures
     */
    #[Test]
    #[Depends('fixtures')]
    public function guestRefused(array $fixtures): void
    {
        $fromLink = self::guest()->delete("/surveys/{$fixtures['survey']}/votes");
        $this->assertSame(StatusCodeInterface::STATUS_METHOD_NOT_ALLOWED, $fromLink->getStatusCode(), 'The voting link: vote, change a vote, count only');

        $notSignedIn = self::guest()->delete(self::uri($fixtures['team'], $fixtures['survey']));
        $this->assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $notSignedIn->getStatusCode());

        $this->assertSame(1, self::votes($fixtures['survey']), 'The vote kept');
    }

    /**
     * Another user, owner of neither team
     *
     * @param array{team: int, other_team: int, survey: string, other_survey: string} $fixtures
     */
    #[Test]
    #[Depends('fixtures')]
    public function anotherUserRefused(array $fixtures): void
    {
        $this->userId = self::USER_2;

        $response = $this->getHttp()->delete(self::uri($fixtures['team'], $fixtures['survey']), ['http_errors' => false]);
        $this->assertSame(StatusCodeInterface::STATUS_FORBIDDEN, $response->getStatusCode(), 'The ACL: not an owner of the team');
        $this->assertSame(1, self::votes($fixtures['survey']), 'The vote kept');
    }

    /**
     * Under another team's path (its owner's too): the survey not found
     *
     * @param array{team: int, other_team: int, survey: string, other_survey: string} $fixtures
     */
    #[Test]
    #[Depends('fixtures')]
    public function anotherTeamsPath(array $fixtures): void
    {
        $response = $this->getHttp()->delete(self::uri($fixtures['other_team'], $fixtures['survey']), ['http_errors' => false]);
        $this->assertSame(StatusCodeInterface::STATUS_NOT_FOUND, $response->getStatusCode());
        $this->assertSame(1, self::votes($fixtures['survey']), 'The vote kept');
    }

    /**
     * The team's owner: the survey's votes deleted, the other survey's untouched; closed, read only
     *
     * @param array{team: int, other_team: int, survey: string, other_survey: string} $fixtures
     */
    #[Test]
    #[Depends('fixtures')]
    #[Depends('guestRefused')]
    #[Depends('anotherUserRefused')]
    #[Depends('anotherTeamsPath')]
    public function ownerDeletes(array $fixtures): void
    {
        $other = self::guest()->post("/surveys/{$fixtures['other_survey']}/votes", ['json' => ['happiness' => 2]]);
        $this->assertSame(StatusCodeInterface::STATUS_CREATED, $other->getStatusCode());

        $response = $this->getHttp()->delete(self::uri($fixtures['team'], $fixtures['survey']));
        $this->assertSame(StatusCodeInterface::STATUS_NO_CONTENT, $response->getStatusCode());
        $this->assertSame(0, self::votes($fixtures['survey']));
        $this->assertSame(1, self::votes($fixtures['other_survey']), "Another survey's votes untouched");

        //--- Closed: read only
        $this->getHttp()->patch("/api/teams/{$fixtures['other_team']}/surveys/{$fixtures['other_survey']}", [
            'json' => [['op' => 'replace', 'path' => '/is_closed', 'value' => 1]],
        ]);
        $closed = $this->getHttp()->delete(self::uri($fixtures['other_team'], $fixtures['other_survey']), ['http_errors' => false]);
        $this->assertSame(StatusCodeInterface::STATUS_CONFLICT, $closed->getStatusCode());
        $this->assertSame(1, self::votes($fixtures['other_survey']), 'Kept');
    }

    /**
     * The fixtures deleted: the votes (reopened first), the surveys, the teams
     *
     * @param array{team: int, other_team: int, survey: string, other_survey: string} $fixtures
     */
    #[Test]
    #[Depends('fixtures')]
    #[Depends('ownerDeletes')]
    public function cleanup(array $fixtures): void
    {
        $this->getHttp()->patch("/api/teams/{$fixtures['other_team']}/surveys/{$fixtures['other_survey']}", [
            'json' => [['op' => 'replace', 'path' => '/is_closed', 'value' => 0]],
        ]);
        $this->getHttp()->delete(self::uri($fixtures['other_team'], $fixtures['other_survey']));
        foreach (['team' => 'survey', 'other_team' => 'other_survey'] as $team => $survey) {
            $this->assertSame(StatusCodeInterface::STATUS_NO_CONTENT, $this->getHttp()->delete("/api/teams/{$fixtures[$team]}/surveys/{$fixtures[$survey]}")->getStatusCode());
            $this->assertSame(StatusCodeInterface::STATUS_NO_CONTENT, $this->getHttp()->delete("/api/teams/{$fixtures[$team]}")->getStatusCode());
        }
    }

    /**
     * The route: a team's survey's votes
     *
     * @param int $teamId
     * @param string $surveyUuid
     *
     * @return string
     */
    private static function uri(int $teamId, string $surveyUuid): string
    {
        return "/api/teams/$teamId/surveys/$surveyUuid/votes";
    }

    /**
     * A survey's votes, as the vote page counts them
     *
     * @param string $surveyUuid
     *
     * @return int
     */
    private static function votes(string $surveyUuid): int
    {
        return (int) (json_decode((string) self::guest()->get("/surveys/$surveyUuid/votes/count")->getBody(), true)['count'] ?? -1);
    }

    /**
     * A JSON response's body
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     *
     * @return array<string, mixed>
     */
    private function json(\Psr\Http\Message\ResponseInterface $response): array
    {
        $this->assertLessThan(300, $response->getStatusCode(), (string) $response->getBody());

        return (array) json_decode((string) $response->getBody(), true);
    }

    /**
     * A client without cookies
     *
     * @return Client
     */
    private static function guest(): Client
    {
        return new Client(['base_uri' => 'http://localhost/', 'http_errors' => false]);
    }

}
