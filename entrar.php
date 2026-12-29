<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
sessionOpen();
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || isset($_SESSION['auth'])) redirect();
$auto = isset($_GET['auto']);
if ($auto && (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== 'same-origin'
    || empty($_SESSION['check']) || isset($_SESSION['signed_out'])
    || ($_SESSION['retry'] ?? 0) > time())) redirect('/?manual=1');
unset($_SESSION['check']);
$_SESSION['retry'] = time()+120;
try {
    $url = quati()->start($_SESSION);
    redirect($url.($auto ? '&prompt=none' : ''));
} catch (Throwable) {
    unset($_SESSION['flow']);
    if (!$auto) $_SESSION['error'] = true;
    redirect();
}
