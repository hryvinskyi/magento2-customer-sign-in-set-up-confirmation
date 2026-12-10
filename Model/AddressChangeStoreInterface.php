<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * Records changes of the e-mail address of customers' accounts, keeping only the latest one of each customer
 */
interface AddressChangeStoreInterface
{
    /**
     * Record that the customer's address changed, replacing the change recorded before
     *
     * @param int $customerId
     * @param \DateTimeImmutable $at
     * @return void
     */
    public function record(int $customerId, \DateTimeImmutable $at): void;
}
