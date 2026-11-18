<?php
/**
 * Class Entities
 *
 * @package Core
 */

declare(strict_types=1);

namespace Core;

use Core\Exception\Runtime;
use Laminas\Permissions\Acl\ProprietaryInterface;

/**
 * Class Entities
 *
 * @package Core
 */
abstract class Entities implements \Iterator, \Countable
{
    /** Reindex the associative array, starting with 0 */
    public const int START_WITH_ZERO = 0x01;
    /** Reindex the associative array, starting with 1 */
    public const int START_WITH_ONE = 0x02;
    /** DO NOT reindex the associative array: keep the keys as they are */
    public const int KEEP_INDEXES = 0x04;
    /** What is the default behavior for the indexes */
    public const int DEFAULT = self::KEEP_INDEXES;

    /** One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES */
    private int $_options = self::DEFAULT;

    /** @var array<Entity> Entities */
    private array $_entities = [];

    /** Multiple owners */
    public const int NOT_SINGLE_OWNER = -1;
    /** user_id: the entities' owner, {@see NOT_SINGLE_OWNER} when several; null: none added */
    protected ?int $user_id = null;

    /**
     * Entities constructor
     *
     * @param int $options One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES
     *
     * @param \PDO|null $database Database instance
     *
     * @throws Runtime
     */
    final public function __construct(int $options = self::KEEP_INDEXES, private readonly ?\PDO $database = null)
    {
        $this->setOptions($options);
    }

    /**
     * Set options
     *
     * @param int $options One of DEFAULT, START_WITH_ZERO, START_WITH_ONE or KEEP_INDEXES
     *
     * @return self
     *
     * @throws Runtime
     */
    final public function setOptions(int $options): self
    {
        switch ($options) {
            case self::DEFAULT:
            case self::START_WITH_ZERO:
            case self::START_WITH_ONE:
            case self::KEEP_INDEXES:
                $this->_options = $options;
                break;
            default:
                throw new Runtime('Invalid option');
        }

        return $this;
    }

    /**
     * Count elements of an object
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->_entities);
    }

    /**
     * Get user_id
     * @return int|null
     */
    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    /**
     * Get Database
     *
     * @return \PDO
     */
    final protected function _getDatabase(): \PDO
    {
        return $this->database;
    }

    /**
     * Get entities
     *
     * @return array
     */
    final protected function _getEntities(): array
    {
        return $this->_entities;
    }

    /**
     * Set entities
     *
     * @param array $entities
     */
    final protected function _setEntities(array $entities): void
    {
        if (count($entities) === 0) {
            $this->_entities = [];
            return;
        }

        switch ($this->_options) {
            case self::START_WITH_ZERO:
                $entities = array_values($entities);
                break;
            case self::START_WITH_ONE:
                $entities = array_combine(range(1, count($entities)) , array_values($entities));
                break;
        }

        $this->_entities = $entities;
    }

    /**
     * Add one entity
     *
     * @param Entity $entity
     */
    final public function addEntity(Entity $entity): void
    {
        $this->_entities[] = $entity;

        if (!($entity instanceof ProprietaryInterface)) {
            return;
        }
        if ($this->user_id === null) {
            $this->user_id = $entity->getOwnerId();
        } elseif ($this->user_id !== $entity->getOwnerId()) {
            $this->user_id = self::NOT_SINGLE_OWNER;
        }
    }

    /**
     * Add multiple entities
     *
     * @param Entities $entities
     */
    final public function addEntities(Entities $entities): void
    {
        foreach ($entities as $entity) {
            $this->addEntity($entity);
        }
    }

    /**
     * @inheritDoc
     */
    final public function current(): mixed
    {
        return current($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function next(): void
    {
        next($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function key(): mixed
    {
        return key($this->_entities);
    }

    /**
     * @inheritDoc
     */
    final public function valid(): bool
    {
        $key = $this->key();
        return ($key !== null && $key !== false);
    }

    /**
     * @inheritDoc
     */
    final public function rewind(): void
    {
        reset($this->_entities);
    }

    /**
     * To Array
     *
     * @param string|null $col Only one column to extract?
     *
     * @return array
     *
     * @throws Exception\NotImplemented
     * @throws \ReflectionException
     */
    final public function toArray(?string $col = null): array
    {
        $res = [];
        /** @var Entity $entity */
        foreach ($this as $entity) {
            if ($col === null) {
                $res[] = $entity->toArray();
            } else {
                $res[] = $entity->get($col);
            }
        }
        return $res;
    }

    /**
     * To a JSON string
     *
     * @return string
     * @throws Exception\NotImplemented
     * @throws \ReflectionException
     */
    final public function toJson(): string
    {
        return (string) json_encode($this->toArray());
    }

}