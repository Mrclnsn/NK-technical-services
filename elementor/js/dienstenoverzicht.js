/**
 * Dienstenoverzicht: filteren op werkgebied (client-side).
 * Knoppen met aria-pressed, aantal resultaten via een aria-live-regio.
 */
(function () {
  'use strict';

  function initFilter(root) {
    if (!root || root.dataset.nkFilterKlaar) return;
    root.dataset.nkFilterKlaar = '1';

    var knoppen = Array.prototype.slice.call(root.querySelectorAll('[data-nk-filter-knop]'));
    var items = Array.prototype.slice.call(root.querySelectorAll('[data-nk-filter-item]'));
    var status = root.querySelector('[data-nk-filter-status]');
    var eenheid = (root.getAttribute('data-nk-filter-eenheid') || 'item|items').split('|');
    var actief = 'alles';

    function past(item) {
      if (actief === 'alles') return true;
      return (item.getAttribute('data-categorieen') || '').split(' ').indexOf(actief) > -1;
    }

    function toepassen(aankondigen) {
      var aantal = 0;
      items.forEach(function (item) {
        var toon = past(item);
        var wasVerborgen = item.hidden;
        item.hidden = !toon;
        if (toon) {
          aantal++;
          if (aankondigen && wasVerborgen !== false) {
            item.classList.remove('is-zichtbaar');
            void item.offsetWidth;
            item.classList.add('is-zichtbaar');
          }
        }
      });
      if (aankondigen && status) {
        status.textContent = aantal + ' ' + (aantal === 1 ? eenheid[0] : (eenheid[1] || eenheid[0])) + ' getoond';
      }
    }

    knoppen.forEach(function (knop) {
      knop.addEventListener('click', function () {
        actief = knop.getAttribute('data-nk-filter-knop') || 'alles';
        knoppen.forEach(function (k) {
          k.setAttribute('aria-pressed', k === knop ? 'true' : 'false');
        });
        items.forEach(function (item) { item.hidden = true; });
        toepassen(true);
      });
    });

    toepassen(false);
  }

  function initAlles(context) {
    (context || document).querySelectorAll('.nk-dienstenoverzicht[data-nk-filter]').forEach(initFilter);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { initAlles(); });
  } else {
    initAlles();
  }

  // In de Elementor-editor wordt de widget opnieuw opgebouwd na elke wijziging.
  function haakElementor() {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_dienstenoverzicht.default', function ($el) {
        initAlles($el[0]);
      });
    }
  }
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    haakElementor();
  } else {
    window.addEventListener('elementor/frontend/init', haakElementor);
  }
})();
