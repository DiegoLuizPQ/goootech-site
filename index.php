<?php
declare(strict_types=1);
require __DIR__.'/lib/bootstrap.php';
$logged = $check = $error = false;
$login = '';
try {
    sessionOpen();
    $logged = signedIn();
    if ($logged) $login = substr(hash('sha256', $_SESSION['csrf']), 0, 32);
    $check = !$logged && !isset($_GET['manual']) && !isset($_SESSION['signed_out']) && ($_SESSION['retry'] ?? 0) <= time();
    $_SESSION['check'] = $check;
    $error = !empty($_SESSION['error']);
    unset($_SESSION['error']);
    session_write_close();
} catch (Throwable) {
    $logged = $check = false;
}
?>
<!doctype html>
<html lang="pt-BR" data-theme="light" data-goootech-animal="mico-leao-dourado">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Goootech | Conheça o CasaPlanejada</title>
  <meta name="description" content="Com o CasaPlanejada da Goootech, desenhe a planta em 2D e veja como a casa cabe no seu terreno.">
  <meta name="theme-color" content="#ffffff">
  <link rel="icon" data-goootech-favicon>
  <link rel="apple-touch-icon" data-touch-icon>
  <link rel="stylesheet" href="/assets/css/styles.css?v=2.3.1">
  <script defer src="/assets/js/goootech-themes.js?v=2.3.1"></script>
  <script defer src="/assets/js/app.js?v=2.3.1"></script>
  <?php if ($logged) { require __DIR__.'/lib/Menu.php'; MenuQuati::assets(); } ?>
  <script defer src="/assets/js/conta.js?v=2.3.1"></script>
</head>
<body data-login="<?= $login ?>" data-check="<?= (int)$check ?>">
  <?php if ($error): ?><p role="alert">Não foi possível entrar. Tente novamente pelo Quati.</p><?php endif ?>
  <dialog class="intro" aria-label="Abertura da Goootech" hidden>
    <div class="stage" aria-hidden="true">
      <div class="halo"></div>
      <div class="orbit"></div>
      <svg class="trails" viewBox="0 0 1200 520" fill="none">
        <g>
            <path pathLength="1" d="M0 157H172L222 207H342L370 235H408"/>
            <path pathLength="1" d="M0 265H324L352 293H382"/>
            <path pathLength="1" d="M0 388H205L273 320H320L364 364H426"/>
            <circle cx="413" cy="235" r="5"/><circle cx="387" cy="293" r="5"/><circle cx="431" cy="364" r="5"/>
        </g>
        <g transform="rotate(180 600 260)">
            <path pathLength="1" d="M0 157H172L222 207H342L370 235H408"/>
            <path pathLength="1" d="M0 265H324L352 293H382"/>
            <path pathLength="1" d="M0 388H205L273 320H320L364 364H426"/>
            <circle cx="413" cy="235" r="5"/><circle cx="387" cy="293" r="5"/><circle cx="431" cy="364" r="5"/>
        </g>
      </svg>
      <div class="reveal">
        <img alt="" data-intro-logo fetchpriority="high">
        <div class="wordmark"></div>
      </div>
    </div>
    <button class="skip" type="button" autofocus>Pular <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 5 9 7-9 7ZM18 5v14"/></svg></button>
  </dialog>
  <header>
    <div class="wrap bar">
      <a class="brand" href="/" aria-label="Goootech, início">
        <img data-goootech-logo fetchpriority="high" hidden alt="Goootech">
        <span class="fallback">goootech</span>
      </a>
      <nav aria-label="Principal">
        <button class="mode" hidden type="button" aria-label="Ativar tema escuro" title="Ativar tema escuro">
          <svg aria-hidden="true" viewBox="0 0 24 24"><path class="moon" d="M21 13a9 9 0 1 1-10-10 8 8 0 0 0 10 10Z"/><g class="sun"><circle cx="12" cy="12" r="4"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2"/></g></svg>
        </button>
        <?php if ($logged): ?>
          <?php MenuQuati::render(PRIVATE_PATH, $_SESSION['auth'], $_SESSION['csrf']); ?>
        <?php else: ?>
        <a class="login" href="/entrar.php"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Entrar com Quati</a>
        <?php endif ?>
      </nav>
    </div>
  </header>
  <main class="wrap">
    <section class="feature" aria-labelledby="name">
      <div>
        <div class="eyebrow"><img src="/assets/logo.svg" width="32" height="35" alt=""> Planejamento residencial</div>
        <h1 id="name">Casa<span>Planejada</span></h1>
        <p>Será que cabe uma garagem ao lado da casa? Desenhe a planta em 2D, distribua os cômodos e teste a posição de cada construção no terreno.</p>
        <a class="cta" href="https://casaplanejada.goootech.net/">Conhecer o CasaPlanejada <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></a>
        <small>Grátis para planejar a própria casa.</small>
      </div>
      <figure><img src="/assets/casa.webp" alt="Aquarela de uma casa térrea com jardim e varanda" width="1536" height="1024" fetchpriority="high"></figure>
    </section>
  </main>
  <footer class="wrap">
    <small>© Goootech <span>2.3.1</span></small>
    <div class="signature" hidden>
      <span class="swatches" aria-hidden="true"></span>
      <span data-animal></span>
      <button type="button" class="replay" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10a9 9 0 1 1 2 8M3 4v6h6"/></svg>Rever abertura
      </button>
    </div>
  </footer>
</body>
</html>
