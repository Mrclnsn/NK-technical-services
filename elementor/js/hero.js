/**
 * NK Hero: achtergrondvideo (alleen op grotere schermen en zonder "minder beweging"),
 * pauzeknop en het videovenster achter de videoknop.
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

  function startFilm(root) {
    var knop = root.querySelector('[data-nk-film]');
    if (!knop) return;
    var dialog = document.getElementById(knop.getAttribute('data-nk-film'));
    if (!dialog || typeof dialog.showModal !== 'function') return;
    var film = dialog.querySelector('video');

    knop.addEventListener('click', function () {
      dialog.showModal();
      if (film) {
        var p = film.play();
        if (p && p.catch) p.catch(function () {});
      }
    });

    dialog.addEventListener('click', function (e) {
      // Klik op de achtergrond of de sluitknop sluit het venster.
      if (e.target === dialog || e.target.closest('[data-nk-sluit]')) dialog.close();
    });

    dialog.addEventListener('close', function () {
      if (film) film.pause();
      knop.focus();
    });
  }

  function start(root) {
    if (root.dataset.nkKlaar) return;
    root.dataset.nkKlaar = '1';
    startVideo(root);
    startFilm(root);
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
