<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Exception\NoCustPayException;
use NoCustPay\Exception\ValidationError;
use Throwable;

final class PayHandler
{
    public function __construct(
        private readonly Settings $settings,
        private readonly InvoiceReader $invoices,
        private readonly PaymentStarter $starter,
        private readonly Logger $logger
    ) {
    }

    public function handle(): never
    {
        $invoiceId = filter_input(INPUT_POST, 'invoice_id', FILTER_VALIDATE_INT);
        if (! is_int($invoiceId) || $invoiceId < 1) {
            $this->redirect($this->settings->systemUrl());
        }

        $token = filter_input(INPUT_POST, 'nocustpay_token', FILTER_UNSAFE_RAW);
        if (! is_string($token) || ! $this->settings->acceptsPayToken($invoiceId, $token)) {
            $this->redirect($this->settings->invoiceUrl($invoiceId));
        }

        try {
            $invoice = $this->invoices->find($invoiceId);
            if ($invoice === null || ! $invoice->isUnpaid()) {
                $this->redirect($this->settings->invoiceUrl($invoiceId));
            }

            $redirectUrl = $this->starter->redirectUrlFor($invoice);
        } catch (ValidationError $exception) {
            $this->logger->apiFailure($exception);
            $this->showFailure($invoiceId, $exception->getMessage());
        } catch (NoCustPayException $exception) {
            $this->logger->apiFailure($exception);
            $this->showFailure($invoiceId, PaymentButton::UNAVAILABLE_COPY);
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Payment for invoice %d could not be started: %s', $invoiceId, $throwable->getMessage()));
            $this->showFailure($invoiceId, PaymentButton::UNAVAILABLE_COPY);
        }

        $this->redirect($redirectUrl);
    }

    private function showFailure(int $invoiceId, string $message): never
    {
        header('Content-Type: text/html; charset=utf-8');
        printf(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>%s</title></head><body><p>%s</p><p><a href="%s">%s</a></p></body></html>',
            'Crypto payment',
            htmlspecialchars($message, ENT_QUOTES),
            htmlspecialchars($this->settings->invoiceUrl($invoiceId), ENT_QUOTES),
            'Back to the invoice'
        );
        exit;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
