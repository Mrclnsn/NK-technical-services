/**
 * NK Wat ik doe: takenlijst verschijnt bij binnenscrollen.
 * Zonder script of met reduced motion staat alles direct in beeld.
 */
(function () {
  'use strict';

  function start(el) {
    if (el.dataset.nkKlaar) return;
    el.dataset.nkKlaar = '1';
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    el.classList.add('is-klaar');
    var io = new IntersectionObserver(function (items) {
      items.forEach(function (item) {
        if (item.isIntersecting) {
          item.target.classList.add('is-in-beeld');
          io.unobserve(item.target);
        }
      });
    }, { threshold: 0.2 });
    io.observe(el);
  }

  function init(root) {
    (root || document).querySelectorAll('[data-nk-wat-ik-doe]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  // Elementor-editor: opnieuw starten als de widget wordt ververst.
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_wat_ik_doe.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
