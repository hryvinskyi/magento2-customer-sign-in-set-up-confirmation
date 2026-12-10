<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * The settings of the e-mail confirmation a customer gives before their first second step
 */
interface SetUpConfirmationConfigInterface
{
    /**
     * Whether a customer of a website confirms their e-mail address before their first second step
     *
     * @param int $websiteId
     * @return bool
     */
    public function isEnabled(int $websiteId): bool;

    /**
     * How long the link works, and how long a customer may add a method after opening it
     *
     * @param int $websiteId
     * @return int Minutes, at least 1; the shipped default when the stored value is not a whole number of 1 or more
     */
    public function windowMinutes(int $websiteId): int;

    /**
     * How long after the account's address changed the new address may not confirm a set-up
     *
     * @param int $websiteId
     * @return int Hours, 0 when the website has no pause; the shipped default when the stored value is not a whole
     *     number of 0 or more
     */
    public function addressSettleHours(int $websiteId): int;

    /**
     * The e-mail template of the link
     *
     * @param int $storeId
     * @return string
     */
    public function template(int $storeId): string;

    /**
     * The sender identity of the link
     *
     * @param int $storeId
     * @return string
     */
    public function senderIdentity(int $storeId): string;
}
