/**
 * NK Uitgelichte case: voor/na-slider (muis, touch en toetsenbord) en
 * oplopende resultaatcijfers (alleen zonder "minder beweging").
 */
(function () {
  'use strict';

  var minderBeweging = window.matchMedia('(prefers-reduced-motion: reduce)');

  function startSlider(root) {
    var greep = root.querySelector('.nk-voorna__greep');
    if (!greep) return;
    var labelVoor = greep.getAttribute('data-label-voor') || 'voor';
    var waarde = 50;
    var slepen = false;

    function zet(nieuw) {
      waarde = Math.max(0, Math.min(100, Math.round(nieuw * 10) / 10));
      root.style.setProperty('--nk-positie', waarde + '%');
      var afgerond = Math.round(waarde);
      greep.setAttribute('aria-valuenow', String(afgerond));
      greep.setAttribute('aria-valuetext', afgerond + ' procent ' + labelVoor);
    }

    function vanPointer(e) {
      var r = root.getBoundingClientRect();
      if (!r.width) return;
      zet(((e.clientX - r.left) / r.width) * 100);
    }

    root.addEventListener('pointerdown', function (e) {
      if (e.button !== undefined && e.button !== 0) return;
      slepen = true;
      try { root.setPointerCapture(e.pointerId); } catch (err) {}
      vanPointer(e);
      // Muisklik: focus op de greep, zodat pijltjes daarna direct werken.
      if (e.pointerType === 'mouse') {
        e.preventDefault();
        greep.focus({ preventScroll: true });
      }
    });
    root.addEventListener('pointermove', function (e) {
      if (slepen) vanPointer(e);
    });
    function stop(e) {
      slepen = false;
      try { root.releasePointerCapture(e.pointerId); } catch (err) {}
    }
    root.addEventListener('pointerup', stop);
    root.addEventListener('pointercancel', stop);

    greep.addEventListener('keydown', function (e) {
      var stap = e.shiftKey ? 10 : 2;
      var nieuw = null;
      switch (e.key) {
        case 'ArrowLeft':
        case 'ArrowDown': nieuw = waarde - stap; break;
        case 'ArrowRight':
        case 'ArrowUp': nieuw = waarde + stap; break;
        case 'PageDown': nieuw = waarde - 10; break;
        case 'PageUp': nieuw = waarde + 10; break;
        case 'Home': nieuw = 0; break;
        case 'End': nieuw = 100; break;
      }
      if (nieuw !== null) {
        e.preventDefault();
        zet(nieuw);
      }
    });

    zet(50);
  }

  // Leest "0,05 mm" als getal 0.05 met 2 decimalen en de rest als achtervoegsel.
  function ontleed(tekst) {
    var m = tekst.match(/^(\D*?)(\d+(?:[.,]\d+)?)(.*)$/);
    if (!m) return null;
    var getal = m[2];
    var decimalen = getal.indexOf(',') > -1 || getal.indexOf('.') > -1 ? getal.split(/[.,]/)[1].length : 0;
    return {
      voor: m[1],
      waarde: parseFloat(getal.replace(',', '.')),
      decimalen: decimalen,
      komma: getal.indexOf(',') > -1,
      na: m[3]
    };
  }

  function telOp(el) {
    var eind = el.textContent;
    var d = ontleed(eind.trim());
    if (!d || d.waarde === 0) return;
    var duur = 1200;
    var begin = null;
    function frame(t) {
      if (begin === null) begin = t;
      var p = Math.min(1, (t - begin) / duur);
      var e = 1 - Math.pow(1 - p, 3);
      var nu = (d.waarde * e).toFixed(d.decimalen);
      if (d.komma) nu = nu.replace('.', ',');
      el.textContent = d.voor + nu + d.na;
      if (p < 1) {
        window.requestAnimationFrame(frame);
      } else {
        el.textContent = eind;
      }
    }
    window.requestAnimationFrame(frame);
  }

  function startTellers(root) {
    if (minderBeweging.matches || !('IntersectionObserver' in window)) return;
    var tellers = root.querySelectorAll('[data-nk-teller]');
    if (!tellers.length) return;
    var obs = new IntersectionObserver(function (items) {
      items.forEach(function (item) {
        if (item.isIntersecting) {
          obs.unobserve(item.target);
          telOp(item.target);
        }
      });
    }, { threshold: 0.6 });
    tellers.forEach(function (t) { obs.observe(t); });
  }

  function start(root) {
    if (root.dataset.nkKlaar) return;
    root.dataset.nkKlaar = '1';
    root.querySelectorAll('[data-nk-voorna]').forEach(startSlider);
    startTellers(root);
  }

  function init(scope) {
    (scope || document).querySelectorAll('.nk-case').forEach(start);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/nk_uitgelichte_case.default', function ($el) {
        init($el[0]);
      });
    }
  });
})();
