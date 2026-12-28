(() => {
  const themes = window.GOOOTECH_THEMES;
  if (!themes?.length) return;
  const root = document.documentElement;
  const button = document.querySelector('nav button');
  const logo = document.querySelector('[data-goootech-logo]');
  const read = key => { try { return localStorage.getItem(key); } catch { return null; } };
  const save = (key,value) => { try { localStorage.setItem(key,value); } catch { /* Navegação privada */ } };
  const previous = read('goootech-last-animal');
  const choices = themes.filter(t => t.slug !== previous);
  const animal = choices[Math.floor(Math.random()*choices.length)] || themes[0];
  save('goootech-last-animal',animal.slug);
  root.dataset.goootechAnimal = animal.slug;
  root.style.setProperty('--accent',animal.colors.primary);
  function apply(dark) {
    const mode = dark ? 'dark' : 'light';
    root.dataset.theme = mode;
    const dir = '/animais/'+animal.slug+'/site-ready/'+mode+'/';
    logo.onerror = () => { logo.onerror = null; logo.src = dir+'logo.png'; };
    logo.src = dir+'logo-transparent.png';
    document.querySelector('[data-goootech-favicon]').href = dir+'favicon.ico';
    document.querySelector('meta[name="theme-color"]').content = dark ? '#101820' : '#ffffff';
    button.title = dark ? 'Ativar tema claro' : 'Ativar tema escuro';
    button.setAttribute('aria-label',button.title);
  }
  const mode = read('goootech-mode');
  apply(mode ? mode === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches);
  button.hidden = false;
  button.addEventListener('click',() => {
    apply(root.dataset.theme !== 'dark');
    save('goootech-mode',root.dataset.theme);
  });
})();
