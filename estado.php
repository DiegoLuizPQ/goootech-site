<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    http_response_code(403);
    exit;
}
sessionOpen();
header('Content-Type: text/plain; charset=utf-8');
echo signedIn(true) ? substr(hash('sha256', $_SESSION['csrf']), 0, 32) : '';
