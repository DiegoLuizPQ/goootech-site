<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
sessionOpen();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['auth'], $_SESSION['csrf'])
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin'
    || ($_SERVER['HTTP_ORIGIN'] ?? 'https://goootech.net') !== 'https://goootech.net'
    || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    http_response_code(403);
    exit;
}
$_SESSION = ['signed_out'=>true];
session_regenerate_id(true);
redirect();
