<?php
/**
 * Class ActivatedAccount
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

/**
 * Class ActivatedAccount
 * @package Core\Message
 */
class ActivatedAccount extends Message
{

    /** @inheritdoc  */
    protected string $template = 'emails/users.activated-account';

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: Account has been activated'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $domainName = $this->getDomainName();
        return [
            'login_link' => $domainName . '/views/users/auth'
        ];
    }

}