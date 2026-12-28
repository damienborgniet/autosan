/* Autosan — formulaire de reprise : sélecteurs marque/modèle/pays, calendrier mois-année, sliders, validation.
   Amélioration progressive : sans JavaScript, le formulaire reste utilisable (champs texte et listes standard). */
(function () {
  'use strict';
  var D = window.AUTOSAN_DATA;
  var form = document.querySelector('.reprise-form');
  if (!D || !form) return;

  var logos = {};
  try { logos = JSON.parse(form.getAttribute('data-logos') || '{}') || {}; } catch (e) { /* aucun logo */ }
  var NOW_Y = parseInt(form.getAttribute('data-year'), 10) || new Date().getFullYear();
  var NOW_M = parseInt(form.getAttribute('data-month'), 10) || (new Date().getMonth() + 1);
  var SHORT = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
  var MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var uid = 0;

  function el(tag, cls, html) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (html != null) n.innerHTML = html;
    return n;
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function fieldOf(node) { while (node && !(node.classList && node.classList.contains('field'))) node = node.parentNode; return node; }

  /* ---------- Erreurs de champ ---------- */
  function setError(input, msg) {
    var f = fieldOf(input);
    if (!f) return;
    var span = f.querySelector('.field-error');
    if (!msg) { f.classList.remove('has-error'); if (span) span.remove(); input.removeAttribute('aria-invalid'); input.removeAttribute('aria-describedby'); return; }
    if (!span) { span = el('span', 'field-error'); f.appendChild(span); }
    if (!span.id) span.id = 'e-' + (input.name || input.id || ++uid);
    span.textContent = msg;
    f.classList.add('has-error');
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', span.id); // message d'erreur lu avec le champ (WCAG 1.3.1 / 3.3.1)
  }

  /* ---------- Fenêtre déroulante commune (sélecteurs et calendrier) ---------- */
  function makePopover(root, btn, pop, onOpen) {
    var open = false;
    function close(focusBtn) {
      if (!open) return;
      open = false; pop.hidden = true; root.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
      document.removeEventListener('mousedown', outside, true);
      if (focusBtn) btn.focus();
    }
    function outside(ev) { if (!root.contains(ev.target)) close(false); }
    function show() {
      if (open || btn.disabled) return;
      open = true; pop.hidden = false; root.classList.add('is-open');
      btn.setAttribute('aria-expanded', 'true');
      document.addEventListener('mousedown', outside, true);
      if (onOpen) onOpen();
    }
    btn.addEventListener('click', function () { open ? close(true) : show(); });
    return { open: show, close: close, isOpen: function () { return open; } };
  }

  /* ---------- Sélecteur avec recherche (marque, modèle, pays, indicatif) ---------- */
  // items : [{ group, value, label, icon, short }] — short : contenu du bouton fermé (par défaut icône + libellé)
  function Picker(cfg) {
    var root = el('div', 'picker');
    var btn = el('button', 'picker-btn'); btn.type = 'button'; btn.id = cfg.id;
    btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false');
    var pop = el('div', 'picker-pop'); pop.hidden = true;
    var search = el('input', 'picker-search'); search.type = 'text'; search.placeholder = cfg.searchPlaceholder || 'Rechercher…';
    search.setAttribute('aria-label', cfg.searchPlaceholder || 'Rechercher'); search.autocomplete = 'off'; search.spellcheck = false;
    var list = el('ul', 'picker-list'); list.setAttribute('role', 'listbox'); list.id = cfg.id + '-list';
    search.setAttribute('role', 'combobox'); search.setAttribute('aria-controls', list.id); search.setAttribute('aria-expanded', 'true');
    pop.appendChild(search); pop.appendChild(list);
    root.appendChild(btn); root.appendChild(pop);

    var items = cfg.items || [], value = '', active = -1, visible = [];
    var api = { root: root, btn: btn };

    function btnHtml() {
      var it = items.filter(function (i) { return i.value === value; })[0];
      if (!it) return '<span class="picker-ph">' + esc(cfg.placeholder || 'Choisir…') + '</span><i class="picker-caret"></i>';
      return '<span class="picker-val">' + (it.short || ((it.icon || '') + '<span>' + esc(it.label) + '</span>')) + '</span><i class="picker-caret"></i>';
    }
    function draw() {
      var q = norm(search.value.trim()), lastGroup = null, html = '';
      visible = [];
      items.forEach(function (it) {
        if (q && norm(it.label + ' ' + (it.extra || '')).indexOf(q) === -1) return;
        if (it.group && it.group !== lastGroup && !q) html += '<li class="picker-group" role="presentation">' + esc(it.group) + '</li>';
        lastGroup = it.group;
        html += '<li role="option" id="' + cfg.id + '-o' + visible.length + '" data-i="' + visible.length + '"' + (it.value === value ? ' aria-selected="true"' : '') + '>' + (it.icon || '') + '<span>' + esc(it.label) + '</span></li>';
        visible.push(it);
      });
      if (!visible.length) html = '<li class="picker-empty" role="presentation">Aucun résultat</li>';
      list.innerHTML = html;
    }
    function setActive(i, scroll) {
      var old = list.querySelector('.is-active'); if (old) old.classList.remove('is-active');
      active = i;
      var n = list.querySelector('[data-i="' + i + '"]');
      if (n) { n.classList.add('is-active'); search.setAttribute('aria-activedescendant', n.id); if (scroll !== false) n.scrollIntoView({ block: 'nearest' }); }
    }
    function choose(i, silent) {
      var it = visible[i]; if (!it) return;
      value = it.value; btn.innerHTML = btnHtml(); pop.hidden = true; popover.close(true);
      if (!silent && cfg.onChange) cfg.onChange(value);
    }
    var popover = makePopover(root, btn, pop, function () {
      search.value = ''; draw();
      var sel = list.querySelector('[aria-selected="true"]');
      setActive(sel ? +sel.getAttribute('data-i') : 0, false);
      if (sel) sel.scrollIntoView({ block: 'center' }); else list.scrollTop = 0;
      search.focus();
    });
    list.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
    list.addEventListener('click', function (ev) { var li = ev.target.closest('[data-i]'); if (li) choose(+li.getAttribute('data-i')); });
    list.addEventListener('mousemove', function (ev) { var li = ev.target.closest('[data-i]'); if (li && +li.getAttribute('data-i') !== active) setActive(+li.getAttribute('data-i'), false); });
    search.addEventListener('input', function () { draw(); setActive(visible.length ? 0 : -1); });
    search.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowDown') { ev.preventDefault(); setActive(Math.min(active + 1, visible.length - 1)); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); setActive(Math.max(active - 1, 0)); }
      else if (ev.key === 'Enter') { ev.preventDefault(); if (active >= 0) choose(active); }
      else if (ev.key === 'Escape') { ev.preventDefault(); popover.close(true); }
      else if (ev.key === 'Tab') popover.close(false);
    });
    btn.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); popover.open(); }
    });

    api.setItems = function (next) { items = next; value = ''; btn.innerHTML = btnHtml(); };
    api.setPlaceholder = function (t) { cfg.placeholder = t; btn.innerHTML = btnHtml(); };
    api.setValue = function (v) { value = v; btn.innerHTML = btnHtml(); };
    api.getValue = function () { return value; };
    api.has = function (v) { return items.some(function (i) { return i.value === v; }); };
    btn.innerHTML = btnHtml();
    return api;
  }

  /* Remplace un <select> ou <input> par un sélecteur, en gardant le champ d'origine (caché) pour l'envoi du formulaire. */
  function mount(source, picker, labelFor) {
    source.parentNode.insertBefore(picker.root, source.nextSibling);
    // Champ sans <label> (indicatif) : son nom est repris sur le bouton, avec la valeur choisie
    var name = !labelFor && source.getAttribute('aria-label');
    if (name) {
      var tag = el('span', 'sr-only', name); tag.id = picker.btn.id + '-name';
      picker.root.insertBefore(tag, picker.root.firstChild);
      picker.btn.setAttribute('aria-labelledby', tag.id + ' ' + picker.btn.id);
    }
    if (labelFor) {
      var f = fieldOf(source), lab = f && f.querySelector('label[for="' + source.id + '"]');
      if (lab) lab.setAttribute('for', picker.btn.id);
    }
  }

  /* ---------- Marque (pastille) ---------- */
  function initials(name) {
    var w = name.replace(/[^\p{L}\p{N} &-]/gu, '').split(/[ &-]+/).filter(Boolean);
    if (name.length <= 3) return name.toUpperCase();
    if (w.length > 1) return (w[0][0] + w[1][0]).toUpperCase();
    return name.slice(0, 2).toUpperCase();
  }
  function brandIcon(b) {
    if (logos[b.slug]) return '<img class="brand-logo" src="/assets/brands/' + encodeURIComponent(logos[b.slug]) + '" alt="" width="28" height="28" loading="lazy">';
    if (b.slug === 'autre-marque') return '<span class="brand-badge other">…</span>';
    return '<span class="brand-badge' + (initials(b.name).length > 2 ? ' s' : '') + '">' + esc(initials(b.name)) + '</span>';
  }

  /* ---------- Marque et modèle liés ---------- */
  (function () {
    var bIn = form.querySelector('[data-picker="brand"]'), mIn = form.querySelector('[data-picker="model"]');
    if (!bIn || !mIn) return;
    var all = D.brands.popular.concat(D.brands.others, [D.brands.other]);
    var byName = {}; all.forEach(function (b) { byName[norm(b.name)] = b; });
    var OTHER_B = D.brands.other.name, OTHER_M = 'Autre';
    var initBrand = bIn.value.trim(), initModel = mIn.value.trim();
    bIn.type = 'hidden'; mIn.type = 'hidden';

    var brandItems = [];
    D.brands.popular.forEach(function (b) { brandItems.push({ group: 'Marques courantes', value: b.name, label: b.name, icon: brandIcon(b) }); });
    D.brands.others.forEach(function (b) { brandItems.push({ group: 'Toutes les marques', value: b.name, label: b.name, icon: brandIcon(b) }); });
    brandItems.push({ group: 'Autre', value: OTHER_B, label: 'Autre marque (saisie libre)', icon: brandIcon(D.brands.other), extra: 'autre' });

    var brandPicker = Picker({ id: 'p-marque', placeholder: 'Choisir une marque', searchPlaceholder: 'Rechercher une marque (BMW, BYD, Iveco…)', items: brandItems, onChange: onBrand });
    var modelPicker = Picker({ id: 'p-modele', placeholder: 'Choisissez d’abord une marque', searchPlaceholder: 'Rechercher un modèle', items: [], onChange: onModel });
    var brandOther = el('input', 'other-input'); brandOther.type = 'text'; brandOther.placeholder = 'Indiquez la marque'; brandOther.maxLength = 100; brandOther.setAttribute('aria-label', 'Marque (saisie libre)'); brandOther.hidden = true;
    var modelOther = el('input', 'other-input'); modelOther.type = 'text'; modelOther.placeholder = 'Indiquez le modèle (et la version)'; modelOther.maxLength = 100; modelOther.setAttribute('aria-label', 'Modèle (saisie libre)'); modelOther.hidden = true;
    mount(bIn, brandPicker, true); bIn.parentNode.appendChild(brandOther);
    mount(mIn, modelPicker, true); mIn.parentNode.appendChild(modelOther);
    modelPicker.btn.disabled = true;

    var brand = null;
    function modelItems(b) {
      var m = b.models.map(function (n) { return { value: n, label: n }; });
      m.push({ value: OTHER_M, label: 'Autre modèle (saisie libre)', extra: 'autre' });
      return m;
    }
    function onBrand(name) {
      setError(bIn, ''); setError(mIn, '');
      brand = byName[norm(name)] || null;
      var free = brand && brand.name === OTHER_B;
      brandOther.hidden = !free;
      mIn.value = ''; modelOther.value = ''; modelOther.hidden = true;
      if (free) {
        bIn.value = brandOther.value.trim();
        modelPicker.root.hidden = true; modelOther.hidden = false;
      } else {
        bIn.value = brand ? brand.name : '';
        modelPicker.root.hidden = false;
        modelPicker.setItems(brand ? modelItems(brand) : []);
        modelPicker.setPlaceholder(brand ? 'Choisir un modèle' : 'Choisissez d’abord une marque');
        modelPicker.btn.disabled = !brand;
      }
    }
    function onModel(name) {
      setError(mIn, '');
      var free = name === OTHER_M;
      modelOther.hidden = !free;
      mIn.value = free ? modelOther.value.trim() : name;
      if (free) modelOther.focus();
    }
    brandOther.addEventListener('input', function () { bIn.value = brandOther.value.trim(); setError(bIn, ''); });
    modelOther.addEventListener('input', function () { mIn.value = modelOther.value.trim(); setError(mIn, ''); });

    // Valeurs de départ (réaffichage après une erreur serveur)
    if (initBrand) {
      var ib = byName[norm(initBrand)];
      if (ib && ib.name !== OTHER_B) {
        brandPicker.setValue(ib.name); onBrand(ib.name);
        if (initModel) {
          var found = ib.models.filter(function (m) { return norm(m) === norm(initModel); })[0];
          if (found) { modelPicker.setValue(found); mIn.value = found; }
          else { modelPicker.setValue(OTHER_M); modelOther.hidden = false; modelOther.value = initModel; mIn.value = initModel; }
        }
      } else {
        brandPicker.setValue(OTHER_B); onBrand(OTHER_B);
        brandOther.value = initBrand === OTHER_B ? '' : initBrand; bIn.value = brandOther.value;
        modelOther.value = initModel; mIn.value = initModel;
      }
    }
  })();

  /* ---------- Indicatif téléphonique et pays (drapeaux) ---------- */
  (function () {
    var prefix = form.querySelector('#f-telPrefix'), country = form.querySelector('#f-pays');
    if (!prefix || !country) return;
    var touched = false; // l'indicatif suit le pays tant que le visiteur n'a pas choisi lui-même un indicatif
    var flag = function (c) { return '<span class="flag-box">' + D.flag(c.code) + '</span>'; };
    var group = function (i) { return i < 5 ? 'Pays proches' : 'Autres pays d’Europe'; };

    var pItems = D.countries.map(function (c, i) {
      return { group: group(i), value: c.code, label: c.name + ' ' + c.dial, icon: flag(c), short: flag(c) + '<span class="dial">' + c.dial + '</span>', extra: c.dial };
    });
    var cItems = D.countries.map(function (c, i) {
      return { group: group(i), value: c.name, label: c.name, icon: flag(c), short: flag(c) + '<span>' + esc(c.name) + '</span>' };
    });
    function byCode(code) { return D.countries.filter(function (c) { return c.code === code; })[0]; }
    function byDial(d) { return D.countries.filter(function (c) { return c.dial === d; })[0]; }
    function byName(n) { return D.countries.filter(function (c) { return c.name === n; })[0]; }

    var prefixPicker = Picker({
      id: 'p-prefix', placeholder: '+…', searchPlaceholder: 'Pays ou indicatif', items: pItems,
      onChange: function (code) { prefix.value = byCode(code).dial; touched = true; }
    });
    prefixPicker.root.classList.add('picker-prefix');
    var countryPicker = Picker({
      id: 'p-pays', placeholder: 'Choisir un pays', searchPlaceholder: 'Rechercher un pays', items: cItems,
      onChange: function (name) {
        country.value = name;
        var c = byName(name);
        if (c && !touched) { prefix.value = c.dial; prefixPicker.setValue(c.code); }
      }
    });
    var p0 = byDial(prefix.value) || D.countries[0], c0 = byName(country.value) || D.countries[0];
    prefixPicker.setValue(p0.code);
    countryPicker.setValue(c0.name);
    touched = p0.dial !== c0.dial;
    prefix.hidden = true; country.hidden = true;
    mount(prefix, prefixPicker, false);
    mount(country, countryPicker, true);
  })();

  /* ---------- Calendrier mois / année (1ère immatriculation) ---------- */
  (function () {
    var input = form.querySelector('[data-picker="month"]');
    if (!input) return;
    input.type = 'hidden';
    var sel = /^(\d{4})-(\d{2})/.exec(input.value);
    var cur = sel ? { y: +sel[1], m: +sel[2] } : null;
    var view = cur ? cur.y : NOW_Y - 5;

    var root = el('div', 'picker monthpicker');
    var btn = el('button', 'picker-btn'); btn.type = 'button'; btn.id = 'p-annee';
    btn.setAttribute('aria-haspopup', 'dialog'); btn.setAttribute('aria-expanded', 'false');
    var pop = el('div', 'picker-pop month-pop'); pop.hidden = true; pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-label', 'Choisir le mois et l’année');
    root.appendChild(btn); root.appendChild(pop);
    input.parentNode.insertBefore(root, input.nextSibling);
    var lab = fieldOf(input).querySelector('label'); if (lab) lab.setAttribute('for', 'p-annee');

    function label() {
      btn.innerHTML = (cur
        ? '<span class="picker-val"><svg class="ico" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg><span>' + MONTHS[cur.m - 1] + ' ' + cur.y + '</span></span>'
        : '<span class="picker-ph"><svg class="ico" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>Mois et année</span>')
        + '<i class="picker-caret"></i>';
    }
    function draw() {
      var y = '';
      for (var i = NOW_Y; i >= 1950; i--) y += '<option' + (i === view ? ' selected' : '') + '>' + i + '</option>';
      var g = '';
      MONTHS.forEach(function (n, i) {
        var dis = view === NOW_Y && i + 1 > NOW_M;
        g += '<button type="button" class="month' + (cur && cur.y === view && cur.m === i + 1 ? ' is-on' : '') + '" data-m="' + (i + 1) + '"' + (dis ? ' disabled' : '') + '>' + SHORT[i] + '</button>';
      });
      pop.innerHTML = '<div class="month-head"><button type="button" class="nav prev" aria-label="Année précédente"' + (view <= 1950 ? ' disabled' : '') + '>‹</button>'
        + '<select aria-label="Année">' + y + '</select>'
        + '<button type="button" class="nav next" aria-label="Année suivante"' + (view >= NOW_Y ? ' disabled' : '') + '>›</button></div>'
        + '<div class="month-grid">' + g + '</div>'
        + '<div class="month-foot"><button type="button" class="clear"' + (cur ? '' : ' disabled') + '>Effacer</button></div>';
    }
    var popover = makePopover(root, btn, pop, function () { view = cur ? cur.y : view; draw(); });
    pop.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.classList.contains('prev')) { view--; draw(); }
      else if (b.classList.contains('next')) { view++; draw(); }
      else if (b.classList.contains('clear')) { cur = null; input.value = ''; label(); popover.close(true); }
      else if (b.dataset.m) {
        cur = { y: view, m: +b.dataset.m };
        input.value = cur.y + '-' + (cur.m < 10 ? '0' : '') + cur.m;
        setError(input, ''); label(); popover.close(true);
      }
    });
    pop.addEventListener('change', function (ev) { if (ev.target.tagName === 'SELECT') { view = +ev.target.value; draw(); pop.querySelector('select').focus(); } });
    root.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && popover.isOpen()) { ev.stopPropagation(); popover.close(true); } });
    label();
  })();

  /* ---------- Sliders : kilométrage et prix ---------- */
  var SLIDERS = {
    km: { max: 400000, step: 1000, ticks: ['0', '100 000', '200 000', '300 000', '400 000+'] },
    prix: { max: 100000, step: 500, ticks: ['0', '25 000', '50 000', '75 000', '100 000+'] }
  };
  Array.prototype.forEach.call(form.querySelectorAll('[data-slider]'), function (num) {
    var cfg = SLIDERS[num.getAttribute('data-slider')]; if (!cfg) return;
    var box = num.closest('.input-suffix');
    var range = el('input', 'slider'); range.type = 'range'; range.min = 0; range.max = cfg.max; range.step = cfg.step;
    range.setAttribute('aria-label', (fieldOf(num).querySelector('label') || {}).textContent || 'Valeur');
    var ticks = el('div', 'slider-ticks', cfg.ticks.map(function (t) { return '<span>' + t + '</span>'; }).join('')); ticks.setAttribute('aria-hidden', 'true');
    box.parentNode.insertBefore(range, box.nextSibling);
    range.parentNode.insertBefore(ticks, range.nextSibling);
    function paint() {
      var n = Math.max(0, Math.min(parseInt(num.value, 10) || 0, cfg.max));
      range.value = n;
      range.style.setProperty('--p', (n / cfg.max * 100) + '%');
      range.classList.toggle('is-empty', num.value === '');
    }
    range.addEventListener('input', function () { num.value = range.value; setError(num, ''); paint(); });
    num.addEventListener('input', function () { setError(num, ''); paint(); });
    paint();
  });

  /* ---------- Pastilles de choix : un second clic annule (sauf champs obligatoires) ---------- */
  var REQUIRED_CHOICES = { vousEtes: 1, carburant: 1 };
  var radios = form.querySelectorAll('.chip input[type="radio"]');
  Array.prototype.forEach.call(radios, function (r) { r._was = r.checked; });
  Array.prototype.forEach.call(radios, function (r) {
    r.addEventListener('click', function () {
      if (!REQUIRED_CHOICES[r.name] && r._was) r.checked = false;
      Array.prototype.forEach.call(form.querySelectorAll('input[name="' + r.name + '"]'), function (o) { o._was = o.checked; });
      var fs = r.closest('fieldset'); if (fs) { fs.classList.remove('has-error'); var e = fs.querySelector('.field-error'); if (e) e.remove(); }
    });
  });

  /* ---------- E-mail : format et fautes de frappe courantes ---------- */
  var email = form.querySelector('#f-email');
  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var TYPOS = { 'gmial.com': 'gmail.com', 'gamil.com': 'gmail.com', 'gmal.com': 'gmail.com', 'gmail.con': 'gmail.com', 'gmail.co': 'gmail.com', 'gmaill.com': 'gmail.com',
    'hotmal.com': 'hotmail.com', 'hotmai.com': 'hotmail.com', 'hotmail.con': 'hotmail.com', 'hotnail.com': 'hotmail.com', 'outlok.com': 'outlook.com', 'outlook.con': 'outlook.com',
    'yaho.com': 'yahoo.com', 'yahou.com': 'yahoo.com', 'yahoo.con': 'yahoo.com', 'skynet.bee': 'skynet.be', 'telenet.bee': 'telenet.be', 'proximus.bee': 'proximus.be' };
  var hint = null;
  function checkEmail(final) {
    if (hint) { hint.remove(); hint = null; }
    var v = email.value.trim();
    if (!v) { if (final) setError(email, 'Ce champ est requis.'); return false; }
    if (!EMAIL_RE.test(v)) { if (final) setError(email, 'Adresse e-mail invalide (exemple : nom@domaine.be).'); return false; }
    setError(email, '');
    var parts = v.split('@'), fix = TYPOS[parts[1].toLowerCase()];
    if (fix && final) {
      hint = el('button', 'hint-fix'); hint.type = 'button'; hint.textContent = 'Vouliez-vous dire ' + parts[0] + '@' + fix + ' ?';
      hint.addEventListener('click', function () { email.value = parts[0] + '@' + fix; hint.remove(); hint = null; email.focus(); });
      fieldOf(email).appendChild(hint);
    }
    return true;
  }
  if (email) {
    email.addEventListener('blur', function () { checkEmail(true); });
    email.addEventListener('input', function () { if (fieldOf(email).classList.contains('has-error')) checkEmail(false); });
  }

  /* ---------- Téléphone : caractères autorisés ---------- */
  var tel = form.querySelector('#f-telephone');
  if (tel) tel.addEventListener('input', function () {
    var c = tel.value.replace(/[^\d\s+().\/-]/g, '');
    if (c !== tel.value) tel.value = c;
    setError(tel, '');
  });

  /* ---------- Validation à l'envoi ---------- */
  ['nom', 'prenom'].forEach(function (n) {
    var i = form.querySelector('#f-' + n);
    if (i) i.addEventListener('input', function () { setError(i, ''); });
  });
  form.addEventListener('submit', function (ev) {
    var bad = [];
    function need(input, msg) { if (input) { setError(input, msg); bad.push(input); } }
    ['nom', 'prenom'].forEach(function (n) { var i = form.querySelector('#f-' + n); if (i && !i.value.trim()) need(i, 'Ce champ est requis.'); });
    if (tel && tel.value.replace(/\D/g, '').length < 6) need(tel, 'Numéro de téléphone invalide.');
    if (email && !checkEmail(true)) bad.push(email);
    var m = form.querySelector('#f-marque'), mo = form.querySelector('#f-modele');
    if (m && !m.value.trim()) need(form.querySelector('#p-marque') || m, 'Choisissez une marque.');
    if (mo && !mo.value.trim()) need(form.querySelector('#p-modele') || mo, 'Choisissez un modèle.');
    var consent = form.querySelector('[name="consent"]');
    if (consent && !consent.checked) need(consent, 'Vous devez accepter le traitement de vos données pour envoyer la demande.');
    if (bad.length) {
      ev.preventDefault();
      var first = bad[0]; first.scrollIntoView({ block: 'center', behavior: 'smooth' });
      if (!first.disabled) first.focus({ preventScroll: true });
      return;
    }
    var sub = form.querySelector('.btn-submit'); if (sub) { sub.disabled = true; sub.textContent = 'Envoi en cours…'; }
  });
  if (form.querySelector('[name="consent"]')) form.querySelector('[name="consent"]').addEventListener('change', function (e) {
    if (e.target.checked) setError(e.target, '');
  });
})();
