<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Controller\Confirmation;

use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationNotices;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendConfirmationLink;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendOutcome;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Sends the signed-in customer a link that confirms their e-mail address, then shows Sign-in & Security again with
 * what came of it
 *
 * A guest is sent to sign in.
 */
class Send implements HttpPostActionInterface
{
    private const SECURITY_PAGE = 'customersignin/security';
    private const SIGN_IN_PAGE = 'customer/account/login';

    /**
     * @param SignedInCustomer $customer
     * @param SendConfirmationLink $links
     * @param StoreManagerInterface $stores
     * @param ConfirmationNotices $notices
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly SendConfirmationLink $links,
        private readonly StoreManagerInterface $stores,
        private readonly ConfirmationNotices $notices,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function execute(): ResultInterface
    {
        $customerId = $this->customer->getId();
        if ($customerId === null) {
            return $this->redirects->create()->setPath(self::SIGN_IN_PAGE);
        }
        $result = $this->links->send($customerId, (int)$this->stores->getStore()->getId());
        $notice = (string)$this->notices->afterSending($result);
        if ($result->outcome() === SendOutcome::Sent) {
            $this->messages->addSuccessMessage($notice);
        } else {
            $this->messages->addErrorMessage($notice);
        }

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }
}
