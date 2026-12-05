<?php

declare(strict_types=1);

namespace NoCustPayWhmcs;

use NoCustPay\Exception\InsufficientBalance;
use NoCustPay\Exception\NoCustPayException;

final class Logger
{
    private const ACTIVITY_PREFIX = 'NoCustPay Crypto: ';

    public function __construct(private readonly Settings $settings)
    {
    }

    public function error(string $message): void
    {
        logActivity(self::ACTIVITY_PREFIX . $message);
        logModuleCall(Settings::MODULE, 'error', [], $message);
    }

    public function apiFailure(NoCustPayException $exception): void
    {
        $this->error(
            $exception instanceof InsufficientBalance
                ? 'Your NoCustPay balance is too low; top up to keep accepting crypto.'
                : sprintf('%s: %s', basename(str_replace('\\', '/', $exception::class)), $exception->getMessage())
        );
    }

    public function debug(string $message): void
    {
        if (! $this->settings->isDebug()) {
            return;
        }

        logModuleCall(Settings::MODULE, 'debug', [], $message);
    }
}
