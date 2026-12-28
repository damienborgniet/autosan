/* Autosan — module d'accessibilité : réglages d'affichage gardés dans le navigateur du visiteur (rien n'est envoyé) */
(function () {
  'use strict';
  var KEY = 'autosan-a11y';
  var root = document.documentElement;
  var OPTIONS = [
    ['contrast', 'Contraste renforcé'],
    ['spacing', 'Texte plus espacé'],
    ['links', 'Liens soulignés'],
    ['motion', 'Arrêter les animations']
  ];
  var SIZES = [['0', 'Normal'], ['1', 'Grand'], ['2', 'Très grand']];
  var prefs = {};
  try { prefs = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { prefs = {}; }

  function apply() {
    OPTIONS.forEach(function (o) { root.classList.toggle('a11y-' + o[0], !!prefs[o[0]]); });
    SIZES.forEach(function (s) { root.classList.toggle('a11y-size-' + s[0], s[0] !== '0' && prefs.size === s[0]); });
    document.dispatchEvent(new CustomEvent('autosan:a11y'));
  }
  function save() {
    try { localStorage.setItem(KEY, JSON.stringify(prefs)); } catch (e) { /* stockage refusé : réglage valable pour la page */ }
    apply();
  }

  var box = document.createElement('div');
  box.className = 'a11y';
  box.innerHTML = '<button type="button" class="a11y-open" aria-expanded="false" aria-controls="a11y-panel" title="Accessibilité">'
    + '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="4.5" r="1.8"/><path d="M4 8.5l8 1.5 8-1.5M12 10v5M12 15l-4 6M12 15l4 6"/></svg>'
    + '<span class="sr-only">Accessibilité</span></button>'
    + '<div id="a11y-panel" class="a11y-panel" role="dialog" aria-labelledby="a11y-title" hidden>'
    + '<div class="a11y-head"><h2 id="a11y-title">Accessibilité</h2><button type="button" class="a11y-close" aria-label="Fermer">×</button></div>'
    + '<fieldset class="a11y-sizes"><legend>Taille d’affichage</legend><div>'
    + SIZES.map(function (s) { return '<label><input type="radio" name="a11y-size" value="' + s[0] + '"><span>' + s[1] + '</span></label>'; }).join('')
    + '</div></fieldset>'
    + OPTIONS.map(function (o) { return '<label class="a11y-switch"><span>' + o[1] + '</span><input type="checkbox" role="switch" name="' + o[0] + '"></label>'; }).join('')
    + '<button type="button" class="a11y-reset">Réinitialiser</button></div>';
  var skip = document.querySelector('.skip-link');
  document.body.insertBefore(box, skip ? skip.nextSibling : document.body.firstChild); // tôt dans l'ordre du clavier

  var opener = box.querySelector('.a11y-open');
  var panel = box.querySelector('.a11y-panel');
  function sync() {
    OPTIONS.forEach(function (o) { box.querySelector('input[name="' + o[0] + '"]').checked = !!prefs[o[0]]; });
    box.querySelector('input[name="a11y-size"][value="' + (prefs.size || '0') + '"]').checked = true;
  }
  function setOpen(open) {
    panel.hidden = !open;
    opener.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) panel.querySelector('input:checked').focus();
  }
  opener.addEventListener('click', function () { setOpen(panel.hidden); });
  box.querySelector('.a11y-close').addEventListener('click', function () { setOpen(false); opener.focus(); });
  box.querySelector('.a11y-reset').addEventListener('click', function () { prefs = {}; sync(); save(); });
  panel.addEventListener('change', function (e) {
    if (e.target.name === 'a11y-size') prefs.size = e.target.value; else prefs[e.target.name] = e.target.checked;
    save();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) { setOpen(false); opener.focus(); }
  });
  document.addEventListener('pointerdown', function (e) { if (!panel.hidden && !box.contains(e.target)) setOpen(false); });
  box.addEventListener('focusout', function (e) { if (e.relatedTarget && !box.contains(e.relatedTarget)) setOpen(false); });

  /* Liens qui ouvrent un nouvel onglet : annoncé aux lecteurs d'écran */
  document.querySelectorAll('a[target="_blank"]').forEach(function (a) {
    var note = ' (nouvel onglet)', label = a.getAttribute('aria-label');
    if (label) { a.setAttribute('aria-label', label + note); return; }
    var s = document.createElement('span'); s.className = 'sr-only'; s.textContent = note; a.appendChild(s);
  });

  sync();
  apply();
})();
