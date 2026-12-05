<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Client;
use NoCustPay\Site;
use WHMCS\Config\Setting;

final class Settings
{
    public const MODULE = 'nocustpay';
    public const SLUG = 'whmcs';
    public const VERSION = '1.0.0';
    public const DEFAULT_TITLE = 'Crypto (USDT, USDC, ETH, BTC)';

    /**
     * @param array<string, mixed> $params
     */
    public function __construct(private readonly array $params)
    {
    }

    public static function activeOrDie(): self
    {
        $settings = new self(getGatewayVariables(self::MODULE));

        if (! $settings->isActive()) {
            exit('Module Not Activated');
        }

        return $settings;
    }

    public static function webhookUrlForAdmin(): string
    {
        $systemUrl = class_exists(Setting::class) ? (string) Setting::getValue('SystemURL') : '';

        return self::callbackUrlIn($systemUrl);
    }

    public function callbackUrl(): string
    {
        return self::callbackUrlIn($this->systemUrl());
    }

    public function returnUrl(int $invoiceId): string
    {
        return $this->systemUrl() . 'modules/gateways/nocustpay/return.php?invoice_id=' . $invoiceId;
    }

    public function payUrl(): string
    {
        return $this->systemUrl() . 'modules/gateways/nocustpay/pay.php';
    }

    public function payTokenFor(int $invoiceId): string
    {
        $secret = $this->signingSecret();

        return $secret === '' ? '' : hash_hmac('sha256', 'pay:' . $invoiceId, $secret);
    }

    public function acceptsPayToken(int $invoiceId, string $token): bool
    {
        $expected = $this->payTokenFor($invoiceId);

        return $expected !== '' && $token !== '' && hash_equals($expected, $token);
    }

    public function siteFingerprint(): string
    {
        return Site::fingerprint((string) Setting::getValue('SystemURL'));
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function invoiceIdIn(array $metadata): ?int
    {
        if (($metadata['platform'] ?? null) !== self::SLUG || ($metadata['site'] ?? null) !== $this->siteFingerprint()) {
            return null;
        }

        $invoiceId = filter_var($metadata['invoice_id'] ?? null, FILTER_VALIDATE_INT);

        return is_int($invoiceId) && $invoiceId > 0 ? $invoiceId : null;
    }

    public function companyName(): string
    {
        return (string) Setting::getValue('CompanyName');
    }

    public function invoiceUrl(int $invoiceId): string
    {
        return $this->systemUrl() . 'viewinvoice.php?id=' . $invoiceId;
    }

    public function systemUrl(): string
    {
        return rtrim($this->text('systemurl'), '/') . '/';
    }

    public function name(): string
    {
        return $this->text('name') ?: self::MODULE;
    }

    public function isActive(): bool
    {
        return $this->text('type') !== '';
    }

    public function isDebug(): bool
    {
        return $this->text('debug') === 'on';
    }

    public function isSandbox(): bool
    {
        return $this->text('sandbox') === 'on';
    }

    public function signingSecret(): string
    {
        return $this->text('signingSecret');
    }

    public function client(): Client
    {
        return Client::make($this->text('apiKey'), $this->isSandbox());
    }

    private static function callbackUrlIn(string $systemUrl): string
    {
        return rtrim($systemUrl, '/') . '/modules/gateways/callback/' . self::MODULE . '.php';
    }

    private function text(string $key): string
    {
        $value = $this->params[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
