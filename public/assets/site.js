/* Autosan — interactions du site public (sans dépendance) */
(function () {
  'use strict';
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // « Arrêter les animations » du module d'accessibilité (a11y.js)
  var motionOff = function () { return document.documentElement.classList.contains('a11y-motion'); };

  /* Bouton « Pause / Lecture » pour toute animation automatique de plus de 5 s (WCAG 2.2.2) */
  var ICON_PAUSE = '<svg viewBox="0 0 14 14" aria-hidden="true" focusable="false"><rect x="2" y="1" width="3.5" height="12"/><rect x="8.5" y="1" width="3.5" height="12"/></svg>';
  var ICON_PLAY = '<svg viewBox="0 0 14 14" aria-hidden="true" focusable="false"><path d="M3 1l10 6-10 6z"/></svg>';
  function pauseButton(container, what, onToggle, before) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'anim-toggle';
    var paused = false;
    var render = function () {
      b.innerHTML = (paused ? ICON_PLAY : ICON_PAUSE) + '<span>' + (paused ? 'Lecture' : 'Pause') + '</span>';
      b.setAttribute('aria-label', (paused ? 'Relancer ' : 'Mettre en pause ') + what);
    };
    b.addEventListener('click', function () { paused = !paused; render(); onToggle(paused); });
    render();
    if (before) container.insertBefore(b, before); else container.appendChild(b);
    return { isPaused: function () { return paused; } };
  }

  /* ---- En-tête : fond au défilement + menu mobile ---- */
  var header = document.getElementById('site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 40); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    var toggle = header.querySelector('.menu-toggle');
    var setOpen = function (open) {
      header.classList.toggle('is-open', open);
      document.body.classList.toggle('menu-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    };
    // Menu mobile ouvert : le reste de la page devient inerte, pour que le focus clavier
    // ne parte pas derrière le menu plein écran (WCAG 2.4.3 / 2.4.11).
    var behind = document.querySelectorAll('main, .site-footer, .cookie-bar, .skip-link, .a11y');
    var setOpenA11y = function (open) {
      setOpen(open);
      behind.forEach(function (el) { if (open) el.setAttribute('inert', ''); else el.removeAttribute('inert'); });
    };
    toggle.addEventListener('click', function () { setOpenA11y(!header.classList.contains('is-open')); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && header.classList.contains('is-open')) { setOpenA11y(false); toggle.focus(); }
    });
    // Repassage en desktop alors que le menu était ouvert : on libère la page
    window.matchMedia('(min-width: 1025px)').addEventListener('change', function (m) { if (m.matches) setOpenA11y(false); });
  }

  /* ---- Vidéo du bandeau d'accueil : retirée si le visiteur limite les animations ou ses données ---- */
  var heroVideo = document.querySelector('.home-hero-video');
  if (heroVideo) {
    var saveData = navigator.connection && navigator.connection.saveData;
    if (reduced || saveData) {
      heroVideo.remove();
    } else {
      heroVideo.muted = true; // garantie supplémentaire : jamais de son
      var p = heroVideo.play && heroVideo.play();
      if (p && p.catch) p.catch(function () {}); // lecture auto refusée : l'image de fond reste visible
      var videoPaused = false;
      var playVideo = function () {
        if (videoPaused || motionOff()) { heroVideo.pause(); return; }
        var q = heroVideo.play(); if (q && q.catch) q.catch(function () {});
      };
      pauseButton(heroVideo.parentNode, 'la vidéo de fond', function (paused) { videoPaused = paused; playVideo(); });
      document.addEventListener('autosan:a11y', playVideo);
      playVideo();
    }
  }

  /* ---- Bandeau cookies ---- */
  var bar = document.querySelector('.cookie-bar');
  if (bar) {
    var KEY = 'autosan-consent-2';
    var stored = null;
    try { stored = localStorage.getItem(KEY); } catch (e) {}
    // Hauteur du bandeau exposée au CSS : le défilement vers un élément focalisé en tient compte (WCAG 2.4.11)
    var setCookieH = function () { document.documentElement.style.setProperty('--cookie-h', bar.hidden ? '0px' : bar.offsetHeight + 'px'); };
    if (!stored) { bar.hidden = false; setCookieH(); window.addEventListener('resize', setCookieH); }
    // « Gérer les cookies » (bas de page) : retirer son accord aussi facilement qu'on l'a donné
    document.querySelectorAll('[data-consent-open]').forEach(function (b) {
      b.addEventListener('click', function () { bar.hidden = false; setCookieH(); bar.querySelector('button').focus(); });
    });
    bar.addEventListener('click', function (e) {
      var v = e.target.getAttribute && e.target.getAttribute('data-consent');
      if (!v) return;
      try { localStorage.setItem(KEY, v); } catch (err) {}
      bar.hidden = true; setCookieH();
      document.dispatchEvent(new CustomEvent('autosan:consent', { detail: v }));
    });
  }

  /* ---- Diaporama en fondu (section Historique) ---- */
  document.querySelectorAll('.fade-carousel').forEach(function (box) {
    var imgs = box.querySelectorAll('img');
    if (imgs.length < 2 || reduced) return;
    var i = 0;
    var ctl = pauseButton(box.parentNode, 'le diaporama', function () {});
    setInterval(function () {
      if (ctl.isPaused() || motionOff() || document.hidden) return;
      imgs[i].classList.remove('active'); imgs[i].setAttribute('aria-hidden', 'true');
      i = (i + 1) % imgs.length;
      imgs[i].classList.add('active'); imgs[i].removeAttribute('aria-hidden');
    }, parseInt(box.getAttribute('data-interval'), 10) || 4500);
  });

  /* ---- Icônes animées : une fois à l'apparition, puis au survol (moins de 5 s, WCAG 2.2.2) ---- */
  var icons = document.querySelectorAll('.xicon');
  if (icons.length) {
    var play = function (icon) {
      if (reduced || motionOff() || icon.classList.contains('play')) return;
      icon.classList.add('play');
      setTimeout(function () { icon.classList.remove('play'); }, 3200);
    };
    var seen = window.IntersectionObserver && new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { play(en.target); seen.unobserve(en.target); } });
    }, { threshold: 0.8 });
    icons.forEach(function (icon) {
      if (seen) seen.observe(icon);
      icon.parentNode.addEventListener('mouseenter', function () { play(icon); });
    });
  }

  /* ---- Galerie de la fiche véhicule ---- */
  document.querySelectorAll('[data-gallery]').forEach(function (g) {
    var main = g.querySelector('[data-main]');
    var box = g.querySelector('.image-box');
    var thumbs = Array.prototype.slice.call(g.querySelectorAll('.thumbnail'));
    var dialog = g.querySelector('.lightbox');
    var full = g.querySelector('[data-full]');
    var zoom = g.querySelector('[data-zoom]');
    var toast = g.querySelector('[data-toast]');
    var index = 0, hover = false, focused = false, panX = 50, panY = 50;

    var setZoom = function (on) {
      box.classList.toggle('is-zoomed', on);
      zoom.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (on) main.sizes = '1400px'; else main.style.transformOrigin = '';
      panX = panY = 50;
    };
    var syncFull = function () { full.src = main.getAttribute('src'); full.srcset = main.srcset; full.sizes = '100vw'; full.alt = main.alt; };
    var pad = function (i) { return (i < 10 ? '0' : '') + i; };

    var show = function (i) {
      if (!thumbs.length) return;
      index = (i + thumbs.length) % thumbs.length;
      var b = thumbs[index].querySelector('button');
      setZoom(false);
      main.srcset = b.getAttribute('data-srcset');
      main.src = b.getAttribute('data-src');
      main.alt = b.getAttribute('data-alt');
      // Plus de 5 photos : quatre miniatures glissantes, la photo affichée toujours visible
      var first = Math.max(0, Math.min(index - 3, thumbs.length - 4));
      thumbs.forEach(function (t, k) {
        t.hidden = thumbs.length > 5 && (k < first || k >= first + 4);
        t.classList.toggle('active', k === index);
        t.querySelector('button').setAttribute('aria-current', k === index ? 'true' : 'false');
      });
      g.querySelectorAll('[data-current]').forEach(function (el) { el.textContent = pad(index + 1); });
      if (dialog.open) syncFull();
    };
    var open = function () { setZoom(false); syncFull(); dialog.showModal(); };

    thumbs.forEach(function (t, k) { t.querySelector('button').addEventListener('click', function () { show(k); }); });
    g.querySelectorAll('[data-prev]').forEach(function (b) { b.addEventListener('click', function () { show(index - 1); }); });
    g.querySelectorAll('[data-next]').forEach(function (b) { b.addEventListener('click', function () { show(index + 1); }); });
    var ARROWS = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
    g.addEventListener('keydown', function (e) {
      var a = ARROWS[e.key];
      if (!a) return;
      if (box.classList.contains('is-zoomed')) { // photo agrandie : les flèches la déplacent
        e.preventDefault();
        panX = Math.max(0, Math.min(100, panX + a[0] * 10));
        panY = Math.max(0, Math.min(100, panY + a[1] * 10));
        main.style.transformOrigin = panX + '% ' + panY + '%';
      } else if (a[0]) show(index + a[0]);
    });
    g.querySelector('[data-expand]').addEventListener('click', open);
    var more = g.querySelector('[data-more]');
    if (more) more.addEventListener('click', function () { show(4); open(); });
    g.querySelector('[data-close]').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });

    /* Zoom : la loupe agrandit la photo, la souris ou le doigt la déplace */
    var pan = function (e) {
      if (!box.classList.contains('is-zoomed')) return;
      var r = box.getBoundingClientRect();
      main.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
    };
    zoom.addEventListener('click', function () {
      var on = !box.classList.contains('is-zoomed');
      setZoom(on);
      if (on) say('Zoom : flèches pour déplacer la photo');
    });
    box.addEventListener('pointermove', pan);

    /* Balayage au doigt */
    var startX = null;
    var swipe = function (el) {
      el.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
      el.addEventListener('touchend', function (e) {
        if (startX === null || box.classList.contains('is-zoomed')) return;
        var dx = e.changedTouches[0].clientX - startX;
        startX = null;
        if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
      }, { passive: true });
    };
    swipe(main); swipe(full);

    /* Partage : feuille de partage du téléphone, sinon copie du lien */
    var say = function (text) { toast.textContent = text; setTimeout(function () { toast.textContent = ''; }, 2500); };
    g.querySelector('[data-share]').addEventListener('click', function () {
      var url = location.href.split('#')[0];
      if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () {}); return; }
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { say('Lien copié'); }, function () { say('Copie impossible'); });
      else say('Copie impossible');
    });

    g.addEventListener('mouseenter', function () { hover = true; });
    g.addEventListener('mouseleave', function () { hover = false; });
    // Suspendu aussi quand le focus clavier est dans la galerie
    g.addEventListener('focusin', function () { focused = true; });
    g.addEventListener('focusout', function (e) { if (!g.contains(e.relatedTarget)) focused = false; });

    // Défilement automatique toutes les 4 s, suspendu au survol, au focus, au zoom, ou via le bouton Pause (WCAG 2.2.2)
    if (!reduced && thumbs.length > 1) {
      var ctl = pauseButton(g.querySelector('.gallery-tools'), 'le défilement automatique des photos', function () {}, zoom);
      setInterval(function () {
        if (!hover && !focused && !dialog.open && !box.classList.contains('is-zoomed') && !ctl.isPaused() && !motionOff() && !document.hidden) show(index + 1);
      }, 4000);
    }
  });

  /* ---- Filtres de la liste des occasions : résultats mis à jour sur place, sans rechargement ----
     Sans JavaScript, le bouton « Filtrer » envoie le formulaire normalement. */
  var filters = document.querySelector('[data-car-filters]');
  var results = document.getElementById('cars-results');
  if (filters && results && window.fetch && window.DOMParser) {
    filters.classList.add('is-live');
    var reset = filters.querySelector('.car-filter-reset');
    var pending = 0;
    var query = function () {
      var p = new URLSearchParams();
      Array.prototype.forEach.call(filters.elements, function (el) { if (el.name && el.value) p.set(el.name, el.value); });
      return p.toString();
    };
    var update = function () {
      var q = query(), url = '/occasions/' + (q ? '?' + q : ''), id = ++pending;
      results.classList.add('is-loading');
      fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
        if (id !== pending) return; // une réponse plus récente est attendue
        var next = new DOMParser().parseFromString(html, 'text/html').getElementById('cars-results');
        if (!next) { location.href = url; return; }
        // On ne remplace que la liste : le message de comptage (role=status) est conservé et annoncé
        var count = results.querySelector('.cars-count');
        var nextCount = next.querySelector('.cars-count');
        Array.prototype.slice.call(results.children).forEach(function (ch) { if (ch !== count) ch.remove(); });
        Array.prototype.slice.call(next.children).forEach(function (ch) { if (!ch.classList.contains('cars-count')) results.appendChild(ch); });
        if (count && nextCount) count.textContent = nextCount.textContent;
        results.classList.remove('is-loading');
        if (reset) reset.hidden = !q;
        history.replaceState(null, '', url);
      }).catch(function () { location.href = url; });
    };
    filters.addEventListener('change', update);
    filters.addEventListener('submit', function (e) { e.preventDefault(); update(); });
    if (reset) reset.addEventListener('click', function (e) {
      e.preventDefault();
      filters.reset();
      Array.prototype.forEach.call(filters.elements, function (el) { if (el.tagName === 'SELECT') el.value = ''; });
      update();
    });
  }

  /* ---- Statistiques de fréquentation (sans cookie ; voir app/lib/stats.php) ---- */
  (function () {
    if (document.body.hasAttribute('data-nostats') || !window.fetch) return;
    if (navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl) return;
    var ret = null; // « visiteur qui revient » : seulement si les cookies ont été acceptés
    try {
      if (localStorage.getItem('autosan-consent-2') === 'accepted') {
        ret = sessionStorage.getItem('autosan-ret');
        if (ret === null) {
          var last = +localStorage.getItem('autosan-last-visit') || 0;
          ret = last && Date.now() - last < 395 * 864e5 ? '1' : '0';
          sessionStorage.setItem('autosan-ret', ret);
        }
        localStorage.setItem('autosan-last-visit', String(Date.now()));
        ret = +ret;
      } else {
        localStorage.removeItem('autosan-last-visit'); // refus ou pas de choix : rien n'est conservé
      }
    } catch (e) { ret = null; }

    var geo = 0; // pays et province : seulement après « Accepter »
    try { geo = localStorage.getItem('autosan-consent-2') === 'accepted' ? 1 : 0; } catch (e) {}

    var hit = null, shown = Date.now(), total = 0, visible = !document.hidden;
    fetch('/stats/vue/', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', keepalive: true,
      body: JSON.stringify({ p: location.pathname, r: document.referrer, ret: ret, geo: geo })
    }).then(function (r) { return r.json(); }).then(function (d) { if (d && d.h) hit = d.h; }).catch(function () {});

    var send = function () {
      if (visible) { total += Date.now() - shown; shown = Date.now(); }
      if (!hit || total < 1000) return;
      var body = JSON.stringify({ h: hit, t: total });
      if (navigator.sendBeacon) navigator.sendBeacon('/stats/duree/', new Blob([body], { type: 'application/json' }));
      else fetch('/stats/duree/', { method: 'POST', body: body, keepalive: true, headers: { 'Content-Type': 'application/json' } });
    };
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { send(); visible = false; } else { visible = true; shown = Date.now(); }
    });
    window.addEventListener('pagehide', send);
  })();
})();
