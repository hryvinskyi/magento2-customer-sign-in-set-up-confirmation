<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationNotices;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendOutcome;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendResult;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the customer reads after asking for a confirmation link, for every way the request can end
 */
class ConfirmationNoticesTest extends TestCase
{
    /**
     * @param SendOutcome $outcome
     * @param string $notice
     * @return void
     */
    #[DataProvider('outcomes')]
    public function testWhatTheCustomerReadsAfterAskingForALink(SendOutcome $outcome, string $notice): void
    {
        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('formatDateTime')->willReturnCallback(
            static fn (\DateTimeInterface $date): string => $date->format('M j, Y, H:i')
        );

        $phrase = (new ConfirmationNotices($timezone))->afterSending(
            new SendResult($outcome, 'ann@example.com', 30, new \DateTimeImmutable('2026-12-11 11:00:00 UTC'))
        );

        self::assertSame($notice, $phrase->render());
    }

    /**
     * @return array<string, array{SendOutcome, string}>
     */
    public static function outcomes(): array
    {
        return [
            'sent' => [
                SendOutcome::Sent,
                'We sent a link to ann@example.com. Open it in this browser. It works for 30 minutes.',
            ],
            'too many links' => [
                SendOutcome::TooManyLinks,
                'We sent you several links in the last hour. Use the latest one, or try again later.',
            ],
            'the address changed recently' => [
                SendOutcome::AddressTooNew,
                'Your email address changed recently. You can confirm it for a new sign-in method after '
                . 'Dec 11, 2026, 11:00.',
            ],
            'the mail transport did not take it' => [
                SendOutcome::NotSent,
                'We could not send the link. Try again in a few minutes.',
            ],
        ];
    }
}
