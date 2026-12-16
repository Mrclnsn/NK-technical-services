/**
 * NK Hero: achtergrondvideo (alleen op grotere schermen en zonder "minder beweging"),
 * pauzeknop, de video rechts (speelt vanzelf zonder geluid, zonder knoppen) en de scrollhint.
 */
(function () {
  'use strict';

  var minderBeweging = window.matchMedia('(prefers-reduced-motion: reduce)');
  var breed = window.matchMedia('(min-width: 769px)');

  function startVideo(root) {
    var video = root.querySelector('.nk-hero__video');
    var pauze = root.querySelector('.nk-hero__pauze');
    if (!video) return;

    function laad() {
      // De video laadt pas als hij ook echt mag spelen; anders blijft de poster staan.
      if (minderBeweging.matches || !breed.matches) {
        if (!video.paused) video.pause();
        if (pauze) pauze.hidden = true;
        return;
      }
      if (!video.getAttribute('src')) {
        video.src = video.dataset.src;
      }
      if (pauze) pauze.hidden = false;
      if (!pauze || pauze.getAttribute('aria-pressed') !== 'true') {
        var p = video.play();
        if (p && p.catch) p.catch(function () {});
      }
    }

    if (pauze) {
      pauze.addEventListener('click', function () {
        var gepauzeerd = pauze.getAttribute('aria-pressed') === 'true';
        pauze.setAttribute('aria-pressed', gepauzeerd ? 'false' : 'true');
        pauze.querySelector('.nk-sr-only').textContent = gepauzeerd ? 'Achtergrondvideo pauzeren' : 'Achtergrondvideo afspelen';
        if (gepauzeerd) {
          video.play();
        } else {
          video.pause();
        }
      });
    }

    laad();
    if (minderBeweging.addEventListener) {
      minderBeweging.addEventListener('change', laad);
      breed.addEventListener('change', laad);
    }
  }

  // Video rechts in de hero: herhalend, zonder bediening en zonder geluid. Start vanzelf,
  // behalve bij "minder beweging": dan blijft het eerste beeld staan.
  function startFilm(root) {
    var film = root.querySelector('[data-nk-film]');
    if (!film) return;
    var iframe = film.querySelector('iframe[data-src]');
    var video = film.querySelector('video');
    var vanzelf = !minderBeweging.matches;

    if (iframe) {
      var url = new URL(iframe.getAttribute('data-src'), location.href);
      var youtube = /youtube/.test(url.hostname);
      url.searchParams.set('autoplay', vanzelf ? '1' : '0');
      url.searchParams.set('controls', '0');
      url.searchParams.set('loop', '1');
      if (youtube) {
        url.searchParams.set('mute', '1');
        url.searchParams.set('playlist', url.pathname.split('/').pop()); // nodig voor loop bij YouTube
        url.searchParams.set('playsinline', '1');
        url.searchParams.set('disablekb', '1');
        url.searchParams.set('iv_load_policy', '3');
      } else {
        url.searchParams.set('muted', '1');
        url.searchParams.set('autopause', '0');
        if (vanzelf) url.searchParams.set('background', '1'); // Vimeo: zonder bediening en geluid (speelt dan altijd vanzelf)
      }
      iframe.src = url.toString();
    }

    function speel() {
      if (!video) return;
      if (vanzelf) {
        video.muted = true;
        var p = video.play();
        if (p && p.catch) p.catch(function () {});
      } else {
        video.pause(); // "minder beweging": autoplay in de HTML terugdraaien, eerste beeld blijft staan
      }
    }
    speel();

    // Doorlopend: op brede schermen hangt dezelfde video in de achtergrond van de hero. Het vlak
    // rechts wordt een doorkijk (rode lijn blijft), links maakt de CSS hem donker. Eén element,
    // dus één download en altijd gelijk. Op smallere schermen terug in het vlak.
    if (video && root.hasAttribute('data-nk-doorlopend')) {
      var beeld = root.querySelector('.nk-hero__beeld');
      var vlak = film.querySelector('.nk-hero__filmbeeld');
      var breedDoorlopend = window.matchMedia('(min-width: 1181px)');
      var plaats = function () {
        var achter = breedDoorlopend.matches;
        var doel = achter ? beeld : vlak;
        if (video.parentNode !== doel) {
          doel.insertBefore(video, doel.firstChild);
          speel(); // verplaatsen pauzeert een video
        }
        if (achter) beeld.setAttribute('style', film.getAttribute('style') || ''); // uitsnede meenemen
        else beeld.removeAttribute('style');
        root.classList.toggle('is-doorlopend', achter);
      };
      plaats();
      if (breedDoorlopend.addEventListener) breedDoorlopend.addEventListener('change', plaats);
    }
  }

  // Scrollhint: klik scrolt naar de sectie na de hero; na een eerste scroll vervaagt hij.
  function startScroll(root) {
    var knop = root.querySelector('[data-nk-hero-scroll]');
    if (!knop) return;
    knop.addEventListener('click', function () {
      var sectie = root.closest('.e-con.e-parent') || root;
      var volgende = sectie.nextElementSibling;
      if (!volgende) return;
      // scroll-padding-top op html houdt rekening met de vaste kop.
      if (window.nkScroll) {
        window.nkScroll.naar(volgende); // vloeiend scrollen staat aan
      } else {
        volgende.scrollIntoView({ behavior: minderBeweging.matches ? 'auto' : 'smooth', block: 'start' });
      }
      var doel = volgende.querySelector('h1, h2, h3, a, button');
      if (doel) {
        if (!doel.matches('a, button')) doel.setAttribute('tabindex', '-1');
        doel.focus({ preventScroll: true });
      }
    });
    var weg = false;
    var opScroll = function () {
      var nieuw = window.scrollY > 40;
      if (nieuw !== weg) {
        weg = nieuw;
        knop.classList.toggle('is-weg', weg);
        knop.tabIndex = weg ? -1 : 0;
      }
    };
    window.addEventListener('scroll', opScroll, { passive: true });
    opScroll();
  }

  function start(root) {
    if (root.dataset.nkKlaar) return;
    root.dataset.nkKlaar = '1';
    startVideo(root);
    startFilm(root);
    startScroll(root);
  }

  function init(scope) {
    (scope || document).querySelectorAll('.nk-hero').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_hero.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
