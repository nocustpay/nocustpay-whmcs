<?php

declare(strict_types=1);

use NoCustPayWhmcs\InvoiceLock;
use NoCustPayWhmcs\InvoiceReader;
use NoCustPayWhmcs\Ipn;
use NoCustPayWhmcs\Logger;
use NoCustPayWhmcs\PaymentApplier;
use NoCustPayWhmcs\Settings;

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../nocustpay/lib/bootstrap.php';

$settings = Settings::activeOrDie();
$logger = new Logger($settings);
$invoices = new InvoiceReader();

(new Ipn($settings, $invoices, new PaymentApplier($invoices, new InvoiceLock(), $logger), $logger))->handle();
