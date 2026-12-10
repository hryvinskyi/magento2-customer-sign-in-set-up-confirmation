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
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmLink;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\LinkOutcome;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;

/**
 * Takes a confirmation link from the e-mail, says what it did, and shows Sign-in & Security
 *
 * Opened where nobody is signed in, it confirms nothing and leaves the link working.
 */
class Confirm implements HttpGetActionInterface
{
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param RequestInterface $request
     * @param SignedInCustomer $customer
     * @param ConfirmLink $links
     * @param ConfirmationNotices $notices
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly SignedInCustomer $customer,
        private readonly ConfirmLink $links,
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
        $token = $this->request->getParam('token');
        $outcome = $customerId === null || !is_string($token) || $token === ''
            ? LinkOutcome::OtherBrowser
            : $this->links->confirm($customerId, $token);
        if ($outcome === LinkOutcome::Confirmed) {
            $this->messages->addSuccessMessage((string)$this->notice($outcome));
        } else {
            $this->messages->addErrorMessage((string)$this->notice($outcome));
        }

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }

    /**
     * The words that say what opening the link did
     *
     * @param LinkOutcome $outcome
     * @return Phrase
     */
    private function notice(LinkOutcome $outcome): Phrase
    {
        return match ($outcome) {
            LinkOutcome::Confirmed => $this->notices->confirmed(),
            LinkOutcome::OtherBrowser => $this->notices->otherBrowser(),
            LinkOutcome::NotWorking => $this->notices->notWorking(),
        };
    }
}
