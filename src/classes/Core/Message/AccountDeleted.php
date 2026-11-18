<?php
/**
 * Class AccountDeleted
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

/**
 * Class AccountDeleted
 *
 * The account was deleted (by its user, or by an admin): sent to the address it had, once deleted
 *
 * @package Core\Message
 */
class AccountDeleted extends Message
{

    /** @inheritdoc  */
    protected string $template = 'emails/users.account-deleted';

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: Your account was deleted'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $base = \Core\Request::baseUrl($this->getRequest());

        return [
            'privacy_link' => $base . '/views/guest/privacy',
            'signup_link'  => $base . '/views/users/signup',
        ];
    }

}
