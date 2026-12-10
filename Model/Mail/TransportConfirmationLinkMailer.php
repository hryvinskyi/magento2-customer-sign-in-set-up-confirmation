<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model\Mail;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationLinkMailerInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpConfirmationConfigInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\UrlInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends the confirmation link as a transactional e-mail of the store view the customer asked from
 *
 * A message that cannot be sent is logged without the link, and reported as not sent.
 */
class TransportConfirmationLinkMailer implements ConfirmationLinkMailerInterface
{
    /**
     * The route that takes a confirmation link
     */
    private const LINK_ROUTE = 'customersignin/confirmation/confirm';

    /**
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param CustomerNameGenerationInterface $customerNames
     * @param SetUpConfirmationConfigInterface $config
     * @param UrlInterface $urls
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly CustomerNameGenerationInterface $customerNames,
        private readonly SetUpConfirmationConfigInterface $config,
        private readonly UrlInterface $urls,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function send(CustomerInterface $customer, string $token, int $minutes, int $storeId): bool
    {
        $name = $this->customerNames->getCustomerName($customer);
        $this->inlineTranslation->suspend();
        try {
            // The recipient is added last, right before the builder resets itself, so a message that fails while
            // it is built leaves no recipient behind for the next one.
            $this->transportBuilder
                ->setTemplateIdentifier($this->config->template($storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'customer_name' => $name,
                    'link_url' => $this->urls->getUrl(self::LINK_ROUTE, [
                        '_scope' => $storeId,
                        '_nosid' => true,
                        '_query' => ['token' => $token],
                    ]),
                    'lifetime_minutes' => (string)$minutes,
                ])
                ->setFromByScope($this->config->senderIdentity($storeId), $storeId)
                ->addTo((string)$customer->getEmail(), $name)
                ->getTransport()
                ->sendMessage();

            return true;
        } catch (\Throwable $exception) {
            $this->logger->error('A sign-in set-up confirmation link could not be sent.', ['exception' => $exception]);

            return false;
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}
