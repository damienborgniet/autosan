/* Autosan — interface d'administration (sans dépendance) */
(function () {
  'use strict';

  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var mediaUrl = function (id, size) { return '/media/' + id + (size === 'sm' ? '-sm' : '') + '.webp'; };

  function api(url, data) {
    var body = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData) && data) Object.keys(data).forEach(function (k) {
      var v = data[k];
      if (Array.isArray(v)) v.forEach(function (x) { body.append(k + '[]', x); }); else body.append(k, v);
    });
    return fetch(url, { method: 'POST', body: body, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Réponse inattendue du serveur (' + r.status + ').' }; }); })
      .catch(function () { return { ok: false, message: 'Connexion au serveur impossible.' }; });
  }

  /** Envoie des fichiers un par un (progression visible, pas de limite de taille globale) */
  function uploadFiles(files, onProgress) {
    var list = Array.prototype.slice.call(files).filter(function (f) { return /^image\//.test(f.type) || /\.(jpe?g|png|webp|gif)$/i.test(f.name); });
    var media = [], errors = [], i = 0;
    return new Promise(function (resolve) {
      (function next() {
        if (i >= list.length) return resolve({ media: media, errors: errors });
        var f = list[i++];
        onProgress && onProgress(i, list.length);
        var fd = new FormData();
        fd.append('file', f);
        api('/admin/api/upload/', fd).then(function (r) {
          if (r.ok) media.push(r.media); else errors.push(f.name + ' : ' + (r.message || 'échec'));
          next();
        });
      })();
    });
  }

  /* ---------------- Menu mobile ---------------- */
  var burger = $('.adm-burger');
  if (burger) burger.addEventListener('click', function () {
    var side = $('#adm-side');
    var open = !side.classList.contains('open');
    side.classList.toggle('open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  /* ---------------- Confirmation des formulaires sensibles ---------------- */
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm-submit');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---------------- Modifications non enregistrées ---------------- */
  $$('form[data-dirty-watch]').forEach(function (form) {
    var dirty = false, badge = $('[data-dirty]', form);
    var mark = function () { dirty = true; if (badge) badge.hidden = false; };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    form.addEventListener('autosan:changed', mark);
    form.addEventListener('submit', function () { dirty = false; syncEditors(form); });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* ---------------- Éditeur de texte riche ---------------- */
  function syncEditors(root) {
    $$('[data-rte]', root).forEach(function (box) {
      var html = $('.adm-rte-content', box).innerHTML.trim();
      if (html === '<br>' || html === '<p><br></p>') html = '';
      $('textarea', box).value = html;
    });
  }
  document.addEventListener('submit', function (e) { syncEditors(e.target); }, true);
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (err) {}

  document.addEventListener('mousedown', function (e) {
    if (e.target.closest('.adm-rte-bar button')) e.preventDefault(); // garde la sélection
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.adm-rte-bar button');
    if (!b) return;
    var box = b.closest('[data-rte]');
    var area = $('.adm-rte-content', box);
    area.focus();
    var cmd = b.getAttribute('data-cmd');
    if (cmd === 'link') {
      var url = window.prompt('Adresse du lien (https://…, /page/, mailto:…, tel:…)', 'https://');
      if (url && url !== 'https://') document.execCommand('createLink', false, url.trim());
    } else if (cmd === 'formatBlock') {
      document.execCommand('formatBlock', false, '<' + b.getAttribute('data-arg') + '>');
    } else {
      document.execCommand(cmd, false, null);
    }
    box.closest('form') && box.closest('form').dispatchEvent(new Event('autosan:changed'));
  });
  // Collage : texte brut uniquement (évite la mise en forme de Word / des sites web)
  document.addEventListener('paste', function (e) {
    var area = e.target.closest && e.target.closest('.adm-rte-content');
    if (!area) return;
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, text);
  });

  /* ---------------- Bibliothèque d'images (fenêtre) ---------------- */
  function openLibrary(multiple, onSelect) {
    var dlg = document.createElement('dialog');
    dlg.className = 'adm-dialog';
    dlg.innerHTML =
      '<div class="adm-dialog-head"><h2>Bibliothèque d\'images</h2><button type="button" class="adm-link" data-close>Fermer ✕</button></div>' +
      '<div class="adm-dialog-tools"><button type="button" class="adm-btn primary" data-up>Envoyer des images depuis mon ordinateur</button>' +
      '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden ' + (multiple ? 'multiple' : '') + '>' +
      (multiple ? '<button type="button" class="adm-btn" data-ok disabled>Ajouter la sélection (0)</button>' : '') + '</div>' +
      '<p class="adm-flash err" hidden style="white-space:pre-line"></p><div class="adm-media-grid"><p>Chargement…</p></div>';
    document.body.appendChild(dlg);
    dlg.showModal();
    var grid = $('.adm-media-grid', dlg), err = $('.adm-flash', dlg), selected = [], items = {};
    var close = function () { dlg.close(); dlg.remove(); };
    var tile = function (m) {
      items[m.id] = m;
      return '<button type="button" class="adm-media-tile" data-id="' + esc(m.id) + '" title="' + esc(m.alt || m.originalName) + '"><img src="' + mediaUrl(m.id, 'sm') + '" alt="" loading="lazy"></button>';
    };
    var refreshOk = function () { var ok = $('[data-ok]', dlg); if (ok) { ok.disabled = !selected.length; ok.textContent = 'Ajouter la sélection (' + selected.length + ')'; } };

    fetch('/admin/api/media/', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      grid.innerHTML = r.items && r.items.length ? r.items.map(tile).join('') : '<p>Aucune image pour l\'instant.</p>';
    });
    dlg.addEventListener('click', function (e) {
      if (e.target.closest('[data-close]')) return close();
      if (e.target.closest('[data-up]')) return $('input[type=file]', dlg).click();
      if (e.target.closest('[data-ok]')) { onSelect(selected.map(function (id) { return items[id]; })); return close(); }
      var t = e.target.closest('.adm-media-tile');
      if (!t) return;
      var id = t.getAttribute('data-id');
      if (!multiple) { onSelect([items[id]]); return close(); }
      var k = selected.indexOf(id);
      if (k >= 0) selected.splice(k, 1); else selected.push(id);
      t.classList.toggle('sel', k < 0);
      refreshOk();
    });
    dlg.addEventListener('cancel', function (e) { e.preventDefault(); close(); });
    $('input[type=file]', dlg).addEventListener('change', function (e) {
      var btn = $('[data-up]', dlg);
      err.hidden = true;
      uploadFiles(e.target.files, function (d, t) { btn.disabled = true; btn.textContent = 'Envoi ' + d + '/' + t + '…'; }).then(function (r) {
        btn.disabled = false; btn.textContent = 'Envoyer des images depuis mon ordinateur';
        if (r.errors.length) { err.textContent = r.errors.join('\n'); err.hidden = false; }
        if (!r.media.length) return;
        if (!multiple) { onSelect([r.media[0]]); return close(); }
        if (!grid.querySelector('.adm-media-tile')) grid.innerHTML = '';
        grid.insertAdjacentHTML('afterbegin', r.media.map(tile).join(''));
        r.media.forEach(function (m) { selected.push(m.id); var t = $('[data-id="' + m.id + '"]', grid); t && t.classList.add('sel'); });
        refreshOk();
      });
    });
  }

  /* Champs affichés selon un choix (image ou vidéo) */
  document.addEventListener('change', function (e) {
    if (e.target.type !== 'radio') return;
    $$('[data-show-name]').forEach(function (el) {
      if (el.getAttribute('data-show-name') === e.target.name) el.hidden = el.getAttribute('data-show-value') !== e.target.value;
    });
  });

  /* Champ « une image » */
  document.addEventListener('click', function (e) {
    var field = e.target.closest('[data-image-field]');
    if (!field) return;
    var input = $('input[type=hidden]', field), preview = $('.adm-image-preview', field), clear = $('[data-clear]', field), pick = $('[data-pick]', field);
    var set = function (id) {
      input.value = id;
      preview.innerHTML = id ? '<img src="' + mediaUrl(id, 'sm') + '" alt="">' : '<div class="adm-image-empty">Aucune image</div>';
      clear.hidden = !id;
      pick.textContent = id ? 'Changer' : 'Choisir une image';
      field.closest('form') && field.closest('form').dispatchEvent(new Event('autosan:changed'));
    };
    if (e.target.closest('[data-pick]')) openLibrary(false, function (m) { set(m[0].id); });
    if (e.target.closest('[data-clear]')) set('');
  });

  /* Champ « vidéo » : envoi avec barre de progression */
  document.addEventListener('click', function (e) {
    var field = e.target.closest('[data-video-field]');
    if (!field) return;
    if (e.target.closest('[data-video-pick]')) $('[data-video-input]', field).click();
    if (e.target.closest('[data-video-clear]')) setVideo(field, '', '');
  });
  document.addEventListener('change', function (e) {
    var input = e.target.closest('[data-video-input]');
    if (!input || !input.files.length) return;
    var field = input.closest('[data-video-field]'), file = input.files[0];
    var bar = $('.adm-progress', field), err = $('[data-video-error]', field), pick = $('[data-video-pick]', field);
    var form = field.closest('form'), submit = form && $('button.primary', form);
    err.hidden = true; bar.hidden = false; $('div', bar).style.width = '0%';
    pick.disabled = true; if (submit) submit.disabled = true;
    var fd = new FormData(); fd.append('file', file);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '/admin/api/upload-video/');
    xhr.setRequestHeader('X-CSRF-Token', csrf);
    xhr.upload.onprogress = function (ev) { if (ev.lengthComputable) { var p = Math.round(ev.loaded / ev.total * 100); $('div', bar).style.width = p + '%'; pick.textContent = 'Envoi… ' + p + ' %'; } };
    xhr.onloadend = function () {
      var r; try { r = JSON.parse(xhr.responseText); } catch (x) { r = { ok: false, message: xhr.status === 413 ? 'Vidéo trop lourde pour le serveur.' : 'Échec de l\'envoi (' + xhr.status + ').' }; }
      bar.hidden = true;
      var done = function () { pick.disabled = false; if (submit) submit.disabled = false; };
      if (r.ok) {
        // La première image est extraite ici : le serveur n'a pas d'outil pour lire une vidéo.
        // En cas d'échec, le site affiche l'image du bandeau pendant le chargement.
        pick.textContent = 'Préparation…';
        sendPoster(r.file, r.url).catch(function () {}).then(function () { done(); setVideo(field, r.file, r.url); });
        input.value = '';
        return;
      }
      done();
      err.textContent = r.message; err.hidden = false; pick.textContent = $('input[type=hidden]', field).value ? 'Remplacer la vidéo' : 'Envoyer une vidéo';
      input.value = '';
    };
    xhr.send(fd);
  });
  function firstFrame(url) {
    return new Promise(function (resolve, reject) {
      var video = document.createElement('video');
      var timer = setTimeout(reject, 20000);
      video.muted = true; video.playsInline = true; video.preload = 'auto';
      video.onerror = reject;
      video.onloadeddata = function () {
        var scale = Math.min(1, 1920 / Math.max(video.videoWidth, video.videoHeight));
        var canvas = document.createElement('canvas');
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        clearTimeout(timer);
        canvas.toBlob(function (blob) { if (blob) resolve(blob); else reject(); }, 'image/jpeg', 0.82);
      };
      video.src = url;
    });
  }
  function sendPoster(file, url) {
    return firstFrame(url).then(function (blob) {
      var fd = new FormData(); fd.append('video', file); fd.append('poster', blob, 'poster.jpg');
      return fetch('/admin/api/upload-video-poster/', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf }, body: fd });
    });
  }
  function setVideo(field, file, url) {
    $('input[type=hidden]', field).value = file;
    $('.adm-video-preview', field).innerHTML = file ? '<video src="' + esc(url) + '" muted loop playsinline autoplay preload="metadata"></video>' : '<div class="adm-image-empty">Aucune vidéo</div>';
    $('[data-video-clear]', field).hidden = !file;
    $('[data-video-pick]', field).textContent = file ? 'Remplacer la vidéo' : 'Envoyer une vidéo';
    field.closest('form') && field.closest('form').dispatchEvent(new Event('autosan:changed'));
  }

  /* Champ « plusieurs images » */
  document.addEventListener('click', function (e) {
    var field = e.target.closest('[data-images-field]');
    if (!field) return;
    var list = $('.adm-thumbs', field), name = field.getAttribute('data-name');
    var changed = function () { field.closest('form') && field.closest('form').dispatchEvent(new Event('autosan:changed')); };
    if (e.target.closest('[data-pick-multi]')) {
      openLibrary(true, function (ms) {
        var existing = $$('input', list).map(function (i) { return i.value; });
        ms.forEach(function (m) {
          if (existing.indexOf(m.id) >= 0) return;
          list.insertAdjacentHTML('beforeend', '<div class="adm-thumb" data-thumb><input type="hidden" name="' + esc(name) + '" value="' + esc(m.id) + '"><img src="' + mediaUrl(m.id, 'sm') + '" alt="">' +
            '<div class="adm-thumb-actions"><button type="button" data-move="-1" aria-label="Avancer">←</button><button type="button" data-move="1" aria-label="Reculer">→</button><button type="button" class="danger" data-remove aria-label="Retirer">✕</button></div></div>');
        });
        changed();
      });
      return;
    }
    var thumb = e.target.closest('[data-thumb]');
    if (!thumb) return;
    if (e.target.closest('[data-remove]')) { thumb.remove(); changed(); }
    var mv = e.target.closest('[data-move]');
    if (mv) {
      if (mv.getAttribute('data-move') === '-1' && thumb.previousElementSibling) thumb.parentNode.insertBefore(thumb, thumb.previousElementSibling);
      if (mv.getAttribute('data-move') === '1' && thumb.nextElementSibling) thumb.parentNode.insertBefore(thumb.nextElementSibling, thumb);
      changed();
    }
  });

  /* ---------------- Listes répétables (blocs, horaires…) ---------------- */
  var listCounter = 1000;
  function renumber(listEl) {
    var items = $$(':scope > .adm-list-items > [data-list-item]', listEl);
    items.forEach(function (it, i) {
      var n = $(':scope > .adm-list-head [data-num]', it);
      if (n) n.textContent = i + 1;
    });
    var add = $(':scope > [data-list-add]', listEl);
    if (add) add.hidden = items.length >= parseInt(listEl.getAttribute('data-max') || '100', 10);
  }
  $$('[data-list]').forEach(renumber);
  document.addEventListener('click', function (e) {
    var listEl = e.target.closest('[data-list]');
    if (!listEl) return;
    var form = listEl.closest('form');
    if (e.target.closest('[data-list-add]') && e.target.closest('[data-list]') === listEl) {
      var tpl = $(':scope > template', listEl);
      var idx = 'n' + (listCounter++);
      var html = tpl.innerHTML.split('__i__').join(idx);
      $(':scope > .adm-list-items', listEl).insertAdjacentHTML('beforeend', html);
      renumber(listEl);
      form && form.dispatchEvent(new Event('autosan:changed'));
      return;
    }
    var item = e.target.closest('[data-list-item]');
    if (!item || item.parentNode.parentNode !== listEl) return;
    if (e.target.closest('[data-list-remove]')) {
      if (!window.confirm('Supprimer cet élément ?')) return;
      item.remove();
    } else if (e.target.closest('[data-list-up]') && item.previousElementSibling) {
      item.parentNode.insertBefore(item, item.previousElementSibling);
    } else if (e.target.closest('[data-list-down]') && item.nextElementSibling) {
      item.parentNode.insertBefore(item.nextElementSibling, item);
    } else return;
    renumber(listEl);
    form && form.dispatchEvent(new Event('autosan:changed'));
  });

  /* ---------------- SEO : compteurs + aperçu Google ---------------- */
  $$('[data-seo]').forEach(function (box) {
    var site = box.getAttribute('data-sitename'), def = box.getAttribute('data-default-title');
    var t = $('[data-seo-title]', box), d = $('[data-seo-desc]', box);
    var upd = function () {
      var full = (t.value || def) + ' - ' + site;
      var tc = $('[data-title-count]', box), dc = $('[data-desc-count]', box);
      tc.textContent = full.length + '/60'; tc.className = full.length > 60 ? 'warn' : '';
      dc.textContent = d.value.length + '/160'; dc.className = d.value.length > 160 || d.value.length < 70 ? 'warn' : '';
      $('[data-serp-title]', box).textContent = full.length > 62 ? full.slice(0, 60) + '…' : full;
      $('[data-serp-desc]', box).textContent = d.value ? (d.value.length > 160 ? d.value.slice(0, 157) + '…' : d.value) : 'Aucune description';
    };
    t.addEventListener('input', upd); d.addEventListener('input', upd); upd();
  });

  /* ---------------- Fiche véhicule : photos ---------------- */
  var photos = $('[data-photos]');
  if (photos) {
    var list = $('[data-photo-list]', photos), form = photos.closest('form');
    var input = $('[data-upload-input]', photos), btn = $('[data-upload-btn]', photos), err = $('[data-upload-error]', photos);
    var submit = form && $('[data-submit]', form);
    var btnLabel = btn.textContent;
    var refresh = function () {
      $('[data-photo-count]', photos).textContent = list.children.length;
      $$('[data-photo]', list).forEach(function (li, i) { $('img', li).alt = 'Photo ' + (i + 1); });
      form.dispatchEvent(new Event('autosan:changed'));
    };
    var add = function (m) {
      list.insertAdjacentHTML('beforeend', '<li draggable="true" data-photo><input type="hidden" name="images[]" value="' + esc(m.id) + '"><img src="' + mediaUrl(m.id, 'sm') + '" alt="">' +
        '<span class="adm-main-badge">Principale</span><div class="adm-photo-actions"><button type="button" data-photo-move="-1" aria-label="Avancer">←</button>' +
        '<button type="button" data-photo-first aria-label="Mettre en premier">★</button><button type="button" data-photo-move="1" aria-label="Reculer">→</button>' +
        '<button type="button" class="danger" data-photo-remove aria-label="Retirer">✕</button></div></li>');
    };
    var send = function (files) {
      err.hidden = true;
      if (submit) submit.disabled = true;
      uploadFiles(files, function (d, t) { btn.disabled = true; btn.textContent = 'Envoi des photos : ' + d + '/' + t + '…'; }).then(function (r) {
        btn.disabled = false; btn.textContent = btnLabel;
        if (submit) submit.disabled = false;
        r.media.forEach(add);
        if (r.errors.length) { err.textContent = r.errors.join('\n'); err.hidden = false; }
        refresh();
      });
    };
    btn.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () { send(input.files); input.value = ''; });
    var dz = $('[data-dropzone]', photos);
    dz.addEventListener('dragover', function (e) { if (e.dataTransfer.types.indexOf('Files') >= 0) { e.preventDefault(); dz.classList.add('over'); } });
    dz.addEventListener('dragleave', function () { dz.classList.remove('over'); });
    dz.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { e.preventDefault(); dz.classList.remove('over'); send(e.dataTransfer.files); } });

    list.addEventListener('click', function (e) {
      var li = e.target.closest('[data-photo]');
      if (!li) return;
      if (e.target.closest('[data-photo-remove]')) li.remove();
      else if (e.target.closest('[data-photo-first]')) list.insertBefore(li, list.firstElementChild);
      else {
        var mv = e.target.closest('[data-photo-move]');
        if (!mv) return;
        if (mv.getAttribute('data-photo-move') === '-1' && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
        if (mv.getAttribute('data-photo-move') === '1' && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
      }
      refresh();
    });
    // Glisser-déposer pour réordonner
    var dragged = null;
    list.addEventListener('dragstart', function (e) { dragged = e.target.closest('[data-photo]'); if (dragged) dragged.classList.add('dragging'); });
    list.addEventListener('dragend', function () { if (dragged) dragged.classList.remove('dragging'); dragged = null; refresh(); });
    list.addEventListener('dragover', function (e) {
      if (!dragged) return;
      e.preventDefault();
      var over = e.target.closest('[data-photo]');
      if (!over || over === dragged) return;
      var r = over.getBoundingClientRect();
      var after = (e.clientX - r.left) > r.width / 2;
      list.insertBefore(dragged, after ? over.nextSibling : over);
    });
  }

  /* Puissance : affichage en chevaux */
  var kw = $('[data-kw]');
  if (kw) {
    var hp = $('[data-hp]');
    var upd = function () { var v = parseInt(kw.value, 10); hp.textContent = v > 0 ? '= ' + Math.round(v * 1.35962) + ' ch' : ' '; };
    kw.addEventListener('input', upd); upd();
  }

  /* ---------------- Formulaire véhicule : chips, curseurs ---------------- */
  var cf = $('[data-car-form]');
  if (cf) {
    var changed = function () { cf.dispatchEvent(new Event('autosan:changed')); };
    var models = {};
    try { models = JSON.parse(cf.getAttribute('data-models') || '{}'); } catch (e) {}
    var makeInput = $('[data-make-input]', cf), makeFree = $('[data-make-free]', cf);
    var modelInput = $('[data-model-input]', cf), modelFree = $('[data-model-free]', cf);
    var modelWrap = $('[data-model-wrap]', cf), modelChips = $('[data-model-chips]', cf);
    var uid = 0;

    // Modèles proposés pour la marque choisie (+ « Autre… » = saisie libre)
    var renderModels = function () {
      var list = models[makeInput.value] || [];
      var cur = modelInput.value;
      var known = list.indexOf(cur) >= 0;
      var h = '';
      list.forEach(function (m) {
        var id = 'cf-model-' + (++uid);
        h += '<input type="radio" class="cf-chip-input" name="model_pick" id="' + id + '" value="' + esc(m) + '"' + (m === cur ? ' checked' : '') + '><label class="cf-chip" for="' + id + '">' + esc(m) + '</label>';
      });
      h += '<input type="radio" class="cf-chip-input" name="model_pick" id="cf-model-other" value="__other"' + (!known && cur ? ' checked' : '') + '><label class="cf-chip cf-chip-other" for="cf-model-other">' + (list.length ? 'Autre…' : 'Saisir le modèle') + '</label>';
      modelChips.innerHTML = h;
      modelWrap.hidden = !makeInput.value;
      modelFree.hidden = list.length > 0 && (known || !cur);
      if (!list.length) { var o = $('#cf-model-other', modelChips); if (o) o.checked = true; }
    };
    var setMake = function (val) {
      var radio = $$('input[name="make_pick"]', cf).filter(function (r) { return r.value === val; })[0];
      if (radio) { radio.checked = true; makeFree.hidden = true; }
      else { $('#cf-make-other', cf).checked = true; makeFree.hidden = false; }
      if (makeInput.value !== val) { makeInput.value = val; modelInput.value = ''; }
      renderModels(); changed();
    };
    var setModel = function (val) {
      modelInput.value = val;
      renderModels(); changed();
    };
    cf.addEventListener('change', function (e) {
      var t = e.target;
      if (t.name === 'make_pick') {
        if (t.value === '__other') { makeFree.hidden = false; if (models[makeInput.value]) { makeInput.value = ''; modelInput.value = ''; } renderModels(); makeInput.focus(); }
        else setMake(t.value);
      } else if (t.name === 'model_pick') {
        if (t.value === '__other') { modelFree.hidden = false; if ((models[makeInput.value] || []).indexOf(modelInput.value) >= 0) modelInput.value = ''; modelInput.focus(); }
        else { modelFree.hidden = true; setModel(t.value); }
      } else if (t.name === 'color_pick') {
        $('[data-color-input]', cf).value = t.value; changed();
      }
    });
    makeInput.addEventListener('input', function () { modelInput.value = modelInput.value; renderModels(); });
    renderModels();

    // Couleur saisie à la main : la pastille correspondante se coche (ou se décoche)
    var colorInput = $('[data-color-input]', cf);
    colorInput.addEventListener('input', function () {
      var c = colorInput.value.trim().toLowerCase();
      $$('input[name="color_pick"]', cf).forEach(function (r) { var v = r.value.toLowerCase(); r.checked = c === v || c.indexOf(v + ' ') === 0; });
    });

    // Curseurs ↔ champs (les deux restent modifiables, le champ fait foi)
    var digits = function (s) { return String(s).replace(/[^\d]/g, ''); };
    var thousands = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); };
    $$('[data-range]', cf).forEach(function (box) {
      var slider = $('[data-range-slider]', box), field = $('[data-range-input]', box), fmt = box.getAttribute('data-format');
      var toNum = function () {
        if (fmt === 'decimal') { var f = parseFloat(field.value.replace(',', '.')); return isNaN(f) ? null : f; }
        var d = digits(field.value); return d === '' ? null : parseInt(d, 10);
      };
      var paint = function () {
        var n = toNum();
        box.classList.toggle('is-empty', n === null);
        if (n !== null) slider.value = Math.max(+slider.min, Math.min(+slider.max, n));
        var pct = n === null ? 0 : (slider.value - slider.min) / (slider.max - slider.min) * 100;
        slider.style.setProperty('--fill', pct + '%');
      };
      slider.addEventListener('input', function () {
        var n = +slider.value;
        field.value = fmt === 'decimal' ? n.toFixed(1).replace('.', ',') : (fmt === 'thousands' ? thousands(n) : String(n));
        field.dispatchEvent(new Event('input', { bubbles: true }));
      });
      field.addEventListener('input', paint);
      field.addEventListener('blur', function () {
        if (fmt === 'thousands' && digits(field.value)) field.value = thousands(digits(field.value));
      });
      paint();
    });

    // 1re immatriculation : mois + année → champ caché AAAA-MM
    var reg = $('[data-first-reg]', cf);
    if (reg) {
      var ry = $('[data-reg-year]', reg), rm = $('[data-reg-month]', reg), rv = $('[data-reg-value]', reg), age = $('[data-reg-age]', reg);
      var syncReg = function (init) {
        var y = digits(ry.value);
        if (y.length === 4 && !rm.value) rm.value = '01';
        rv.value = y.length === 4 && rm.value ? y + '-' + rm.value : '';
        var a = new Date().getFullYear() - parseInt(y, 10);
        age.textContent = y.length === 4 && a >= 0 ? (a === 0 ? 'Véhicule de l\'année' : a + ' an' + (a > 1 ? 's' : '')) : ' ';
        if (init !== true) changed();
      };
      ry.addEventListener('input', syncReg); rm.addEventListener('change', syncReg); syncReg(true);
    }

    // Propriétaires : boutons − / +
    $$('[data-stepper]', cf).forEach(function (st) {
      var f = $('input', st);
      st.addEventListener('click', function (e) {
        var b = e.target.closest('[data-step]'); if (!b) return;
        var n = Math.max(0, Math.min(20, (parseInt(f.value, 10) || 0) + parseInt(b.getAttribute('data-step'), 10)));
        f.value = n; changed();
      });
    });

    // Validation douce avant envoi
    cf.addEventListener('submit', function (e) {
      var miss = !makeInput.value.trim() ? makeInput : (!modelInput.value.trim() ? modelInput : null);
      if (!miss) return;
      e.preventDefault();
      if (miss === makeInput) { makeFree.hidden = false; $('#cf-make-other', cf).checked = true; }
      else { modelWrap.hidden = false; modelFree.hidden = false; }
      miss.setAttribute('aria-invalid', 'true');
      miss.focus();
      miss.closest('fieldset').scrollIntoView({ block: 'center' });
    });

  }

  /* ---------------- Double authentification : QR code (généré ici, le secret ne sort pas du navigateur) ---------------- */
  var qrBox = $('[data-qr]');
  if (qrBox && window.qrcode) {
    var qr = window.qrcode(0, 'M');
    qr.addData(qrBox.getAttribute('data-qr'));
    qr.make();
    qrBox.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 3, scalable: true });
  }
  $$('[data-copy-text]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-copy-text'), label = b.textContent;
      var ok = function () { b.textContent = '✓ Copié'; setTimeout(function () { b.textContent = label; }, 2000); };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(ok); else { var ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove(); ok(); }
    });
  });

  /* ---------------- Liste des véhicules ---------------- */
  var cars = $('[data-cars]');
  if (cars) {
    var saving = $('[data-saving]');
    var busy = function (p) { saving.hidden = false; return p.then(function (r) { saving.hidden = true; if (!r.ok) alert(r.message || 'Erreur lors de l\'enregistrement.'); return r; }); };
    var saveOrder = function () { busy(api('/admin/api/cars/reorder/', { ids: $$('[data-id]', cars).map(function (li) { return li.getAttribute('data-id'); }) })); };
    var filter = 'all';

    $('[data-car-filters]').addEventListener('click', function (e) {
      var b = e.target.closest('[data-filter]');
      if (!b) return;
      filter = b.getAttribute('data-filter');
      $$('[data-filter]').forEach(function (x) { x.classList.toggle('on', x === b); });
      $$('[data-id]', cars).forEach(function (li) { li.hidden = filter !== 'all' && li.getAttribute('data-status') !== filter; });
      $$('[data-car-move]', cars).forEach(function (x) { x.disabled = filter !== 'all'; });
    });

    cars.addEventListener('click', function (e) {
      var li = e.target.closest('[data-id]');
      if (!li) return;
      var mv = e.target.closest('[data-car-move]');
      if (mv) {
        if (mv.getAttribute('data-car-move') === '-1' && li.previousElementSibling) cars.insertBefore(li, li.previousElementSibling);
        else if (mv.getAttribute('data-car-move') === '1' && li.nextElementSibling) cars.insertBefore(li.nextElementSibling, li);
        else return;
        saveOrder();
      }
      var wrap = e.target.closest('[data-confirm-wrap]');
      if (wrap && e.target.closest('[data-confirm]')) { $('[data-confirm]', wrap).hidden = true; $('.adm-confirm', wrap).hidden = false; }
      if (wrap && e.target.closest('[data-confirm-cancel]')) { $('[data-confirm]', wrap).hidden = false; $('.adm-confirm', wrap).hidden = true; }
      if (e.target.closest('[data-car-delete]')) {
        busy(api('/admin/api/cars/delete/', { id: li.getAttribute('data-id') })).then(function (r) { if (r.ok) li.remove(); });
      }
    });
    cars.addEventListener('change', function (e) {
      var sel = e.target.closest('[data-car-status]');
      if (!sel) return;
      var li = sel.closest('[data-id]');
      busy(api('/admin/api/cars/status/', { id: li.getAttribute('data-id'), status: sel.value })).then(function (r) {
        if (!r.ok) return;
        li.setAttribute('data-status', sel.value);
        li.className = 'adm-car status-' + sel.value;
        sel.className = 'adm-status ' + sel.value;
        var view = $('[data-car-view]', li); if (view) view.hidden = sel.value === 'draft' || sel.value === 'disabled' || sel.value === 'invisible';
        var badge = $('.adm-badge-disabled', li); if (badge && sel.value !== 'disabled') badge.remove();
      });
    });
  }

  /* ---------------- Import AutoScout24 : une annonce par requête ---------------- */
  var as24 = $('[data-as24-import]');
  if (as24) {
    as24.addEventListener('submit', function (e) {
      e.preventDefault();
      var boxes = Array.prototype.filter.call(as24.querySelectorAll('input[name="ids[]"]'), function (b) { return b.checked && !b.disabled; });
      var go = $('[data-as24-go]', as24), progress = $('[data-as24-progress]', as24);
      if (!boxes.length) { progress.textContent = 'Cochez au moins une annonce.'; return; }
      go.disabled = true;
      var done = 0, ok = 0;
      var next = function () {
        if (done >= boxes.length) {
          go.disabled = false;
          progress.innerHTML = ok + ' véhicule' + (ok > 1 ? 's' : '') + ' importé' + (ok > 1 ? 's' : '') + ' (statut « Désactivée »). <a href="/admin/vehicules/">Voir la liste des véhicules</a>';
          return;
        }
        var box = boxes[done], row = box.closest('[data-as24-row]'), state = $('[data-as24-state]', row);
        progress.textContent = 'Import ' + (done + 1) + ' sur ' + boxes.length + '…';
        state.className = 'as24-state is-busy'; state.textContent = 'Import en cours…';
        api('/admin/api/autoscout/import/', { id: box.value }).then(function (r) {
          if (r && r.ok) {
            ok++; box.checked = false; box.disabled = true;
            state.className = 'as24-state is-ok';
            state.innerHTML = '✓ Importé (' + r.photos + ' photo' + (r.photos > 1 ? 's' : '') + ') · <a href="/admin/vehicules/' + r.id + '/">Ouvrir</a>';
          } else {
            state.className = 'as24-state is-err';
            state.textContent = '✗ ' + ((r && r.message) || 'Échec de l\'import');
          }
        }).catch(function () {
          state.className = 'as24-state is-err'; state.textContent = '✗ Erreur réseau';
        }).then(function () { done++; next(); });
      };
      next();
    });
  }

  /* ---------------- Page Images ---------------- */
  var mlist = $('[data-media-list]');
  if (mlist) {
    var msg = $('[data-media-msg]');
    var show = function (ok, text) { msg.className = 'adm-flash ' + (ok ? 'ok' : 'err'); msg.textContent = text; msg.hidden = false; };
    var mdz = $('[data-media-dropzone]'), minput = $('[data-upload-input]', mdz), mbtn = $('[data-upload-btn]', mdz);
    var msend = function (files) {
      uploadFiles(files, function (d, t) { mbtn.disabled = true; mbtn.textContent = 'Envoi ' + d + '/' + t + '…'; }).then(function (r) {
        mbtn.disabled = false; mbtn.textContent = 'Envoyer des images';
        if (r.errors.length) show(false, r.errors.join('\n'));
        if (r.media.length) window.location.reload();
      });
    };
    mbtn.addEventListener('click', function () { minput.click(); });
    minput.addEventListener('change', function () { msend(minput.files); minput.value = ''; });
    mdz.addEventListener('dragover', function (e) { e.preventDefault(); });
    mdz.addEventListener('drop', function (e) { e.preventDefault(); msend(e.dataTransfer.files); });

    mlist.addEventListener('focusout', function (e) {
      var inp = e.target.closest('[data-alt]');
      if (!inp || inp.value === inp.getAttribute('data-initial')) return;
      var card = inp.closest('[data-id]');
      api('/admin/api/media/alt/', { id: card.getAttribute('data-id'), alt: inp.value }).then(function (r) {
        if (r.ok) { inp.setAttribute('data-initial', inp.value); show(true, 'Texte alternatif enregistré.'); }
      });
    });
    mlist.addEventListener('click', function (e) {
      if (!e.target.closest('[data-media-delete]')) return;
      var card = e.target.closest('[data-id]');
      if (!window.confirm('Supprimer définitivement cette image ?')) return;
      api('/admin/api/media/delete/', { id: card.getAttribute('data-id') }).then(function (r) {
        if (r.ok) { card.remove(); show(true, 'Image supprimée.'); } else show(false, r.message || 'Suppression impossible.');
      });
    });
  }
})();

/* Page « Partager » d'une annonce : copie du texte, fenêtre Facebook, téléchargement des photos */
(function () {
  'use strict';
  var copy = document.querySelector('[data-copy]');
  if (copy) copy.addEventListener('click', function () {
    var ta = document.querySelector(copy.getAttribute('data-copy'));
    var done = document.querySelector('[data-copy-done]');
    var ok = function () { if (done) { done.hidden = false; setTimeout(function () { done.hidden = true; }, 2500); } };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(ta.value).then(ok);
    else { ta.select(); document.execCommand('copy'); ok(); }
  });
  var pop = document.querySelector('[data-share-popup]');
  if (pop) pop.addEventListener('click', function (e) {
    e.preventDefault();
    window.open(pop.href, 'fbshare', 'width=640,height=620,noopener');
  });
  var all = document.querySelector('[data-download-all]');
  if (all) all.addEventListener('click', function () {
    Array.prototype.forEach.call(document.querySelectorAll('[data-photo]'), function (a, i) { setTimeout(function () { a.click(); }, i * 400); });
  });
})();
