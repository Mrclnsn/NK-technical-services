/**
 * Vloeiend scrollen (Lenis, assets/vendor/lenis, MIT). Aan/uit in de Customizer.
 * - Niet bij "minder beweging" en niet op touch (Lenis laat touch standaard native).
 * - Onderdelen met een eigen scrollvlak (menu, panelen, dialogen) scrollen gewoon zelf.
 * - Staat de pagina op slot (overflow: hidden, zoals bij een lightbox), dan stopt Lenis.
 * - Ankerlinks en window.nkScroll.naar() houden rekening met de vaste kop (scroll-padding-top).
 */
(function () {
  'use strict';

  if (typeof window.Lenis !== 'function') return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var html = document.documentElement;

  // Eigen scrollvlak of dialoog: daar niet ingrijpen.
  function eigenScroll(node) {
    if (!(node instanceof HTMLElement) || node === html || node === document.body) return false;
    if (node.matches('dialog, [aria-modal="true"]')) return true;
    var cs = getComputedStyle(node);
    var kanY = /(auto|scroll)/.test(cs.overflowY) && node.scrollHeight > node.clientHeight + 1;
    var kanX = /(auto|scroll)/.test(cs.overflowX) && node.scrollWidth > node.clientWidth + 1;
    return kanY || kanX;
  }

  var lenis = new window.Lenis({
    autoRaf: true,
    lerp: 0.1,
    prevent: eigenScroll
  });

  // Lenis houdt zelf rekening met scroll-padding-top (de vaste kop, main.css).
  function naar(doel, opties) {
    var extra = (opties && opties.extra) || 0;
    lenis.scrollTo(doel, { offset: -extra });
  }
  window.nkScroll = { naar: naar, lenis: lenis };

  // Ankerlinks binnen de pagina, met ruimte voor de vaste kop.
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href*="#"]');
    if (!a || a.target === '_blank') return;
    var url = new URL(a.href, location.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search) return;
    var id = decodeURIComponent(url.hash.slice(1));
    var doel = id ? document.getElementById(id) : null;
    if (!doel) return;
    e.preventDefault();
    naar(doel);
    if (history.pushState) history.pushState(null, '', url.hash);
  });

  // Pagina op slot (lightbox, video): Lenis even stil.
  function slot() {
    var dicht = getComputedStyle(html).overflowY === 'hidden' || getComputedStyle(document.body).overflowY === 'hidden';
    if (dicht) lenis.stop(); else lenis.start();
  }
  var waarnemer = new MutationObserver(slot);
  waarnemer.observe(html, { attributes: true, attributeFilter: ['style', 'class'] });
  waarnemer.observe(document.body, { attributes: true, attributeFilter: ['style', 'class'] });
})();
