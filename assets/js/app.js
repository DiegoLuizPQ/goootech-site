(() => {
  const CONTACT_EMAIL = "seuemail@seudominio.com";

  const themes = window.GOOOTECH_THEMES || [];
  const html = document.documentElement;
  const prefersDark = window.matchMedia("(prefers-color-scheme: dark)");

  const $ = (selector, base = document) => base.querySelector(selector);
  const $$ = (selector, base = document) => [...base.querySelectorAll(selector)];
  const randomItem = (items) => items[Math.floor(Math.random() * items.length)];

  const LAST_ANIMAL_KEY = "goootech-last-animal";

  function nextAnimalSlug() {
    const fallback = themes[0]?.slug || "mico-leao-dourado";
    if (!themes.length) return fallback;
    const previous = localStorage.getItem(LAST_ANIMAL_KEY);
    const pool = themes.filter((item) => item.slug !== previous);
    return (randomItem(pool.length ? pool : themes)?.slug) || fallback;
  }

  const state = {
    animalSlug: nextAnimalSlug(),
    mode: localStorage.getItem("goootech-mode") || (prefersDark.matches ? "dark" : "light")
  };

  function iconHref(mode) {
    return mode === "dark" ? "#bi-sun" : "#bi-moon-stars";
  }

  function getTheme(slug) {
    return themes.find((item) => item.slug === slug) || themes[0];
  }

  function applyCssVariables(theme) {
    const c = theme.colors;
    html.style.setProperty("--gt-primary", c.primary);
    html.style.setProperty("--gt-primary-dark", c.primary_dark);
    html.style.setProperty("--gt-accent", c.accent);
    html.style.setProperty("--gt-accent-2", c.accent_2 || c.accent);
    html.style.setProperty("--gt-text-light", c.text_light);
    html.style.setProperty("--gt-text-dark", c.text_dark);
    html.style.setProperty("--gt-bg-light", c.bg_light);
    html.style.setProperty("--gt-bg-dark", c.bg_dark);
    html.style.setProperty("--gt-neutral", c.neutral || "#F2F4F7");
    $("meta[name='theme-color']")?.setAttribute("content", state.mode === "dark" ? c.bg_dark : c.primary);
  }

  function setImage(img, src) {
    if (!img) return;
    img.classList.remove("is-loaded");
    img.onload = () => img.classList.add("is-loaded");
    img.onerror = () => img.classList.remove("is-loaded");
    img.src = src;
  }

  function setImageWithFallback(img, candidates) {
    if (!img) return;
    const sources = candidates.filter(Boolean);
    if (!sources.length) return;
    img.classList.remove("is-loaded");
    const tryIndex = (index) => {
      if (index >= sources.length) {
        img.classList.remove("is-loaded");
        return;
      }
      img.onload = () => img.classList.add("is-loaded");
      img.onerror = () => tryIndex(index + 1);
      img.src = sources[index];
    };
    tryIndex(0);
  }

  function updateAssets(theme) {
    const base = `animais/${theme.slug}/site-ready/${state.mode}`;
    $$('[data-goootech-logo]').forEach((img) => setImageWithFallback(img, [`${base}/logo-transparent.png`, `${base}/logo.png`]));
    $$('[data-goootech-logo-footer]').forEach((img) => setImageWithFallback(img, [`${base}/logo-transparent.png`, `${base}/logo.png`]));
    $$('[data-goootech-intro-logo]').forEach((img) => setImageWithFallback(img, [`${base}/logo-transparent.png`, `${base}/logo.png`]));
    $$('[data-goootech-icon]').forEach((img) => setImage(img, `${base}/icon.png`));
    $$('[data-process-watermark]').forEach((img) => setImage(img, `${base}/icon.png`));
    $('[data-goootech-favicon]')?.setAttribute("href", `${base}/favicon.ico`);
  }

  function updateText() {
    $$('[data-theme-label]').forEach((label) => {
      label.textContent = state.mode === "dark" ? "Claro" : "Escuro";
    });
    $$('.theme-icon use').forEach((use) => {
      use.setAttribute('href', iconHref(state.mode));
    });
  }

  function updateColorChips() {
    return;
  }

  function applyTheme() {
    const theme = getTheme(state.animalSlug);
    html.dataset.theme = state.mode;
    html.dataset.goootechAnimal = theme.slug;
    applyCssVariables(theme);
    updateAssets(theme);
    updateText(theme);
    updateColorChips(theme);
    localStorage.setItem(LAST_ANIMAL_KEY, theme.slug);
    localStorage.setItem("goootech-mode", state.mode);
  }


  function setupIntroLoader() {
    const loader = $('[data-intro-loader]');
    if (!loader) {
      document.body.classList.remove('intro-running');
      return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const openDelay = reducedMotion ? 450 : 2300;
    const removeDelay = reducedMotion ? 700 : 3350;

    window.setTimeout(() => {
      loader.classList.add('is-opening');
    }, openDelay);

    window.setTimeout(() => {
      document.body.classList.remove('intro-running');
      loader.remove();
    }, removeDelay);
  }

  function setupMenu() {
    const toggle = $('[data-menu-toggle]');
    const nav = $('[data-nav]');
    if (!toggle || !nav) return;
    toggle.addEventListener('click', () => nav.classList.toggle('is-open'));
    $$('a', nav).forEach((link) => link.addEventListener('click', () => nav.classList.remove('is-open')));
  }

  function setupControls() {
    $$('[data-theme-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        state.mode = state.mode === "dark" ? "light" : "dark";
        applyTheme();
      });
    });
  }

  function setupHeroVideo() {
    const videos = $$('[data-hero-video]');
    if (!videos.length) return;

    const prepareVideo = (video) => {
      video.muted = true;
      video.loop = true;
      video.playsInline = true;

      const tryPlay = () => {
        const promise = video.play();
        if (promise && typeof promise.catch === 'function') {
          promise.catch(() => {
            // Se o navegador bloquear por algum motivo, a próxima interação/foco tenta novamente.
          });
        }
      };

      video.addEventListener('loadeddata', tryPlay, { once: true });
      video.addEventListener('canplay', tryPlay, { once: true });
      window.setTimeout(tryPlay, 250);
      window.setTimeout(tryPlay, 1200);
    };

    videos.forEach(prepareVideo);

    const tryAll = () => videos.forEach((video) => video.play?.().catch?.(() => {}));
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) tryAll();
    });
    window.addEventListener('focus', tryAll);
  }

  function setupContactForm() {
    const forms = $$('[data-contact-form]');
    if (!forms.length) return;
    forms.forEach((form) => {
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        const data = new FormData(form);
        const nome = data.get('nome') || '';
        const contato = data.get('contato') || '';
        const mensagem = data.get('mensagem') || '';
        const subject = encodeURIComponent('Quero automatizar um processo');
        const body = encodeURIComponent(`Olá, Goootech!

Meu nome: ${nome}
Meu contato: ${contato}

Processo que quero automatizar:
${mensagem}

Enviado pela landing page.`);
        window.location.href = `mailto:${CONTACT_EMAIL}?subject=${subject}&body=${body}`;
      });
    });
  }

  function setupReveal() {
    const elements = $$('.reveal');
    if (!('IntersectionObserver' in window)) {
      elements.forEach((el) => el.classList.add('is-visible'));
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.13 });
    elements.forEach((el) => observer.observe(el));
  }

  prefersDark.addEventListener?.('change', (event) => {
    if (!localStorage.getItem('goootech-mode')) {
      state.mode = event.matches ? 'dark' : 'light';
      applyTheme();
    }
  });

  applyTheme();
  setupIntroLoader();
  setupMenu();
  setupControls();
  setupHeroVideo();
  setupContactForm();
  setupReveal();
})();
