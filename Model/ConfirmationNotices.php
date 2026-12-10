<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Magento\Framework\Phrase;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * The words the customer reads about confirming their e-mail address before their first second step
 *
 * Moments are told in the time zone and the locale of the store view the customer reads them in.
 */
class ConfirmationNotices
{
    /**
     * @param TimezoneInterface $timezone
     */
    public function __construct(private readonly TimezoneInterface $timezone)
    {
    }

    /**
     * Why the customer may not add a sign-in method yet
     *
     * @return Phrase
     */
    public function held(): Phrase
    {
        return __('Confirm your email address before you add a sign-in method.');
    }

    /**
     * What came of the customer's request for a link
     *
     * @param SendResult $result
     * @return Phrase
     */
    public function afterSending(SendResult $result): Phrase
    {
        return match ($result->outcome()) {
            SendOutcome::Sent => $this->linkSent($result->address(), $result->minutes()),
            SendOutcome::TooManyLinks => $this->tooManyLinks(),
            SendOutcome::AddressTooNew => $this->addressTooNew($result->confirmableFrom()),
            SendOutcome::NotSent => $this->notSent(),
        };
    }

    /**
     * That the link was sent
     *
     * @param string $address
     * @param int $minutes How long the link works
     * @return Phrase
     */
    public function linkSent(string $address, int $minutes): Phrase
    {
        return __('We sent a link to %1. Open it in this browser. It works for %2 minutes.', $address, $minutes);
    }

    /**
     * That no more links are sent for now
     *
     * @return Phrase
     */
    public function tooManyLinks(): Phrase
    {
        return __('We sent you several links in the last hour. Use the latest one, or try again later.');
    }

    /**
     * That the account's address changed too recently to confirm a set-up
     *
     * @param \DateTimeImmutable $from From when the address may confirm one
     * @return Phrase
     */
    public function addressTooNew(\DateTimeImmutable $from): Phrase
    {
        return __(
            'Your email address changed recently. You can confirm it for a new sign-in method after %1.',
            $this->timezone->formatDateTime($from, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT)
        );
    }

    /**
     * That the mail transport did not take the link
     *
     * @return Phrase
     */
    public function notSent(): Phrase
    {
        return __('We could not send the link. Try again in a few minutes.');
    }

    /**
     * That the customer confirmed their address
     *
     * @return Phrase
     */
    public function confirmed(): Phrase
    {
        return __('Your email address is confirmed. Add a sign-in method now.');
    }

    /**
     * That the link was opened where it was not sent from
     *
     * @return Phrase
     */
    public function otherBrowser(): Phrase
    {
        return __('Open the link in the browser where you are setting up your sign-in, while you are signed in.');
    }

    /**
     * That the link no longer works
     *
     * @return Phrase
     */
    public function notWorking(): Phrase
    {
        return __('This link no longer works. Send a new one.');
    }
}
