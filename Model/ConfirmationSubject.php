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
 * Names whom a confirmation link is for: the account and the address it was sent to
 *
 * A link sent before the account's address changed names the old address, so it no longer matches the account.
 */
class ConfirmationSubject
{
    /**
     * What the one-time codes of confirmation links are issued for
     */
    public const PURPOSE = 'customer_sign_in_set_up';

    /**
     * The subject of a link sent to a customer's current address
     *
     * @param CustomerInterface $customer
     * @return string
     */
    public function of(CustomerInterface $customer): string
    {
        return sprintf('%d:%s', (int)$customer->getId(), mb_strtolower((string)$customer->getEmail()));
    }
}
