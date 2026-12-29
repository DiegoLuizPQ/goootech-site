(() => {
  'use strict';
  const {login, check} = document.body.dataset;
  const menu = document.querySelector('[data-account-menu]');
  const intro = document.querySelector('dialog.intro');
  const options = {cache:'no-store', redirect:'error'};
  let pending = false;
  let checking = false;

  // Só um indício. Quem identifica o titular é o callback OIDC no servidor.
  function enter() {
    if (!pending || document.hidden || intro?.open) return;
    pending = false;
    location.replace('/entrar.php?auto=1');
  }
  async function verify() {
    if (checking || document.hidden) return;
    checking = true;
    try {
      if (login) {
        const res = await fetch('/estado.php', options);
        if (!res.ok || await res.text() !== login) return location.reload();
        if (menu) menu.hidden = false;
      } else if (check === '1') {
        const res = await fetch('https://quati.goootech.net/sso/presenca',
          {...options, credentials:'include', mode:'cors'});
        pending = res.ok && await res.text() === '1';
        enter();
      }
    } catch {
      if (menu) menu.hidden = true;
    } finally {
      checking = false;
    }
  }
  intro?.addEventListener('close', enter);
  window.addEventListener('pagehide', () => {
    pending = false;
    if (menu) { menu.open = false; menu.hidden = true; }
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && menu) { menu.open = false; menu.hidden = true; }
    if (!document.hidden) verify();
  });
  if (login) setInterval(verify, 60000);
  else verify();
})();
