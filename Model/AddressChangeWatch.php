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
 * Records the moment a saved account got another e-mail address
 *
 * A new account records nothing: its first address is not a change. Addresses are compared without letter case, as a
 * confirmation link names them.
 */
class AddressChangeWatch
{
    /**
     * @param AddressChangeStoreInterface $store
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly AddressChangeStoreInterface $store,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Take note of a saved account
     *
     * @param CustomerInterface $customer The account as saved
     * @param CustomerInterface|null $before The account as it was before the save; null for a new account
     * @return void
     */
    public function saved(CustomerInterface $customer, ?CustomerInterface $before): void
    {
        if ($before === null
            || mb_strtolower((string)$before->getEmail()) === mb_strtolower((string)$customer->getEmail())
        ) {
            return;
        }
        $this->store->record((int)$customer->getId(), $this->clock->now());
    }
}
