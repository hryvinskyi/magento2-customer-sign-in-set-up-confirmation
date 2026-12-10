<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationNotices;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpConfirmationConfigInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpHold;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\ConfirmationSessionFake;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Who is held back from adding a sign-in method: a customer with no second step, on a website that asks for the
 * confirmation, who did not confirm their address in this session within the confirmation window
 */
class SetUpHoldTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const WINDOW_MINUTES = 30;
    private const NOW = '2026-12-10 12:00:00';

    /**
     * @param bool $enabled
     * @param bool $hasSecondStep
     * @param int|null $confirmedMinutesAgo Null when the customer never confirmed in this session
     * @param bool $held
     * @return void
     */
    #[DataProvider('customers')]
    public function testWhoIsHeld(bool $enabled, bool $hasSecondStep, ?int $confirmedMinutesAgo, bool $held): void
    {
        $session = new ConfirmationSessionFake();
        if ($confirmedMinutesAgo !== null) {
            $session->keepConfirmation(
                self::CUSTOMER_ID,
                (new \DateTimeImmutable(self::NOW))->modify(sprintf('-%d minutes', $confirmedMinutesAgo))
            );
        }
        $hold = new SetUpHold(
            $this->createConfiguredStub(CustomerRepositoryInterface::class, [
                'getById' => $this->createConfiguredStub(CustomerInterface::class, ['getWebsiteId' => 1]),
            ]),
            $this->createConfiguredStub(SetUpConfirmationConfigInterface::class, [
                'isEnabled' => $enabled,
                'windowMinutes' => self::WINDOW_MINUTES,
            ]),
            $this->createConfiguredStub(CustomerFactorsInterface::class, ['requiresVerification' => $hasSecondStep]),
            $session,
            $this->createConfiguredStub(UtcClockInterface::class, ['now' => new \DateTimeImmutable(self::NOW)]),
            new ConfirmationNotices($this->createStub(TimezoneInterface::class))
        );

        self::assertSame(
            $held ? 'Confirm your email address before you add a sign-in method.' : null,
            $hold->refusal(self::CUSTOMER_ID)?->render()
        );
    }

    /**
     * @return array<string, array{bool, bool, int|null, bool}>
     */
    public static function customers(): array
    {
        return [
            'the website does not ask for the confirmation' => [false, false, null, false],
            'the customer has a second step' => [true, true, null, false],
            'never confirmed in this session' => [true, false, null, true],
            'confirmed within the window' => [true, false, self::WINDOW_MINUTES - 1, false],
            'the window has just ended' => [true, false, self::WINDOW_MINUTES, true],
        ];
    }
}
