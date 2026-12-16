/**
 * NK Technical Services: gedrag van de globale onderdelen.
 * Megamenu, mobiel menu, WhatsApp-knop, aanvraagpaneel en de formulieren
 * (stappen, validatie en versturen met fetch). Zonder libraries; vloeiend scrollen
 * (Lenis) staat los hiervan in vloeiend.js.
 */
(function () {
  'use strict';

  var doc = document;
  var html = doc.documentElement;
  var config = window.nkGlobaal || {};
  var bewegingUit = window.matchMedia('(prefers-reduced-motion: reduce)');
  var mobiel = window.matchMedia('(max-width: 768px)');

  // Naar een formulier scrollen; via vloeiend scrollen als dat aan staat (vloeiend.js).
  function naarFormulier(form) {
    if (window.nkScroll) {
      window.nkScroll.naar(form);
    } else {
      form.scrollIntoView({ behavior: bewegingUit.matches ? 'auto' : 'smooth', block: 'start' });
    }
  }

  html.classList.add('nk-js');

  /* ------------------------------------------------------------------
     Hulpfuncties
     ------------------------------------------------------------------ */

  var FOCUSBAAR = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function zichtbaar(el) {
    return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
  }

  function focusbare(container) {
    return Array.prototype.filter.call(container.querySelectorAll(FOCUSBAAR), function (el) {
      return zichtbaar(el) && !el.closest('[hidden]') && !el.closest('.nk-honing');
    });
  }

  // Houdt de focus binnen een open dialoog.
  function focusVal(container, e) {
    if (e.key !== 'Tab') return;
    var lijst = focusbare(container);
    if (!lijst.length) return;
    var eerste = lijst[0];
    var laatste = lijst[lijst.length - 1];
    if (e.shiftKey && (doc.activeElement === eerste || !container.contains(doc.activeElement))) {
      e.preventDefault();
      laatste.focus();
    } else if (!e.shiftKey && doc.activeElement === laatste) {
      e.preventDefault();
      eerste.focus();
    }
  }

  // Scroll van de pagina vastzetten (teller, want menu en paneel kunnen samen open zijn).
  var scrollVast = 0;
  function zetScrollVast(aan) {
    scrollVast = Math.max(0, scrollVast + (aan ? 1 : -1));
    html.classList.toggle('nk-scroll-vast', scrollVast > 0);
  }

  function normaliseer(tekst) {
    return String(tekst || '')
      .toLowerCase()
      .normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  }

  /* ------------------------------------------------------------------
     Megamenu (desktop)
     ------------------------------------------------------------------ */

  var megaItem = doc.querySelector('.nk-nav__item--mega');
  var megaKnop = megaItem && megaItem.querySelector('[data-nk-mega-knop]');
  var mega = megaItem && megaItem.querySelector('[data-nk-mega]');

  if (megaItem && megaKnop && mega) {
    var megaTimer = null;
    var laatstePointer = 'mouse';
    megaKnop.setAttribute('aria-controls', mega.id);

    var megaOpen = function () {
      clearTimeout(megaTimer);
      megaItem.classList.add('is-open');
      megaKnop.setAttribute('aria-expanded', 'true');
    };
    var megaDicht = function () {
      clearTimeout(megaTimer);
      megaItem.classList.remove('is-open');
      megaKnop.setAttribute('aria-expanded', 'false');
    };
    var isMegaOpen = function () { return megaItem.classList.contains('is-open'); };

    megaItem.addEventListener('pointerenter', function (e) {
      if (e.pointerType === 'mouse') megaOpen();
    });
    megaItem.addEventListener('pointerleave', function (e) {
      if (e.pointerType !== 'mouse') return;
      clearTimeout(megaTimer);
      megaTimer = setTimeout(megaDicht, 150);
    });
    megaKnop.addEventListener('pointerdown', function (e) { laatstePointer = e.pointerType; });

    // Klik op de pijl opent/sluit; op touch opent de eerste tik het menu.
    megaKnop.addEventListener('click', function (e) {
      var opPijl = e.target.closest('.nk-icoon');
      if (opPijl || (laatstePointer !== 'mouse' && !isMegaOpen())) {
        e.preventDefault();
        isMegaOpen() && opPijl ? megaDicht() : megaOpen();
      }
    });

    megaKnop.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === ' ') {
        e.preventDefault();
        megaOpen();
        var eerste = mega.querySelector('a');
        if (eerste) eerste.focus();
      } else if (e.key === 'Escape') {
        megaDicht();
      }
    });

    mega.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        megaDicht();
        megaKnop.focus();
      }
    });

    megaItem.addEventListener('focusout', function (e) {
      if (!e.relatedTarget || !megaItem.contains(e.relatedTarget)) megaDicht();
    });

    doc.addEventListener('click', function (e) {
      if (isMegaOpen() && !megaItem.contains(e.target)) megaDicht();
    });
  }

  /* ------------------------------------------------------------------
     Mobiel menu (overlay)
     ------------------------------------------------------------------ */

  var menuKnop = doc.querySelector('[data-nk-menu-knop]');
  var menu = doc.querySelector('[data-nk-mobielmenu]');

  if (menuKnop && menu) {
    var menuOpen = false;

    var openMenu = function () {
      if (menuOpen) return;
      menuOpen = true;
      menu.hidden = false;
      menuKnop.setAttribute('aria-expanded', 'true');
      zetScrollVast(true);
      var sluit = menu.querySelector('[data-nk-menu-sluit]');
      if (sluit) sluit.focus();
    };
    var sluitMenu = function (focusTerug) {
      if (!menuOpen) return;
      menuOpen = false;
      menu.hidden = true;
      menuKnop.setAttribute('aria-expanded', 'false');
      zetScrollVast(false);
      if (focusTerug !== false) menuKnop.focus();
    };

    menuKnop.addEventListener('click', function () { menuOpen ? sluitMenu() : openMenu(); });
    menu.addEventListener('click', function (e) {
      if (e.target.closest('[data-nk-menu-sluit]')) sluitMenu();
      else if (e.target.closest('a')) sluitMenu(false);
    });
    menu.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') sluitMenu();
      else focusVal(menu, e);
    });
    window.matchMedia('(min-width: 1025px)').addEventListener('change', function (m) {
      if (m.matches) sluitMenu(false);
    });
  }

  /* ------------------------------------------------------------------
     WhatsApp-knop
     ------------------------------------------------------------------ */

  var wa = doc.querySelector('[data-nk-whatsapp]');
  if (wa) {
    var waKnop = wa.querySelector('[data-nk-whatsapp-knop]');
    var waKaart = wa.querySelector('.nk-whatsapp__kaart');
    // De knop staat altijd in beeld (wens van de klant), ook boven de footer.

    var waOpen = function (open) {
      wa.classList.toggle('is-open', open);
      waKaart.hidden = !open;
      waKnop.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    waKnop.addEventListener('click', function () { waOpen(waKaart.hidden); });
    wa.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !waKaart.hidden) {
        waOpen(false);
        waKnop.focus();
      }
    });
    doc.addEventListener('click', function (e) {
      if (!waKaart.hidden && !wa.contains(e.target)) waOpen(false);
    });

    // Groene stip: online tijdens werktijden (ma t/m vr 07.30 tot 17.30, Nederlandse tijd).
    var stip = wa.querySelector('[data-nk-online]');
    if (stip) {
      try {
        var delen = new Intl.DateTimeFormat('nl-NL', { timeZone: 'Europe/Amsterdam', weekday: 'short', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' }).formatToParts(new Date());
        var w = {};
        delen.forEach(function (d) { w[d.type] = d.value; });
        var minuten = parseInt(w.hour, 10) * 60 + parseInt(w.minute, 10);
        var weekend = /^(za|zo)/i.test(w.weekday || '');
        stip.classList.toggle('is-online', !weekend && minuten >= 450 && minuten < 1050);
      } catch (err) { /* geen stip */ }
    }
  }

  /* ------------------------------------------------------------------
     Formulieren: velden, fouten en uploads
     ------------------------------------------------------------------ */

  var MB = 1024 * 1024;
  var MAX_BESTAND = config.maxBestand || 10 * MB;
  var MAX_TOTAAL = config.maxTotaal || 25 * MB;
  var MAX_AANTAL = config.maxAantal || 5;

  function mb(bytes) {
    return String(Math.round(bytes / MB * 10) / 10).replace('.', ',') + ' MB';
  }
  var TYPES = /^(image\/(jpeg|png|gif|webp|heic|heif)|application\/pdf)$/;

  function veldNaam(naam) { return String(naam).replace('[]', ''); }

  function foutElement(form, naam) {
    return doc.getElementById(form.id + '-' + veldNaam(naam) + '-fout');
  }

  function zetFout(form, naam, tekst) {
    var fout = foutElement(form, naam);
    var velden = form.querySelectorAll('[name="' + naam + '"], [name="' + naam + '[]"]');
    Array.prototype.forEach.call(velden, function (v) {
      if (v.type === 'radio') return;
      if (tekst) v.setAttribute('aria-invalid', 'true');
      else v.removeAttribute('aria-invalid');
    });
    if (fout) {
      fout.textContent = tekst || '';
      fout.hidden = !tekst;
    }
  }

  function melding(form, tekst) {
    var el = form.querySelector('[data-nk-melding]');
    if (!el) return;
    el.textContent = tekst || '';
    el.hidden = !tekst;
  }

  function telefoonGeldig(tel) {
    return /^[0-9+\-\s().]{8,20}$/.test(tel) && tel.replace(/\D+/g, '').length >= 8;
  }
  function emailGeldig(mail) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(mail);
  }

  function controleerBestanden(input) {
    var bestanden = input.files ? Array.prototype.slice.call(input.files) : [];
    var totaal = 0;
    if (input.multiple && bestanden.length > MAX_AANTAL) return 'Maximaal ' + MAX_AANTAL + ' bestanden. Kies er minder.';
    for (var i = 0; i < bestanden.length; i++) {
      if (bestanden[i].size > MAX_BESTAND) return 'Dit bestand is te groot. Maximaal ' + mb(MAX_BESTAND) + '.';
      if (bestanden[i].type && !TYPES.test(bestanden[i].type)) return 'Alleen een foto (jpg, png, gif, webp, heic) of pdf is toegestaan.';
      totaal += bestanden[i].size;
    }
    if (totaal > MAX_TOTAAL) return 'De bestanden zijn samen te groot. Maximaal ' + mb(MAX_TOTAAL) + ' in totaal.';
    return '';
  }

  // Controle van één veld. Geeft de foutmelding of een lege string.
  function controleerVeld(form, veld) {
    var naam = veldNaam(veld.name);
    var waarde = (veld.value || '').trim();
    var soort = form.getAttribute('data-nk-formulier');

    if (veld.type === 'file') return controleerBestanden(veld);

    if (soort === 'aanvraag') {
      if (naam === 'anders') {
        var keuzeAnders = form.querySelector('[name="keuze"]:checked');
        return keuzeAnders && keuzeAnders.value === 'anders' && !waarde ? 'Vertel kort wat er speelt.' : '';
      }
      if (naam === 'locatie' && !waarde) return 'Vul de plaats of locatie in.';
      if (naam === 'telefoon') {
        if (!waarde) return 'Vul je telefoonnummer in, dan kan ik je bellen.';
        if (!telefoonGeldig(waarde)) return 'Dit telefoonnummer klopt niet. Controleer het even.';
      }
      if (naam === 'email') {
        var via = form.querySelector('[name="contactvia"]:checked');
        if (waarde && !emailGeldig(waarde)) return 'Dit e-mailadres klopt niet.';
        if (!waarde && via && via.value === 'E-mail') return 'Vul je e-mailadres in als je contact via e-mail wilt.';
      }
    } else {
      if (naam === 'naam' && !waarde) return 'Vul je naam in.';
      if (naam === 'vraag' && !waarde) return 'Vertel kort wat er speelt.';
      if (naam === 'email' && waarde && !emailGeldig(waarde)) return 'Dit e-mailadres klopt niet.';
      if (naam === 'telefoon') {
        var mail = form.querySelector('[name="email"]');
        if (!waarde && (!mail || !mail.value.trim())) return 'Vul je telefoonnummer of e-mailadres in.';
        if (waarde && !telefoonGeldig(waarde)) return 'Dit telefoonnummer klopt niet. Controleer het even.';
      }
    }
    return '';
  }

  // Controleert alle velden binnen een container. Geeft true als alles klopt.
  function controleerBlok(form, blok) {
    var eersteFout = null;

    if (blok.querySelector('[name="keuze"]')) {
      var gekozen = blok.querySelector('[name="keuze"]:checked');
      zetFout(form, 'keuze', gekozen ? '' : 'Kies wat er speelt.');
      if (!gekozen) eersteFout = blok.querySelector('[name="keuze"]');
    }

    Array.prototype.forEach.call(blok.querySelectorAll('input:not([type="hidden"]):not([type="radio"]), textarea, select'), function (veld) {
      if (!veld.name || veld.closest('.nk-honing')) return;
      var fout = controleerVeld(form, veld);
      zetFout(form, veld.name, fout);
      if (fout && !eersteFout) eersteFout = veld;
    });

    if (eersteFout) eersteFout.focus();
    return !eersteFout;
  }

  // Bestandsnaam tonen na kiezen van een foto.
  doc.addEventListener('change', function (e) {
    var input = e.target;
    var form = input.form;
    if (!form || !form.hasAttribute('data-nk-formulier')) return;

    if (input.matches('[data-nk-upload]')) {
      var label = input.closest('.nk-upload');
      var naamEl = label && label.querySelector('[data-nk-upload-naam]');
      var aantal = input.files ? input.files.length : 0;
      if (naamEl) {
        naamEl.textContent = aantal === 0 ? naamEl.getAttribute('data-standaard')
          : aantal === 1 ? input.files[0].name
          : aantal + ' bestanden gekozen';
      }
      if (label) label.classList.toggle('is-gevuld', aantal > 0);
      zetFout(form, input.name, controleerBestanden(input));
    }

    if (input.name === 'keuze') {
      zetFout(form, 'keuze', '');
      werkSamenvattingBij(form);
      // Afvangoptie: meteen in het tekstveld verder typen; bij een andere keuze de fout weg.
      var anders = form.querySelector('[name="anders"]');
      if (anders) {
        if (input.value === 'anders') anders.focus();
        else zetFout(form, 'anders', '');
      }
    }
    if (input.name === 'contactvia') {
      var mail = form.querySelector('[name="email"]');
      if (mail && mail.hasAttribute('aria-invalid')) zetFout(form, 'email', controleerVeld(form, mail));
    }
  });

  // Samenvatting bijwerken terwijl iemand de afvangoptie invult.
  doc.addEventListener('input', function (e) {
    var veld = e.target;
    if (veld.name !== 'anders' || !veld.form || !veld.form.hasAttribute('data-nk-formulier')) return;
    werkSamenvattingBij(veld.form);
    if (veld.hasAttribute('aria-invalid') && veld.value.trim()) zetFout(veld.form, 'anders', '');
  });

  // Validatie bij verlaten van een veld (alleen als er al iets is ingevuld of er al een fout staat).
  doc.addEventListener('focusout', function (e) {
    var veld = e.target;
    var form = veld.form;
    if (!form || !form.hasAttribute('data-nk-formulier') || !veld.name || veld.type === 'radio' || veld.type === 'file' || veld.type === 'hidden') return;
    if (!veld.value.trim() && !veld.hasAttribute('aria-invalid')) return;
    zetFout(form, veld.name, controleerVeld(form, veld));
  });

  /* ------------------------------------------------------------------
     Aanvraag in 3 stappen
     ------------------------------------------------------------------ */

  function stappen(form) { return form.querySelectorAll('[data-nk-stap]'); }
  function huidigeStap(form) {
    var actief = form.querySelector('[data-nk-stap].is-actief');
    return actief ? parseInt(actief.getAttribute('data-nk-stap'), 10) : 1;
  }

  function werkSamenvattingBij(form) {
    var gekozen = form.querySelector('[name="keuze"]:checked');
    var titel = gekozen ? gekozen.getAttribute('data-titel') : '';
    var anders = form.querySelector('[name="anders"]');
    if (gekozen && gekozen.value === 'anders' && anders && anders.value.trim()) titel = 'Anders: ' + anders.value.trim();
    Array.prototype.forEach.call(form.querySelectorAll('[data-nk-samenvatting]'), function (el) {
      el.textContent = titel;
    });
  }

  function naarStap(form, nummer, focus) {
    var totaal = stappen(form).length;
    nummer = Math.max(1, Math.min(totaal, nummer));
    var doel = null;
    Array.prototype.forEach.call(stappen(form), function (stap) {
      var actief = parseInt(stap.getAttribute('data-nk-stap'), 10) === nummer;
      stap.classList.toggle('is-actief', actief);
      if (actief) doel = stap;
    });
    Array.prototype.forEach.call(form.querySelectorAll('.nk-aanvraag__balk span'), function (balk, i) {
      balk.classList.toggle('is-actief', i < nummer);
    });
    var naam = form.querySelector('[data-nk-stapnaam]');
    if (naam && doel) naam.textContent = 'Stap ' + nummer + ' van ' + totaal + ' · ' + doel.getAttribute('data-titel');
    werkSamenvattingBij(form);
    melding(form, '');

    if (focus !== false && doel) {
      var kop = doel.querySelector('.nk-aanvraag__kop');
      if (kop) kop.focus({ preventScroll: true });
      // In een paneel naar boven scrollen, op de pagina het formulier in beeld houden.
      var scroller = form.closest('.nk-paneel__inhoud');
      if (scroller) scroller.scrollTop = 0;
      else if (form.getBoundingClientRect().top < 0) naarFormulier(form);
    }
  }

  function resetAanvraag(form) {
    form.reset();
    form.classList.remove('is-verstuurd');
    var bedankt = form.querySelector('[data-nk-bedankt]');
    if (bedankt) bedankt.hidden = true;
    Array.prototype.forEach.call(form.querySelectorAll('[data-nk-upload]'), function (input) {
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    Array.prototype.forEach.call(form.querySelectorAll('[aria-invalid]'), function (v) { v.removeAttribute('aria-invalid'); });
    Array.prototype.forEach.call(form.querySelectorAll('.nk-veld__fout'), function (f) { f.hidden = true; });
    naarStap(form, 1, false);
  }

  doc.addEventListener('click', function (e) {
    var knop = e.target.closest('[data-nk-volgende], [data-nk-terug], [data-nk-wijzig]');
    if (!knop) return;
    var form = knop.closest('form[data-nk-stappen]');
    if (!form) return;
    var stap = huidigeStap(form);

    if (knop.hasAttribute('data-nk-volgende')) {
      var blok = form.querySelector('[data-nk-stap="' + stap + '"]');
      if (controleerBlok(form, blok)) naarStap(form, stap + 1);
    } else if (knop.hasAttribute('data-nk-terug')) {
      naarStap(form, stap - 1);
    } else {
      naarStap(form, 1);
    }
  });

  // Enter in een invoerveld (geen knop) van stap 1 of 2: naar de volgende stap in plaats van versturen.
  doc.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || !e.target.matches('input:not([type=button]):not([type=submit]):not([type=reset]):not([type=file])')) return;
    var form = e.target.form;
    if (!form || !form.hasAttribute('data-nk-stappen')) return;
    var stap = huidigeStap(form);
    if (stap < stappen(form).length && e.target.closest('[data-nk-stap]')) {
      e.preventDefault();
      var volgende = form.querySelector('[data-nk-stap="' + stap + '"] [data-nk-volgende]');
      if (volgende) volgende.click();
    }
  });

  // Placeholder van de locatie korter op mobiel.
  function placeholders() {
    Array.prototype.forEach.call(doc.querySelectorAll('[data-placeholder-mobiel]'), function (veld) {
      if (!veld.hasAttribute('data-placeholder-desktop')) veld.setAttribute('data-placeholder-desktop', veld.placeholder);
      veld.placeholder = mobiel.matches ? veld.getAttribute('data-placeholder-mobiel') : veld.getAttribute('data-placeholder-desktop');
    });
  }
  placeholders();
  mobiel.addEventListener('change', placeholders);

  /* ------------------------------------------------------------------
     Versturen (fetch). Zonder JavaScript gaat het formulier gewoon naar admin-post.php.
     ------------------------------------------------------------------ */

  doc.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.hasAttribute || !form.hasAttribute('data-nk-formulier') || !window.fetch || !window.FormData || !config.ajaxUrl) return;
    e.preventDefault();

    var isAanvraag = form.getAttribute('data-nk-formulier') === 'aanvraag';

    // Eerst alle stappen controleren; bij een fout naar de stap met die fout.
    if (isAanvraag) {
      var stapLijst = stappen(form);
      for (var i = 0; i < stapLijst.length; i++) {
        if (!stapLijst[i].classList.contains('is-actief')) {
          var nummer = i + 1;
          var tijdelijk = stapLijst[i];
          var fout = tijdelijk.querySelector('[name="keuze"]') && !tijdelijk.querySelector('[name="keuze"]:checked');
          Array.prototype.forEach.call(tijdelijk.querySelectorAll('input:not([type="hidden"]):not([type="radio"]), textarea'), function (v) {
            if (v.name && controleerVeld(form, v)) fout = true;
          });
          if (fout) {
            naarStap(form, nummer);
            controleerBlok(form, tijdelijk);
            return;
          }
        } else if (!controleerBlok(form, stapLijst[i])) {
          return;
        }
      }
    } else if (!controleerBlok(form, form)) {
      return;
    }

    var knop = form.querySelector('[data-nk-verstuur]');
    var knopTekst = knop ? knop.textContent : '';
    if (knop) {
      knop.disabled = true;
      knop.textContent = 'Versturen…';
    }
    melding(form, '');

    fetch(config.ajaxUrl, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (antwoord) {
        var data = antwoord && antwoord.data ? antwoord.data : {};
        if (antwoord && antwoord.success) {
          verstuurd(form, data);
          return;
        }
        var fouten = data.fouten || {};
        if (fouten.algemeen) melding(form, fouten.algemeen);
        var eerste = null;
        Object.keys(fouten).forEach(function (naam) {
          if (naam === 'algemeen') return;
          zetFout(form, naam, fouten[naam]);
          if (!eerste) eerste = naam;
        });
        if (eerste) {
          var veld = form.querySelector('[name="' + eerste + '"], [name="' + eerste + '[]"]');
          var stap = veld && veld.closest('[data-nk-stap]');
          if (stap) naarStap(form, parseInt(stap.getAttribute('data-nk-stap'), 10), false);
          if (veld) veld.focus();
        } else if (!fouten.algemeen) {
          melding(form, config.fout);
        }
      })
      .catch(function () { melding(form, config.fout); })
      .then(function () {
        if (knop) {
          knop.disabled = false;
          knop.textContent = knopTekst;
        }
      });
  });

  function verstuurd(form, data) {
    var bedankt = form.querySelector('[data-nk-bedankt]');
    if (form.getAttribute('data-nk-formulier') === 'aanvraag') {
      var naam = form.querySelector('[data-nk-stapnaam]');
      if (naam) naam.textContent = 'Aanvraag verstuurd';
      var titel = form.querySelector('[data-nk-bedankt-titel]');
      if (titel && data.titel) titel.textContent = data.titel;
      var keuze = form.querySelector('[data-nk-overzicht-keuze]');
      if (keuze) keuze.textContent = data.keuze || '';
      var contact = form.querySelector('[data-nk-overzicht-contact]');
      if (contact) contact.textContent = data.contact || '';
      var scroller = form.closest('.nk-paneel__inhoud');
      if (scroller) scroller.scrollTop = 0;
    }
    form.classList.add('is-verstuurd');
    if (bedankt) {
      bedankt.hidden = false;
      bedankt.focus({ preventScroll: true });
      if (!form.closest('.nk-paneel') && form.getBoundingClientRect().top < 0) {
        naarFormulier(form);
      }
    }
  }

  /* ------------------------------------------------------------------
     Aanvraagpaneel: opent via [data-nk-aanvraag], optioneel met een keuze
     ------------------------------------------------------------------ */

  var paneel = doc.querySelector('[data-nk-paneel]');
  var paneelOpener = null;
  var paneelOpen = false;
  var sluitTimer = null; // loopt tijdens de sluitanimatie

  function sluitPaneel() {
    if (!paneelOpen) return;
    paneelOpen = false;
    var klaar = function () {
      paneel.hidden = true;
      paneel.classList.remove('is-sluiten', 'is-open');
      zetScrollVast(false);
      if (paneelOpener && doc.contains(paneelOpener)) paneelOpener.focus();
    };
    if (bewegingUit.matches) {
      klaar();
      return;
    }
    paneel.classList.remove('is-open');
    paneel.classList.add('is-sluiten');
    sluitTimer = setTimeout(function () {
      sluitTimer = null;
      klaar();
    }, 260);
  }

  function openPaneel(keuze, opener) {
    if (!paneel) return;
    var form = paneel.querySelector('form[data-nk-stappen]');
    paneelOpener = opener || doc.activeElement;

    if (form) {
      if (form.classList.contains('is-verstuurd')) resetAanvraag(form);
      var startStap = 1;
      if (keuze) {
        var doel = normaliseer(keuze);
        Array.prototype.forEach.call(form.querySelectorAll('[name="keuze"]'), function (radio) {
          if (radio.value === doel || normaliseer(radio.getAttribute('data-titel')) === doel) {
            radio.checked = true;
            startStap = 2;
          }
        });
      }
      naarStap(form, startStap, false);
    }

    if (!paneelOpen) {
      paneelOpen = true;
      paneel.hidden = false;
      paneel.classList.remove('is-sluiten');
      paneel.classList.add('is-open');
      // Opnieuw geopend tijdens de sluitanimatie: sluiten afbreken, de scroll staat nog vast.
      if (sluitTimer) {
        clearTimeout(sluitTimer);
        sluitTimer = null;
      } else {
        zetScrollVast(true);
      }
    }

    var stap = form && form.querySelector('[data-nk-stap].is-actief .nk-aanvraag__kop');
    (stap || paneel.querySelector('[data-nk-paneel-sluit]:not(.nk-paneel__overlay)')).focus({ preventScroll: true });
  }

  doc.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-nk-aanvraag]');
    if (!opener || !paneel) return;
    e.preventDefault();
    // Mobiel menu sluiten als het paneel daarvandaan opent.
    var openMenuEl = doc.querySelector('[data-nk-mobielmenu]:not([hidden])');
    if (openMenuEl && menuKnop) menuKnop.click();
    openPaneel(opener.getAttribute('data-nk-aanvraag'), opener);
  });

  if (paneel) {
    paneel.addEventListener('click', function (e) {
      if (e.target.closest('[data-nk-paneel-sluit]')) sluitPaneel();
    });
    paneel.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') sluitPaneel();
      else focusVal(paneel.querySelector('.nk-paneel__venster'), e);
    });
  }

  // Openbaar voor andere scripts: window.nkAanvraag.open('storing').
  window.nkAanvraag = { open: openPaneel, sluit: sluitPaneel };
})();
