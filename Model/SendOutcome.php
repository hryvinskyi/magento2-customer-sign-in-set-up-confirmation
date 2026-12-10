<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * How a request for a confirmation link ended
 */
enum SendOutcome: string
{
    /**
     * The mail transport took the link
     */
    case Sent = 'sent';

    /**
     * The customer was sent as many links within the last hour as they may be; no link was made
     */
    case TooManyLinks = 'too_many_links';

    /**
     * The account's address changed too recently to confirm a set-up; no link was made, and none of the customer's
     * links within the hour was spent
     */
    case AddressTooNew = 'address_too_new';

    /**
     * The mail transport did not take the link; the link counts against the customer's links within the hour
     */
    case NotSent = 'not_sent';
}
