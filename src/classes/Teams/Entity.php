<?php
/**
 * Class Entity
 *
 * @package Teams
 */

namespace Teams;

use Ownership\Entities as Owners;
use Ownership\Entity   as Owner;
use Auth\MultiProprietaryInterface;
use \Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Teams
 */
class Entity extends \Core\DatabaseEntity implements ResourceInterface, MultiProprietaryInterface
{
    /** @var int team_id */
    protected $team_id;
    /** @var Owners owners */
    protected $owners;
    /** @var string uuid */
    protected $uuid;
    /** @var string name */
    protected $name = '';
    /** @var string Survey pattern */
    protected $survey_pattern;
    /** @var string Chart filename */
    protected $chart_filename;
    /** @var string Picture name */
    protected $picture_name;
    /** @var int Survey wording */
    protected $survey_wording = 0;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range
     * @todo Sanity checks
     * @todo Populate $survey_pattern from the database
     */
    public function __construct(array $data, $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        $this->team_id = $data['team_id'] ?? null;

        if (!array_key_exists('uuid', $data)) {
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

        $this->survey_pattern = $data['survey_pattern'] ?? '';
        $this->chart_filename = $data['chart_filename'] ?? '';
        $this->picture_name   = $data['picture_name']   ?? '';
        $this->survey_wording = $data['survey_wording'] ?? 0;
    }

    /**
     * Set primary key (team_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setTeamId($id);
    }

    /**
     * Set team_id (primary key)
     * @param $team_id
     */
    public function setTeamId($team_id): void
    {
        $this->team_id = (int) $team_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getTeamId();
    }

    /**
     * Get team_id (primary key)
     * @return int
     */
    public function getTeamId(): int
    {
        return $this->team_id;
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
     * Set survey pattern
     * @param string $survey_pattern
     * @return self
     */
    public function setSurveyPattern(string $survey_pattern): self
    {
        $this->survey_pattern = $survey_pattern;
        return $this;
    }

    /**
     * Get survey pattern
     * @return string
     */
    public function getSurveyPattern(): string
    {
        return $this->survey_pattern;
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
        return str_replace('%%TEAM%%', $this->getName(), $this->chart_filename);
    }


    /**
     * Set picture_name
     * @param string $picture_name
     * @return self
     */
    public function setPictureName(?string $picture_name): self
    {
        $this->picture_name = $picture_name;
        return $this;
    }

    /**
     * Get picture_name
     * @param bool $webPath If true, return the web path (from /public): an S3 picture's behind CloudFront, a local one's
     *                      (Pictures\Storages::webPath())
     * @return string
     */
    public function getPictureName($webPath = false): ?string
    {
        if (!$webPath) {
            return $this->picture_name;
        }
        return Pictures\Storages::webPath((string) $this->picture_name);
    }

    /**
     * Get survey_wording
     * @return int
     */
    public function getSurveyWording(): int
    {
        return $this->survey_wording;
    }

    /**
     * Set survey_wording
     * @param int $survey_wording
     * @return self
     */
    public function setSurveyWording(int $survey_wording): self
    {
        $this->survey_wording = $survey_wording;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        $newEntity->setName($values['name']);
        $newEntity->setSurveyPattern($values['survey_pattern']);
        $newEntity->setChartFilename($values['chart_filename']);
        $newEntity->setPictureName($values['picture_name'] ?? null);
        $newEntity->setSurveyWording($values['survey_wording'] ?? 0);

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true): array
    {
        return
            array_merge(
                $includeKey ? ['team_id' => $this->getTeamId()] : [],
                [
                    'uuid'           => $this->getUuid(),
                    'name'           => $this->getName(),
                    'survey_pattern' => $this->getSurveyPattern(),
                    'chart_filename' => $this->getChartFilename(),
                    'picture_name'   => $this->getPictureName(),
                    'survey_wording' => $this->getSurveyWording()
                ]
            );
    }

    /**
     * @inheritDoc
     */
    public function getOwners(): ?Owners
    {
        return $this->owners;
    }

    /**
     * Get the Ownership of a given user
     *
     * @param int $user_id
     * @return Owner
     */
    public function getOwner(int $user_id): ?Owner
    {
        /** @var $owner Owner */
        foreach ($this->owners as $owner) {
            if ($owner->getUserId() === $user_id) {
                return $owner;
            }
        }
        return null;
    }

    /**
     * Set owners
     * @param Owners $owners
     * @return self
     */
    public function setOwners(Owners $owners): self
    {
        $this->owners = $owners;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return \Auth\Acl::RESOURCE_TEAMS;
    }

    /**
     * Is the given user a legit (potential) owner?
     *
     * @param int $user_id User Id
     * @return bool
     *
     * @throws \Core\Exception\Runtime
     * @throws \Core\Exception
     * @throws \Core\Exception\NotFound
     * @throws Range
     */
    public function isOwner($user_id): bool
    {
        $app = \Core\App::getInstance();

        $userMapper = new \Users\Mapper($app->getContainer()->get('db'));
        $user = $userMapper->getById($user_id);

        $teamMapper = new Mapper($app->getContainer()->get('db'));
        $teams = $teamMapper->getByDomainName($user);

        foreach ($teams as $team) {
            if ($team->getId() === $this->getId()) {
//                trigger_error(__METHOD__ . "({$user_id}): TRUE", E_USER_NOTICE);
                return true;
            }
        }

//        trigger_error(__METHOD__ . "({{$user_id}}): FALSE", E_USER_NOTICE);
        return false;
    }

}
