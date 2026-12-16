/**
 * NK Werkgebied: met "Kaart blijft staan" blijft de kaart op desktop in beeld (CSS sticky)
 * terwijl rechts de projecten voorbij scrollen. Het project dat midden in beeld is, wordt
 * actief: de kaart toont zijn plek en naam, de andere kaarten worden rustiger.
 * Tempo (data-tempo, %): de projectkolom beweegt trager dan de pagina. Zo lang de kolom
 * voorbij de kaart schuift, krijgt hij een tegenbeweging (translateY); een even grote
 * marge onderaan houdt de sectie hoog genoeg, zodat niets over de volgende sectie valt.
 */
(function () {
  'use strict';

  var breed = window.matchMedia('(min-width: 1025px)');
  var minderBeweging = window.matchMedia('(prefers-reduced-motion: reduce)');

  function start(root) {
    if (root.dataset.nkKlaar || !root.classList.contains('nk-werkgebied--mee')) return;
    root.dataset.nkKlaar = '1';
    var projecten = [].slice.call(root.querySelectorAll('[data-nk-project]'));
    var focus = root.querySelector('[data-nk-focus]');
    var label = root.querySelector('[data-nk-focus-label]');
    if (!projecten.length || !('IntersectionObserver' in window)) return;

    var actief = null;

    function zet(li) {
      if (li === actief) return;
      actief = li;
      projecten.forEach(function (p) { p.classList.toggle('is-actief', p === li); });
      if (!focus) return;
      if (li && li.hasAttribute('data-x')) {
        var x = parseFloat(li.getAttribute('data-x'));
        focus.style.left = x + '%';
        focus.style.top = li.getAttribute('data-y') + '%';
        // Label aan de kant met de meeste ruimte.
        focus.classList.toggle('is-links', x > 60);
        if (label) label.textContent = li.getAttribute('data-titel') || '';
        focus.hidden = false;
        botsing();
        // Opnieuw starten van de ring-animatie bij elk nieuw project.
        focus.classList.remove('is-nieuw');
        void focus.offsetWidth;
        focus.classList.add('is-nieuw');
      } else {
        focus.hidden = true;
        botsing();
      }
    }

    // Valt het label van het actieve project over dat van de thuisbasis, dan wijkt de thuisbasis even.
    var thuis = root.querySelector('.nk-pin--thuisbasis.nk-pin--label');
    function botsing() {
      if (!thuis) return;
      var a = thuis.querySelector('.nk-pin__label').getBoundingClientRect();
      var f = focus.hidden || !label ? null : label.getBoundingClientRect();
      var raakt = false;
      if (f) {
        // De markering schuift met een overgang: reken met de eindplek, niet met de plek van nu.
        var k = kaart.getBoundingClientRect();
        var nu = focus.getBoundingClientRect();
        var dx = k.left + k.width * parseFloat(focus.style.left) / 100 - (nu.left + nu.width / 2);
        var dy = k.top + k.height * parseFloat(focus.style.top) / 100 - (nu.top + nu.height / 2);
        var m = 8; // ook bijna rakende labels ogen rommelig
        raakt = !(a.right + m < f.left + dx || f.right + dx + m < a.left || a.bottom + m < f.top + dy || f.bottom + dy + m < a.top);
      }
      thuis.classList.toggle('is-bedekt', raakt);
    }

    // Een smalle band midden in het scherm bepaalt welk project actief is.
    var waarnemer = new IntersectionObserver(function (items) {
      items.forEach(function (item) {
        if (item.isIntersecting) zet(item.target);
      });
    }, { rootMargin: '-45% 0px -45% 0px' });

    // ---- Tempo ----
    var lijst = root.querySelector('.nk-werkgebied__projecten');
    var kaart = root.querySelector('.nk-werkgebied__kaart');
    var rem = 1 - Math.max(30, Math.min(100, parseFloat(root.getAttribute('data-tempo')) || 100)) / 100;
    var bereik = 0;      // scrollafstand waarover de kolom trager beweegt
    var gepland = false;

    function plakt() {
      return getComputedStyle(kaart).position === 'sticky';
    }
    function meet() {
      // Kaarthoogte voor de CSS: de kaart blijft verticaal midden in beeld staan.
      root.style.setProperty('--nk-kaart-h', kaart.offsetHeight + 'px');
      lijst.style.transform = '';
      lijst.style.marginBottom = '';
      bereik = 0;
      if (!rem || !breed.matches || minderBeweging.matches || !plakt()) return;
      // Tot de natuurlijke onderkant van de kolom gelijk staat met die van de kaart.
      bereik = Math.max(0, lijst.offsetHeight - kaart.offsetHeight);
      lijst.style.marginBottom = Math.round(bereik * rem) + 'px';
      werk();
    }
    function werk() {
      gepland = false;
      if (!bereik) return;
      var lijn = parseFloat(getComputedStyle(kaart).top) || 0;
      // Hoe ver de (onverschoven) bovenkant van de kolom de plaklijn al voorbij is.
      var voorbij = lijn - (lijst.getBoundingClientRect().top - (parseFloat(lijst.dataset.nkVerschuiving) || 0));
      var v = Math.max(0, Math.min(bereik, voorbij)) * rem;
      lijst.dataset.nkVerschuiving = v;
      lijst.style.transform = v ? 'translateY(' + v.toFixed(1) + 'px)' : '';
    }
    function opScroll() {
      if (!bereik || gepland) return;
      gepland = true;
      requestAnimationFrame(werk);
    }
    window.addEventListener('scroll', opScroll, { passive: true });
    window.addEventListener('resize', meet);
    if ('ResizeObserver' in window) {
      var ro = new ResizeObserver(meet);
      ro.observe(lijst);
      ro.observe(kaart);
    }

    function schakel() {
      if (breed.matches) {
        root.classList.add('is-scrollmodus');
        projecten.forEach(function (p) { waarnemer.observe(p); });
        if (!actief) zet(projecten[0]);
      } else {
        root.classList.remove('is-scrollmodus');
        projecten.forEach(function (p) { waarnemer.unobserve(p); });
        zet(null);
      }
      meet();
    }
    schakel();
    if (breed.addEventListener) {
      breed.addEventListener('change', schakel);
      minderBeweging.addEventListener('change', meet);
    }
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-nk-werkgebied]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_werkgebied.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
