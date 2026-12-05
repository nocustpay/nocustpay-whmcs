<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\CheckoutSession;
use NoCustPay\Data\CreateCheckoutSessionData;

final class PaymentStarter
{
    public function __construct(private readonly Settings $settings)
    {
    }

    public function redirectUrlFor(InvoiceDetails $invoice): string
    {
        $sessions = $this->settings->client()->checkoutSessions;
        $request = $this->sessionFor($invoice);
        $fields = $request->toArray();
        $externalId = sprintf('%s-%s-%d-%s-%s', Settings::SLUG, $this->settings->siteFingerprint(), $invoice->id, $fields['amount'], $fields['currency']);

        $session = $sessions->create($request->withExternalId($externalId));
        if ($session->isExpired() || $session->isCancelled() || $this->predates($session, $invoice)) {
            $session = $sessions->create($request->withExternalId($externalId . '-' . time()));
        }

        if ($session->isPending()) {
            return $session->url();
        }

        return $this->settings->returnUrl($invoice->id) . '&session_id=' . rawurlencode($session->id());
    }

    private function predates(CheckoutSession $session, InvoiceDetails $invoice): bool
    {
        $createdAt = strtotime((string) $session->createdAt());
        $invoicedOn = strtotime($invoice->date);

        return $createdAt !== false && $invoicedOn !== false && $createdAt < $invoicedOn;
    }

    private function sessionFor(InvoiceDetails $invoice): CreateCheckoutSessionData
    {
        return CreateCheckoutSessionData::make(
            $invoice->name !== '' ? $invoice->name : $invoice->email,
            $invoice->email,
            $invoice->balance,
            $invoice->currency
        )
            ->withDescription(sprintf('Invoice #%d – %s', $invoice->id, $this->settings->companyName()))
            ->withSuccessUrl($this->settings->returnUrl($invoice->id))
            ->withCancelUrl($this->settings->returnUrl($invoice->id) . '&cancelled=1')
            ->withWebhookUrl($this->settings->callbackUrl())
            ->withMetadata([
                'platform' => Settings::SLUG,
                'invoice_id' => (string) $invoice->id,
                'plugin_version' => Settings::VERSION,
                'site' => $this->settings->siteFingerprint(),
            ]);
    }
}
