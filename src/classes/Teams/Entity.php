<?php
/**
 * Class Entity
 *
 * @package Teams
 */

declare(strict_types=1);

namespace Teams;

use Ownership\Entities as Owners;
use Ownership\Entity   as Owner;
use Auth\MultiProprietaryInterface;
use \Core\Exception\Range;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Teams
 */
#[OAS\Schema(
    schema: 'Team',
    required: ['team_id', 'uuid', 'name', 'survey_pattern', 'survey_wording'],
    properties: [
        new OAS\Property(property: 'team_id', schema: new OAS\Schema(type: 'integer', example: 12)),
        new OAS\Property(property: 'uuid', schema: new OAS\Schema(ref: '#/components/schemas/Uuid')),
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', maxLength: self::NAME_MAX_LENGTH, example: 'Phoenix')),
        new OAS\Property(property: 'survey_pattern', schema: new OAS\Schema(ref: '#/components/schemas/SurveyPattern')),
        new OAS\Property(property: 'chart_filename', schema: new OAS\Schema(type: ['string', 'null'], description: "The chart's file name, when downloaded")),
        new OAS\Property(property: 'picture_name', schema: new OAS\Schema(type: ['string', 'null'], description: 'Its sharing picture, set by its upload')),
        new OAS\Property(property: 'survey_wording', schema: new OAS\Schema(ref: '#/components/schemas/SurveyWording')),
    ],
)]
#[OAS\Schema(
    schema: 'TeamInput',
    required: ['name'],
    properties: [
        new OAS\Property(property: 'name', schema: new OAS\Schema(type: 'string', maxLength: self::NAME_MAX_LENGTH, example: 'Phoenix')),
        new OAS\Property(property: 'survey_pattern', schema: new OAS\Schema(ref: '#/components/schemas/SurveyPattern')),
        new OAS\Property(property: 'chart_filename', schema: new OAS\Schema(type: 'string')),
        new OAS\Property(property: 'survey_wording', schema: new OAS\Schema(ref: '#/components/schemas/SurveyWording')),
    ],
)]
#[OAS\Schema(
    schema: 'SurveyPattern',
    description: "The next survey's proposed name: `%%YEAR%%`, `%%WEEK%%`, `%%WEEK-1%%`, `%%LAST+1%%`, `%%LAST+2%%` and `%%TEAM%%` replaced",
    type: 'string',
    example: 'Sprint %%YEAR%% WK%%WEEK%% %%TEAM%%',
)]
#[OAS\Schema(
    schema: 'SurveyWording',
    description: "The vote page's questions: 0, the last sprint; 1, the previous week; 2, this week; 3, since the last survey",
    type: 'integer',
    enum: [0, 1, 2, 3],
)]
class Entity extends \Core\DatabaseEntity implements ResourceInterface, MultiProprietaryInterface
{
    /** Null until saved, and for an empty team (a new one's form, the ACL's check on creation) */
    protected ?int $team_id = null;
    /** Set by the mapper ({@see Mapper}) */
    protected ?Owners $owners = null;
    protected string $uuid;
    protected string $name = '';
    protected string $survey_pattern = '';
    protected ?string $chart_filename = null;
    /** Set by the picture's upload only ({@see ApiController::uploadPicture()}): a storage's name */
    protected ?string $picture_name = null;
    protected int $survey_wording = 0;

    /** A name's length, the database's */
    public const int NAME_MAX_LENGTH = 45;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     *
     * @throws Range Without a name, or too long
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        $this->team_id = isset($data['team_id']) ? (int) $data['team_id'] : null;
        $this->uuid = isset($data['uuid']) ? (string) $data['uuid'] : $this->generateUuid();
        $this->name = self::validName($data['name'] ?? null);

        $this->survey_pattern = (string) ($data['survey_pattern'] ?? '');
        $this->chart_filename = (string) ($data['chart_filename'] ?? '');
        $this->picture_name   = (string) ($data['picture_name'] ?? '');
        $this->survey_wording = (int) ($data['survey_wording'] ?? 0);
    }

    /**
     * A team's name: mandatory, a text, trimmed, {@see NAME_MAX_LENGTH} characters at most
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
     * Set primary key (team_id)
     */
    public function setId(int $id): void
    {
        $this->setTeamId($id);
    }

    /**
     * Set team_id (primary key)
     */
    public function setTeamId(int $team_id): void
    {
        $this->team_id = $team_id;
    }

    /** @inheritDoc */
    public function getId(): int
    {
        return $this->getTeamId();
    }

    /**
     * Get team_id (primary key)
     */
    public function getTeamId(): int
    {
        return $this->team_id;
    }

    /**
     * Get uuid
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
     * @return string|null
     */
    public function getChartFilename(bool $raw = true): ?string
    {
        if ($raw) {
            return $this->chart_filename;
        }
        //--- Replace the %%TEAM%% token
        return str_replace('%%TEAM%%', $this->getName(), (string) $this->chart_filename);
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
     * @return string|null
     */
    public function getPictureName(bool $webPath = false): ?string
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
     * The team updated (PUT): its name (mandatory), its survey pattern, its chart's file name, its survey wording; the
     * others kept, its picture too (its upload's)
     *
     * @inheritDoc
     *
     * @throws Range Without a name, or too long
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        $newEntity->setName(self::validName($values['name'] ?? null));
        $newEntity->setSurveyPattern((string) ($values['survey_pattern'] ?? $this->survey_pattern));
        $newEntity->setChartFilename(
            array_key_exists('chart_filename', $values) ? (string) $values['chart_filename'] : $this->chart_filename
        );
        $newEntity->setSurveyWording((int) ($values['survey_wording'] ?? 0));

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true): array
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
     * @return Owner|null
     */
    public function getOwner(int $user_id): ?Owner
    {
        /** @var Owner $owner */
        foreach ($this->owners ?? [] as $owner) {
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
    public function getResourceId(): string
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
        $user = $userMapper->getById((int) $user_id);

        $teamMapper = new Mapper($app->getContainer()->get('db'));
        $teams = $teamMapper->getByDomainName($user);

        foreach ($teams as $team) {
            if ($team->getId() === $this->getId()) {
                return true;
            }
        }

        return false;
    }

}
