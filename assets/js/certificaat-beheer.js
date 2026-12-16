/**
 * Beheer van een certificaat: scan kiezen uit de mediabibliotheek (foto of PDF).
 */
(function () {
  'use strict';

  var blok = document.querySelector('[data-nk-scan]');
  if (!blok) return;
  var invoer = blok.querySelector('[data-nk-scan-id]');
  var voorbeeld = blok.querySelector('[data-nk-scan-voorbeeld]');
  var weg = blok.querySelector('[data-nk-scan-weg]');
  var kader = null;

  blok.querySelector('[data-nk-scan-kies]').addEventListener('click', function () {
    if (!window.wp || !wp.media) return;
    if (!kader) {
      kader = wp.media({ title: 'Scan kiezen', button: { text: 'Gebruiken' }, library: { type: ['image', 'application/pdf'] }, multiple: false });
      kader.on('select', function () {
        var bestand = kader.state().get('selection').first().toJSON();
        invoer.value = bestand.id;
        voorbeeld.innerHTML = '';
        if (bestand.type === 'image') {
          var maat = (bestand.sizes && (bestand.sizes.medium || bestand.sizes.thumbnail)) || bestand;
          var img = document.createElement('img');
          img.src = maat.url;
          img.alt = '';
          voorbeeld.appendChild(img);
        } else {
          var a = document.createElement('a');
          a.href = bestand.url;
          a.target = '_blank';
          a.rel = 'noopener';
          a.textContent = bestand.filename || bestand.title;
          voorbeeld.appendChild(a);
        }
        weg.hidden = false;
      });
    }
    kader.open();
  });

  weg.addEventListener('click', function () {
    invoer.value = '';
    voorbeeld.innerHTML = '';
    weg.hidden = true;
  });
})();
