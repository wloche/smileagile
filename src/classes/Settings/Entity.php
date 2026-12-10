<?php
/**
 * Class Entity
 *
 * @package Settings
 */

declare(strict_types=1);

namespace Settings;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\NotImplemented;
use Core\Exception\Range;
use Core\Exception\Runtime;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use OpenApi\Spec as OAS;

/**
 * Class Entity
 *
 * @package Settings
 */
#[OAS\Schema(
    schema: 'Setting',
    required: ['domain', 'key', 'value'],
    properties: [
        new OAS\Property(property: 'setting_id', schema: new OAS\Schema(type: 'integer')),
        new OAS\Property(property: 'domain', schema: new OAS\Schema(type: 'string', example: 'sprints')),
        new OAS\Property(property: 'key', schema: new OAS\Schema(type: 'string', example: 'num')),
        new OAS\Property(property: 'value', schema: new OAS\Schema(type: 'string', description: 'A text: a number or a boolean kept as its text', example: '12')),
    ],
)]
class Entity extends DatabaseEntity implements ResourceInterface
{
    /** 0 until saved; null for an empty one (the ACL's check on creation) */
    protected ?int $setting_id = null;

    protected string $domain = '';
    protected string $key = '';
    /** A text: a number or a boolean sent is kept as its text (f.e. `is_under_maintenance`'s 0 or 1) */
    protected string $value = '';

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, bool $empty = false)
    {
        if ($empty) {
            //--- For Resource check usage, on creation
            return;
        }

        if (!array_key_exists('setting_id', $data)) {
            throw new Runtime('setting_id attribute is mandatory');
        }
        if (!array_key_exists('domain', $data)) {
            throw new Runtime('domain attribute is mandatory');
        }
        if (!array_key_exists('key', $data)) {
            throw new Runtime('key attribute is mandatory');
        }

        $this->setSettingId((int) ($data['setting_id'] ?? 0));
        $this->setDomain((string) $data['domain']);
        $this->setKey((string) $data['key']);
        $this->setValue((string) ($data['value'] ?? ''));
    }

    /**
     * Set primary key (setting_id)
     */
    public function setId(int $id): void
    {
        $this->setSettingId($id);
    }

    /**
     * Set setting_id (the primary key)
     */
    public function setSettingId(int $setting_id): void
    {
        $this->setting_id = $setting_id;
    }

    /** @inheritDoc */
    public function getId(): ?int
    {
        return $this->getSettingId();
    }

    /**
     * Get setting_id
     */
    public function getSettingId(): ?int
    {
        return $this->setting_id;
    }

    /**
     * Set domain
     */
    public function setDomain(string $domain): self
    {
        $this->domain = $domain;
        return $this;
    }
    /**
     * Get domain
     * @return string
     */
    public function getDomain(): string
    {
        return $this->domain;
    }

    /**
     * Set key
     */
    public function setKey(string $key): self
    {
        $this->key = $key;
        return $this;
    }
    /**
     * Get key
     * @return string
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * Set value
     */
    public function setValue(string $value): self
    {
        $this->value = $value;
        return $this;
    }
    /**
     * Get value
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Kinda a generic setter... for 'value' only!
     *
     * @param string $k
     * @param mixed  $v A JSON Patch's value: a text, a number or a boolean, kept as its text
     *
     * @throws NotImplemented
     * @throws Range Not a text, a number nor a boolean
     */
    public function set(string $k, mixed $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'value':
                $this->setValue(self::text($v, 'value'));
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function fields($includeKey = true, array $cols = []): array
    {
        return
            array_merge(
                $includeKey ? ['setting_id' => $this->getSettingId()] : [],
                [
                    'domain'      => $this->getDomain(),
                    'key'         => $this->getKey(),
                    'value'       => $this->getValue()
                ]
            );
    }

    /**
     * The setting created or updated: its domain and key (mandatory), its value
     *
     * @inheritDoc
     *
     * @throws Range A domain or a key missing, a value not a text, a number nor a boolean
     */
    public function fromArray(array $values): self
    {
        $newEntity = clone $this;

        if (array_key_exists('setting_id', $values)) {
            $newEntity->setSettingId((int) $values['setting_id']);
        }

        foreach (['domain', 'key'] as $mandatory) {
            if (!isset($values[$mandatory]) || !is_string($values[$mandatory]) || $values[$mandatory] === '') {
                throw new Range("\"$mandatory\" is mandatory, a text");
            }
        }

        $newEntity
            ->setDomain($values['domain'])
            ->setKey($values['key'])
            ->setValue(self::text($values['value'] ?? '', 'value'))
        ;

        return $newEntity;
    }

    /**
     * A value kept as a text: a text, a number or a boolean (`true`: "1", as PHP's)
     *
     * @param mixed $value
     * @param string $name
     * @return string
     *
     * @throws Range An array, an object, null
     */
    private static function text(mixed $value, string $name): string
    {
        if (!is_scalar($value)) {
            throw new Range("\"$name\" must be a text, a number or a boolean");
        }

        return (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId(): string
    {
        return Acl::RESOURCE_SETTINGS;
    }

}
