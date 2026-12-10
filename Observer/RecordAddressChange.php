<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Observer;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangeWatch;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Hands every account the customer repository saved, with the account as it was before, to the address change watch
 *
 * Listens in every area: an address changes on the storefront, in the admin and through the web API alike.
 */
class RecordAddressChange implements ObserverInterface
{
    /**
     * @param AddressChangeWatch $watch
     */
    public function __construct(private readonly AddressChangeWatch $watch)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $customer = $event->getData('customer_data_object');
        $before = $event->getData('orig_customer_data_object');
        if (!$customer instanceof CustomerInterface) {
            return;
        }
        $this->watch->saved($customer, $before instanceof CustomerInterface ? $before : null);
    }
}
