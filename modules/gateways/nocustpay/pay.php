<?php

declare(strict_types=1);

use NoCustPayWhmcs\InvoiceReader;
use NoCustPayWhmcs\Logger;
use NoCustPayWhmcs\PayHandler;
use NoCustPayWhmcs\PaymentStarter;
use NoCustPayWhmcs\Settings;

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/lib/bootstrap.php';

$settings = Settings::activeOrDie();

(new PayHandler($settings, new InvoiceReader(), new PaymentStarter($settings), new Logger($settings)))->handle();
