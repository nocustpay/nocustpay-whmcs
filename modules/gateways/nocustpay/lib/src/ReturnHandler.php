<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\CheckoutSession;
use Throwable;

final class ReturnHandler
{
    private const PENDING_FLAG = '&pendingreview=true';

    public function __construct(
        private readonly Settings $settings,
        private readonly PaymentApplier $applier,
        private readonly Logger $logger
    ) {
    }

    public function handle(): never
    {
        $invoiceId = filter_input(INPUT_GET, 'invoice_id', FILTER_VALIDATE_INT);
        if (! is_int($invoiceId) || $invoiceId < 1) {
            $this->redirect($this->settings->systemUrl());
        }

        $sessionId = trim((string) filter_input(INPUT_GET, 'session_id', FILTER_UNSAFE_RAW));
        $flag = $sessionId === '' ? '' : $this->confirmedFlag($invoiceId, $sessionId, filter_has_var(INPUT_GET, 'cancelled'));

        $this->redirect($this->settings->invoiceUrl($invoiceId) . $flag);
    }

    private function confirmedFlag(int $invoiceId, string $sessionId, bool $cancelled): string
    {
        try {
            $session = $this->settings->client()->checkoutSessions->retrieve($sessionId);
            if ($this->settings->invoiceIdIn($session->metadata()) !== $invoiceId) {
                return '';
            }

            if (! $this->applier->apply($invoiceId, $session)) {
                return self::PENDING_FLAG;
            }

            return $this->outcomeFlagFor($session, $cancelled);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Return for invoice %d failed: %s', $invoiceId, $throwable->getMessage()));

            return '';
        }
    }

    private function outcomeFlagFor(CheckoutSession $session, bool $cancelled): string
    {
        if ($session->isPaid() || $session->isOverpaid()) {
            return '&paymentsuccess=true';
        }

        if ($session->isExpired() || $session->isCancelled()) {
            return '&paymentfailed=true';
        }

        return $session->isPending() && $cancelled ? '' : self::PENDING_FLAG;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
