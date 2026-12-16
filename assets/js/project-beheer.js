/**
 * Beheer van een project: foto's kiezen (mediabibliotheek) en de plek op de kaart
 * zetten door op de kaart te klikken.
 */
(function () {
  'use strict';

  document.querySelectorAll('[data-nk-beeld]').forEach(function (blok) {
    var invoer = blok.querySelector('[data-nk-beeld-id]');
    var voorbeeld = blok.querySelector('[data-nk-beeld-voorbeeld]');
    var weg = blok.querySelector('[data-nk-beeld-weg]');
    var kader = null;

    blok.querySelector('[data-nk-beeld-kies]').addEventListener('click', function () {
      if (!window.wp || !wp.media) return;
      if (!kader) {
        kader = wp.media({ title: 'Foto kiezen', button: { text: 'Gebruiken' }, library: { type: 'image' }, multiple: false });
        kader.on('select', function () {
          var foto = kader.state().get('selection').first().toJSON();
          var maat = (foto.sizes && (foto.sizes.thumbnail || foto.sizes.medium)) || foto;
          invoer.value = foto.id;
          voorbeeld.innerHTML = '';
          var img = document.createElement('img');
          img.src = maat.url;
          img.alt = '';
          voorbeeld.appendChild(img);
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
  });

  // Foto's van het werk: meerdere kiezen, slepen voor de volgorde, verwijderen.
  var fotos = document.querySelector('[data-nk-fotos]');
  if (fotos) {
    var fLijst = fotos.querySelector('[data-nk-fotos-lijst]');
    var fIds = fotos.querySelector('[data-nk-fotos-ids]');
    var fKader = null;

    var bewaar = function () {
      fIds.value = Array.prototype.map.call(fLijst.children, function (li) { return li.getAttribute('data-id'); }).join(',');
    };

    var voegToe = function (foto) {
      if (fLijst.querySelector('[data-id="' + foto.id + '"]')) return;
      var maat = (foto.sizes && (foto.sizes.thumbnail || foto.sizes.medium)) || foto;
      var li = document.createElement('li');
      li.setAttribute('data-id', foto.id);
      var img = document.createElement('img');
      img.src = maat.url;
      img.alt = '';
      var weg = document.createElement('button');
      weg.type = 'button';
      weg.className = 'nk-p-fotos__weg';
      weg.setAttribute('aria-label', 'Foto verwijderen');
      weg.setAttribute('data-nk-fotos-weg', '');
      weg.textContent = '\u00d7';
      li.appendChild(img);
      li.appendChild(weg);
      fLijst.appendChild(li);
    };

    fotos.querySelector('[data-nk-fotos-kies]').addEventListener('click', function () {
      if (!window.wp || !wp.media) return;
      if (!fKader) {
        fKader = wp.media({ title: "Foto's toevoegen", button: { text: 'Toevoegen' }, library: { type: 'image' }, multiple: 'add' });
        fKader.on('select', function () {
          fKader.state().get('selection').each(function (m) { voegToe(m.toJSON()); });
          bewaar();
        });
      }
      fKader.open();
    });

    fLijst.addEventListener('click', function (e) {
      var knop = e.target.closest('[data-nk-fotos-weg]');
      if (!knop) return;
      knop.parentNode.remove();
      bewaar();
    });

    if (window.jQuery && jQuery.fn.sortable) {
      jQuery(fLijst).sortable({ placeholder: 'nk-p-fotos__plek', tolerance: 'pointer', update: bewaar });
    }
  }

  // Plek op de kaart: volgt uit de plaats; klikken op de kaart = zelf kiezen.
  var kaart = document.querySelector('[data-nk-kaart]');
  if (!kaart) return;
  var pin = kaart.querySelector('[data-nk-kaart-pin]');
  var x = document.querySelector('[data-nk-kaart-x]');
  var y = document.querySelector('[data-nk-kaart-y]');
  var zelf = document.querySelector('[data-nk-kaart-zelf]');
  var velden = document.querySelector('[data-nk-kaart-velden]');

  function toon() {
    var heeft = x.value !== '' && y.value !== '';
    pin.hidden = !heeft;
    if (heeft) {
      pin.style.left = x.value + '%';
      pin.style.top = y.value + '%';
    }
    velden.hidden = !zelf.checked;
  }

  kaart.addEventListener('click', function (e) {
    var r = kaart.getBoundingClientRect();
    x.value = (Math.round((e.clientX - r.left) / r.width * 1000) / 10).toString();
    y.value = (Math.round((e.clientY - r.top) / r.height * 1000) / 10).toString();
    zelf.checked = true;
    toon();
  });
  x.addEventListener('input', toon);
  y.addEventListener('input', toon);
  zelf.addEventListener('change', toon);
})();
