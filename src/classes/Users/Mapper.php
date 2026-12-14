<?php
/**
 * Class Mapper
 *
 * @package Users
 */

declare(strict_types=1);

namespace Users;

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
        while ($row = $stmt->fetch()) {
            $entities->addEntity(new Entity($row));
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
    public function getById(int $user_id): Entity
    {
        if ($user_id <= 0) {
            throw new Range('"user_id" must be an INT');
        }

        $sql = 'SELECT *
            from user
            where user_id = :user_id';
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user_id]);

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
    public function getByEmail(string $email): Entity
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
    public function getByUuid(#[\SensitiveParameter] string $uuid): Entity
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
            (uuid,
             email, firstname, middlename, lastname, language,
             plan, plan_expires, 
             is_sharing_teams_with_peers, is_sharing_teams_across_org,
             is_email_validated, is_active, hash) values
            (:uuid,
             :email, :firstname, :middlename, :lastname, :language, 
             :plan, :plan_expires, 
             :is_sharing_teams_with_peers, :is_sharing_teams_across_org,
             :is_email_validated, :is_active, :hash)';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($entity->toArray(false));

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime('Could not save record');
        }

        $entity->setId((int) $this->db->lastInsertId());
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
    public function setIsEmailValidated(Entity $user, bool $bl = true): void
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
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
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
    public function setIsActive(Entity $user, bool $bl = true): void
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
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime('Could not update is_email_validated');
        }
    }

    /**
     * Is the user active? Not when deactivated by an admin, nor deleted (f.e. since their login cookie was issued)
     *
     * @param int $userId
     *
     * @return bool
     */
    public function isActive(int $userId): bool
    {
        $stmt = $this->db->prepare('select is_active from user where user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return (string) $stmt->fetchColumn() === '1';
    }

    /**
     * Update connected_on, at a sign-in, with a new uuid: the addresses given before (the emails' links, the account
     * workflow page's) no longer lead to the account; updated_on kept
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
            set connected_on = now(), uuid = :uuid
            where user_id = :user_id';

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['user_id' => $user->getUserId(), 'uuid' => $user->resetUuid()->getUuid()]);

        if (!$result) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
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
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime("Could not update language");
        }

        return $this->getById($user->getId());
    }

    /**
     * Update the theme picked: kept in the profile, set again at sign-in (\Auth\Session)
     *
     * @param Entity $user Its theme: {@see Entity::THEMES}, null for none (the system's)
     *
     * @throws Runtime
     */
    public function updateTheme(Entity $user): void
    {
        $stmt = $this->db->prepare('update user set theme = :theme, updated_on = now() where user_id = :user_id');
        if (!$stmt->execute(['user_id' => $user->getUserId(), 'theme' => $user->getTheme()])) {
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime('Could not update theme');
        }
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
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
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
            trigger_error(__METHOD__ . "({$user->getUserId()}): " . implode(' ', $stmt->errorInfo()), E_USER_WARNING);
            throw new Runtime("Could not save record");
        }

        return $this->getById($user->getId());
    }

}
