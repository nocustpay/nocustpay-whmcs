<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

final readonly class InvoiceDetails
{
    private const STATUS_PAID = 'Paid';
    private const STATUS_UNPAID = 'Unpaid';
    private const STATUS_CANCELLED = 'Cancelled';

    public function __construct(
        public int $id,
        public string $status,
        public string $date,
        public string $balance,
        public string $currency,
        public string $name,
        public string $email
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isUnpaid(): bool
    {
        return $this->status === self::STATUS_UNPAID;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}
