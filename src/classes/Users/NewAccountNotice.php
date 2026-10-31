<?php
/**
 * Class NewAccountNotice
 *
 * @package Users
 */

namespace Users;

use Core\Message\NewAccount;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;

/**
 * Class NewAccountNotice
 *
 * Tells the users' administrators about a new account, once: when it awaits their activation (a password sign-up:
 * once its email validated; a Google one: at the sign-up), or when it was activated at once (Activation). Each active
 * USERS.ADMIN, in their language ({@see NewAccount}). Never blocks the sign-up: no administrator, a failed send are
 * logged.
 *
 * @package Users
 */
final class NewAccountNotice
{

    /** @var \PDO */
    private $db;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param \PDO $db
     * @param LoggerInterface $logger
     */
    public function __construct(\PDO $db, LoggerInterface $logger)
    {
        $this->db = $db;
        $this->logger = $logger;
    }

    /**
     * The recipients: the active users' administrators, the ones activating and confirming the accounts
     *
     * @return Entity[]
     */
    public function getRecipients(): array
    {
        $ids = $this->db->query("select u.user_id from user u join role r using (user_id)
            where r.role = '" . \Auth\Acl::ROLE_USERS_ADMIN . "' and u.is_active = 1 order by u.user_id")->fetchAll(\PDO::FETCH_COLUMN);

        return iterator_to_array((new Mapper($this->db))->getByIds(array_map('intval', $ids)), false);
    }

    /**
     * Email the administrators about a new account
     *
     * @param Request $request For the links
     * @param Entity $account The new account
     * @param string $kind NewAccount::KIND_*
     * @param string $method NewAccount::METHOD_*
     * @param bool $surge A sign-up to activate at once held back by a surge of sign-ups
     * @param bool $assistant Signed up from an AI assistant's connection (Activation::isAiAssistantSignUp())
     *
     * @return int The administrators emailed
     */
    public function send(Request $request, Entity $account, string $kind, string $method, bool $surge = false, bool $assistant = false): int
    {
        $label = "User #{$account->getId()}: new account ($kind, $method" . ($assistant ? ', ai-assistant' : '') . ($surge ? ', surge' : '') . ')';
        $sent = 0;
        try {
            $recipients = $this->getRecipients();
            if (!$recipients) {
                $this->logger->warning("$label, no administrator to email");
                return 0;
            }

            foreach ($recipients as $administrator) {
                try {
                    (new NewAccount($request, NewAccount::TRANSPORT_EMAIL))
                        ->setAccount($account, $kind, $method, $surge, $assistant)
                        ->setToUSer($administrator)
                        ->send();
                    $sent++;
                } catch (\Core\Exception\Runtime $e) {
                    $this->logger->warning("$label, the email to administrator #{$administrator->getId()} failed: {$e->getMessage()}");
                }
            }
            $this->logger->info("$label, $sent of " . count($recipients) . ' administrators emailed');
        } catch (\Throwable $e) {
            //--- Never blocking the sign-up
            $this->logger->error("$label, the administrators not emailed: {$e->getMessage()}");
        }

        return $sent;
    }

}
