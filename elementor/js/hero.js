/**
 * NK Hero: achtergrondvideo (alleen op grotere schermen en zonder "minder beweging"),
 * pauzeknop, de video rechts (start vanzelf zonder geluid) en de scrollhint.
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

  // Video rechts in de hero: herhalend, zonder bediening van YouTube/Vimeo en vanzelf
  // zonder geluid (niet bij "minder beweging"). Eigen knoppen voor geluid en pauze;
  // bij YouTube en Vimeo via hun postMessage-API.
  function startFilm(root) {
    var film = root.querySelector('[data-nk-film]');
    if (!film) return;
    var iframe = film.querySelector('iframe[data-src]');
    var video = film.querySelector('video');
    var geluid = film.querySelector('[data-nk-geluid]');
    var geluidTekst = film.querySelector('[data-nk-geluid-tekst]');
    var pauze = film.querySelector('[data-nk-film-pauze]');
    var laag = film.querySelector('[data-nk-film-laag]');
    var vanzelf = !minderBeweging.matches;
    var youtube = false;
    var doel = '';

    if (iframe) {
      var url = new URL(iframe.getAttribute('data-src'), location.href);
      youtube = /youtube/.test(url.hostname);
      url.searchParams.set('autoplay', vanzelf ? '1' : '0');
      url.searchParams.set('controls', '0');
      url.searchParams.set('loop', '1');
      if (youtube) {
        var id = url.pathname.split('/').pop();
        url.searchParams.set('mute', '1');
        url.searchParams.set('playlist', id); // nodig voor loop bij YouTube
        url.searchParams.set('playsinline', '1');
        url.searchParams.set('disablekb', '1');
        url.searchParams.set('iv_load_policy', '3');
        url.searchParams.set('enablejsapi', '1');
        url.searchParams.set('origin', location.origin);
      } else {
        url.searchParams.set('muted', '1');
        url.searchParams.set('autopause', '0');
        url.searchParams.set('title', '0');
        url.searchParams.set('byline', '0');
        url.searchParams.set('portrait', '0');
      }
      doel = url.origin;
      iframe.src = url.toString();
    }

    function stuur(youtubeFunctie, args, vimeoMethode, waarde) {
      if (!iframe || !iframe.contentWindow) return;
      var bericht = youtube
        ? { event: 'command', func: youtubeFunctie, args: args || [] }
        : { method: vimeoMethode, value: waarde };
      iframe.contentWindow.postMessage(JSON.stringify(bericht), doel);
    }

    var metGeluid = false;
    var gepauzeerd = !vanzelf;

    function toonGeluid() {
      if (!geluid) return;
      geluid.setAttribute('aria-pressed', metGeluid ? 'true' : 'false');
      if (geluidTekst) geluidTekst.textContent = metGeluid ? 'Geluid uit' : 'Geluid aan';
    }
    function toonPauze() {
      if (!pauze) return;
      pauze.setAttribute('aria-pressed', gepauzeerd ? 'true' : 'false');
      pauze.querySelector('.nk-sr-only').textContent = gepauzeerd ? 'Video afspelen' : 'Video pauzeren';
    }

    function speel() {
      gepauzeerd = false;
      if (video) {
        var p = video.play();
        if (p && p.catch) p.catch(function () {});
      }
      stuur('playVideo', [], 'play');
      toonPauze();
    }
    function pauzeer() {
      gepauzeerd = true;
      if (video) video.pause();
      stuur('pauseVideo', [], 'pause');
      toonPauze();
    }
    function zetGeluid(aan) {
      metGeluid = aan;
      if (video) {
        video.muted = !aan;
        if (aan) video.volume = 1;
      }
      if (aan) {
        stuur('unMute', [], 'setMuted', false);
        stuur('setVolume', [100], 'setVolume', 1);
      } else {
        stuur('mute', [], 'setMuted', true);
      }
      toonGeluid();
      // Geluid aan betekent ook: kijken. Staat hij stil, dan start hij.
      if (aan && gepauzeerd) speel();
    }

    if (video && vanzelf) speel();
    toonGeluid();
    toonPauze();

    if (geluid) geluid.addEventListener('click', function () { zetGeluid(!metGeluid); });
    if (laag) laag.addEventListener('click', function () { zetGeluid(!metGeluid); });
    if (pauze) pauze.addEventListener('click', function () { if (gepauzeerd) { speel(); } else { pauzeer(); } });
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
