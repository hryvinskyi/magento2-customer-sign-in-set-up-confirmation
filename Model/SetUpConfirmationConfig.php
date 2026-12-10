<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the e-mail confirmation settings of the section `customer_sign_in`, group `set_up_confirmation`
 *
 * A number is read by the suite's one rule for number settings, with its own least value: 0 for the pause after an
 * email change, which 0 turns off, and 1 for the confirmation window. A value that is not written with digits alone or
 * is below its least value, a missing one included, takes the shipped default, so a mistyped value never turns the
 * pause off or shortens either setting.
 */
class SetUpConfirmationConfig implements SetUpConfirmationConfigInterface
{
    private const XML_PATH_ENABLED = 'customer_sign_in/set_up_confirmation/enabled';
    private const XML_PATH_WINDOW = 'customer_sign_in/set_up_confirmation/window';
    private const XML_PATH_ADDRESS_SETTLE_HOURS = 'customer_sign_in/set_up_confirmation/address_settle_hours';
    private const XML_PATH_TEMPLATE = 'customer_sign_in/set_up_confirmation/template';
    private const XML_PATH_SENDER_IDENTITY = 'customer_sign_in/set_up_confirmation/sender_identity';

    private const DEFAULT_WINDOW_MINUTES = 30;
    private const LEAST_WINDOW_MINUTES = 1;
    private const DEFAULT_ADDRESS_SETTLE_HOURS = 24;
    private const NO_ADDRESS_SETTLE = 0;

    /**
     * @param ScopeConfigInterface $config
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly SettingNumberInterface $numbers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->config->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function windowMinutes(int $websiteId): int
    {
        return $this->wholeNumber(
            self::XML_PATH_WINDOW,
            $websiteId,
            self::LEAST_WINDOW_MINUTES,
            self::DEFAULT_WINDOW_MINUTES
        );
    }

    /**
     * @inheritDoc
     */
    public function addressSettleHours(int $websiteId): int
    {
        return $this->wholeNumber(
            self::XML_PATH_ADDRESS_SETTLE_HOURS,
            $websiteId,
            self::NO_ADDRESS_SETTLE,
            self::DEFAULT_ADDRESS_SETTLE_HOURS
        );
    }

    /**
     * @inheritDoc
     */
    public function template(int $storeId): string
    {
        $template = $this->config->getValue(self::XML_PATH_TEMPLATE, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($template) ? $template : '';
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        $identity = $this->config->getValue(self::XML_PATH_SENDER_IDENTITY, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($identity) ? $identity : 'general';
    }

    /**
     * A whole number of at least `$least`, set for a website
     *
     * @param string $path
     * @param int $websiteId
     * @param int $least
     * @param int $default What a value that is no such number gives
     * @return int
     */
    private function wholeNumber(string $path, int $websiteId, int $least, int $default): int
    {
        return $this->numbers->wholeNumber(
            $this->config->getValue($path, ScopeInterface::SCOPE_WEBSITE, $websiteId),
            $least
        ) ?? $default;
    }
}
