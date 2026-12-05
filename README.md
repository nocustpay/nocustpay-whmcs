# NoCustPay Crypto for WHMCS

Lets clients pay WHMCS invoices with crypto through NoCustPay. Licence: GPL-2.0-or-later.

## Requirements

- WHMCS 8.13, 9.0 or 9.1
- PHP 8.2 or newer with `ext-curl` and `ext-json`
- MySQL or MariaDB (the plugin takes a `GET_LOCK` per invoice)

## Install

1. Inside this folder run `composer install --no-dev --optimize-autoloader`. The SDK lands in `modules/gateways/nocustpay/lib/vendor/`.
2. Zip the `modules/` folder so the archive starts at `modules/`. It holds `modules/gateways/nocustpay.php`, `modules/gateways/callback/nocustpay.php` and `modules/gateways/nocustpay/` (pay and return endpoints, source and the SDK). Leave out `composer.json`, `composer.lock`, `README.md`, `CHANGELOG.md` and any `.DS_Store` files; they are not needed at runtime.
3. Upload and unzip it in the WHMCS root, so the files merge into the existing `modules/gateways/` folder.

## Configure

In the admin area open Configuration > System Settings > Payment Gateways, activate **Crypto (USDT, USDC, ETH, BTC)** and fill in:

- **API key**: needs `payments:read` and `payments:write`.
- **Signing secret**: the webhook secret from the Webhooks page of the NoCustPay dashboard.
- **Sandbox mode**: off by default. Use your NoCustPay sandbox API key and webhook secret. Payments are simulated and no real money moves.
- **Debug**: writes extra detail to the Module Log.

The webhook URL is `https://<your WHMCS>/modules/gateways/callback/nocustpay.php` (also shown under the signing secret field). It is sent with every checkout session, so there is nothing to set in the dashboard.

Keep the WHMCS System URL (scheme and host) the same once you take payments. Sessions are bound to its site fingerprint, so after a change the webhook and the return ignore sessions created before it.

## Testing

Turn on Sandbox mode and use your NoCustPay sandbox API key and webhook secret, or test against the live API with a live key. Run WHMCS behind ngrok (`ngrok http <port>`) so NoCustPay can deliver webhooks to the callback URL. Set the WHMCS System URL (General Settings > General) to the ngrok URL and use that same URL for the whole test, including the client area.

## How it works

- `nocustpay_link` returns a "Pay with crypto" form that posts `invoice_id` and `nocustpay_token` to `modules/gateways/nocustpay/pay.php`. The token is `hash_hmac('sha256', 'pay:<invoice id>', <signing secret>)`. Without a signing secret, or when the invoice currency is not supported, the client sees "Crypto payment is unavailable right now, please choose another method." instead of the button.
- `pay.php` checks the token with `hash_equals` (a wrong token, or an invoice that is not `Unpaid`, redirects to the invoice) and creates a checkout session for the invoice balance in the client's currency.
  - The external id is `whmcs-<site fingerprint>-<invoice id>-<amount>-<currency>`, so two installs on one NoCustPay account never share a session, and a changed balance gets a new session.
  - The API returns the existing session for a known external id. When that session is expired or cancelled, or was created before the invoice date (an invoice id reused after a restore), a new session is created once with `-<unix time>` appended.
  - A pending session sends the client to its checkout. A paid, overpaid or underpaid one sends the client to the return route instead, which confirms it.
  - Metadata is `{"platform": "whmcs", "invoice_id": "<id>", "plugin_version": "1.0.0", "site": "<fingerprint>"}`, where `site` is `Site::fingerprint()` of the `SystemURL` setting. The webhook and the return ignore sessions whose `site` differs.
  - Any failure is logged and shows the generic copy (the API's message for a validation error) with a link back to the invoice.
- Webhook (`callback/nocustpay.php`): `Webhook::receive()` checks the signature (`401` when invalid). Other platforms and sites answer `200`, an unknown invoice `404`, a handled event `200`. An error while processing is logged and answers `500`, and a busy invoice lock answers `503`, so NoCustPay retries.
- Return (`nocustpay/return.php?invoice_id=<id>&session_id=<id>`), used as both the success and the cancel URL: retrieves the checkout session, checks its `invoice_id` equals the invoice in the URL, applies it and redirects to `viewinvoice.php?id=<id>` with WHMCS's own flag:
  - `paymentsuccess=true` when paid;
  - `paymentfailed=true` when expired or cancelled;
  - `pendingreview=true` while waiting for confirmation, when underpaid, or while another request holds the invoice;
  - no flag when the client cancelled a pending checkout.
- Applying a payment (`lib/src/PaymentApplier.php`) runs under the MySQL lock `nocustpay_whmcs_<invoice id>` (`GET_LOCK` through `WHMCS\Database\Capsule`), so the webhook and the return cannot both apply it. The session id is the transaction id (the webhook carries the same id). Under the lock it re-reads the invoice and:
  - Pending: nothing changes.
  - Already recorded (`GetTransactions` finds the transaction id): nothing changes.
  - Paid or overpaid: if the invoice is already `Paid`, a `Duplicate` Gateway Log entry is written. If the currency or amount differs from the invoice balance, a `Mismatch` entry is written. Otherwise `checkCbTransID` then `addInvoicePayment` marks the invoice paid, and a `Success` entry notes any overpayment. A `Cancelled` invoice is reopened (`UpdateInvoice` status `Unpaid`) first.
  - Underpaid: an `Underpaid` Gateway Log entry; the invoice is not marked paid.
  - Expired or cancelled: an `Expired` or `Cancelled` Gateway Log entry. WHMCS keeps the invoice `Unpaid` after a failed payment, so the client can pay again.
  - Webhook entries include the received amount, coin, network, transaction hash and explorer link.
- API failures go to the Activity Log and the Module Log regardless of Debug. WHMCS has no admin notice for gateways, so the Activity Log entry is the admin signal; an insufficient balance reads "Your NoCustPay balance is too low; top up to keep accepting crypto."
- Logs never contain the API key, the signing secret or full request and response bodies.

## To verify on a licensed install

Built from the official WHMCS developer docs (payment gateways: third-party gateway, callbacks, configuration) and the WHMCS sample gateway module. No WHMCS licence was available.

- `localAPI('GetTransactions', ['transid' => ...])` filters by `transid` and returns `transactions.transaction[].transid`.
- `localAPI('GetInvoice')` returns `userid`, `status`, `date` and `balance` (balance due) at the top level, and `GetClientsDetails` returns `currency_code`.
- Reopening a Cancelled invoice with `UpdateInvoice` `status=Unpaid` lets `addInvoicePayment` apply the payment.
- `localAPI` and `Capsule::selectOne('SELECT GET_LOCK(...)')` work from the callback and return scripts without an admin user.
- The `paymentsuccess`, `paymentfailed` and `pendingreview` flags show their messages on `viewinvoice.php` in the active theme.
- `modules/gateways/nocustpay/` (the subfolder holding `lib/vendor`) is not treated as a gateway by the Payment Gateways page.
- `pay.php` receives the POST from the invoice page without WHMCS rejecting it for a missing CSRF token.
- After saving, the API key and signing secret fields do not show the stored values in the page source.

## Releasing

`.github/workflows/release.yml` builds the zip and publishes it to the CDN (`https://cdn.nocustpay.com`).

1. Bump the version in the plugin's own files and add a `## <version>` section to `CHANGELOG.md`; the workflow stops without it.
2. Push a tag `v<version>`, for example `v1.0.1`. The workflow uploads `plugins/whmcs/<version>/whmcs-<version>.zip` (never overwritten), refreshes `plugins/whmcs/latest/whmcs.zip` and this plugin's entry in `plugins/manifest.json`, and creates a GitHub release with the zip and the changelog section.

To check a build first, run the workflow by hand (Actions > release > Run workflow) with a version; "Dry run" is on by default. The `cdn` environment holds the bucket secrets `S3_ENDPOINT`, `S3_BUCKET`, `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY`, and the variable `S3_REGION`.
