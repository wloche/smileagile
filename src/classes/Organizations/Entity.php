<?php
/**
 * Class Entity
 *
 * @package Organizations
 */

namespace Organizations;

use \Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Laminas\Permissions\Acl\ProprietaryInterface;

/**
 * Class Entity
 *
 * @package Organizations
 */
class Entity extends \Core\DatabaseEntity implements ResourceInterface, ProprietaryInterface
{
    /** @var int organization_id */
    protected $organization_id;
    /** @var int user_id */
    protected $user_id;
    /** @var string uuid */
    protected $uuid;
    /** @var string name */
    protected $name = '';
    /** @var int Day shift when generating the chart */
    protected $day_shift = 0;
    /** @var int Aggregated Weeks when generating the chart */
    protected $aggregated_weeks = 0;
    /** @var string Chart filename */
    protected $chart_filename = self::DEFAULT_CHART_FILENAME;
    /** @var string Default chart file name */
    private const DEFAULT_CHART_FILENAME = '%%NAME%% Happiness.png';

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range
     * @throws \Exception
     * @todo Sanity checks
     */
    public function __construct(array $data, $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            $this->uuid = bin2hex(random_bytes(18));
            return;
        }

        $this->organization_id = $data['organization_id'] ?? null;

        if (!array_key_exists('user_id', $data)) {
            throw new Range('"user_id" is mandatory');
        }
        $this->user_id = (int) $data['user_id'];

        if (!array_key_exists('uuid', $data) || !$data['uuid']) {
            $this->uuid = bin2hex(random_bytes(18));
        } else {
            $this->uuid = $data['uuid'];
        }

        $data['name'] = trim($data['name'] ?? '');
        if (!$data['name']) {
            throw new Range('"name" is mandatory');
        }
        if (strlen($data['name']) > 45) {
            throw new Range('"name" cannot exceed 45 chars');
        }
        $this->name = $data['name'];

        $this->day_shift        = $data['day_shift'] ?? 0;
        $this->aggregated_weeks = $data['aggregated_weeks'] ?? 1;
        $this->chart_filename   = $data['chart_filename'] ?? self::DEFAULT_CHART_FILENAME;
    }

    /**
     * Set primary key (organization_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setOrganizationId($id);
    }

    /**
     * Set organization_id (primary key)
     * @param $organization_id
     */
    public function setOrganizationId($organization_id): void
    {
        $this->organization_id = (int) $organization_id;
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
     * @param bool $raw If true, return the parameter value, if false, interpret the value (evaluate %%TEAM%%)
     * @return string
     */
    public function getChartFilename($raw = true): ?string
    {
        if ($raw) {
            return $this->chart_filename;
        }
        //--- Replace the %%TEAM%% token
        return str_replace('%%NAME%%', $this->getName(), $this->chart_filename);
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        $newEntity->setName($values['name']);
        $newEntity->setDayShift($values['day_shift'] ?? 0);
        $newEntity->setAggregatedWeeks($values['aggregated_weeks'] ?? 1);
        $newEntity->setChartFilename($values['chart_filename'] ?? self::DEFAULT_CHART_FILENAME);

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true): array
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
    public function getOwnerId()
    {
        return $this->getUserId();
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return 'organizations';
    }

}
