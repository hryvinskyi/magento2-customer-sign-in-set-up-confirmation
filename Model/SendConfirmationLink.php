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
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Sends a customer a link that confirms their e-mail address, and holds it in the session it was sent from
 *
 * A new link replaces the ones sent before. The link works for the confirmation window of the customer's website.
 * An address that changed within the website's pause is sent no link, before any of the customer's links within the
 * hour is counted. A link the mail transport did not take is not held in the session.
 */
class SendConfirmationLink
{
    /**
     * The digits of the one-time code behind the link, which nobody types
     */
    private const CODE_DIGITS = 6;

    /**
     * @param CustomerRepositoryInterface $customers
     * @param LinkThrottle $throttle
     * @param VerificationCodesInterface $codes
     * @param ConfirmationSubject $subjects
     * @param ConfirmationSessionInterface $session
     * @param ConfirmationLinkMailerInterface $mailer
     * @param SetUpConfirmationConfigInterface $config
     * @param AddressPause $pause
     * @param UtcClockInterface $clock
     * @param SendResultFactory $results
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly LinkThrottle $throttle,
        private readonly VerificationCodesInterface $codes,
        private readonly ConfirmationSubject $subjects,
        private readonly ConfirmationSessionInterface $session,
        private readonly ConfirmationLinkMailerInterface $mailer,
        private readonly SetUpConfirmationConfigInterface $config,
        private readonly AddressPause $pause,
        private readonly UtcClockInterface $clock,
        private readonly SendResultFactory $results
    ) {
    }

    /**
     * Send the link
     *
     * @param int $customerId
     * @param int $storeId The store view the customer asked from, whose e-mail template is used
     * @return SendResult
     * @throws NoSuchEntityException When the customer does not exist
     * @throws LocalizedException
     */
    public function send(int $customerId, int $storeId): SendResult
    {
        $customer = $this->customers->getById($customerId);
        $address = (string)$customer->getEmail();
        $pausedUntil = $this->pause->pausedUntil($customer);
        if ($pausedUntil !== null) {
            return $this->result(SendOutcome::AddressTooNew, $address, 0, $pausedUntil);
        }
        if (!$this->throttle->allows($customerId)) {
            return $this->result(SendOutcome::TooManyLinks, $address, 0);
        }
        $minutes = $this->config->windowMinutes((int)$customer->getWebsiteId());
        $issued = $this->codes->issue(
            ConfirmationSubject::PURPOSE,
            $this->subjects->of($customer),
            self::CODE_DIGITS,
            $minutes * 60,
            1,
            true
        );
        $token = (string)$issued->getLinkToken();
        if (!$this->mailer->send($customer, $token, $minutes, $storeId)) {
            return $this->result(SendOutcome::NotSent, $address, $minutes);
        }
        $this->session->keepSentLink($customerId, hash('sha256', $token));

        return $this->result(SendOutcome::Sent, $address, $minutes);
    }

    /**
     * What came of the request
     *
     * @param SendOutcome $outcome
     * @param string $address
     * @param int $minutes
     * @param \DateTimeImmutable|null $pausedUntil The end of the pause after an address change; null when the
     *     address may confirm now
     * @return SendResult
     */
    private function result(
        SendOutcome $outcome,
        string $address,
        int $minutes,
        ?\DateTimeImmutable $pausedUntil = null
    ): SendResult {
        return $this->results->create([
            'outcome' => $outcome,
            'address' => $address,
            'minutes' => $minutes,
            'confirmableFrom' => $pausedUntil ?? $this->clock->now(),
        ]);
    }
}
