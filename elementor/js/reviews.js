/**
 * NK Reviews: carrousel met pijlen, swipe (scroll-snap) en voortgangsstippen.
 */
(function () {
  'use strict';

  var minderBeweging = window.matchMedia('(prefers-reduced-motion: reduce)');

  function start(blok) {
    if (blok.dataset.nkKlaar) return;
    var spoor = blok.querySelector('[data-nk-spoor]');
    if (!spoor) return;
    blok.dataset.nkKlaar = '1';

    var vorige = blok.querySelector('[data-nk-vorige]');
    var volgende = blok.querySelector('[data-nk-volgende]');
    var voortgang = blok.querySelector('[data-nk-voortgang]');
    var items = spoor.children;

    function stap() {
      if (items.length < 2) return spoor.clientWidth;
      return items[1].offsetLeft - items[0].offsetLeft;
    }

    function aantalPosities() {
      var s = stap();
      if (!s) return 1;
      return Math.max(1, Math.round((spoor.scrollWidth - spoor.clientWidth) / s) + 1);
    }

    function huidige() {
      var s = stap();
      return s ? Math.round(spoor.scrollLeft / s) : 0;
    }

    function tekenStippen() {
      if (!voortgang) return;
      var n = aantalPosities();
      voortgang.innerHTML = '';
      if (n < 2) return;
      for (var i = 0; i < n; i++) {
        var stip = document.createElement('span');
        stip.className = 'nk-reviews__stip';
        voortgang.appendChild(stip);
      }
    }

    function update() {
      var max = spoor.scrollWidth - spoor.clientWidth - 2;
      if (vorige) vorige.disabled = spoor.scrollLeft <= 2;
      if (volgende) volgende.disabled = spoor.scrollLeft >= max;
      if (voortgang) {
        var stippen = voortgang.children;
        if (stippen.length !== (aantalPosities() > 1 ? aantalPosities() : 0)) tekenStippen();
        var h = huidige();
        for (var i = 0; i < stippen.length; i++) stippen[i].classList.toggle('is-actief', i === h);
      }
    }

    function ga(richting) {
      spoor.scrollBy({ left: richting * stap(), behavior: minderBeweging.matches ? 'auto' : 'smooth' });
    }

    if (vorige) vorige.addEventListener('click', function () { ga(-1); });
    if (volgende) volgende.addEventListener('click', function () { ga(1); });

    spoor.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); ga(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); ga(1); }
    });

    var gepland = false;
    spoor.addEventListener('scroll', function () {
      if (gepland) return;
      gepland = true;
      window.requestAnimationFrame(function () { gepland = false; update(); });
    }, { passive: true });
    window.addEventListener('resize', update);

    tekenStippen();
    update();
  }

  function init(context) {
    (context || document).querySelectorAll('[data-nk-reviews]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  // Elementor-editor: opnieuw starten na het (her)renderen van de widget.
  function haak() {
    window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_reviews.default', function ($el) {
      init($el[0]);
    });
  }
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    haak();
  } else if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', haak);
  }
})();
