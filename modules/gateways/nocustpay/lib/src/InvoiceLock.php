<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use WHMCS\Database\Capsule;

final class InvoiceLock
{
    private const WAIT_SECONDS = 10;

    public function acquire(int $invoiceId): bool
    {
        $row = Capsule::selectOne('SELECT GET_LOCK(?, ?) AS acquired', [$this->nameFor($invoiceId), self::WAIT_SECONDS]);

        return (int) ($row->acquired ?? 0) === 1;
    }

    public function release(int $invoiceId): void
    {
        Capsule::selectOne('SELECT RELEASE_LOCK(?) AS released', [$this->nameFor($invoiceId)]);
    }

    private function nameFor(int $invoiceId): string
    {
        return 'nocustpay_whmcs_' . $invoiceId;
    }
}
