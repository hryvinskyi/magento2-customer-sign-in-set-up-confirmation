<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSubject;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Integration\Fixture\SentMails;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Hryvinskyi\VerificationCode\Api\VerificationCodesInterface;
use Hryvinskyi\VerificationCode\Api\VerificationStatus;
use Laminas\Http\Header\HeaderInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A customer with no second step adds their first sign-in method only after opening, in the same browser, the link
 * sent to their email address:
 * - the store's enrolment admissions hold them back until then;
 * - the link opened in another browser confirms nothing and still works where it was asked for;
 * - Sign-in & Security shows them why, with the form that sends the link;
 * - an address that changed within the website's pause is sent no link.
 */
class SetUpConfirmationTest extends AbstractController
{
    private const ENABLED = 'customer_sign_in/set_up_confirmation/enabled';
    private const PAUSE = 'customer_sign_in/set_up_confirmation/address_settle_hours';

    /**
     * @var SentMails
     */
    private SentMails $mails;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->mails = SentMails::capture();
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->session()->logout();
        $this->session()->clearStorage();
        Container::get(ManagerInterface::class)->getMessages(true);
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
        $this->mails->stop();
        parent::tearDown();
    }

    #[Config(self::ENABLED, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAHeldCustomerMayAddAMethodOnceTheyOpenedTheLinkInTheSameBrowser(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->session()->loginById($customerId);
        self::assertNotNull($this->admissions()->refusal($customerId), 'A customer with no second step is held.');

        $this->post('customersignin/confirmation/send');
        self::assertStringEndsWith('customersignin/security/', $this->location());
        $token = $this->sentToken(Container::fixtureEmail('customer'));
        $this->nextRequest();
        $this->get('customersignin/confirmation/confirm', ['token' => $token]);

        self::assertStringEndsWith('customersignin/security/', $this->location());
        self::assertNull($this->admissions()->refusal($customerId));
    }

    #[Config(self::ENABLED, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testALinkOpenedInAnotherBrowserConfirmsNothingAndStillWorks(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->session()->loginById($customerId);
        $this->post('customersignin/confirmation/send');
        $token = $this->sentToken(Container::fixtureEmail('customer'));
        $this->session()->logout();
        $this->session()->clearStorage();
        $this->nextRequest();
        $this->session()->loginById($customerId);

        $this->get('customersignin/confirmation/confirm', ['token' => $token]);

        self::assertNotNull($this->admissions()->refusal($customerId));
        self::assertSame(
            VerificationStatus::Verified,
            Container::get(VerificationCodesInterface::class)
                ->checkLinkToken(ConfirmationSubject::PURPOSE, $token)
                ->getStatus(),
            'The link was used up where it was not sent from.'
        );
    }

    #[Config(self::ENABLED, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testSignInAndSecurityShowsAHeldCustomerWhyAndTheFormThatSendsTheLink(): void
    {
        $this->session()->loginById(Container::fixtureId('customer'));

        $this->get('customersignin/security');

        $body = $this->httpResponse()->getBody();
        self::assertStringContainsString('Confirm your email address before you add a sign-in method.', $body);
        self::assertMatchesRegularExpression(
            '#<form class="form customer-signin-set-up-confirmation"\s+method="post"\s+'
            . 'action="[^"]*customersignin/confirmation/send/?"#',
            $body
        );
        self::assertStringContainsString(Container::fixtureEmail('customer'), $body);
    }

    #[Config(self::ENABLED, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::PAUSE, '24', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWhoseAddressJustChangedIsSentNoLink(): void
    {
        $customerId = Container::fixtureId('customer');
        $customers = Container::get(CustomerRepositoryInterface::class);
        $customer = $customers->getById($customerId);
        $address = 'changed-' . Container::fixtureEmail('customer');
        $customer->setEmail($address);
        $customers->save($customer);
        $this->session()->loginById($customerId);

        $this->post('customersignin/confirmation/send');

        $this->assertSessionMessages(
            self::callback(static function (array $notices): bool {
                $notice = reset($notices);

                return count($notices) === 1 && is_string($notice) && str_starts_with(
                    $notice,
                    'Your email address changed recently. You can confirm it for a new sign-in method after '
                );
            }),
            MessageInterface::TYPE_ERROR
        );
        self::assertSame([], $this->mails->bodiesTo($address), 'A link went to an address set a moment ago.');
    }

    /**
     * The token of the last confirmation link sent to an address
     *
     * @param string $email
     * @return string
     */
    private function sentToken(string $email): string
    {
        $bodies = $this->mails->bodiesTo($email);
        $last = (string)end($bodies);
        if (preg_match('#customersignin/confirmation/confirm/?\?token=([A-Za-z0-9_-]+)#', $last, $match) !== 1) {
            throw new \LogicException(sprintf('No confirmation link was sent to %s. Last message: %s', $email, $last));
        }

        return $match[1];
    }

    /**
     * The store's enrolment admissions, as the engine asks them
     *
     * @return EnrolmentAdmissionInterface
     */
    private function admissions(): EnrolmentAdmissionInterface
    {
        return Container::get(EnrolmentAdmissionInterface::class);
    }

    /**
     * Dispatch a GET request
     *
     * @param string $uri
     * @param array $query
     * @phpstan-param array<string, string> $query
     * @return void
     */
    private function get(string $uri, array $query = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_GET);
        foreach ($query as $name => $value) {
            $request->setQueryValue($name, $value);
        }
        $this->dispatch($uri);
    }

    /**
     * Dispatch a POST request with the session's form key
     *
     * @param string $uri
     * @return void
     */
    private function post(string $uri): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(['form_key' => Container::get(FormKey::class)->getFormKey()]);
        $this->dispatch($uri);
    }

    /**
     * Start the browser's next request from an empty request and response, keeping the session
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        Container::get(ManagerInterface::class)->getMessages(true);
    }

    /**
     * Where the last response redirects to
     *
     * @return string
     */
    private function location(): string
    {
        $header = $this->httpResponse()->getHeader('Location');

        return $this->httpResponse()->isRedirect() && $header instanceof HeaderInterface
            ? $header->getFieldValue()
            : '';
    }

    /**
     * @return Session
     */
    private function session(): Session
    {
        return Container::get(Session::class);
    }

    /**
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }
}
