<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The store's administrator opens the Sign-in Methods settings, where the confirmation email's template field offers
 * the package's own template as the default
 *
 * The platform's template field looks its default up by the field's configuration path, and the whole settings page
 * fails when no template is declared under that name.
 */
#[AppArea('adminhtml')]
class SignInSettingsPageTest extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CustomerSignIn::config';

    /**
     * @var string
     */
    protected $uri = 'backend/admin/system_config/edit/section/customer_sign_in';

    /**
     * A role without the permission is sent away from the section
     *
     * @var int
     */
    protected $expectedNoAccessResponseCode = 302;

    /**
     * An administrator who may change the sign-in settings sees the confirmation email's default template
     *
     * @return void
     */
    public function testAclHasAccess(): void
    {
        $this->dispatch($this->uri);

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertStringContainsString(
            'Sign-in Set-up Confirmation Link (Default)',
            (string)$response->getBody()
        );
    }
}
