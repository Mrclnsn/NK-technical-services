/**
 * Kaart: laadt de OpenStreetMap-iframe pas na een klik op "Kaart laden".
 */
(function () {
  'use strict';

  document.addEventListener('click', function (e) {
    var knop = e.target.closest ? e.target.closest('[data-nk-kaart-laden]') : null;
    if (!knop) return;
    var vlak = knop.closest('[data-nk-kaart-vlak]');
    if (!vlak || vlak.querySelector('iframe')) return;
    var src = vlak.getAttribute('data-src');
    if (!src) return;

    var iframe = document.createElement('iframe');
    iframe.className = 'nk-kaart__iframe';
    iframe.title = vlak.getAttribute('data-titel') || 'Kaart';
    iframe.referrerPolicy = 'no-referrer-when-downgrade';
    vlak.appendChild(iframe);
    vlak.classList.add('is-geladen');
    // Pas na de lay-out laden, zodat de kaart zijn echte maat kent en goed centreert.
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { iframe.src = src; });
    });

    var laden = vlak.querySelector('.nk-kaart__laden');
    if (laden) laden.remove();
    iframe.setAttribute('tabindex', '0');
    iframe.focus();
  });
})();
