<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Amount;
use NoCustPay\CheckoutSession;
use NoCustPay\Payment;

final class PaymentApplier
{
    public function __construct(
        private readonly InvoiceReader $invoices,
        private readonly InvoiceLock $lock,
        private readonly Logger $logger
    ) {
    }

    public function apply(int $invoiceId, CheckoutSession|Payment $payment): bool
    {
        $this->logger->debug(sprintf('Invoice %d, NoCustPay payment %s: %s', $invoiceId, $payment->id(), $payment->status()));

        if ($payment->isPending()) {
            return true;
        }

        if (! $this->lock->acquire($invoiceId)) {
            return false;
        }

        try {
            $invoice = $this->invoices->find($invoiceId);
            if ($invoice !== null && ! $this->invoices->hasRecorded($payment->id())) {
                $this->applyTo($invoice, $payment);
            }
        } finally {
            $this->lock->release($invoiceId);
        }

        return true;
    }

    private function applyTo(InvoiceDetails $invoice, CheckoutSession|Payment $payment): void
    {
        if ($payment->isUnderpaid()) {
            $this->log($payment, 'Not applied; review the payment in the NoCustPay dashboard.', 'Underpaid');

            return;
        }

        if ($payment->isExpired() || $payment->isCancelled()) {
            $this->log($payment, 'Not completed; the invoice stays open for another payment.', ucfirst($payment->status()));

            return;
        }

        if (! $payment->isPaid() && ! $payment->isOverpaid()) {
            return;
        }

        if ($invoice->isPaid()) {
            $this->log($payment, 'The invoice is already paid, so nothing was applied; refund it manually if needed.', 'Duplicate');

            return;
        }

        if (strcasecmp($payment->currency(), $invoice->currency) !== 0 || ! Amount::equals($payment->amount(), $invoice->balance, $invoice->currency)) {
            $this->log($payment, sprintf('Amount or currency does not match the invoice balance %s %s, not applied.', $invoice->balance, $invoice->currency), 'Mismatch');

            return;
        }

        $this->markPaid($invoice, $payment);
    }

    private function markPaid(InvoiceDetails $invoice, CheckoutSession|Payment $payment): void
    {
        checkCbTransID($payment->id());

        if ($invoice->isCancelled()) {
            localAPI('UpdateInvoice', ['invoiceid' => $invoice->id, 'status' => 'Unpaid']);
        }

        addInvoicePayment($invoice->id, $payment->id(), $payment->amount(), 0, Settings::MODULE);

        if (! $this->invoices->hasRecorded($payment->id())) {
            $this->log($payment, sprintf('Could not be applied in invoice status %s; review it.', $this->invoices->statusOf($invoice->id)), 'Info');

            return;
        }

        $notes = array_filter([
            $payment->isOverpaid() ? 'Overpaid; refund the difference manually if needed.' : '',
            $invoice->isCancelled() ? 'Paid after the invoice was cancelled; check before fulfilling.' : '',
        ]);

        $this->log($payment, implode(' ', $notes), 'Success');
    }

    private function log(CheckoutSession|Payment $payment, string $note, string $status): void
    {
        logTransaction(Settings::MODULE, $this->detailsOf($payment, $note), $status);
    }

    /**
     * @return array<string, string>
     */
    private function detailsOf(CheckoutSession|Payment $payment, string $note): array
    {
        $details = [
            'note' => trim(sprintf('NoCustPay payment %s: %s. %s', $payment->id(), $payment->status(), $note)),
        ];

        if ($payment instanceof Payment) {
            $details += [
                'received_amount' => $payment->receivedAmount(),
                'coin' => $payment->coin(),
                'network' => $payment->network(),
                'tx_hash' => $payment->txHash(),
                'explorer_url' => $payment->explorerUrl(),
            ];
        }

        return array_filter($details, static fn (?string $value): bool => $value !== null && $value !== '');
    }
}
