<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSetUpConfirmation\Model\ResourceModel;

use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangesInterface;
use Hryvinskyi\CustomerSignInSetUpConfirmation\Model\AddressChangeStoreInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps the last address change of each customer, one row per customer, deleted with the customer by a foreign key
 *
 * Moments are stored in UTC.
 */
class AddressChangeStore implements AddressChangesInterface, AddressChangeStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_set_up_address_change';

    /**
     * The format of the stored moments
     */
    private const FORMAT = 'Y-m-d H:i:s';

    /**
     * @param ResourceConnection $resource
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(int $customerId, \DateTimeImmutable $at): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName(self::TABLE),
            ['customer_id' => $customerId, 'changed_at' => gmdate(self::FORMAT, $at->getTimestamp())],
            ['changed_at']
        );
    }

    /**
     * @inheritDoc
     */
    public function lastChangedAt(int $customerId): ?\DateTimeImmutable
    {
        $connection = $this->resource->getConnection();
        $changedAt = (string)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['changed_at'])
                ->where('customer_id = ?', $customerId)
        );

        return $changedAt !== ''
            ? $this->dates->create(['datetime' => $changedAt . ' UTC'])
            : null;
    }
}
