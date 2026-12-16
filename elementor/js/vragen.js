/**
 * NK Vragen: accordeon. Knop met aria-expanded, paneel krijgt inert als het dicht is.
 */
(function () {
  'use strict';

  function zet(item, open) {
    var knop = item.querySelector('.nk-vragen__knop');
    var paneel = item.querySelector('.nk-vragen__paneel');
    if (!knop || !paneel) return;
    item.classList.toggle('is-open', open);
    knop.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      paneel.removeAttribute('inert');
    } else {
      paneel.setAttribute('inert', '');
    }
  }

  function start(root) {
    if (root.dataset.nkKlaar) return;
    root.dataset.nkKlaar = '1';
    var eenTegelijk = root.hasAttribute('data-een-tegelijk');

    root.addEventListener('click', function (e) {
      var knop = e.target.closest('.nk-vragen__knop');
      if (!knop || !root.contains(knop)) return;
      var item = knop.closest('.nk-vragen__item');
      var open = !item.classList.contains('is-open');
      if (open && eenTegelijk) {
        root.querySelectorAll('.nk-vragen__item.is-open').forEach(function (ander) {
          if (ander !== item) zet(ander, false);
        });
      }
      zet(item, open);
    });

    // Pijltjes, Home en End springen tussen de vragen.
    root.addEventListener('keydown', function (e) {
      if (!e.target.classList || !e.target.classList.contains('nk-vragen__knop')) return;
      var knoppen = Array.prototype.slice.call(root.querySelectorAll('.nk-vragen__knop'));
      var i = knoppen.indexOf(e.target);
      var doel = null;
      if (e.key === 'ArrowDown') doel = knoppen[(i + 1) % knoppen.length];
      if (e.key === 'ArrowUp') doel = knoppen[(i - 1 + knoppen.length) % knoppen.length];
      if (e.key === 'Home') doel = knoppen[0];
      if (e.key === 'End') doel = knoppen[knoppen.length - 1];
      if (doel) {
        e.preventDefault();
        doel.focus();
      }
    });
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-nk-vragen]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_vragen.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
