<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/autoload.php';

use App\Core\Env;
use App\Services\OrderService;

Env::load();

$expired = (new OrderService())->expireOverdueOrders();
echo sprintf("[%s] Expired %d overdue pending order(s).\n", gmdate('Y-m-d H:i:s'), $expired);
