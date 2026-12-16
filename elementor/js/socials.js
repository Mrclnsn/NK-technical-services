/**
 * NK Socials: staande video's spelen stil af bij hover of focus.
 * Met "minder beweging" spelen ze niet vanzelf af.
 */
(function () {
  'use strict';

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  function start(tegel) {
    if (tegel.dataset.nkKlaar) return;
    tegel.dataset.nkKlaar = '1';
    var video = tegel.querySelector('video');
    if (!video) return;

    function speel() {
      var p = video.play();
      tegel.classList.add('is-speelt');
      if (p && p.catch) p.catch(function () { tegel.classList.remove('is-speelt'); });
    }
    function stop() {
      video.pause();
      tegel.classList.remove('is-speelt');
    }
    tegel.addEventListener('mouseenter', speel);
    tegel.addEventListener('mouseleave', stop);
    tegel.addEventListener('focusin', speel);
    tegel.addEventListener('focusout', stop);
  }

  function init(context) {
    (context || document).querySelectorAll('[data-nk-socials] [data-nk-video]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  function haak() {
    window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_socials.default', function ($el) {
      init($el[0]);
    });
  }
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    haak();
  } else if (window.jQuery) {
    window.jQuery(window).on('elementor/frontend/init', haak);
  }
})();
