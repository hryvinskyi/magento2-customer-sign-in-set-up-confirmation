<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Delivers a confirmation link to a customer's address
 */
interface ConfirmationLinkMailerInterface
{
    /**
     * Send the link
     *
     * A message that cannot be built or that the mail transport refuses is not thrown: the mailer reports it by
     * returning false, so the customer is never told a link went out that did not.
     *
     * @param CustomerInterface $customer
     * @param string $token The link's one-time token
     * @param int $minutes How long the link works
     * @param int $storeId The store view the customer asked from
     * @return bool True when the mail transport took the message, false when it did not
     */
    public function send(CustomerInterface $customer, string $token, int $minutes, int $storeId): bool;
}
