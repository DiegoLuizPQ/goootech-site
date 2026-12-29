<?php
declare(strict_types=1);
require dirname(__DIR__).'/lib/bootstrap.php';
sessionOpen();
if (isset($_SESSION['auth'])) redirect();
if (!isset($_SESSION['flow'])) redirect('/?manual=1');
try {
    quati()->finish($_SESSION, $_GET);
    if (!session_regenerate_id(true)) throw new RuntimeException();
    $_SESSION = ['auth'=>$_SESSION['auth'], 'csrf'=>bin2hex(random_bytes(32))];
} catch (Throwable) {
    unset($_SESSION['flow'], $_SESSION['auth']);
    $_SESSION['retry'] = time()+120;
    if (!isset($_GET['error'])) $_SESSION['error'] = true;
}
redirect();
