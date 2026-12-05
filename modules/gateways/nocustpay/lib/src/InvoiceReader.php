<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

final class InvoiceReader
{
    public function find(int $invoiceId): ?InvoiceDetails
    {
        $invoice = localAPI('GetInvoice', ['invoiceid' => $invoiceId]);
        if (($invoice['result'] ?? '') !== 'success') {
            return null;
        }

        $client = localAPI('GetClientsDetails', ['clientid' => $invoice['userid'] ?? 0, 'stats' => false]);
        if (($client['result'] ?? '') !== 'success') {
            return null;
        }

        return new InvoiceDetails(
            $invoiceId,
            (string) ($invoice['status'] ?? ''),
            (string) ($invoice['date'] ?? ''),
            (string) ($invoice['balance'] ?? ''),
            (string) ($client['currency_code'] ?? ''),
            trim((string) ($client['firstname'] ?? '') . ' ' . (string) ($client['lastname'] ?? '')),
            (string) ($client['email'] ?? '')
        );
    }

    public function statusOf(int $invoiceId): string
    {
        return $this->find($invoiceId)?->status ?? 'Unknown';
    }

    public function hasRecorded(string $transactionId): bool
    {
        $transactions = localAPI('GetTransactions', ['transid' => $transactionId]);
        if (($transactions['result'] ?? '') !== 'success') {
            return false;
        }

        $rows = $transactions['transactions']['transaction'] ?? [];

        $matching = array_filter(
            is_array($rows) ? $rows : [],
            static fn ($row): bool => is_array($row) && ($row['transid'] ?? null) === $transactionId
        );

        return $matching !== [];
    }
}
