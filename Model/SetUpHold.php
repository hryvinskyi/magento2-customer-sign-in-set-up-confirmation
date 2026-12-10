<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

/**
 * Holds back a customer who has no second step from adding a sign-in method until they confirm their e-mail address
 *
 * Applies while the customer's website asks for the confirmation. A customer who has a factor that makes a second
 * step due is never held: they prove themselves with it. The confirmation counts for the confirmation window after
 * it was given, and only in the session it was given in.
 */
class SetUpHold implements EnrolmentAdmissionInterface
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param SetUpConfirmationConfigInterface $config
     * @param CustomerFactorsInterface $factors
     * @param ConfirmationSessionInterface $session
     * @param UtcClockInterface $clock
     * @param ConfirmationNotices $notices
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly SetUpConfirmationConfigInterface $config,
        private readonly CustomerFactorsInterface $factors,
        private readonly ConfirmationSessionInterface $session,
        private readonly UtcClockInterface $clock,
        private readonly ConfirmationNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId): ?Phrase
    {
        try {
            $websiteId = (int)$this->customers->getById($customerId)->getWebsiteId();
        } catch (LocalizedException) {
            // A customer who does not exist has nothing to add a method to; the enrolment fails on its own.
            return null;
        }
        if (!$this->config->isEnabled($websiteId) || $this->factors->requiresVerification($customerId)) {
            return null;
        }
        $confirmedAt = $this->session->confirmedAt($customerId);
        $window = $this->config->windowMinutes($websiteId);
        if ($confirmedAt !== null && $confirmedAt->modify(sprintf('+%d minutes', $window)) > $this->clock->now()) {
            return null;
        }

        return $this->notices->held();
    }
}
