<?php
/**
 * Class Mapper
 *
 * @package Settings
 */

namespace Settings;

use Core\Exception\NotFound;
use Core\Exception\Runtime;
use \Core\Exception\Range;

/**
 * Class Mapper
 *
 * @package Settings
 */
class Mapper extends \Core\Mapper
{

    /**
     * Get a setting by its ID
     *
     * @param int $id setting_id
     * @return Entity
     *
     * @throws Range
     * @throws Runtime
     * @throws NotFound
     */
    public function getById($id): Entity
    {
        if (!filter_var($id, FILTER_SANITIZE_NUMBER_INT) || $id <= 0) {
            throw new Range('"setting_id" must be an INT > 0');
        }

        $sql = 'SELECT setting_id, domain, `key`, value
            from setting
            where setting_id = :setting_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['setting_id' => (int) $id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("Setting #$id does not exist");
    }

    /**
     * Get ALL settings
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getAll(): Entities
    {
        $sql = 'SELECT setting_id, domain, `key`, value
            from setting
            order by domain, `key`';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute();

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get settings by domain
     *
     * @param string $domain domain
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     */
    public function getByDomain($domain): Entities
    {
        $sql = 'SELECT setting_id, domain, `key`, value
            from setting
            where domain = :domain
            order by `key`';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([ 'domain' => $domain ]);

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get setting by domain/key
     *
     * @param string $domain domain
     * @param string $key Key
     *
     * @return Entities
     *
     * @throws Runtime
     * @throws Range
     * @throws NotFound
     */
    public function getByDomainKey($domain, $key): Entity
    {
        $sql = 'SELECT setting_id, domain, `key`, value
            from setting
            where domain = :domain
             and `key` = :key
            order by `key`';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            [
                'domain' => $domain,
                'key'    => $key
            ]
        );

        $entities = new Entities();
        if ($result !== false) {
            return new Entity($stmt->fetch());
        }

        throw new NotFound("Seetting $domain/$key not found");
    }

    /**
     * Delete a setting
     *
     * @param Entity $setting
     * @throws Runtime
     */
    public function delete(Entity $setting): void
    {
        $sql = 'DELETE from setting
            where setting_id = :setting_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['setting_id'=> $setting->getSettingId()]);

        if (!$result) {
            throw new Runtime("Cannot delete Setting #{$setting->toJson()}");
        }
    }

    /**
     * Save a setting
     *
     * @param Entity $setting
     * @return Entity
     * @throws Runtime
     */
    public function save(Entity $setting): Entity
    {
        $entity = clone $setting;

        $sql = 'insert into setting
            (domain, `key`, value) values
            (:domain, :key, :value)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            throw new Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update a setting
     *
     * @param Entity $setting
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function update(Entity $setting): Entity
    {
        $sql = 'update setting
            set value = :value,
                updated_on = now()
            where setting_id = :setting_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            $setting->toArray(
                true,
                [ 'setting_id', 'value' ]
            )
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$setting->getSettingId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not update the setting");
        }

        return $this->getById($setting->getSettingId());
    }

}
