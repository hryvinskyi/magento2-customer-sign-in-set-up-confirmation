<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressPause;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpConfirmationConfigInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\AddressChangesFake;
use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An address set less than the website's pause ago cannot confirm a set-up until the pause has passed; a pause of 0
 * hours never holds an address back
 */
class AddressPauseTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const NOW = '2026-12-10 12:00:00 UTC';

    /**
     * @param int $pauseHours The website's pause after an address change
     * @param int|null $changedMinutesAgo Null when the address never changed
     * @param string|null $pausedUntil UTC, null when the address may confirm now
     * @return void
     */
    #[DataProvider('addresses')]
    public function testHowLongAnAddressIsHeldBackAfterItChanged(
        int $pauseHours,
        ?int $changedMinutesAgo,
        ?string $pausedUntil
    ): void {
        $now = new \DateTimeImmutable(self::NOW);
        $changes = new AddressChangesFake();
        if ($changedMinutesAgo !== null) {
            $changes->record(self::CUSTOMER_ID, $now->modify(sprintf('-%d minutes', $changedMinutesAgo)));
        }
        $pause = new AddressPause(
            $changes,
            $this->createConfiguredStub(SetUpConfirmationConfigInterface::class, [
                'addressSettleHours' => $pauseHours,
            ]),
            $this->createConfiguredStub(UtcClockInterface::class, ['now' => $now])
        );

        $until = $pause->pausedUntil($this->createConfiguredStub(CustomerInterface::class, [
            'getId' => self::CUSTOMER_ID,
            'getWebsiteId' => 1,
        ]));

        self::assertSame($pausedUntil, $until?->format('Y-m-d H:i:s'));
    }

    /**
     * @return array<string, array{int, int|null, string|null}>
     */
    public static function addresses(): array
    {
        return [
            'changed a minute short of the pause' => [24, 24 * 60 - 1, '2026-12-10 12:01:00'],
            'changed exactly the pause ago' => [24, 24 * 60, null],
            'never changed' => [24, null, null],
            'the pause is off' => [0, 1, null],
        ];
    }
}
