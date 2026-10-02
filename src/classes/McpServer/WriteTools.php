<?php
/**
 * Class WriteTools
 *
 * @package McpServer
 */

namespace McpServer;

use ApiTokens\Entity as ApiToken;
use Core\Settings;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Builder;
use PDO;

/**
 * Class WriteTools
 *
 * The write tools of the MCP server (#925), for a personal access token with the `write` scope only: they are not
 * even listed for a `read` token, and each tool checks the scope again.
 *
 * - Same permissions as the app ({@see Access}): `teams.surveys.canCreateOwn` to create a survey,
 *   `teams.surveys.canUpdateOwn` to close or reopen one. Not found and not allowed give the same error.
 * - MCP hints: closing and reopening are `destructiveHint` (they change a survey, not only add), so that AI clients ask
 *   the user before acting.
 * - Each change is logged in `mcp_access_log`.
 * - Not exposed: voting, deleting a survey (votes must come from people, and a deletion can't be undone).
 *
 * @package McpServer
 */
class WriteTools
{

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

    /**
     * @param PDO $db
     * @param Access $access
     * @param int $apiTokenId
     * @param string $scope One of {@see ApiToken::SCOPES}
     */
    public function __construct(PDO $db, Access $access, int $apiTokenId, string $scope)
    {
        $this->db = $db;
        $this->access = $access;
        $this->apiTokenId = $apiTokenId;
        $this->scope = $scope;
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
        $schema = static fn (array $properties, array $required): array => ['type' => 'object', 'properties' => $properties, 'required' => $required];

        return $builder
            ->addTool(
                fn (int $team_id, ?string $name = null): array => $this->createSurvey($team_id, $name),
                'create_survey',
                'Create a survey',
                "Creates an open survey for a team (f.e. for the current sprint), anonymous, and returns the link to share with the team to vote. Without a name, it's named with the team's naming pattern, as in the app.",
                new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false),
                $schema([
                    'team_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Team ID, from list_teams'],
                    'name'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => self::MAX_NAME_LENGTH, 'description' => "Survey name, unique in the team. Default: the team's naming pattern"],
                ], ['team_id'])
            )
            ->addTool(
                fn (string $survey_uuid): array => $this->setClosed($survey_uuid, true),
                'close_survey',
                'Close a survey',
                'Closes an open survey: no more votes, and its results and comments become available. Can be undone with reopen_survey.',
                new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
                $schema(['survey_uuid' => $surveyUuid], ['survey_uuid'])
            )
            ->addTool(
                fn (string $survey_uuid): array => $this->setClosed($survey_uuid, false),
                'reopen_survey',
                'Reopen a survey',
                'Reopens a closed survey, f.e. closed by mistake: the team can vote again, and its results are no longer available until it is closed.',
                new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
                $schema(['survey_uuid' => $surveyUuid], ['survey_uuid'])
            );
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

        try {
            $survey = (new \Surveys\Mapper($this->db))->save(new \Surveys\Entity(['team_id' => $teamId, 'name' => $name]));
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ToolCallException("A survey named \"$name\" already exists in this team");
            }
            throw $e;
        }

        $this->log('create_survey', (int) $survey->getId());

        return [
            'survey_uuid'  => $survey->getUuid(),
            'name'         => $survey->getName(),
            'team_id'      => $teamId,
            'status'       => 'open',
            'is_anonymous' => (bool) $survey->getIsAnonymous(),
            'vote_url'     => 'https://' . Settings::getInstance()->host->domain_name . '/views/surveys/' . $survey->getUuid() . '/votes',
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
            $this->log($closed ? 'close_survey' : 'reopen_survey', (int) $survey->getId());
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
     * @param int $surveyId
     */
    private function log(string $tool, int $surveyId): void
    {
        (new AccessLog\Mapper($this->db))->log($this->apiTokenId, $this->access->getUserId(), $tool, $surveyId);
    }

}
