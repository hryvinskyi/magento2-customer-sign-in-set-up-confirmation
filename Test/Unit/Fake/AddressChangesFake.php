<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangesInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangeStoreInterface;

/**
 * The address changes of customers, held in memory
 */
class AddressChangesFake implements AddressChangesInterface, AddressChangeStoreInterface
{
    /**
     * @var array<int, \DateTimeImmutable> The last change of each customer, by customer id
     */
    public array $changes = [];

    /**
     * @inheritDoc
     */
    public function record(int $customerId, \DateTimeImmutable $at): void
    {
        $this->changes[$customerId] = $at;
    }

    /**
     * @inheritDoc
     */
    public function lastChangedAt(int $customerId): ?\DateTimeImmutable
    {
        return $this->changes[$customerId] ?? null;
    }
}
