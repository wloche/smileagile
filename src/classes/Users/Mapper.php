<?php
/**
 * Class Mapper
 *
 * @package Users
 */

namespace Users;

use Core\Env;
use Core\Exception\Forbidden;
use Core\Exception\NotFound;
use Core\Exception\Range;
use Core\Exception\Runtime;

/**
 * Class Mapper
 *
 * @package Users
 */
class Mapper extends \Core\Mapper
{

    /** @var array Updatable columns */
//    private static $updatableCols = [
//        'email', 'firstname', 'middlename', 'lastname',
//        'plan', 'plan_expires',
//        'is_email_validated', 'is_active'
//    ];

    /**
     * Get all users
     *
     * @return Entities
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function getAll(): Entities
    {
        $sql = 'SELECT * from user';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute();
        if (!$result) {
            throw new NotFound('No users');
        }

        $entities = new Entities();
        if ($result !== false) {
            while ($row = $stmt->fetch()) {
                $entities->addEntity(new Entity($row));
            }
        }

        return $entities;
    }

    /**
     * Get one user by its ID
     *
     * @param int $user_id
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getById($user_id): Entity
    {
        if (!filter_var($user_id, FILTER_VALIDATE_INT)) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT *
            from user
            where user_id = :user_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => (int) $user_id]);

        if ($result) {
            $res = $stmt->fetch();
            if ($res !== false) {
                return new Entity($res);
            }
        }

        throw new NotFound("User id='$user_id' does not exist");
    }

    /**
     * Get users by their IDs
     *
     * @param array $user_ids
     *
     * @return Entities
     *
     * @throws Range
     * @throws Runtime
     */
    public function getByIds(array $user_ids): Entities
    {
        $entities = new Entities();

        if (!count($user_ids)) {
            return $entities;
        }

        $in  = str_repeat('?,', count($user_ids) - 1) . '?';
        $sql = "SELECT *
            from user
            where user_id IN ($in)";


        $stmt = $this->db->prepare($sql);
        $types = str_repeat('s', count($user_ids));
        $result = $stmt->execute($user_ids);

        if ($result === false) {
            throw new Runtime("Cannot fetch users by IDs");
        }

        while ($row = $stmt->fetch()) {
            $entities->addEntity(new Entity($row));
        }

        return $entities;
    }

    /**
     * Get a user of a given email
     *
     * @param string $email Email
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getByEmail($email): Entity
    {
        $sql = 'SELECT *
            from user
            where email = :email';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['email' => $email]);
        if ($result) {
            $row = $stmt->fetch();
            if ($row !== false) {
                return new Entity($row);
            }
        }

        throw new NotFound('Either the email and/or the password is wrong');
    }

    /**
     * Get users given a list of roles
     *
     * @param array $roles Roles
     *
     * @return Entities
     *
     * @throws Range|Runtime
     */
    public function getByRoles(array $roles): Entities
    {
        $entities = new Entities();

        if (count($roles) === 0) {
            return $entities;
        }

        $inRoles  = str_repeat('?,', count($roles) - 1) . '?';
        $sql = "SELECT distinct user.*
            from user, role
            where role.role in ($inRoles) and role.user_id = user.user_id
            order by user_id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($roles);
        if ($result === false) {
            throw new Runtime('No users matches with the given roles: "' . implode(',', $roles) . '"');
        }

        while ($row = $stmt->fetch()) {
            $entities->addEntity(new Entity($row));
        }

        return $entities;
    }

    /**
     * Get a User by its UUID
     *
     * @param $uuid
     *
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     */
    public function getByUuid($uuid): Entity
    {
        $sql = 'SELECT *
            from user
            where uuid = :uuid';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['uuid' => $uuid]);
        if ($result) {
            $row = $stmt->fetch();
            if ($row !== false) {
                return new Entity($row);
            }
        }

        throw new NotFound('The UUID is not not found');
    }

    /**
     * Save a User
     *
     * @param Entity $user
     *
     * @return Entity
     *
     * @throws Runtime
     */
    public function save(Entity $user): Entity
    {
        $entity = clone $user;

        $sql = 'insert into user
            (uuid, api_key, 
             email, firstname, middlename, lastname, language,
             plan, plan_expires, 
             is_sharing_teams_with_peers, is_sharing_teams_across_org,
             is_email_validated, is_active, hash) values
            (:uuid, :api_key, 
             :email, :firstname, :middlename, :lastname, :language, 
             :plan, :plan_expires, 
             :is_sharing_teams_with_peers, :is_sharing_teams_across_org,
             :is_email_validated, :is_active, :hash)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime('Could not save record');
        }

        $entity->setId($this->db->lastInsertId());
        return $entity;
    }

    /**
     * Update is_email_validated
     *
     * @param Entity $user
     * @param bool $bl
     *
     * @throws Runtime
     */
    public function setIsEmailValidated(Entity $user, $bl = true): void
    {
        $sql = 'update user set is_email_validated = :is_email_validated where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            [
                'user_id'            => $user->getId(),
                'is_email_validated' => (int) $bl
            ]
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime('Could not update is_email_validated');
        }
    }

    /**
     * Update is_active
     *
     * @param Entity $user
     * @param bool $bl
     *
     * @throws Runtime
     */
    public function setIsActive(Entity $user, $bl = true): void
    {
        $sql = 'update user 
                set is_active = :is_active, validated_on = now(), updated_on = now()
                where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            [
                'user_id'   => $user->getId(),
                'is_active' => (int) $bl
            ]
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime('Could not update is_email_validated');
        }
    }

    /**
     * Update connected_on
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function updateConnectedOn(Entity $user): Entity
    {

        $sql = 'update user
            set connected_on = now()
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user->getUserId()]);

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not update connected_on");
        }

        return $this->getById($user->getId());
    }

    /**
     * Update language
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function updateLanguage(Entity $user): Entity
    {

        $sql = 'update user
            set language = :language, updated_on = now()
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            [
                'user_id'  => $user->getUserId(),
                'language' => $user->getLanguage()
            ]
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not update language");
        }

        return $this->getById($user->getId());
    }

    /**
     * Update the password (hash) + the UUID
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function updatePassword(Entity $user): Entity
    {

        $sql = 'update user
            set hash = :hash, uuid = :uuid, updated_on = now()
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            [
                'user_id' => $user->getUserId(),
                'uuid'    => $user->getUuid(),
                'hash'    => $user->getHash()
            ]
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not update the password");
        }

        return $this->getById($user->getId());
    }

    /**
     *  Update
     *
     * @param Entity $user
     * @return Entity
     *
     * @throws NotFound
     * @throws Range
     * @throws Runtime
     */
    public function update(Entity $user): Entity
    {
//        $sql = 'update user set';
//        foreach (self::$updatableCols as $col) {
//            $sql .= " $col = :$col";
//        }

        $sql = 'update user
            set email = :email, firstname = :firstname, middlename = :middlename, lastname = :lastname, language = :language,
                is_sharing_teams_with_peers = :is_sharing_teams_with_peers, is_sharing_teams_across_org = :is_sharing_teams_across_org,
                plan = :plan, plan_expires = :plan_expires, 
                is_email_validated = :is_email_validated,
                uuid = :uuid,
                updated_on = now()
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(
            $user->toArray(
                true,
                [
                    'email', 'firstname', 'middlename', 'lastname', 'language',
                    'is_sharing_teams_with_peers', 'is_sharing_teams_across_org',
                    'plan', 'plan_expires',
                    'is_email_validated',
                    'uuid',
                    'user_id'
                ]
            )
        );

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): {$stmt->errorInfo()}", E_USER_WARNING);
            throw new Runtime("Could not save record");
        }

        return $this->getById($user->getId());
    }

    /**
     * Delete a user (only if user is inactive)
     *
     * @param Entity $user
     *
     * @throws NotFound
     * @throws Range
     * @throws Forbidden
     * @throws Runtime
     */
    public function delete(Entity $user)
    {
        //--- Check it exists => NotFound
        $newUser = $this->getById($user->getId());

        if (Env::isProd()) {
            throw new Forbidden('Teams cannot be deleted in PROD');
        }

        //--- Delete the team
        $sql = 'DELETE from user
            where user_id = :user_id
              and is_active = 0';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user->getId()]);

        if (!$result) {
            throw new Runtime("Cannot delete User #{$user->getId()}");
        }
    }
}
