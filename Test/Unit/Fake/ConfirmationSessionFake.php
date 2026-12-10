<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ConfirmationSessionInterface;

/**
 * A browser session held in memory
 */
class ConfirmationSessionFake implements ConfirmationSessionInterface
{
    /**
     * @var array{0: int, 1: string}|null
     */
    public ?array $sentLink = null;

    /**
     * @var array{0: int, 1: \DateTimeImmutable}|null
     */
    public ?array $confirmation = null;

    /**
     * @inheritDoc
     */
    public function keepSentLink(int $customerId, string $tokenHash): void
    {
        $this->sentLink = [$customerId, $tokenHash];
    }

    /**
     * @inheritDoc
     */
    public function sentLinkHash(int $customerId): ?string
    {
        return $this->sentLink !== null && $this->sentLink[0] === $customerId ? $this->sentLink[1] : null;
    }

    /**
     * @inheritDoc
     */
    public function forgetSentLink(): void
    {
        $this->sentLink = null;
    }

    /**
     * @inheritDoc
     */
    public function keepConfirmation(int $customerId, \DateTimeImmutable $at): void
    {
        $this->confirmation = [$customerId, $at];
    }

    /**
     * @inheritDoc
     */
    public function confirmedAt(int $customerId): ?\DateTimeImmutable
    {
        return $this->confirmation !== null && $this->confirmation[0] === $customerId ? $this->confirmation[1] : null;
    }
}
