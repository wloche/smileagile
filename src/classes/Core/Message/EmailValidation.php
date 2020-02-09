<?php
/**
 * Class EmailValidation
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

/**
 * Class EmailValidation
 * @package Core\Message
 */
class EmailValidation extends Message
{

    /** @inheritdoc  */
    protected $template = 'emails/users.validate-email';

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: Email validation'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        return [
            'email_validation_link' => 'https://www.smileagile.io/views/users/account-workflow/' . $this->getToUser()->getUuid()
        ];
    }

}