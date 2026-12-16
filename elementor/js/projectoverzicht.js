/**
 * Projectoverzicht: filteren op categorie, meer projecten laden en de
 * voor/na-slider. Alles client-side, zonder libraries.
 */
(function () {
  'use strict';

  function lijst(root, selector) {
    return Array.prototype.slice.call(root.querySelectorAll(selector));
  }

  // Voor/na-slider: een range-input bepaalt de breedte van de voor-foto.
  function initVoorNa(slider) {
    var schuif = slider.querySelector('.nk-voorna__schuif');
    if (!schuif) return;
    function zet() {
      slider.style.setProperty('--nk-voorna-pos', schuif.value + '%');
      schuif.setAttribute('aria-valuetext', schuif.value + '%');
    }
    schuif.addEventListener('input', zet);
    zet();
  }

  function initOverzicht(root) {
    if (!root || root.dataset.nkFilterKlaar) return;
    root.dataset.nkFilterKlaar = '1';

    lijst(root, '.nk-voorna').forEach(initVoorNa);

    var knoppen = lijst(root, '[data-nk-filter-knop]');
    var items = lijst(root, '[data-nk-filter-item]');
    var status = root.querySelector('[data-nk-filter-status]');
    var meer = root.querySelector('[data-nk-meer]');
    var meerWrap = root.querySelector('[data-nk-meer-wrap]');
    var eenheid = (root.getAttribute('data-nk-filter-eenheid') || 'item|items').split('|');
    var perPagina = parseInt(root.getAttribute('data-nk-per-pagina'), 10) || 0;
    var limiet = perPagina;
    var actief = 'alles';

    function past(item) {
      if (actief === 'alles') return true;
      return (item.getAttribute('data-categorieen') || '').split(' ').indexOf(actief) > -1;
    }

    function animeer(item) {
      item.classList.remove('is-zichtbaar');
      void item.offsetWidth;
      item.classList.add('is-zichtbaar');
    }

    // Toont de passende items tot de limiet. Geeft de nieuw getoonde items terug.
    function toepassen(aankondigen) {
      var geteld = 0;
      var zichtbaar = 0;
      var passend = 0;
      var nieuw = [];
      items.forEach(function (item) {
        var vast = item.hasAttribute('data-nk-vast');
        var toon = past(item);
        if (toon) passend++;
        if (toon && !vast) {
          toon = !perPagina || geteld < limiet;
          geteld++;
        }
        if (toon && item.hidden) nieuw.push(item);
        item.hidden = !toon;
        if (toon) zichtbaar++;
      });
      if (meerWrap) meerWrap.hidden = !(perPagina && geteld > limiet);
      if (aankondigen) {
        nieuw.forEach(animeer);
        if (status) {
          var tekst = zichtbaar + ' ' + (zichtbaar === 1 ? eenheid[0] : (eenheid[1] || eenheid[0])) + ' getoond';
          if (passend > zichtbaar) tekst += ' van ' + passend;
          status.textContent = tekst;
        }
      }
      return nieuw;
    }

    knoppen.forEach(function (knop) {
      knop.addEventListener('click', function () {
        actief = knop.getAttribute('data-nk-filter-knop') || 'alles';
        knoppen.forEach(function (k) {
          k.setAttribute('aria-pressed', k === knop ? 'true' : 'false');
        });
        limiet = perPagina;
        items.forEach(function (item) { item.hidden = true; });
        toepassen(true);
      });
    });

    if (meer) {
      meer.addEventListener('click', function () {
        limiet += perPagina;
        var nieuw = toepassen(true).filter(function (item) { return !item.hasAttribute('data-nk-vast'); });
        // Focus naar het eerste nieuwe project, zodat toetsenbordgebruikers verder kunnen.
        if (nieuw.length) {
          var doel = nieuw[0].querySelector('a') || nieuw[0];
          if (doel === nieuw[0]) doel.setAttribute('tabindex', '-1');
          doel.focus({ preventScroll: false });
        }
      });
    }

    toepassen(false);
  }

  function initAlles(context) {
    (context || document).querySelectorAll('.nk-projectoverzicht[data-nk-filter]').forEach(initOverzicht);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { initAlles(); });
  } else {
    initAlles();
  }

  // In de Elementor-editor wordt de widget opnieuw opgebouwd na elke wijziging.
  function haakElementor() {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_projectoverzicht.default', function ($el) {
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
