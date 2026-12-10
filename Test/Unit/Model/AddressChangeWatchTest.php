<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangeWatch;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\AddressChangesFake;
use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A saved account whose address is now another one is recorded as changed at the moment of the save; a new account,
 * or an address that differs only in letter case, records nothing
 */
class AddressChangeWatchTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const NOW = '2026-12-10 12:00:00 UTC';

    /**
     * @param string|null $before The address before the save, null for a new account
     * @param string $after The address the save stored
     * @param bool $recorded
     * @return void
     */
    #[DataProvider('saves')]
    public function testWhichSavesRecordAnAddressChange(?string $before, string $after, bool $recorded): void
    {
        $changes = new AddressChangesFake();
        $watch = new AddressChangeWatch(
            $changes,
            $this->createConfiguredStub(UtcClockInterface::class, ['now' => new \DateTimeImmutable(self::NOW)])
        );

        $watch->saved(
            $this->customer($after),
            $before === null ? null : $this->customer($before)
        );

        self::assertSame(
            $recorded ? [self::CUSTOMER_ID => '2026-12-10 12:00:00'] : [],
            array_map(static fn (\DateTimeImmutable $at): string => $at->format('Y-m-d H:i:s'), $changes->changes)
        );
    }

    /**
     * @return array<string, array{string|null, string, bool}>
     */
    public static function saves(): array
    {
        return [
            'a new account' => [null, 'ann@example.com', false],
            'the same address in other letters' => ['Ann@Example.com', 'ann@example.com', false],
            'another address' => ['ann@example.com', 'eve@example.com', true],
        ];
    }

    /**
     * The account as one side of the save holds it
     *
     * @param string $email
     * @return CustomerInterface
     */
    private function customer(string $email): CustomerInterface
    {
        return $this->createConfiguredStub(CustomerInterface::class, [
            'getId' => self::CUSTOMER_ID,
            'getEmail' => $email,
        ]);
    }
}
