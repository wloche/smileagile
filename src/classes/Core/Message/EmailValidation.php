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
    protected string $template = 'emails/users.validate-email';

    /** The link's token (Users\EmailConfirmation) */
    private string $token = '';

    /**
     * @param string $token The link's, from Users\EmailConfirmation::issue()
     *
     * @return self
     */
    public function setToken(#[\SensitiveParameter] string $token): self
    {
        $this->token = $token;

        return $this;
    }

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return sprintf(_('%s: Email validation'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $domainName = $this->getDomainName();
        return [
            'email_validation_link' => $domainName . '/views/users/account-workflow/' . $this->getToUser()->getUuid()
                . '?token=' . rawurlencode($this->token)
        ];
    }

}