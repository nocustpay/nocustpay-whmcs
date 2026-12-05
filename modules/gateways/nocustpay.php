<?php

declare(strict_types=1);

use NoCustPayWhmcs\Logger;
use NoCustPayWhmcs\PaymentButton;
use NoCustPayWhmcs\Settings;

if (! defined('WHMCS')) {
    exit('This file cannot be accessed directly');
}

require_once __DIR__ . '/nocustpay/lib/bootstrap.php';

/**
 * @return array<string, mixed>
 */
function nocustpay_MetaData(): array
{
    return [
        'DisplayName' => Settings::DEFAULT_TITLE,
        'APIVersion' => '1.1',
        'DisableLocalCreditCardInput' => true,
        'TokenisedStorage' => false,
    ];
}

/**
 * @return array<string, mixed>
 */
function nocustpay_config(): array
{
    return [
        'FriendlyName' => [
            'Type' => 'System',
            'Value' => Settings::DEFAULT_TITLE,
        ],
        'apiKey' => [
            'FriendlyName' => 'API key',
            'Type' => 'password',
            'Size' => '40',
            'Default' => '',
            'Description' => 'Needs the payments:write and payments:read permissions.',
        ],
        'signingSecret' => [
            'FriendlyName' => 'Signing secret',
            'Type' => 'password',
            'Size' => '40',
            'Default' => '',
            'Description' => 'From the Webhooks page of your NoCustPay dashboard. Webhook URL: ' . Settings::webhookUrlForAdmin(),
        ],
        'sandbox' => [
            'FriendlyName' => 'Sandbox mode',
            'Type' => 'yesno',
            'Description' => 'Use your NoCustPay sandbox API key and webhook secret. Payments are simulated and no real money moves.',
        ],
        'debug' => [
            'FriendlyName' => 'Debug',
            'Type' => 'yesno',
            'Description' => 'Write extra detail to the Module Log (enable Module Log under Utilities > Logs).',
        ],
    ];
}

/**
 * @param array<string, mixed> $params
 */
function nocustpay_link(array $params): string
{
    $settings = new Settings($params);

    return (new PaymentButton($settings, new Logger($settings)))->render($params);
}
