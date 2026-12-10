<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSubject;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmLink;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\LinkOutcome;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\ConfirmationSessionFake;
use Hryvinskyi\VerificationCode\Api\Data\VerificationResultInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A link the session sent confirms the customer only while it works and names the address the account has now;
 * a link this session did not send is never used
 */
class ConfirmLinkTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const TOKEN = 'token-of-the-link';

    /**
     * The subjects of links sent to the account's current address and to the one it had before
     */
    private const NOW = '7:ann@example.com';
    private const BEFORE = '7:old@example.com';

    /**
     * @param VerificationStatus $status
     * @param string $subject What the link was issued for
     * @param LinkOutcome $outcome
     * @return void
     */
    #[DataProvider('links')]
    public function testALinkTheSessionSentConfirmsOnlyTheAddressTheAccountHas(
        VerificationStatus $status,
        string $subject,
        LinkOutcome $outcome
    ): void {
        $session = new ConfirmationSessionFake();
        $session->keepSentLink(self::CUSTOMER_ID, hash('sha256', self::TOKEN));
        $codes = $this->createConfiguredStub(VerificationCodesInterface::class, [
            'verifyLinkToken' => $this->createConfiguredStub(VerificationResultInterface::class, [
                'getStatus' => $status,
                'getSubject' => $subject,
            ]),
        ]);

        self::assertSame($outcome, $this->confirmLink($codes, $session)->confirm(self::CUSTOMER_ID, self::TOKEN));
        self::assertSame($outcome === LinkOutcome::Confirmed, $session->confirmedAt(self::CUSTOMER_ID) !== null);
    }

    /**
     * @return array<string, array{VerificationStatus, string, LinkOutcome}>
     */
    public static function links(): array
    {
        return [
            'working, for the current address' => [VerificationStatus::Verified, self::NOW, LinkOutcome::Confirmed],
            'working, for an earlier address' => [VerificationStatus::Verified, self::BEFORE, LinkOutcome::NotWorking],
            'expired' => [VerificationStatus::Expired, self::NOW, LinkOutcome::NotWorking],
            'used or replaced' => [VerificationStatus::Unknown, self::NOW, LinkOutcome::NotWorking],
        ];
    }

    public function testALinkTheSessionDidNotSendIsNotUsed(): void
    {
        $session = new ConfirmationSessionFake();
        $session->keepSentLink(self::CUSTOMER_ID, hash('sha256', 'a later link'));
        $codes = $this->createMock(VerificationCodesInterface::class);
        $codes->expects(self::never())->method('verifyLinkToken');

        self::assertSame(
            LinkOutcome::OtherBrowser,
            $this->confirmLink($codes, $session)->confirm(self::CUSTOMER_ID, self::TOKEN)
        );
        self::assertNull($session->confirmedAt(self::CUSTOMER_ID));
    }

    /**
     * The use case for a customer whose address is ann@example.com
     *
     * @param VerificationCodesInterface $codes
     * @param ConfirmationSessionFake $session
     * @return ConfirmLink
     */
    private function confirmLink(VerificationCodesInterface $codes, ConfirmationSessionFake $session): ConfirmLink
    {
        return new ConfirmLink(
            $this->createConfiguredStub(CustomerRepositoryInterface::class, [
                'getById' => $this->createConfiguredStub(CustomerInterface::class, [
                    'getId' => self::CUSTOMER_ID,
                    'getEmail' => 'Ann@Example.com',
                ]),
            ]),
            $codes,
            new ConfirmationSubject(),
            $session,
            $this->createConfiguredStub(UtcClockInterface::class, ['now' => new \DateTimeImmutable()])
        );
    }
}
