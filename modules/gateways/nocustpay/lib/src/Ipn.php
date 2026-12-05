<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;
use Throwable;

final class Ipn
{
    public function __construct(
        private readonly Settings $settings,
        private readonly InvoiceReader $invoices,
        private readonly PaymentApplier $applier,
        private readonly Logger $logger
    ) {
    }

    public function handle(): void
    {
        try {
            $event = Webhook::receive($this->settings->signingSecret());
        } catch (InvalidSignature) {
            $this->respond(401, 'Invalid signature');
        }

        $payment = $event->payment();
        $invoiceId = $this->settings->invoiceIdIn($payment->metadata());
        if ($invoiceId === null) {
            $this->respond(200, 'Ignored');
        }

        try {
            if ($this->invoices->find($invoiceId) === null) {
                $this->respond(404, 'Invoice not found');
            }

            checkCbInvoiceID($invoiceId, $this->settings->name());
            $applied = $this->applier->apply($invoiceId, $payment);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('IPN for invoice %d failed: %s', $invoiceId, $throwable->getMessage()));
            $this->respond(500, 'Error');
        }

        if (! $applied) {
            $this->respond(503, 'Invoice busy, retry later');
        }

        $this->respond(200, 'OK');
    }

    private function respond(int $status, string $body): never
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $body;
        exit;
    }
}
