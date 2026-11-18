<?php
/**
 * Class ForgottenPassword
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

/**
 * Class ForgottenPassword
 * @package Core\Message
 */
class ForgottenPassword extends Message
{

    /** @inheritdoc  */
    protected string $template = 'emails/users.forgotten-password';

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: Forgotten Password'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $domainName = $this->getDomainName();
        return [
            'reset_password_link' => $domainName . '/views/users/reset-password/' . $this->getToUser()->getUuid()
        ];
    }

}