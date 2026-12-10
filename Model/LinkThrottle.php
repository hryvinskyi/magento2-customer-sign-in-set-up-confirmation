<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Bounds how many confirmation links one customer is sent: three within any hour, so their mailbox cannot be flooded
 */
class LinkThrottle
{
    private const BUCKET = 'customer_sign_in_set_up_link';
    private const LIMIT = 3;
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules
    ) {
    }

    /**
     * Count one link, and tell whether it may be sent
     *
     * @param int $customerId
     * @return bool
     */
    public function allows(int $customerId): bool
    {
        $rule = $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUCKET,
            self::LIMIT,
            self::WINDOW_SECONDS
        );

        return $this->limiter->consume($rule, (string)$customerId)->getGranted() > 0;
    }
}
