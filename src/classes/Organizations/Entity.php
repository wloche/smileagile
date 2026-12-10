<?php
/**
 * Class Entity
 *
 * @package Organizations
 */

declare(strict_types=1);

namespace Organizations;

use \Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\ProprietaryInterface;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Organizations
 */
#[OAS\Schema(
    schema: 'Department',
    description: 'A department (an organization): teams, their morale together',
    required: ['organization_id', 'uuid', 'name'],
    properties: [
        new OAS\Property(property: 'organization_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'user_id', schema: new OAS\Schema(type: 'integer', description: 'Its owner')),
        new OAS\Property(property: 'uuid', schema: new OAS\Schema(ref: '#/components/schemas/Uuid')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Engineering')),
        new OAS\Property(property: 'day_shift', schema: new OAS\Schema(type: 'integer', description: "Days taken off a survey's opening date to pick its week (3: opened Monday to Wednesday, the previous week)")),
        new OAS\Property(property: 'aggregated_weeks', schema: new OAS\Schema(type: 'integer', minimum: 1, description: "Weeks aggregated in the department's chart")),
        new OAS\Property(property: 'chart_filename', schema: new OAS\Schema(type: ['string', 'null'])),
    ],
)]
#[OAS\Schema(
    schema: 'DepartmentInput',
    required: ['name'],
    properties: [
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', example: 'Engineering')),
        new OAS\Property(property: 'day_shift', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'aggregated_weeks', schema: new OAS\Schema(type: 'integer', minimum: 1)),
        new OAS\Property(property: 'chart_filename', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'teams', schema: new OAS\Schema(type: 'array', items: new OAS\Schema\Items(type: 'integer'), description: 'Its teams: yours, or attached already')),
    ],
)]
class Entity extends \Core\DatabaseEntity implements ResourceInterface, ProprietaryInterface
{
    /** Null until saved, and for an empty one (a new one's form, the ACL's check on creation) */
    protected ?int $organization_id = null;
    /** Its owner */
    protected ?int $user_id = null;
    protected string $uuid;
    protected string $name = '';
    /** Day shift when generating the chart */
    protected int $day_shift = 0;
    /** Aggregated Weeks when generating the chart */
    protected int $aggregated_weeks = 1;
    protected ?string $chart_filename = self::DEFAULT_CHART_FILENAME;
    /** Default chart file name */
    private const string DEFAULT_CHART_FILENAME = '%%NAME%% Happiness.png';

    /** A name's length, the database's */
    public const int NAME_MAX_LENGTH = 45;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range Without its owner, without a name or too long
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            $this->uuid = $this->generateUuid();
            return;
        }

        $this->organization_id = isset($data['organization_id']) ? (int) $data['organization_id'] : null;

        if (!array_key_exists('user_id', $data)) {
            throw new Range('"user_id" is mandatory');
        }
        $this->user_id = (int) $data['user_id'];

        $this->uuid = !empty($data['uuid']) ? (string) $data['uuid'] : $this->generateUuid();
        $this->name = self::validName($data['name'] ?? null);

        $this->day_shift        = (int) ($data['day_shift'] ?? 0);
        $this->aggregated_weeks = (int) ($data['aggregated_weeks'] ?? 1);
        $this->chart_filename   = (string) ($data['chart_filename'] ?? self::DEFAULT_CHART_FILENAME);
    }

    /**
     * An organization's name: mandatory, a text, trimmed, {@see NAME_MAX_LENGTH} characters at most
     *
     * @param mixed $name
     * @return string
     *
     * @throws Range
     */
    private static function validName(mixed $name): string
    {
        $name = is_scalar($name) ? trim((string) $name) : '';
        if ($name === '') {
            throw new Range('"name" is mandatory');
        }
        if (strlen($name) > self::NAME_MAX_LENGTH) {
            throw new Range('"name" cannot exceed ' . self::NAME_MAX_LENGTH . ' chars');
        }

        return $name;
    }

    /**
     * The chart's file name: its format (Charts\FormatterGrid::strategy()), a PNG or an SVG; empty, a PNG
     *
     * @param mixed $filename
     * @return string
     *
     * @throws Range
     */
    private static function validChartFilename(mixed $filename): string
    {
        $filename = is_scalar($filename) ? trim((string) $filename) : '';
        if ($filename !== '' && !in_array(pathinfo($filename, PATHINFO_EXTENSION), ['png', 'svg'], true)) {
            throw new Range('"chart_filename" must end with .png or .svg');
        }

        return $filename;
    }

    /**
     * Set primary key (organization_id)
     */
    public function setId(int $id): void
    {
        $this->setOrganizationId($id);
    }

    /**
     * Set organization_id (primary key)
     */
    public function setOrganizationId(int $organization_id): void
    {
        $this->organization_id = $organization_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getOrganizationId();
    }

    /**
     * Get organization_id (primary key)
     * @return int
     */
    public function getOrganizationId(): int
    {
        return $this->organization_id;
    }

    /**
     * Set user_id
     * @param int $user_id
     * @return Entity
     */
    public function setUserId(int $user_id): self
    {
        $this->user_id = $user_id;
        return $this;
    }
    /**
     * Get user_id
     * @return int
     */
    public function getUserId(): int
    {
        return $this->user_id;
    }

    /**
     * Get uuid
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Set name
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
    /**
     * Get name
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Set day shift when generating the chart
     * @param int $day_shift
     * @return self
     */
    public function setDayShift(int $day_shift): self
    {
        $this->day_shift = $day_shift;
        return $this;
    }

    /**
     * Set day shift when generating the chart
     * @return int
     */
    public function getDayShift(): int
    {
        return $this->day_shift;
    }

    /**
     * Set Aggregated Weeks when generating the chart
     * @param int $aggregated_weeks
     * @return self
     */
    public function setAggregatedWeeks(int $aggregated_weeks): self
    {
        $this->aggregated_weeks = $aggregated_weeks;
        return $this;
    }

    /**
     * Set Aggregated Weeks when generating the chart
     * @return int
     */
    public function getAggregatedWeeks(): int
    {
        return $this->aggregated_weeks;
    }

    /**
     * Set chart's filename
     * @param string $chart_filename
     * @return self
     */
    public function setChartFilename(?string $chart_filename): self
    {
        $this->chart_filename = $chart_filename;
        return $this;
    }

    /**
     * Get chart's filename
     * @param bool $raw If true, return the parameter value, if false, interpret the value (evaluate %%NAME%%)
     * @return string|null
     */
    public function getChartFilename(bool $raw = true): ?string
    {
        if ($raw) {
            return $this->chart_filename;
        }
        //--- Replace the %%NAME%% token
        return str_replace('%%NAME%%', $this->getName(), (string) $this->chart_filename);
    }

    /**
     * The organization created or updated: its name (mandatory), its periods' day shift and weeks, its chart's file name;
     * its owner and UUID kept
     *
     * @inheritDoc
     *
     * @throws Range Without a name, or too long; a chart's file name not a PNG nor an SVG
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        $newEntity->setName(self::validName($values['name'] ?? null));
        $newEntity->setDayShift((int) ($values['day_shift'] ?? 0));
        $newEntity->setAggregatedWeeks((int) ($values['aggregated_weeks'] ?? 1));
        $newEntity->setChartFilename(self::validChartFilename($values['chart_filename'] ?? self::DEFAULT_CHART_FILENAME));

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['organization_id' => $this->getOrganizationId()] : [],
                [
                    'user_id'          => $this->getUserId(),
                    'uuid'             => $this->getUuid(),
                    'name'             => $this->getName(),
                    'day_shift'        => $this->getDayShift(),
                    'aggregated_weeks' => $this->getAggregatedWeeks(),
                    'chart_filename'   => $this->getChartFilename()
                ]
            );
    }

    /**
     * @inheritDoc
     */
    public function getOwnerId(): int
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId(): string
    {
        return 'organizations';
    }

}
