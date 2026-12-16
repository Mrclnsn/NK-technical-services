/**
 * NK Werkwijze: de bovenlijn loopt bij scrollen van de eerste naar de laatste stap.
 * Zonder JavaScript of met "minder beweging" blijft de eerste stap gemarkeerd.
 */
(function () {
  'use strict';

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  function start(blok) {
    if (blok.dataset.nkKlaar) return;
    blok.dataset.nkKlaar = '1';
    var stappen = blok.querySelectorAll('.nk-werkwijze__stap');
    var lijst = blok.querySelector('.nk-werkwijze__stappen');
    if (!stappen.length || !lijst) return;
    blok.classList.add('is-scroll');

    var gepland = false;
    function update() {
      gepland = false;
      var r = lijst.getBoundingClientRect();
      var vh = window.innerHeight;
      // 0 als de stappen onderin het scherm verschijnen, 1 als ze op ongeveer een derde staan.
      var p = (vh * 0.9 - r.top) / (vh * 0.55);
      p = Math.max(0, Math.min(1, p));
      var n = stappen.length;
      stappen.forEach(function (stap, i) {
        var v = Math.max(0, Math.min(1, p * n - i));
        stap.style.setProperty('--nk-vulling', v.toFixed(3));
      });
    }
    function plan() {
      if (!gepland) {
        gepland = true;
        window.requestAnimationFrame(update);
      }
    }
    window.addEventListener('scroll', plan, { passive: true });
    window.addEventListener('resize', plan);
    update();
  }

  function init(context) {
    (context || document).querySelectorAll('[data-nk-werkwijze]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  // Elementor-editor: opnieuw starten na het (her)renderen van de widget.
  function haak() {
    window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_werkwijze.default', function ($el) {
      init($el[0]);
    });
  }
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    haak();
  } else if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', haak);
  }
})();
