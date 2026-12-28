(() => {
  const themes = window.GOOOTECH_THEMES;
  if (!themes?.length) return;
  const root = document.documentElement;
  const find = selector => document.querySelector(selector);
  const logo = find('[data-goootech-logo]');
  const button = find('.mode');
  const intro = find('.intro');
  const mark = find('[data-intro-logo]');
  const replay = find('.replay');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const system = matchMedia('(prefers-color-scheme: dark)');
  const key = 'goootech-visit';
  function read(store, name) {
    try { return window[store].getItem(name); } catch { return null; }
  }
  function write(store, name, value) {
    try { window[store].setItem(name, value); return true; } catch { return false; }
  }

  // A visita acompanha a sessão da aba, inclusive no retorno do login.
  const visit = read('sessionStorage', key);
  const current = themes.find(t => t.slug === visit);
  const last = read('localStorage', 'goootech-last-animal');
  const pool = themes.filter(t => t.slug !== last);
  const animal = current || pool[Math.floor(Math.random() * pool.length)] || themes[0];
  const first = !current && write('sessionStorage', key, animal.slug);
  if (!current) write('localStorage', 'goootech-last-animal', animal.slug);
  let mode = read('localStorage', 'goootech-mode');
  const palette = animal.colors;
  root.dataset.goootechAnimal = animal.slug;
  find('[data-animal]').textContent = animal.name;
  find('.signature').hidden = false;

  const rgb = hex => hex.slice(1).match(/../g).map(pair => parseInt(pair, 16));
  const mix = (a,b,t) => a.map((v,i) => Math.round(v*(1-t) + b[i]*t));
  const css = color => 'rgb(' + color.join(',') + ')';
  function luminance(color) {
    return color.reduce((sum,byte,i) => {
      const c = byte/255;
      return sum + [0.2126,0.7152,0.0722][i] * (c <= .04045 ? c/12.92 : ((c+.055)/1.055)**2.4);
    }, 0);
  }
  // Preserve a cor da marca e ajuste apenas os tons de leitura e ações.
  function contrastTone(color, base, ink) {
    const a = luminance(base) + .05;
    for (let i=0; i<=20; i++) {
      const tone = mix(color, ink, i/20);
      const b = luminance(tone) + .05;
      if (Math.max(a/b,b/a) >= 5.1) return tone;
    }
    return ink;
  }
  function apply(dark) {
    const variant = dark ? 'dark' : 'light';
    const paper = rgb(palette['bg_'+variant]);
    const ink = rgb(palette['text_'+variant]);
    const main = rgb(palette.primary);
    const tint = mix(paper, main, dark ? .12 : .065);
    const action = contrastTone(main, tint, ink);
    const tokens = {paper, ink, tint, action, primary:main, accent:rgb(palette.accent),
      secondary:rgb(palette.primary_dark), text:mix(ink,tint,.23), rule:mix(tint,ink,.16),
      hover:mix(action,ink,.18), soft:mix(paper,main,dark ? .23 : .14)};
    for (const [name,color] of Object.entries(tokens)) root.style.setProperty('--'+name,css(color));
    root.dataset.theme = variant;
    const dir = '/animais/'+animal.slug+'/site-ready/'+variant+'/';
    find('[data-goootech-favicon]').href = dir+'favicon.ico';
    find('[data-touch-icon]').href = dir+'apple-touch-icon.png';
    find('meta[name="theme-color"]').content = palette['bg_'+variant];
    button.title = dark ? 'Ativar tema claro' : 'Ativar tema escuro';
    button.setAttribute('aria-label', button.title);
    logo.hidden = true;
    replay.hidden = true;
    const src = '/assets/marcas/'+animal.slug+'-'+variant+'.webp';
    logo.onerror = () => {
      close();
      logo.onerror = null;
      logo.src = dir+'logo-transparent.png';
    };
    logo.src = src;
  }
  const canPlay = () => !reduced.matches && typeof intro.showModal === 'function';
  let timer;
  function close() {
    clearTimeout(timer);
    if (intro.open) intro.close();
    intro.hidden = true;
  }
  function play() {
    if (!canPlay() || intro.open || document.hidden) return;
    mark.src = logo.src;
    intro.style.setProperty('--symbol', 'url("'+mark.src+'")');
    intro.hidden = false;
    timer = setTimeout(close, 2050);
    intro.showModal();
    // Não esperar pelo download se a rede estiver lenta.
    setTimeout(() => { if (!mark.naturalWidth) close(); }, 530);
  }
  find('.skip').addEventListener('click', close);
  replay.addEventListener('click', play);
  intro.addEventListener('cancel', close);
  mark.addEventListener('error', close);
  intro.addEventListener('animationend', e => {
    if (e.animationName === 'exitIntro') close();
  });
  window.addEventListener('pagehide', close);
  document.addEventListener('visibilitychange', () => { if (document.hidden) close(); });
  reduced.addEventListener('change', () => {
    close();
    replay.hidden = !canPlay() || logo.hidden;
  });
  const welcome = first && canPlay() && !location.hash &&
    (performance.getEntriesByType('navigation')[0]?.type ?? 'navigate') === 'navigate';
  logo.onload = () => {
    logo.hidden = false;
    replay.hidden = !canPlay();
  };
  button.addEventListener('click', () => {
    close();
    mode = root.dataset.theme === 'dark' ? 'light' : 'dark';
    write('localStorage', 'goootech-mode', mode);
    apply(mode === 'dark');
  });
  system.addEventListener('change', () => {
    if (!mode) { close(); apply(system.matches); }
  });
  apply(mode ? mode === 'dark' : system.matches);
  button.hidden = false;
  if (welcome && performance.now() < 950 && document.activeElement === document.body && !scrollY) play();
})();
