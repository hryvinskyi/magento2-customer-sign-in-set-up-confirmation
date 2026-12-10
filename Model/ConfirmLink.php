<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Confirms a customer's e-mail address with the link sent to it, in the session that sent the link
 *
 * A link opened in another session is not used: whoever opens it there (a mail scanner, another device) confirms
 * nothing, and the customer can still open it where they asked for it.
 */
class ConfirmLink
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param VerificationCodesInterface $codes
     * @param ConfirmationSubject $subjects
     * @param ConfirmationSessionInterface $session
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly VerificationCodesInterface $codes,
        private readonly ConfirmationSubject $subjects,
        private readonly ConfirmationSessionInterface $session,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Confirm the signed-in customer's address with a link's token
     *
     * @param int $customerId The customer signed in to the session the link was opened in
     * @param string $token
     * @return LinkOutcome
     * @throws NoSuchEntityException When the customer does not exist
     * @throws LocalizedException
     */
    public function confirm(int $customerId, string $token): LinkOutcome
    {
        $sent = $this->session->sentLinkHash($customerId);
        if ($sent === null || !hash_equals($sent, hash('sha256', $token))) {
            return LinkOutcome::OtherBrowser;
        }
        $this->session->forgetSentLink();
        $result = $this->codes->verifyLinkToken(ConfirmationSubject::PURPOSE, $token);
        if ($result->getStatus() !== VerificationStatus::Verified
            || $result->getSubject() !== $this->subjects->of($this->customers->getById($customerId))
        ) {
            return LinkOutcome::NotWorking;
        }
        $this->session->keepConfirmation($customerId, $this->clock->now());

        return LinkOutcome::Confirmed;
    }
}
