/**
 * NK Technical Services: gedrag van de vaste kop.
 * Megamenu, mobiel menu en zwevende knoppen hebben eigen scripts in assets/js/.
 */
(function () {
  'use strict';

  // Breedte van het venster zonder scrollbalk, voor .nk-volle-breedte.
  var zetBreedte = function () {
    document.documentElement.style.setProperty('--nk-vw', document.documentElement.clientWidth + 'px');
  };
  zetBreedte();
  window.addEventListener('resize', zetBreedte, { passive: true });

  // Vaste kop krimpt bij scrollen (104 naar 80 px).
  var kop = document.querySelector('[data-nk-kop]');
  if (kop) {
    var gepland = false;
    var update = function () {
      kop.classList.toggle('is-gescrold', window.scrollY > 40);
      gepland = false;
    };
    window.addEventListener('scroll', function () {
      if (!gepland) {
        gepland = true;
        window.requestAnimationFrame(update);
      }
    }, { passive: true });
    update();
  }
})();
