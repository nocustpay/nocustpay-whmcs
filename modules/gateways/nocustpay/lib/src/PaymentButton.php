<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Currency;

final class PaymentButton
{
    public const UNAVAILABLE_COPY = 'Crypto payment is unavailable right now, please choose another method.';

    public function __construct(
        private readonly Settings $settings,
        private readonly Logger $logger
    ) {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function render(array $params): string
    {
        $invoiceId = (int) ($params['invoiceid'] ?? 0);
        $currency = $params['currency'] ?? '';

        if (! is_string($currency) || ! Currency::isSupported($currency)) {
            return $this->messageHtml(self::UNAVAILABLE_COPY);
        }

        $token = $this->settings->payTokenFor($invoiceId);
        if ($token === '') {
            $this->logger->error('The signing secret is not set, so the pay button is hidden.');

            return $this->messageHtml(self::UNAVAILABLE_COPY);
        }

        return sprintf(
            '<form method="post" action="%s"><input type="hidden" name="invoice_id" value="%d"><input type="hidden" name="nocustpay_token" value="%s"><button type="submit" class="btn btn-primary">%s</button></form>',
            htmlspecialchars($this->settings->payUrl(), ENT_QUOTES),
            $invoiceId,
            htmlspecialchars($token, ENT_QUOTES),
            'Pay with crypto'
        );
    }

    private function messageHtml(string $message): string
    {
        return '<p>' . htmlspecialchars($message, ENT_QUOTES) . '</p>';
    }
}
