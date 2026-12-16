/**
 * NK In beeld: binnenkomen van foto's, video stil afspelen in beeld,
 * lightbox met geluid en de voor/na-slider.
 */
(function () {
  'use strict';

  var rustig = window.matchMedia('(prefers-reduced-motion: reduce)');
  var heeftIO = 'IntersectionObserver' in window;

  // ---------- Lightbox (één gedeelde dialog) ----------

  var lb = null;

  function maakLightbox() {
    if (lb) return lb;
    var d = document.createElement('dialog');
    d.className = 'nk-beeldbox';
    d.setAttribute('aria-label', 'Beeld vergroot');
    d.innerHTML =
      '<div class="nk-beeldbox__media"></div>' +
      '<p class="nk-beeldbox__tekst nk-klein"></p>' +
      '<button type="button" class="nk-beeldbox__knop nk-beeldbox__vorige" aria-label="Vorige">' + pijl('M15 18L9 12L15 6') + '</button>' +
      '<button type="button" class="nk-beeldbox__knop nk-beeldbox__volgende" aria-label="Volgende">' + pijl('M9 18L15 12L9 6') + '</button>' +
      '<button type="button" class="nk-beeldbox__knop nk-beeldbox__sluit" aria-label="Sluiten">' + pijl('M6 6L18 18M18 6L6 18') + '</button>';
    document.body.appendChild(d);

    lb = { el: d, media: d.querySelector('.nk-beeldbox__media'), tekst: d.querySelector('.nk-beeldbox__tekst'), lijst: [], index: 0, terug: null };

    d.querySelector('.nk-beeldbox__sluit').addEventListener('click', sluit);
    d.querySelector('.nk-beeldbox__vorige').addEventListener('click', function () { toon(lb.index - 1); });
    d.querySelector('.nk-beeldbox__volgende').addEventListener('click', function () { toon(lb.index + 1); });
    d.addEventListener('click', function (e) { if (e.target === d || e.target === lb.media) sluit(); });
    d.addEventListener('close', function () {
      lb.media.innerHTML = '';
      document.documentElement.style.overflow = '';
      if (lb.terug) lb.terug.focus();
    });
    d.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') toon(lb.index - 1);
      if (e.key === 'ArrowRight') toon(lb.index + 1);
    });
    return lb;
  }

  function pijl(pad) {
    return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="' + pad + '" stroke="currentColor" stroke-width="2" stroke-linecap="square"/></svg>';
  }

  function toon(i) {
    var n = lb.lijst.length;
    if (!n) return;
    lb.index = (i + n) % n;
    var knop = lb.lijst[lb.index];
    var soort = knop.getAttribute('data-soort');
    var bron = knop.getAttribute('data-bron');
    var tekst = knop.getAttribute('data-tekst') || '';
    lb.media.innerHTML = '';
    var el;
    if (soort === 'video') {
      el = document.createElement('video');
      el.src = bron;
      el.controls = true;
      el.playsInline = true;
      el.autoplay = true;
    } else {
      el = document.createElement('img');
      el.src = bron;
      el.alt = tekst;
    }
    lb.media.appendChild(el);
    lb.tekst.textContent = tekst;
    lb.tekst.hidden = tekst === '';
    var meer = n > 1;
    lb.el.querySelector('.nk-beeldbox__vorige').hidden = !meer;
    lb.el.querySelector('.nk-beeldbox__volgende').hidden = !meer;
  }

  function open(knop) {
    maakLightbox();
    var galerij = knop.closest('.nk-in-beeld__galerij');
    lb.lijst = Array.prototype.slice.call(galerij.querySelectorAll('.nk-in-beeld__open'));
    lb.terug = knop;
    toon(lb.lijst.indexOf(knop));
    document.documentElement.style.overflow = 'hidden';
    if (typeof lb.el.showModal === 'function') {
      lb.el.showModal();
    } else {
      lb.el.setAttribute('open', '');
    }
    lb.el.querySelector('.nk-beeldbox__sluit').focus();
  }

  function sluit() {
    if (!lb) return;
    if (typeof lb.el.close === 'function') {
      lb.el.close();
    } else {
      lb.el.removeAttribute('open');
      lb.el.dispatchEvent(new Event('close'));
    }
  }

  // ---------- Voor/na-slider ----------

  function startVoorNa(el) {
    var schuif = el.querySelector('.nk-voor-na__schuif');
    if (!schuif) return;
    var zet = function (waarde) {
      el.style.setProperty('--nk-positie', waarde + '%');
      schuif.setAttribute('aria-valuetext', Math.round(waarde) + '% voor');
    };
    schuif.addEventListener('input', function () {
      el.classList.remove('is-hint');
      zet(schuif.value);
    });

    // Eenmalige hint bij binnenscrollen: 50, 30, 50 procent in 1,2 s.
    if (el.hasAttribute('data-hint') && heeftIO && !rustig.matches) {
      var io = new IntersectionObserver(function (items) {
        items.forEach(function (item) {
          if (!item.isIntersecting) return;
          io.disconnect();
          el.classList.add('is-hint');
          setTimeout(function () { if (el.classList.contains('is-hint')) zet(30); }, 200);
          setTimeout(function () { if (el.classList.contains('is-hint')) zet(50); }, 800);
          setTimeout(function () { el.classList.remove('is-hint'); }, 1400);
        });
      }, { threshold: 0.5 });
      io.observe(el);
    }
  }

  // ---------- Widget ----------

  function start(root) {
    if (root.dataset.nkKlaar) return;
    root.dataset.nkKlaar = '1';

    root.addEventListener('click', function (e) {
      var knop = e.target.closest('.nk-in-beeld__open');
      if (knop && root.contains(knop)) open(knop);
    });

    root.querySelectorAll('[data-nk-voor-na]').forEach(startVoorNa);

    if (!heeftIO) return;

    // Foto's komen omhoog bij binnenscrollen.
    if (!rustig.matches && root.querySelector('.nk-in-beeld__galerij')) {
      root.classList.add('is-klaar');
      var io = new IntersectionObserver(function (items) {
        items.forEach(function (item) {
          if (item.isIntersecting) {
            root.classList.add('is-in-beeld');
            io.disconnect();
          }
        });
      }, { threshold: 0.15 });
      io.observe(root.querySelector('.nk-in-beeld__galerij'));
    }

    // Video speelt stil af zolang hij in beeld is.
    var videos = root.querySelectorAll('video[data-autoplay]');
    if (videos.length && !rustig.matches) {
      var vio = new IntersectionObserver(function (items) {
        items.forEach(function (item) {
          var v = item.target;
          if (item.isIntersecting) {
            var p = v.play();
            if (p && p.catch) p.catch(function () {});
          } else {
            v.pause();
          }
        });
      }, { threshold: 0.4 });
      videos.forEach(function (v) { vio.observe(v); });
    }
  }

  function init(scope) {
    (scope || document).querySelectorAll('[data-nk-in-beeld]').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_in_beeld.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
