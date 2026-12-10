<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpConfirmationConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Both numbers are read by the suite's rule for number settings, each with its own least value and default: the pause
 * after an email change may be 0, which turns it off, and falls back to 24 hours; the confirmation window is at least
 * a minute and falls back to 30 minutes
 */
class SetUpConfirmationConfigTest extends TestCase
{
    /**
     * @param string $setting
     * @param string $stored
     * @param int $number
     * @return void
     */
    #[DataProvider('storedNumbers')]
    public function testEachNumberHasItsOwnLeastValueAndDefault(string $setting, string $stored, int $number): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);
        $settings = new SetUpConfirmationConfig($config, new SettingNumber());

        self::assertSame(
            $number,
            $setting === 'pause' ? $settings->addressSettleHours(1) : $settings->windowMinutes(1)
        );
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function storedNumbers(): array
    {
        return [
            'a pause of zero turns it off' => ['pause', '0', 0],
            'a mistyped pause gives 24 hours' => ['pause', '6x', 24],
            'a window of zero, below a minute, gives 30 minutes' => ['window', '0', 30],
        ];
    }
}
