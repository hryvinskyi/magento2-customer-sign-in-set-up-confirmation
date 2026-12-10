<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * What the browser session holds of a customer's e-mail confirmation: the link sent from it, and the moment the
 * customer confirmed
 *
 * Both belong to one customer, so a customer who signs in after another in the same browser finds neither. The link
 * is held as a hash: whoever reads the session cannot open the link.
 */
interface ConfirmationSessionInterface
{
    /**
     * Hold the link just sent to a customer, replacing an earlier one
     *
     * @param int $customerId
     * @param string $tokenHash The SHA-256 hash of the link's token, hexadecimal
     * @return void
     */
    public function keepSentLink(int $customerId, string $tokenHash): void;

    /**
     * Get the hash of the link this session sent to a customer
     *
     * @param int $customerId
     * @return string|null Null when this session sent the customer no link
     */
    public function sentLinkHash(int $customerId): ?string;

    /**
     * Drop the held link
     *
     * @return void
     */
    public function forgetSentLink(): void;

    /**
     * Hold that a customer confirmed their e-mail address in this session
     *
     * @param int $customerId
     * @param \DateTimeImmutable $at
     * @return void
     */
    public function keepConfirmation(int $customerId, \DateTimeImmutable $at): void;

    /**
     * Get when a customer confirmed their e-mail address in this session
     *
     * @param int $customerId
     * @return \DateTimeImmutable|null Null when they did not
     */
    public function confirmedAt(int $customerId): ?\DateTimeImmutable;
}
