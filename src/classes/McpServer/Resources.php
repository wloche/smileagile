<?php
/**
 * Class Resources
 *
 * @package McpServer
 */

declare(strict_types=1);

namespace McpServer;

use Core\Settings;
use Mcp\Server\Exception\ResourceNotFoundException;
use Mcp\Schema\Annotations;
use Mcp\Schema\Enum\Role;
use Mcp\Server\Builder;
use PDO;
use Slim\Views\Twig;

/**
 * Class Resources
 *
 * The resources of the MCP server:
 * - A team's morale chart, as a PNG image: the app's chart ({@see \Charts\ViewsController::drawGrid()}), same access as
 *   `/views/teams/{id}/chart`. Always PNG, the format AI clients display, also for a team whose chart is SVG.
 * - The guest documentation, as Markdown: the content of the app's pages, rendered by Twig then converted.
 *
 * @package McpServer
 */
class Resources
{

    /** URI template of a team's chart */
    public const string CHART_URI = 'smileagile://teams/{team_id}/chart.png';

    /** The documentation's guides (Guest\Guides), by name: smileagile://docs/{name} */
    public const string DOCUMENTATION_URI = 'smileagile://docs/';


    /**
     * @param PDO $db
     * @param Access $access
     * @param Twig $view The app's Twig, to render the documentation
     */
    public function __construct(private readonly PDO $db, private readonly Access $access, private readonly Twig $view)
    {
    }

    /**
     * Register the resources
     *
     * @param Builder $builder
     *
     * @return Builder
     */
    public function register(Builder $builder): Builder
    {
        $builder->addResourceTemplate(
            fn (string $team_id): array => $this->chart($team_id),
            self::CHART_URI,
            'team_chart',
            "A team's morale chart",
            "The team's morale chart, as in the app: its last closed surveys (sprints), the votes per happiness value (0 = very unhappy to 5 = very happy), the deviation and the average. team_id: from list_teams.",
            'image/png',
            new Annotations([Role::User, Role::Assistant], 0.5)
        );

        foreach (\Guest\Guides::PAGES as $name => $page) {
            $builder->addResource(
                fn (): array => $this->documentation($name),
                self::DOCUMENTATION_URI . $name,
                $name,
                $page['title'],
                $page['description'],
                'text/markdown',
                null,
                new Annotations([Role::User, Role::Assistant], 0.3)
            );
        }

        return $builder;
    }

    /**
     * A team's chart, as the app draws it, in PNG
     *
     * @param string $teamId From the URI
     *
     * @return array{blob: string, mimeType: string}
     *
     * @throws ResourceNotFoundException Not found, or not allowed (same error)
     */
    public function chart(string $teamId): array
    {
        $team = ctype_digit($teamId) ? $this->access->team((int) $teamId, 'teams.canReadOwn') : null;
        if ($team === null) {
            throw new ResourceNotFoundException(str_replace('{team_id}', $teamId, self::CHART_URI));
        }

        $grid = \Charts\ViewsController::drawGrid(
            $this->db,
            $team,
            (int) Settings::getInstance()->sprints->num,
            new \Charts\Formatters\GdGrid()
        );

        return ['blob' => base64_encode($grid->getImage()), 'mimeType' => 'image/png'];
    }

    /**
     * A documentation's guide, in Markdown (Guest\Guides), its addresses the production's
     *
     * @param string $name One of {@see \Guest\Guides::PAGES}
     *
     * @return array{text: string, mimeType: string}
     */
    public function documentation(string $name): array
    {
        $host = 'https://' . Settings::getInstance()->host->domain_name;

        return ['text' => (new \Guest\Guides($this->view))->markdown($name, $host), 'mimeType' => 'text/markdown'];
    }

}
