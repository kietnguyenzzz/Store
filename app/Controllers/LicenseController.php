<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\OrderRepository;

final class LicenseController
{
    public function index(Request $request): void
    {
        $query = trim((string) $request->query('q', ''));
        $type = $request->query('type', 'key') === 'domain' ? 'domain' : 'key';
        $result = null;
        $searched = false;

        if ($query !== '') {
            $searched = true;
            $cleanQuery = $type === 'domain'
                ? strtolower((string) preg_replace('#^https?://|/.*$#i', '', $query))
                : strtoupper($query);
            $result = (new OrderRepository())->findLicenseByKeyOrDomain($cleanQuery, $type);
        }

        Response::html(View::render('license-check', [
            'pageTitle' => 'Tra cứu bản quyền',
            'query' => $query,
            'type' => $type,
            'searched' => $searched,
            'result' => $result,
        ]));
    }
}
