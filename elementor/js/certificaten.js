/**
 * Certificaten: scan in een lightbox (<dialog>). Sluit met Esc, de sluitknop
 * of een klik naast de afbeelding. De focus gaat terug naar de link.
 */
(function () {
  'use strict';

  document.addEventListener('click', function (e) {
    var link = e.target.closest ? e.target.closest('[data-nk-lightbox]') : null;
    if (link) {
      var dialoog = document.getElementById(link.getAttribute('data-nk-lightbox'));
      if (!dialoog || typeof dialoog.showModal !== 'function') return; // valt terug op gewone link
      e.preventDefault();
      var titel = link.getAttribute('data-nk-titel') || '';
      var beeld = dialoog.querySelector('.nk-lightbox__beeld');
      var kop = dialoog.querySelector('.nk-lightbox__kop .nk-kop-3');
      if (kop) kop.textContent = titel;
      if (beeld) {
        beeld.src = link.getAttribute('href');
        beeld.alt = titel ? 'Scan van ' + titel : '';
      }
      dialoog._nkTerug = link;
      dialoog.showModal();
      return;
    }

    var sluit = e.target.closest ? e.target.closest('[data-nk-sluit]') : null;
    if (sluit) {
      var d = sluit.closest('dialog');
      if (d) d.close();
      return;
    }

    // Klik op de achtergrond (de dialog zelf, niet de inhoud) sluit.
    if (e.target.matches && e.target.matches('dialog.nk-lightbox')) {
      e.target.close();
    }
  });

  document.addEventListener('close', function (e) {
    var d = e.target;
    if (!d.matches || !d.matches('dialog.nk-lightbox')) return;
    if (d._nkTerug) d._nkTerug.focus();
  }, true);
})();
