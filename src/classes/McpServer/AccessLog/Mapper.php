<?php
/**
 * Class Mapper
 *
 * @package McpServer\AccessLog
 */

declare(strict_types=1);

namespace McpServer\AccessLog;

/**
 * Class Mapper
 *
 * The access log of the MCP server (#923), table `mcp_access_log`: f.e. every read of the vote comments.
 *
 * @package McpServer\AccessLog
 */
class Mapper extends \Core\Mapper
{

    /** @var int Maximum number of entries returned */
    public const MAX_LIMIT = 100;
    /** @var int Default number of entries */
    public const DEFAULT_LIMIT = 50;

    /**
     * Log an access
     *
     * @param int $apiTokenId
     * @param int $userId
     * @param string $tool
     * @param int|null $surveyId
     * @param int|null $teamId Without a survey, f.e. a public chart link (#925)
     */
    public function log(int $apiTokenId, int $userId, string $tool, ?int $surveyId = null, ?int $teamId = null): void
    {
        $this->db->prepare('insert into mcp_access_log (api_token_id, user_id, tool, survey_id, team_id) values (:api_token_id, :user_id, :tool, :survey_id, :team_id)')
            ->execute([
                'api_token_id' => $apiTokenId,
                'user_id'      => $userId,
                'tool'         => $tool,
                'survey_id'    => $surveyId,
                'team_id'      => $teamId,
            ]);
    }

    /**
     * The entries, the most recent first, with the user, the token (never its hash), the survey and the team
     *
     * @param array{user_id?: int, survey_uuid?: string, from?: string, to?: string} $filters Dates: YYYY-MM-DD, UTC, inclusive
     * @param int $limit 1 to {@see MAX_LIMIT}
     *
     * @return array[]
     */
    public function search(array $filters, int $limit = self::DEFAULT_LIMIT): array
    {
        $where = [];
        $params = [];
        if (isset($filters['user_id'])) {
            $where[] = 'l.user_id = :user_id';
            $params['user_id'] = $filters['user_id'];
        }
        if (isset($filters['survey_uuid'])) {
            $where[] = 's.uuid = :survey_uuid';
            $params['survey_uuid'] = $filters['survey_uuid'];
        }
        if (isset($filters['from'])) {
            $where[] = 'l.created_on >= :from';
            $params['from'] = $filters['from'];
        }
        if (isset($filters['to'])) {
            $where[] = 'l.created_on < :to + INTERVAL 1 DAY';
            $params['to'] = $filters['to'];
        }

        $stmt = $this->db->prepare('select l.mcp_access_log_id, l.created_on, l.tool,
                u.user_id, u.firstname, u.lastname, u.email,
                t.api_token_id, t.name as token_name, t.token_prefix,
                s.uuid as survey_uuid, s.name as survey_name, tm.team_id, tm.name as team_name
            from mcp_access_log l
                join user u on u.user_id = l.user_id
                join api_token t on t.api_token_id = l.api_token_id
                left join survey s on s.survey_id = l.survey_id
                left join team tm on tm.team_id = coalesce(s.team_id, l.team_id)
            ' . ($where ? 'where ' . implode(' and ', $where) : '') . '
            order by l.created_on desc, l.mcp_access_log_id desc
            limit ' . max(1, min(self::MAX_LIMIT, $limit)));
        $stmt->execute($params);

        $entries = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $entries[] = [
                'mcp_access_log_id' => (int) $row['mcp_access_log_id'],
                'created_on'        => $row['created_on'],
                'tool'              => $row['tool'],
                'user'              => [
                    'user_id' => (int) $row['user_id'],
                    'name'    => trim($row['firstname'] . ' ' . $row['lastname']),
                    'email'   => $row['email'],
                ],
                'token'             => [
                    'api_token_id' => (int) $row['api_token_id'],
                    'name'         => $row['token_name'],
                    'token_prefix' => $row['token_prefix'],
                ],
                'survey'            => $row['survey_uuid'] === null ? null : [
                    'survey_uuid' => $row['survey_uuid'],
                    'name'        => $row['survey_name'],
                    'team_id'     => (int) $row['team_id'],
                    'team_name'   => $row['team_name'],
                ],
                'team'              => $row['team_id'] === null ? null : [
                    'team_id' => (int) $row['team_id'],
                    'name'    => $row['team_name'],
                ],
            ];
        }

        return $entries;
    }

}
