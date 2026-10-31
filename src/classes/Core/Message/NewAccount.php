<?php
/**
 * Class NewAccount
 * @package Core\Message
 */
declare(strict_types=1);

namespace Core\Message;

use Users\Entity as UsersEntity;

/**
 * Class NewAccount
 *
 * To a users' administrator: a new account awaits the activation, or was activated at once (a Google Workspace
 * sign-up, or one from an AI assistant's connection, Users\Activation): who, how they signed up, when, and a link to
 * the user's page (Activate, Confirm, Deactivate). Nothing secret. Sent by Users\NewAccountNotice.
 *
 * @package Core\Message
 */
class NewAccount extends Message
{

    /** @var string The account awaits an administrator's activation */
    public const KIND_AWAITING = 'awaiting';

    /** @var string The account was activated at once: to confirm, or deactivate */
    public const KIND_AUTO_ACTIVATED = 'auto-activated';

    /** @var string Signed up with an email and a password */
    public const METHOD_EMAIL = 'email';

    /** @var string Signed up with a Google account */
    public const METHOD_GOOGLE = 'google';

    /** @var string Signed up with a company's Google Workspace account */
    public const METHOD_WORKSPACE = 'google-workspace';

    /** @inheritdoc  */
    protected $template = 'emails/users.new-account';

    /** @var UsersEntity The new account */
    private $account;

    /** @var string KIND_* */
    private $kind = self::KIND_AWAITING;

    /** @var string METHOD_* */
    private $method = self::METHOD_EMAIL;

    /** @var bool A sign-up to activate at once held back by a surge of sign-ups */
    private $surge = false;

    /** @var bool Signed up from an AI assistant's connection */
    private $assistant = false;

    /**
     * @param UsersEntity $account The new account
     * @param string $kind KIND_*
     * @param string $method METHOD_*
     * @param bool $surge A sign-up to activate at once held back by a surge of sign-ups (Users\Activation::isSurging())
     * @param bool $assistant Signed up from an AI assistant's connection (Users\Activation::isAiAssistantSignUp())
     *
     * @return $this
     */
    public function setAccount(UsersEntity $account, string $kind, string $method, bool $surge = false, bool $assistant = false): self
    {
        $this->account = $account;
        $this->kind = $kind;
        $this->method = $method;
        $this->surge = $surge;
        $this->assistant = $assistant;
        return $this;
    }

    /** @inheritdoc  */
    protected function getSubject(): string
    {
        return $this->kind === self::KIND_AUTO_ACTIVATED
            ? sprintf(_('%s: a new account was activated at once'), \Core\Env::getName())
            : sprintf(_('%s: a new account awaits your activation'), \Core\Env::getName());
    }

    /** @inheritdoc  */
    protected function getContext(): array
    {
        $email = $this->account->getEmail();

        return [
            'kind'                  => $this->kind,
            'method'                => $this->method,
            'surge'                 => $this->surge,
            'assistant'             => $this->assistant,
            'name'                  => trim((string) preg_replace('/\s+/', ' ', $this->account->getName())),
            'email'                 => $email,
            'is_public_domain'      => \Ownership\Rules::isRestrictedDomainNames($email),
            'date'                  => date('Y-m-d'),
            'user_link'             => \Core\Request::baseUrl($this->getRequest()) . '/views/users/' . $this->account->getId(),
            'teams_until_confirmed' => \Users\Limits::TEAMS_UNTIL_CONFIRMED,
        ];
    }

}
