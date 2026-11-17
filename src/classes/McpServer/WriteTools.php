<?php
/**
 * Class WriteTools
 *
 * @package McpServer
 */

declare(strict_types=1);

namespace McpServer;

use ApiTokens\Entity as ApiToken;
use Core\Settings;
use Mcp\Server\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Builder;
use PDO;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Class WriteTools
 *
 * The write tools of the MCP server (#925), for a personal access token with the `write` scope only: they are not
 * even listed for a `read` token, and each tool checks the scope again.
 *
 * - Same permissions as the app ({@see Access}): `teams.surveys.canCreateOwn` to create a survey,
 *   `teams.surveys.canUpdateOwn` to close or reopen one, `teams.canUpdateOwn` for the public chart link (as
 *   `/api/teams/{id}/token`). Not found and not allowed give the same error.
 * - MCP hints: closing, reopening and revoking are `destructiveHint` (they change or remove, not only add), so that AI
 *   clients ask the user before acting.
 * - Each change is logged in `mcp_access_log`.
 * - Not exposed: voting, deleting a survey (votes must come from people, and a deletion can't be undone).
 *
 * @package McpServer
 */
class WriteTools
{

    use AddsTools;

    /** @var int Maximum length of a survey name (`survey.name`) */
    public const MAX_NAME_LENGTH = 45;

    /** @var PDO */
    private $db;
    /** @var Access */
    private $access;
    /** @var int The personal access token, for the log */
    private $apiTokenId;
    /** @var string Scope of the token */
    private $scope;
    /** @var ServerRequestInterface|null The MCP request: the chart link is issued for its host */
    private $request;

    /**
     * @param PDO $db
     * @param Access $access
     * @param int $apiTokenId
     * @param string $scope One of {@see ApiToken::SCOPES}
     * @param ServerRequestInterface|null $request Needed by the chart link tools
     */
    public function __construct(PDO $db, Access $access, int $apiTokenId, string $scope, ?ServerRequestInterface $request = null)
    {
        $this->db = $db;
        $this->access = $access;
        $this->apiTokenId = $apiTokenId;
        $this->scope = $scope;
        $this->request = $request;
    }

    /**
     * Register the write tools, for a `write` token only
     *
     * @param Builder $builder
     *
     * @return Builder
     */
    public function register(Builder $builder): Builder
    {
        if ($this->scope !== ApiToken::SCOPE_WRITE) {
            return $builder;
        }

        $surveyUuid = ['type' => 'string', 'pattern' => '^[A-Za-z0-9-]{1,64}$', 'description' => 'Survey UUID, from list_surveys'];
        $teamId = ['type' => 'integer', 'minimum' => 1, 'description' => 'Team ID, from list_teams'];
        $schema = static fn (array $properties, array $required): array => ['type' => 'object', 'properties' => $properties, 'required' => $required];

        self::addTool(
            $builder,
            fn (int $team_id, ?string $name = null): array => $this->createSurvey($team_id, $name),
            'create_survey',
            'Create a survey',
            "Creates an open survey for a team (f.e. for the current sprint), anonymous, and returns the link to share with the team to vote. Without a name, it's named with the team's naming pattern, as in the app.",
            new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false),
            $schema([
                'team_id' => $teamId,
                'name'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => self::MAX_NAME_LENGTH, 'description' => "Survey name, unique in the team. Default: the team's naming pattern"],
            ], ['team_id'])
        );
        self::addTool(
            $builder,
            fn (string $survey_uuid): array => $this->setClosed($survey_uuid, true),
            'close_survey',
            'Close a survey',
            'Closes an open survey: no more votes, and its results and comments become available. Can be undone with reopen_survey.',
            new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
            $schema(['survey_uuid' => $surveyUuid], ['survey_uuid'])
        );
        self::addTool(
            $builder,
            fn (string $survey_uuid): array => $this->setClosed($survey_uuid, false),
            'reopen_survey',
            'Reopen a survey',
            'Reopens a closed survey, f.e. closed by mistake: the team can vote again, and its results are no longer available until it is closed.',
            new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
            $schema(['survey_uuid' => $surveyUuid], ['survey_uuid'])
        );
        self::addTool(
            $builder,
            fn (int $team_id): array => $this->createChartLink($team_id),
            'create_chart_link',
            'Create a public chart link',
            "Publishes the team's morale chart: returns a link that anyone can open, without logging in, until it expires (about 6 months) or is revoked with revoke_chart_link. If the team already has one, returns it. Ask the user before sharing it.",
            new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false),
            $schema(['team_id' => $teamId], ['team_id'])
        );
        self::addTool(
            $builder,
            fn (int $team_id): array => $this->revokeChartLink($team_id),
            'revoke_chart_link',
            'Revoke the public chart link',
            "Revokes the team's public chart link: it no longer opens the chart. A new one can be created with create_chart_link.",
            new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
            $schema(['team_id' => $teamId], ['team_id'])
        );

        return $builder;
    }

    /**
     * Create an open survey
     *
     * @param int $teamId
     * @param string|null $name Null: the team's naming pattern
     *
     * @return array
     *
     * @throws ToolCallException
     */
    public function createSurvey(int $teamId, ?string $name = null): array
    {
        $this->checkScope();
        $team = $this->access->team($teamId, 'teams.surveys.canCreateOwn') ?? throw new ToolCallException("Team #$teamId not found");

        $name = trim((string) $name);
        if ($name === '') {
            $name = $this->patternName($team);
        }
        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new ToolCallException('The survey name is too long: ' . self::MAX_NAME_LENGTH . ' characters maximum');
        }

        //--- The user's daily limit, as in the app (Users\Limits): checked now, counted once created (not a name taken)
        $limits = new \Users\Limits($this->db);
        try {
            $limits->check($this->access->getUserId(), \Users\Limits::SURVEY);
        } catch (\Core\Exception\TooManyRequests $e) {
            throw new ToolCallException($e->getMessage());
        }

        try {
            $survey = (new \Surveys\Mapper($this->db))->save(new \Surveys\Entity(['team_id' => $teamId, 'name' => $name]));
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ToolCallException("A survey named \"$name\" already exists in this team");
            }
            throw $e;
        }
        $limits->count($this->access->getUserId(), \Users\Limits::SURVEY);

        $this->log('create_survey', (int) $survey->getId(), $teamId);

        return [
            'survey_uuid'  => $survey->getUuid(),
            'name'         => $survey->getName(),
            'team_id'      => $teamId,
            'status'       => 'open',
            'is_anonymous' => (bool) $survey->getIsAnonymous(),
            'vote_url'     => $this->baseUrl() . '/views/surveys/' . $survey->getUuid() . '/votes',
        ];
    }

    /**
     * Close or reopen a survey; nothing changes if it already has this status
     *
     * @param string $surveyUuid
     * @param bool $closed
     *
     * @return array
     *
     * @throws ToolCallException
     */
    public function setClosed(string $surveyUuid, bool $closed): array
    {
        $this->checkScope();
        $survey = $this->access->survey($surveyUuid, 'teams.surveys.canUpdateOwn') ?? throw new ToolCallException("Survey $surveyUuid not found");

        $changed = (bool) $survey->getIsClosed() !== $closed;
        if ($changed) {
            $survey->setIsClosed($closed);
            (new \Surveys\Mapper($this->db))->update($survey);
            $this->log($closed ? 'close_survey' : 'reopen_survey', (int) $survey->getId(), $survey->getTeamId());
        }

        return [
            'survey_uuid' => $survey->getUuid(),
            'name'        => $survey->getName(),
            'team_id'     => $survey->getTeamId(),
            'status'      => $closed ? 'closed' : 'open',
            'changed'     => $changed,
            'votes'       => (int) (new \Votes\Mapper($this->db))->getCountBySurveyId($survey->getId()),
        ];
    }

    /**
     * The team's public chart link: the existing one, or a new one (as `POST /api/teams/{id}/token`)
     *
     * @param int $teamId
     *
     * @return array
     *
     * @throws ToolCallException
     */
    public function createChartLink(int $teamId): array
    {
        $this->checkScope();
        $team = $this->chartTeam($teamId);
        $mapper = new \Tokens\Mapper($this->db);

        try {
            $token = $mapper->getByTeam($teamId);
            $created = false;
        } catch (\Core\Exception\NotFound $e) {
            $jwt = (new \Auth\Jwt($this->request))->withResource($team)->get()->toString();
            $token = $mapper->save(new \Tokens\Entity([
                'resource'    => \Auth\Acl::RESOURCE_TEAMS,
                'resource_id' => $teamId,
                'jwt'         => $jwt,
            ]));
            $created = true;
            $this->log('create_chart_link', null, $teamId);
        }

        $jwt = (string) $token->getJwt();

        return [
            'team_id'    => $teamId,
            'name'       => $team->getName(),
            'created'    => $created,
            'url'        => $this->baseUrl() . "/views/teams/$teamId/chart/token/$jwt",
            'expires_on' => \Auth\Jwt::parse($jwt)->claims()->get('exp')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /**
     * Revoke the team's public chart link (as `DELETE /api/teams/{id}/token`); nothing changes if there is none
     *
     * @param int $teamId
     *
     * @return array
     *
     * @throws ToolCallException
     */
    public function revokeChartLink(int $teamId): array
    {
        $this->checkScope();
        $team = $this->chartTeam($teamId);
        $mapper = new \Tokens\Mapper($this->db);

        try {
            $mapper->getByTeam($teamId);
            $mapper->deleteByResourceAndId(\Auth\Acl::RESOURCE_TEAMS, $teamId);
            $revoked = true;
            $this->log('revoke_chart_link', null, $teamId);
        } catch (\Core\Exception\NotFound $e) {
            $revoked = false;
        }

        return ['team_id' => $teamId, 'name' => $team->getName(), 'revoked' => $revoked];
    }

    /**
     * A team whose public chart link the user may manage (teams.canUpdateOwn)
     *
     * @param int $teamId
     *
     * @return \Teams\Entity
     *
     * @throws ToolCallException
     */
    private function chartTeam(int $teamId): \Teams\Entity
    {
        if ($this->request === null) {
            throw new ToolCallException('The chart link tools need the request');
        }

        return $this->access->team($teamId, 'teams.canUpdateOwn') ?? throw new ToolCallException("Team #$teamId not found");
    }

    /**
     * Scheme, host and port of the MCP request: the links point to the environment serving it; the chart link's
     * token is issued for this host, which the chart checks
     *
     * @return string f.e. https://www.smileagile.io
     */
    private function baseUrl(): string
    {
        return $this->request !== null
            ? \Core\Request::baseUrl($this->request)
            : 'https://' . Settings::getInstance()->host->domain_name;
    }

    /**
     * The name of the team's next survey, with its naming pattern, as the app's form
     *
     * @param \Teams\Entity $team
     *
     * @return string
     *
     * @throws ToolCallException No pattern, or not recognized
     */
    private function patternName(\Teams\Entity $team): string
    {
        $last = (new \Surveys\Mapper($this->db))->getByTeamId($team->getId(), null, 1);

        try {
            $name = trim((new \Surveys\SurveyPattern($team, $last[0] ?? null))->getProcessed());
        } catch (\Core\Exception\Runtime $e) {
            $name = '';
        }

        if ($name === '') {
            throw new ToolCallException('This team has no survey naming pattern: give a name');
        }

        return $name;
    }

    /**
     * @throws ToolCallException Not a `write` token
     */
    private function checkScope(): void
    {
        if ($this->scope !== ApiToken::SCOPE_WRITE) {
            throw new ToolCallException('This tool needs a personal access token with the "write" scope');
        }
    }

    /**
     * Log a change in `mcp_access_log`
     *
     * @param string $tool
     * @param int|null $surveyId
     * @param int $teamId
     */
    private function log(string $tool, ?int $surveyId, int $teamId): void
    {
        (new AccessLog\Mapper($this->db))->log($this->apiTokenId, $this->access->getUserId(), $tool, $surveyId, $teamId);
    }

}
