<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Holds back an address set less than the website's pause ago from confirming a set-up
 *
 * The platform lets a signed-in customer change their address with the password alone, and mails the old address
 * about it. Someone who knows only the password could otherwise put in their own address, confirm it at once and set
 * up the account's second step; the pause gives the owner time to learn of the change and act first.
 */
class AddressPause
{
    /**
     * @param AddressChangesInterface $changes
     * @param SetUpConfirmationConfigInterface $config
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly AddressChangesInterface $changes,
        private readonly SetUpConfirmationConfigInterface $config,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Get until when the customer's current address may not confirm a set-up
     *
     * @param CustomerInterface $customer
     * @return \DateTimeImmutable|null In UTC; null when the address may confirm now: it never changed, it changed
     *     the pause or longer ago, or the website has no pause
     */
    public function pausedUntil(CustomerInterface $customer): ?\DateTimeImmutable
    {
        $hours = $this->config->addressSettleHours((int)$customer->getWebsiteId());
        $changedAt = $hours > 0 ? $this->changes->lastChangedAt((int)$customer->getId()) : null;
        if ($changedAt === null) {
            return null;
        }
        $until = $changedAt->setTimestamp($changedAt->getTimestamp() + $hours * 3600);

        return $until > $this->clock->now() ? $until : null;
    }
}
