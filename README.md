# NoCustPay for WHMCS

## Description

Let clients pay WHMCS invoices with crypto (USDT, USDC, ETH, BTC) through NoCustPay. Clients pay on the NoCustPay checkout, and the invoice is marked paid once NoCustPay confirms the payment. You can test everything in sandbox mode first.

## Requirements

- WHMCS 8.13, 9.0 or 9.1
- PHP 8.2 or newer with `curl` and `json`
- MySQL or MariaDB
- A NoCustPay account with an API key (`payments:read` and `payments:write`) and a webhook signing secret

## Installation

1. Download `whmcs-<version>.zip` from the [latest release](https://github.com/nocustpay/nocustpay-whmcs/releases/latest). It is ready to install, with nothing to build; the "Source code" archives are not.
2. Extract it in your WHMCS root folder, so its `modules/` folder merges with WHMCS's.
3. Open **Configuration > System Settings > Payment Gateways**, activate **Crypto (USDT, USDC, ETH, BTC)**, paste your API key and webhook signing secret from the NoCustPay dashboard and save.
