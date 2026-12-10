<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model\Session;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSessionInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the e-mail confirmation in the customer session, which signing out destroys
 */
class CustomerSessionConfirmation implements ConfirmationSessionInterface
{
    /**
     * The customer session key that holds the link sent
     */
    public const SENT_LINK_KEY = 'hryvinskyi_customer_sign_in_set_up_link';

    /**
     * The customer session key that holds the confirmation
     */
    public const CONFIRMATION_KEY = 'hryvinskyi_customer_sign_in_set_up_confirmed';

    /**
     * @param Session $session Read through, which starts the session and binds its storage
     * @param Storage $storage The customer session's data, written here: the session writes only through magic
     *     methods
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keepSentLink(int $customerId, string $tokenHash): void
    {
        $this->write(self::SENT_LINK_KEY, ['customer_id' => $customerId, 'hash' => $tokenHash]);
    }

    /**
     * @inheritDoc
     */
    public function sentLinkHash(int $customerId): ?string
    {
        $link = $this->read(self::SENT_LINK_KEY, $customerId);
        $hash = $link['hash'] ?? null;

        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    /**
     * @inheritDoc
     */
    public function forgetSentLink(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::SENT_LINK_KEY);
    }

    /**
     * @inheritDoc
     */
    public function keepConfirmation(int $customerId, \DateTimeImmutable $at): void
    {
        $this->write(self::CONFIRMATION_KEY, ['customer_id' => $customerId, 'at' => $at->getTimestamp()]);
    }

    /**
     * @inheritDoc
     */
    public function confirmedAt(int $customerId): ?\DateTimeImmutable
    {
        $at = $this->read(self::CONFIRMATION_KEY, $customerId)['at'] ?? null;

        return is_int($at) ? $this->dates->create(['datetime' => '@' . $at]) : null;
    }

    /**
     * Write a value of this module into the session
     *
     * @param string $key
     * @param array $value
     * @phpstan-param array<string, int|string> $value
     * @return void
     */
    private function write(string $key, array $value): void
    {
        $this->session->start();
        $this->storage->setData($key, $value);
    }

    /**
     * A value of this module, when it belongs to the customer
     *
     * @param string $key
     * @param int $customerId
     * @return array
     * @phpstan-return array<mixed>
     */
    private function read(string $key, int $customerId): array
    {
        $value = $this->session->getData($key);

        return is_array($value) && ($value['customer_id'] ?? null) === $customerId ? $value : [];
    }
}
