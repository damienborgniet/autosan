/* Autosan — interactions du site public (sans dépendance) */
(function () {
  'use strict';
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
    toggle.addEventListener('click', function () { setOpen(!header.classList.contains('is-open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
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
    }
  }

  /* ---- Bandeau cookies ---- */
  var bar = document.querySelector('.cookie-bar');
  if (bar) {
    var KEY = 'autosan-cookie-consent';
    var stored = null;
    try { stored = localStorage.getItem(KEY); } catch (e) {}
    if (!stored) bar.hidden = false;
    bar.addEventListener('click', function (e) {
      var v = e.target.getAttribute && e.target.getAttribute('data-consent');
      if (!v) return;
      try { localStorage.setItem(KEY, v); } catch (err) {}
      bar.hidden = true;
    });
  }

  /* ---- Diaporama en fondu (section Historique) ---- */
  document.querySelectorAll('.fade-carousel').forEach(function (box) {
    var imgs = box.querySelectorAll('img');
    if (imgs.length < 2 || reduced) return;
    var i = 0;
    var timer = setInterval(function () {
      imgs[i].classList.remove('active'); imgs[i].setAttribute('aria-hidden', 'true');
      i = (i + 1) % imgs.length;
      imgs[i].classList.add('active'); imgs[i].removeAttribute('aria-hidden');
    }, parseInt(box.getAttribute('data-interval'), 10) || 4500);
    box.addEventListener('pointerdown', function () { clearInterval(timer); });
  });

  /* ---- Galerie de la fiche véhicule ---- */
  document.querySelectorAll('[data-gallery]').forEach(function (g) {
    var main = g.querySelector('[data-main]');
    var thumbs = Array.prototype.slice.call(g.querySelectorAll('.thumbnail'));
    var list = g.querySelector('.thumbnails');
    if (!main || thumbs.length < 2) return;
    var index = 0, hover = false;

    var show = function (i) {
      index = (i + thumbs.length) % thumbs.length;
      var b = thumbs[index].querySelector('button');
      main.src = b.getAttribute('data-src');
      main.srcset = b.getAttribute('data-srcset');
      main.alt = b.getAttribute('data-alt');
      thumbs.forEach(function (t, k) {
        t.classList.toggle('active', k === index);
        t.querySelector('button').setAttribute('aria-current', k === index ? 'true' : 'false');
      });
      var el = thumbs[index];
      list.scrollTo({ left: el.offsetLeft - list.clientWidth / 2 + el.clientWidth / 2, behavior: reduced ? 'auto' : 'smooth' });
    };

    thumbs.forEach(function (t, k) { t.querySelector('button').addEventListener('click', function () { show(k); }); });
    g.querySelector('.previous').addEventListener('click', function () { show(index - 1); });
    g.querySelector('.next').addEventListener('click', function () { show(index + 1); });
    g.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });
    g.addEventListener('mouseenter', function () { hover = true; });
    g.addEventListener('mouseleave', function () { hover = false; });

    // Défilement automatique toutes les 4 s, suspendu au survol (comme sur le site d'origine)
    if (!reduced) setInterval(function () { if (!hover && !document.hidden) show(index + 1); }, 4000);

  });
})();
