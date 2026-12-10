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
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationLinkMailerInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSubject;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\LinkThrottle;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendConfirmationLink;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendOutcome;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendResult;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SendResultFactory;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\SetUpConfirmationConfigInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\AddressChangesFake;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake\ConfirmationSessionFake;
use Hryvinskyi\VerificationCode\Api\Data\IssuedCodeInterface;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The customer is told a link went out only when the mail transport took it, and an address that changed within the
 * pause is sent no link before any of the customer's links within the hour is spent
 */
class SendConfirmationLinkTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const STORE_ID = 1;
    private const NOW = '2026-12-10 12:00:00 UTC';

    public function testALinkTheMailTransportDidNotTakeIsNotReportedAsSent(): void
    {
        $session = new ConfirmationSessionFake();
        $mailer = $this->createConfiguredStub(ConfirmationLinkMailerInterface::class, ['send' => false]);
        $throttle = $this->createConfiguredStub(LinkThrottle::class, ['allows' => true]);

        $result = $this->sendConfirmationLink(new AddressChangesFake(), $throttle, $mailer, $session)
            ->send(self::CUSTOMER_ID, self::STORE_ID);

        self::assertSame(SendOutcome::NotSent, $result->outcome());
        self::assertNull(
            $session->sentLinkHash(self::CUSTOMER_ID),
            'The browser holds a link the customer was never sent.'
        );
    }

    public function testAnAddressThatJustChangedIsSentNoLinkAndSpendsNoneOfTheHourlyLinks(): void
    {
        $changes = new AddressChangesFake();
        $changes->record(self::CUSTOMER_ID, (new \DateTimeImmutable(self::NOW))->modify('-1 hour'));
        $throttle = $this->createMock(LinkThrottle::class);
        $throttle->expects(self::never())->method('allows');
        $mailer = $this->createMock(ConfirmationLinkMailerInterface::class);
        $mailer->expects(self::never())->method('send');

        $result = $this->sendConfirmationLink($changes, $throttle, $mailer, new ConfirmationSessionFake())
            ->send(self::CUSTOMER_ID, self::STORE_ID);

        self::assertSame(SendOutcome::AddressTooNew, $result->outcome());
        self::assertSame('2026-12-11 11:00:00', $result->confirmableFrom()->format('Y-m-d H:i:s'));
    }

    /**
     * The use case for a customer of website 1, whose pause after an address change is 24 hours
     *
     * @param AddressChangesFake $changes
     * @param LinkThrottle $throttle
     * @param ConfirmationLinkMailerInterface $mailer
     * @param ConfirmationSessionFake $session
     * @return SendConfirmationLink
     */
    private function sendConfirmationLink(
        AddressChangesFake $changes,
        LinkThrottle $throttle,
        ConfirmationLinkMailerInterface $mailer,
        ConfirmationSessionFake $session
    ): SendConfirmationLink {
        $clock = $this->createConfiguredStub(UtcClockInterface::class, ['now' => new \DateTimeImmutable(self::NOW)]);
        $config = $this->createConfiguredStub(SetUpConfirmationConfigInterface::class, [
            'windowMinutes' => 30,
            'addressSettleHours' => 24,
        ]);
        $results = $this->createStub(SendResultFactory::class);
        $results->method('create')->willReturnCallback($this->sendResult(...));

        return new SendConfirmationLink(
            $this->createConfiguredStub(CustomerRepositoryInterface::class, [
                'getById' => $this->createConfiguredStub(CustomerInterface::class, [
                    'getId' => self::CUSTOMER_ID,
                    'getEmail' => 'ann@example.com',
                    'getWebsiteId' => 1,
                ]),
            ]),
            $throttle,
            $this->createConfiguredStub(VerificationCodesInterface::class, [
                'issue' => $this->createConfiguredStub(IssuedCodeInterface::class, ['getLinkToken' => 'a-token']),
            ]),
            new ConfirmationSubject(),
            $session,
            $mailer,
            $config,
            new AddressPause($changes, $config, $clock),
            $clock,
            $results
        );
    }

    /**
     * The result the generated factory makes from its arguments
     *
     * @param array{outcome: SendOutcome, address: string, minutes: int, confirmableFrom: \DateTimeImmutable} $data
     * @return SendResult
     */
    private function sendResult(array $data): SendResult
    {
        return new SendResult($data['outcome'], $data['address'], $data['minutes'], $data['confirmableFrom']);
    }
}
