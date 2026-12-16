/**
 * Foto's van het werk (projectpagina): klik opent de foto groot.
 * Bladeren met de knoppen, de pijltjestoetsen of vegen; Esc of de knop sluit.
 * Zonder JavaScript opent de link gewoon de grote foto.
 */
(function () {
  'use strict';

  var lijst = document.querySelector('[data-nk-fotos]');
  var box = document.querySelector('[data-nk-fotobox]');
  if (!lijst || !box || typeof box.showModal !== 'function') return;

  var links = Array.prototype.slice.call(lijst.querySelectorAll('[data-nk-foto]'));
  var beeld = box.querySelector('[data-nk-fotobox-beeld]');
  var bijschrift = box.querySelector('[data-nk-fotobox-bijschrift]');
  var teller = box.querySelector('[data-nk-fotobox-teller]');
  var vorige = box.querySelector('[data-nk-fotobox-vorige]');
  var volgende = box.querySelector('[data-nk-fotobox-volgende]');
  var huidig = 0;

  function toon(i) {
    huidig = (i + links.length) % links.length;
    var link = links[huidig];
    var img = link.querySelector('img');
    beeld.src = link.href;
    beeld.alt = img ? img.alt : '';
    bijschrift.textContent = link.getAttribute('data-bijschrift') || '';
    teller.textContent = links.length > 1 ? (huidig + 1) + ' / ' + links.length : '';
    // Volgende alvast laden, dan bladert het vlot.
    if (links.length > 1) new Image().src = links[(huidig + 1) % links.length].href;
  }

  links.forEach(function (link, i) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      toon(i);
      box.showModal();
      if (window.nkScroll && window.nkScroll.lenis) window.nkScroll.lenis.stop();
    });
  });

  box.addEventListener('close', function () {
    if (window.nkScroll && window.nkScroll.lenis) window.nkScroll.lenis.start();
    if (links[huidig]) links[huidig].focus();
  });
  box.querySelector('[data-nk-fotobox-sluit]').addEventListener('click', function () { box.close(); });
  if (vorige) vorige.addEventListener('click', function () { toon(huidig - 1); });
  if (volgende) volgende.addEventListener('click', function () { toon(huidig + 1); });

  // Klik naast de foto sluit.
  box.addEventListener('click', function (e) {
    if (e.target === box) box.close();
  });

  box.addEventListener('keydown', function (e) {
    if (links.length < 2) return;
    if (e.key === 'ArrowLeft') { e.preventDefault(); toon(huidig - 1); }
    if (e.key === 'ArrowRight') { e.preventDefault(); toon(huidig + 1); }
  });

  // Vegen op telefoon.
  var startX = null;
  box.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
  box.addEventListener('touchend', function (e) {
    if (startX === null || links.length < 2) return;
    var dx = e.changedTouches[0].clientX - startX;
    startX = null;
    if (Math.abs(dx) > 50) toon(huidig + (dx < 0 ? 1 : -1));
  });
})();
