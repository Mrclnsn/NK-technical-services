/**
 * NK Video: klik op het videobeeld opent een modaal dialoogvenster met de video.
 * Escape, de sluitknop of een klik naast de video sluit het venster; de video stopt
 * en de focus gaat terug naar de afspeelknop (standaardgedrag van <dialog>).
 */
(function () {
  'use strict';

  function start(blok) {
    if (blok.dataset.nkKlaar) return;
    var knop = blok.querySelector('[data-nk-video-open]');
    var dialoog = blok.querySelector('[data-nk-video-dialoog]');
    if (!knop || !dialoog || typeof dialoog.showModal !== 'function') return;
    blok.dataset.nkKlaar = '1';

    var speler = dialoog.querySelector('[data-nk-video-speler]');
    var sluiten = dialoog.querySelector('[data-nk-video-sluiten]');

    function laad() {
      speler.innerHTML = '';
      if (dialoog.dataset.embed) {
        var iframe = document.createElement('iframe');
        iframe.src = dialoog.dataset.embed;
        iframe.title = dialoog.dataset.titel || 'Video';
        iframe.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
        iframe.allowFullscreen = true;
        speler.appendChild(iframe);
      } else if (dialoog.dataset.bestand) {
        var video = document.createElement('video');
        video.src = dialoog.dataset.bestand;
        video.controls = true;
        video.playsInline = true;
        video.autoplay = true;
        speler.appendChild(video);
        var p = video.play();
        if (p && p.catch) p.catch(function () {});
      }
    }

    knop.addEventListener('click', function () {
      laad();
      dialoog.showModal();
      if (sluiten) sluiten.focus();
      document.documentElement.style.overflow = 'hidden';
    });

    if (sluiten) sluiten.addEventListener('click', function () { dialoog.close(); });

    // Klik op de achtergrond (buiten het venster) sluit ook.
    dialoog.addEventListener('click', function (e) {
      if (e.target !== dialoog) return;
      var r = dialoog.getBoundingClientRect();
      var binnen = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
      if (!binnen) dialoog.close();
    });

    // Bij sluiten de video stoppen en de pagina weer laten scrollen.
    dialoog.addEventListener('close', function () {
      speler.innerHTML = '';
      document.documentElement.style.overflow = '';
      knop.focus();
    });
  }

  function init(context) {
    (context || document).querySelectorAll('[data-nk-video]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  function haak() {
    window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_video.default', function ($el) {
      init($el[0]);
    });
  }
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    haak();
  } else if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', haak);
  }
})();
