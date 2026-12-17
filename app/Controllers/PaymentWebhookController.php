<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Request;
use App\Core\Response;
use App\Services\PaymentService;

final class PaymentWebhookController
{
    public function health(Request $request): void
    {
        Response::json([
            'status' => 'ok',
            'app' => 'CodeVault Store',
            'timestamp' => now_utc(),
        ]);
    }

    public function sepay(Request $request): void
    {
        try {
            $result = (new PaymentService())->processSepayWebhook(
                $request->header('X-Webhook-Secret'),
                $request->header('Authorization'),
                $request->json()
            );
            Response::json(['success' => true, 'data' => $result], 200);
        } catch (AppException $e) {
            Response::json(['success' => false, 'error' => $e->getMessage()], $e->statusCode());
        }
    }

    public function casso(Request $request): void
    {
        try {
            $result = (new PaymentService())->processCassoWebhook(
                $request->header('secure-token'),
                $request->json()
            );
            Response::json(['error' => 0, 'message' => 'ok', 'data' => $result], 200);
        } catch (AppException $e) {
            Response::json(['error' => 1, 'message' => $e->getMessage()], $e->statusCode());
        }
    }

    public function vnpayIpn(Request $request): void
    {
        try {
            (new PaymentService())->processVnPayCallback($request->allQuery());
            Response::json(['RspCode' => '00', 'Message' => 'Confirm Success'], 200);
        } catch (AppException $e) {
            $code = $e->statusCode() === 400 ? '97' : ($e->statusCode() === 404 ? '01' : '04');
            Response::json(['RspCode' => $code, 'Message' => $e->getMessage()], 200);
        }
    }
}
