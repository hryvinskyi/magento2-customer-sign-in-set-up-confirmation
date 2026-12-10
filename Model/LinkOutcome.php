<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model;

/**
 * What opening a confirmation link did
 */
enum LinkOutcome: string
{
    /**
     * The customer's address is confirmed in this session
     */
    case Confirmed = 'confirmed';

    /**
     * The session the link was opened in did not send it: nothing was confirmed, and the link still works
     */
    case OtherBrowser = 'other_browser';

    /**
     * The link expired, was used or replaced, or names an address the account no longer has
     */
    case NotWorking = 'not_working';
}
