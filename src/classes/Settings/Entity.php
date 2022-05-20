<?php
/**
 * Class Entity
 *
 * @package Settings
 */

namespace Settings;

use Auth\Acl;
use Core\DatabaseEntity;
use Core\Exception\NotImplemented;
use Core\Exception\Runtime;
use Laminas\Permissions\Acl\Resource\ResourceInterface;

/**
 * Class Entity
 *
 * @package Settings
 */
class Entity extends DatabaseEntity implements ResourceInterface
{
    /** @var int setting_id */
    protected $setting_id;

    /** @var string domain */
    protected $domain;
    /** @var string key */
    protected $key;
    /** @var string value */
    protected $value;

    /** @var string created_on */
    protected $created_on;
    /** @var string updated_on */
    protected $updated_on;

    /**
     * Accept an array of data matching properties of this class
     * and create the class
     *
     * @param array $data The data to use to create
     * @param bool $empty
     * @throws Runtime If a mandatory attribute is missing
     */
    public function __construct(array $data, $empty = false)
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

        $this->setSettingId($data['setting_id'] ?? 0);
        $this->setDomain($data['domain']);
        $this->setKey($data['key']);
        $this->setValue($data['value'] ?? '');
    }

    /**
     * Set primary key (setting_id)
     * @param int $id
     */
    public function setId($id): void
    {
        $this->setSettingId($id);
    }

    /**
     * Set ownership_id (the primary key)
     * @param int $setting_id
     */
    public function setSettingId($setting_id): void
    {
        $this->setting_id = (int) $setting_id;
    }

    /** @inheritDoc */
    public function getId(): ?int
    {
        return $this->getSettingId();
    }

    /**
     * Get setting_id
     * @return int
     */
    public function getSettingId(): ?int
    {
        return $this->setting_id;
    }

    /**
     * Set domain
     * @param string $domain
     * @return Entity
     */
    public function setDomain($domain): self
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
     * @param string $key
     * @return Entity
     */
    public function setKey($key): self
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
     * @param string $value
     * @return Entity
     */
    public function setValue($value): self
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
     * Get created_on
     * @return string
     */
    public function getCreatedOn(): string
    {
        return $this->created_on;
    }

    /**
     * Get updated_on
     * @return string
     */
    public function getUpdatedOn(): string
    {
        return $this->updated_on;
    }

    /**
     * Kinda a generic setter... for 'is_favorite' only!
     *
     * @param string $k
     * @param $v
     *
     * @throws NotImplemented
     */
    public function set(string $k, $v): void
    {
        if (strpos($k, '/') === 0) {
            $k = substr($k, 1);
        }

        switch ($k) {
            case 'value':
                $this->setValue($v);
                break;
            default:
                throw new NotImplemented(__METHOD__ . "($k): column not supported");
        }
    }

    /**
     * @inheritDoc
     */
    protected function _toArray($includeKey = true, array $cols = []): array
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
     * @inheritDoc
     */
    public function fromArray(array $values): \Core\Entity
    {
        $newEntity = clone $this;

        if (array_key_exists('setting_id', $values)) {
            $newEntity->setSettingId($values['setting_id']);
        }

        $newEntity
            ->setDomain($values['domain'])
            ->setKey($values['key'])
            ->setValue($values['value'] ?? '')
        ;

        return $newEntity;
    }

    /**
     * @inheritDoc
     */
    public function getResourceId()
    {
        return Acl::RESOURCE_SETTINGS;
    }

}
