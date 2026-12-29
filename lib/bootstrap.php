<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
define('PRIVATE_PATH', dirname(__DIR__, 2).'/private/portal');
header('Cache-Control: private, no-store, max-age=0');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cross-Origin-Resource-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; connect-src 'self' https://quati.goootech.net; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self'");
header('Vary: Cookie');
if (($_SERVER['HTTP_HOST'] ?? '') !== 'goootech.net') {
    if (($_SERVER['HTTP_HOST'] ?? '') === 'www.goootech.net') header('Location: https://goootech.net/', true, 303);
    else http_response_code(400);
    exit;
}

function sessionOpen(): void
{
    if (!is_dir(PRIVATE_PATH.'/sessions') || session_save_path(PRIVATE_PATH.'/sessions') === false) {
        throw new RuntimeException('Diretório de sessões indisponível');
    }
    ini_set('session.gc_maxlifetime', '3660');
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_cache_limiter('');
    session_name('__Host-goootech');
    session_set_cookie_params(['domain'=>'','path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax']);
    if (!session_start()) throw new RuntimeException('Falha de sessão');
}

function quati(): Quati
{
    require_once PRIVATE_PATH.'/vendor/autoload.php';
    require_once __DIR__.'/Quati.php';
    $config = json_decode(file_get_contents(PRIVATE_PATH.'/config.json'), true, 8, JSON_THROW_ON_ERROR);
    if ($config['client'] !== 'goootech-web' || $config['issuer'] !== 'https://quati.goootech.net'
        || $config['origin'] !== 'https://goootech.net') throw new RuntimeException();
    return new Quati($config);
}

function redirect(string $url = '/'): never
{
    session_write_close();
    header('Location: '.$url, true, 303);
    exit;
}

function signedIn(bool $poll = false): bool
{
    if (!isset($_SESSION['auth'], $_SESSION['csrf'])) return false;
    ignore_user_abort(true);
    try {
        quati()->validateProfile($_SESSION['auth'], true, !$poll, $poll);
        return true;
    } catch (Throwable) {
        $_SESSION = ['retry'=>time()+60];
        session_regenerate_id(true);
        return false;
    }
}
