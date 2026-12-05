/* Shared motion enhancement. No existing links, form submissions or application handlers are replaced. */
(() => {
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('ux-motion-loaded');
  if (reduce) {
    document.body.classList.add('ux-motion-off');
    return;
  }
  document.body.classList.add('ux-ready');

  // Reveal long-page content as it enters the viewport; content stays visible if IO is unavailable.
  if ('IntersectionObserver' in window) {
    const targets = document.querySelectorAll('.feature,.stat-card,.panel,.card,.room-sheet,.data-tile,.item,.metric,.detail-card');
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('ux-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -28px 0px' });
    targets.forEach((el) => observer.observe(el));
  }

  // Small press feedback on controls; never intercepts click, submit, navigation or keyboard behavior.
  document.addEventListener('pointerdown', (event) => {
    const control = event.target.closest('.btn,.room-icon-btn,.icon-action,.side-link,.nav-link,.back');
    if (!control || control.matches(':disabled,[aria-disabled="true"]')) return;
    control.classList.add('ux-pressed');
    window.setTimeout(() => control.classList.remove('ux-pressed'), 180);
  }, { passive: true });
})();
