/* UBMA Smart Rooms — Light / Dark / System appearance cycle */
(() => {
  'use strict';
  const KEY = 'ubma_theme_mode';
  const valid = value => ['light', 'dark', 'system'].includes(value);
  const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  const stored = localStorage.getItem(KEY);
  const initialMode = valid(stored) ? stored : 'light';

  const icons = {
    light: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="3.7"/><path d="M12 2v2.1M12 19.9V22M4.93 4.93l1.49 1.49m11.16 11.16 1.49 1.49M2 12h2.1m15.8 0H22M4.93 19.07l1.49-1.49M17.58 6.42l1.49-1.49"/></svg>',
    dark: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.2 15.1A8.6 8.6 0 0 1 8.9 3.8 8.8 8.8 0 1 0 20.2 15.1Z"/></svg>',
    system: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/></svg>'
  };
  const labels = {
    light: { aria: 'Appearance: light mode. Click for dark mode.', title: 'Light mode' },
    dark: { aria: 'Appearance: dark mode. Click for system mode.', title: 'Dark mode' },
    system: { aria: 'Appearance: system mode. Click for light mode.', title: 'System mode' }
  };

  function effectiveTheme(mode) {
    if (mode === 'system') return media && media.matches ? 'dark' : 'light';
    return mode;
  }

  function renderButton(mode) {
    const button = document.getElementById('ubma-theme-toggle');
    if (!button) return;
    button.innerHTML = icons[mode];
    button.setAttribute('aria-label', labels[mode].aria);
    button.title = labels[mode].title;
    button.dataset.mode = mode;
  }

  function applyMode(mode, save = true) {
    const preference = valid(mode) ? mode : 'light';
    const theme = effectiveTheme(preference);
    const html = document.documentElement;
    html.setAttribute('data-theme', theme);
    html.setAttribute('data-theme-mode', preference);
    html.style.colorScheme = theme;
    if (save) localStorage.setItem(KEY, preference);
    renderButton(preference);
  }

  function nextMode(mode) {
    return mode === 'light' ? 'dark' : mode === 'dark' ? 'system' : 'light';
  }

  function mount() {
    if (!document.getElementById('ubma-theme-toggle')) {
      const button = document.createElement('button');
      button.type = 'button';
      button.id = 'ubma-theme-toggle';
      button.className = 'ubma-theme-toggle';
      button.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme-mode') || initialMode;
        applyMode(nextMode(current));
      });
      document.body.appendChild(button);
    }
    applyMode(valid(localStorage.getItem(KEY)) ? localStorage.getItem(KEY) : initialMode, false);
  }

  // Set the selected appearance before the page is painted when possible.
  applyMode(initialMode, false);
  if (media) {
    const onSystemChange = () => {
      if ((localStorage.getItem(KEY) || initialMode) === 'system') applyMode('system', false);
    };
    if (media.addEventListener) media.addEventListener('change', onSystemChange);
    else if (media.addListener) media.addListener(onSystemChange);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount, { once: true });
  else mount();
})();
