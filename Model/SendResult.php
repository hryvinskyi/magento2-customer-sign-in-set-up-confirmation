<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * What came of a request for a confirmation link, with what the customer is told about it
 */
class SendResult
{
    /**
     * @param SendOutcome $outcome
     * @param string $address The account's address, which the link goes to
     * @param int $minutes How long a sent link works
     * @param \DateTimeImmutable $confirmableFrom From when the account's address may confirm a set-up: the end of
     *     the pause after its last change, or the moment of the request when there is no pause
     */
    public function __construct(
        private readonly SendOutcome $outcome,
        private readonly string $address,
        private readonly int $minutes,
        private readonly \DateTimeImmutable $confirmableFrom
    ) {
    }

    /**
     * Get how the request ended
     *
     * @return SendOutcome
     */
    public function outcome(): SendOutcome
    {
        return $this->outcome;
    }

    /**
     * Get the address the link goes to
     *
     * @return string
     */
    public function address(): string
    {
        return $this->address;
    }

    /**
     * Get how long a sent link works
     *
     * @return int Minutes
     */
    public function minutes(): int
    {
        return $this->minutes;
    }

    /**
     * Get from when the account's address may confirm a set-up
     *
     * @return \DateTimeImmutable In UTC
     */
    public function confirmableFrom(): \DateTimeImmutable
    {
        return $this->confirmableFrom;
    }
}
