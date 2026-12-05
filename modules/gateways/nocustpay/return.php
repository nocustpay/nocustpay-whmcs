<?php

declare(strict_types=1);

use NoCustPayWhmcs\InvoiceLock;
use NoCustPayWhmcs\InvoiceReader;
use NoCustPayWhmcs\Logger;
use NoCustPayWhmcs\PaymentApplier;
use NoCustPayWhmcs\ReturnHandler;
use NoCustPayWhmcs\Settings;

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/lib/bootstrap.php';

$settings = Settings::activeOrDie();
$logger = new Logger($settings);

(new ReturnHandler($settings, new PaymentApplier(new InvoiceReader(), new InvoiceLock(), $logger), $logger))->handle();
