<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * When the e-mail address of a customer's account last changed
 */
interface AddressChangesInterface
{
    /**
     * Get the moment the customer's address last changed
     *
     * @param int $customerId
     * @return \DateTimeImmutable|null In UTC; null when no change of the address was ever recorded
     */
    public function lastChangedAt(int $customerId): ?\DateTimeImmutable;
}
