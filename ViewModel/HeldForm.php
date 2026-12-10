<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\ViewModel;

use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSessionInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The form that sends the signed-in customer a confirmation link, shown while they are held back from adding a
 * sign-in method
 */
class HeldForm implements ArgumentInterface
{
    private const SEND_ROUTE = 'customersignin/confirmation/send';

    /**
     * @param SignedInCustomer $customer
     * @param CustomerRepositoryInterface $customers
     * @param ConfirmationSessionInterface $session
     * @param UrlInterface $urls
     * @param FormKey $formKey
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly CustomerRepositoryInterface $customers,
        private readonly ConfirmationSessionInterface $session,
        private readonly UrlInterface $urls,
        private readonly FormKey $formKey
    ) {
    }

    /**
     * Get the address the link goes to
     *
     * @return string|null Null when nobody is signed in
     * @throws LocalizedException
     */
    public function getAddress(): ?string
    {
        $customerId = $this->customer->getId();

        return $customerId === null ? null : (string)$this->customers->getById($customerId)->getEmail();
    }

    /**
     * Whether this browser was already sent a link the customer has not opened
     *
     * @return bool
     */
    public function wasLinkSent(): bool
    {
        $customerId = $this->customer->getId();

        return $customerId !== null && $this->session->sentLinkHash($customerId) !== null;
    }

    /**
     * Get the address the form posts to
     *
     * @return string
     */
    public function getSendUrl(): string
    {
        return $this->urls->getUrl(self::SEND_ROUTE);
    }

    /**
     * Get the session's form key
     *
     * @return string
     * @throws LocalizedException
     */
    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }
}
