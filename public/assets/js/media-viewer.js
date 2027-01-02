(function () {
  'use strict';
  var PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
  var WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  var ICON = {
    play: 'M8 5v14l11-7z', pause: 'M6 5h4v14H6zm8 0h4v14h-4z', back: 'M11 6l-8 6 8 6zm10 0l-8 6 8 6z', fwd: 'M13 6l8 6-8 6zM3 6l8 6-8 6z',
    vol: 'M3 9v6h4l5 5V4L7 9zm13.5 3a4 4 0 00-2.5-3.7v7.4a4 4 0 002.5-3.7z', mute: 'M3 9v6h4l5 5V4L7 9zm12 0l6 6m0-6l-6 6',
    full: 'M4 9V4h5v2H6v3zm11-5h5v5h-2V6h-3zM4 15h2v3h3v2H4zm14 0h2v5h-5v-2h3z', repeat: 'M7 7h10v3l4-4-4-4v3H5v6h2zm10 10H7v-3l-4 4 4 4v-3h12v-6h-2z',
    prev: 'M6 5h2v14H6zm3 7l10 7V5z', next: 'M16 5h2v14h-2zM5 5v14l10-7z'
  };
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
  function svg(name) { return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor" stroke="currentColor" stroke-width="' + (name === 'mute' ? 2 : 0) + '"><path d="' + ICON[name] + '"/></svg>'; }
  function btn(icon, label, fn, text) { var b = el('button', 'ssp-btn'); b.type = 'button'; if (icon) b.innerHTML = svg(icon); else b.textContent = text; b.title = label; b.setAttribute('aria-label', label); b.addEventListener('click', fn); return b; }
  function range(cls, label, max) { var r = el('input', cls); r.type = 'range'; r.min = 0; r.max = max; r.step = 'any'; r.value = 0; r.setAttribute('aria-label', label); return r; }
  function clock(v) { if (!isFinite(v)) return '0:00'; v = Math.floor(v); var h = Math.floor(v / 3600), m = Math.floor(v % 3600 / 60), s = String(v % 60).padStart(2, '0'); return h ? h + ':' + String(m).padStart(2, '0') + ':' + s : m + ':' + s; }
  function store(key, value) { try { if (value === undefined) return localStorage.getItem(key); localStorage.setItem(key, value); } catch (e) { return null; } }
  function watermark(host, text) { if (text) host.appendChild(el('span', 'ssp-watermark', text)); }

  function player(root, isVideo) {
    var media = root.querySelector('video, audio'), status = root.querySelector('[data-viewer-status]');
    var tracks = JSON.parse(root.dataset.tracks || '[]'), src = root.dataset.src, next = root.dataset.next;
    var at = Math.max(0, tracks.findIndex(function (t) { return t.src === src; }));
    var key = function () { return 'ssp-pos:' + root.dataset.user + ':' + media.getAttribute('src'); };
    var shell = el('div', isVideo ? 'ssp-video' : 'ssp-audio'); shell.tabIndex = 0;
    var bar = el('div', 'ssp-controls'), row = el('div', 'ssp-row');
    var seek = range('ssp-seek', 'Seek', 1000), tip = el('span', 'ssp-tip'), track = el('div', 'ssp-track');
    var now = el('span', 'ssp-time', '0:00'), total = el('span', 'ssp-time', '0:00');
    var title = el('strong', 'ssp-title', tracks.length ? tracks[at].title : root.dataset.title);
    function toggle() { if (media.paused) media.play().catch(function () { status.textContent = 'Press play again to start.'; }); else media.pause(); }
    function skip(s) { if (isFinite(media.duration)) media.currentTime = Math.max(0, Math.min(media.duration, media.currentTime + s)); }
    var play = btn('play', 'Play', toggle);
    var back = btn('back', 'Back 10 seconds', function () { skip(-10); }), fwd = btn('fwd', 'Forward 10 seconds', function () { skip(10); });
    var mute = btn('vol', 'Mute', function () { media.muted = !media.muted; });
    var vol = range('ssp-vol', 'Volume', 1);
    var rate = Number(store('ssp-speed')) || 1;
    var speed = el('div', 'ssp-speed'), menu = el('div', 'ssp-menu'); menu.hidden = true;
    var trigger = btn(null, 'Playback speed', function () { menu.hidden = !menu.hidden; trigger.setAttribute('aria-expanded', !menu.hidden); }, rate + '×');
    trigger.setAttribute('aria-expanded', 'false');
    function close() { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); }
    function setRate(r) {
      rate = r; media.defaultPlaybackRate = media.playbackRate = r; trigger.textContent = r + '×'; store('ssp-speed', r);
      Array.prototype.forEach.call(menu.children, function (o) { o.setAttribute('aria-pressed', Number(o.dataset.rate) === r); });
    }
    [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2].forEach(function (r) { var o = btn(null, r + ' times speed', function () { setRate(r); close(); trigger.focus(); }, r + '×'); o.dataset.rate = r; menu.appendChild(o); });
    speed.append(trigger, menu); setRate(rate);
    document.addEventListener('pointerdown', function (e) { if (!speed.contains(e.target)) close(); });
    speed.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); trigger.focus(); } });
    var savedVol = parseFloat(store('ssp-volume')); if (savedVol >= 0 && savedVol <= 1) media.volume = savedVol; vol.value = media.volume;
    track.append(seek, tip);
    function full() {
      if (document.fullscreenElement) document.exitFullscreen();
      else if (shell.requestFullscreen) shell.requestFullscreen();
      else if (media.webkitEnterFullscreen) media.webkitEnterFullscreen();
    }
    var list = null;
    function load(i) {
      if (i < 0 || i >= tracks.length) return;
      at = i; media.src = tracks[i].src; media.playbackRate = rate; title.textContent = tracks[i].title;
      Array.prototype.forEach.call(list.children, function (li, n) { li.classList.toggle('is-on', n === i); });
      session(); media.play().catch(function () {});
    }
    function session() {
      if (!('mediaSession' in navigator)) return;
      navigator.mediaSession.metadata = new MediaMetadata({ title: title.textContent, artist: root.dataset.subtitle });
      [['play', toggle], ['pause', toggle], ['seekbackward', function () { skip(-10); }], ['seekforward', function () { skip(10); }], ['previoustrack', tracks.length > 1 ? function () { load(at - 1); } : null], ['nexttrack', tracks.length > 1 ? function () { load(at + 1); } : null]].forEach(function (a) { try { navigator.mediaSession.setActionHandler(a[0], a[1]); } catch (e) {} });
    }
    var upNext = null;
    if (next) { upNext = el('a', 'ssp-upnext', 'Next lesson'); upNext.href = next; upNext.hidden = true; }
    if (isVideo) {
      var spin = el('span', 'ssp-spinner'), big = btn('play', 'Play', toggle); big.classList.add('ssp-big');
      row.append(play, back, fwd, mute, vol, now, el('span', 'ssp-time', '/'), total, title, speed, btn('full', 'Full screen', full));
      bar.append(track, row);
      shell.append(media, spin, big, bar);
      if (upNext) shell.appendChild(upNext);
      watermark(shell, root.dataset.watermark);
      var idle, wake = function () { shell.classList.remove('is-idle'); clearTimeout(idle); idle = setTimeout(function () { if (!media.paused) shell.classList.add('is-idle'); }, 2500); };
      ['pointermove', 'pointerdown', 'keydown', 'focusin'].forEach(function (n) { shell.addEventListener(n, wake); });
      var lastTap = 0;
      media.addEventListener('pointerup', function (e) {
        if (e.pointerType !== 'touch') { toggle(); return; }
        var t = Date.now(), box = media.getBoundingClientRect();
        if (t - lastTap < 300) skip(e.clientX < box.left + box.width / 2 ? -10 : 10);
        lastTap = t;
      });
      media.addEventListener('dblclick', full);
      media.addEventListener('play', wake); media.addEventListener('pause', wake);
    } else {
      var art = el('div', 'ssp-art', '♪'), info = el('div', 'ssp-info'), trans = el('div', 'ssp-row ssp-transport'), times = el('div', 'ssp-row');
      info.append(title, el('span', 'ssp-sub', root.dataset.subtitle));
      var loop = btn('repeat', 'Repeat', function () { media.loop = !media.loop; loop.setAttribute('aria-pressed', media.loop); });
      loop.setAttribute('aria-pressed', 'false');
      var prevT = btn('prev', 'Previous track', function () { load(at - 1); }), nextT = btn('next', 'Next track', function () { load(at + 1); });
      prevT.disabled = nextT.disabled = tracks.length < 2;
      play.classList.add('ssp-main');
      trans.append(loop, prevT, back, play, fwd, nextT);
      times.append(now, track, total);
      row.classList.add('ssp-extras');
      row.append(mute, vol, speed);
      shell.append(art, info, trans, times, row, media);
      if (upNext) shell.appendChild(upNext);
      if (tracks.length > 1) {
        list = el('ol', 'ssp-tracks');
        tracks.forEach(function (t, i) { var li = el('li', i === at ? 'is-on' : ''), b = el('button', '', t.title); b.type = 'button'; b.addEventListener('click', function () { load(i); }); li.appendChild(b); list.appendChild(li); });
        shell.appendChild(list);
      }
    }
    root.insertBefore(shell, status);
    media.controls = false;
    function paint() {
      var d = media.duration, p = isFinite(d) && d > 0 ? media.currentTime / d * 100 : 0, b = 0;
      for (var i = 0; i < media.buffered.length; i++) if (media.buffered.start(i) <= media.currentTime + 1) b = Math.max(b, media.buffered.end(i) / d * 100 || 0);
      seek.style.setProperty('--p', p + '%'); seek.style.setProperty('--b', Math.max(p, b) + '%');
      if (!seek.matches(':active')) seek.value = p * 10;
      now.textContent = clock(media.currentTime); total.textContent = clock(d);
      vol.style.setProperty('--p', (media.muted ? 0 : media.volume * 100) + '%');
    }
    ['timeupdate', 'progress', 'durationchange', 'volumechange', 'seeked'].forEach(function (n) { media.addEventListener(n, paint); });
    paint();
    var saved = 0;
    function resume() { var t = parseFloat(store(key())); if (t > 5 && t < media.duration - 10) media.currentTime = t; }
    media.addEventListener('loadedmetadata', resume); if (media.readyState >= 1) resume();
    media.addEventListener('timeupdate', function () { if (Math.abs(media.currentTime - saved) > 5) { saved = media.currentTime; store(key(), saved); } });
    function state() { var on = !media.paused; play.innerHTML = svg(on ? 'pause' : 'play'); play.setAttribute('aria-label', on ? 'Pause' : 'Play'); shell.classList.toggle('is-playing', on); }
    media.addEventListener('play', function () { state(); session(); if (upNext) upNext.hidden = true; });
    media.addEventListener('pause', function () { state(); store(key(), media.currentTime); });
    media.addEventListener('ended', function () { store(key(), 0); if (at < tracks.length - 1 && list) load(at + 1); else if (upNext) upNext.hidden = false; });
    media.addEventListener('volumechange', function () { mute.innerHTML = svg(media.muted || !media.volume ? 'mute' : 'vol'); vol.value = media.muted ? 0 : media.volume; store('ssp-volume', media.volume); });
    media.addEventListener('waiting', function () { shell.classList.add('is-buffering'); });
    ['playing', 'canplay', 'pause', 'error'].forEach(function (n) { media.addEventListener(n, function () { shell.classList.remove('is-buffering'); }); });
    media.addEventListener('playing', function () { status.textContent = ''; });
    function failed() {
      status.textContent = 'This file could not be played. Your access may have expired, or the browser does not support this format. ';
      var again = el('button', 'btn btn-sm', 'Try again'); again.type = 'button';
      again.addEventListener('click', function () { status.textContent = ''; media.load(); }); status.appendChild(again);
    }
    media.addEventListener('error', failed); if (media.error) failed();
    seek.addEventListener('input', function () { if (isFinite(media.duration)) media.currentTime = seek.value / 1000 * media.duration; paint(); });
    seek.addEventListener('pointermove', function (e) { var box = seek.getBoundingClientRect(), f = Math.max(0, Math.min(1, (e.clientX - box.left) / box.width)); tip.textContent = clock(f * media.duration); tip.style.left = f * 100 + '%'; });
    vol.addEventListener('input', function () { media.volume = Number(vol.value); media.muted = media.volume === 0; });
    shell.addEventListener('keydown', function (e) {
      if (e.target.matches('select, input') || (e.key === ' ' && e.target.matches('button, a')) || e.ctrlKey || e.metaKey) return;
      var k = e.key.toLowerCase(), done = true;
      if (k === ' ' || k === 'k') toggle();
      else if (k === 'arrowleft' || k === 'j') skip(-10);
      else if (k === 'arrowright' || k === 'l') skip(10);
      else if (k === 'arrowup') media.volume = Math.min(1, media.volume + 0.1);
      else if (k === 'arrowdown') media.volume = Math.max(0, media.volume - 0.1);
      else if (k === 'm') media.muted = !media.muted;
      else if (k === 'f' && isVideo) full();
      else if (/^[0-9]$/.test(k) && isFinite(media.duration)) media.currentTime = media.duration * k / 10;
      else done = false;
      if (done) e.preventDefault();
    });
  }

  function loadPdf() {
    if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
    return new Promise(function (ok, fail) { var s = el('script'); s.src = PDFJS; s.onload = function () { ok(window.pdfjsLib); }; s.onerror = fail; document.head.appendChild(s); });
  }

  function pdfViewer(root) {
    var status = root.querySelector('[data-viewer-status]'), pdf, scale = 1, rotation = 0, page = 1, pages = [], thumbs = [], mode = 'width', query = '';
    var tools = el('div', 'ssp-pdf-bar'), body = el('div', 'ssp-pdf-body'), side = el('div', 'ssp-pdf-side'), view = el('div', 'ssp-pdf-view');
    var num = el('input', 'ssp-page'); num.type = 'number'; num.min = 1; num.value = 1; num.setAttribute('aria-label', 'Page number');
    var count = el('span', '', '/ …'), zoom = el('span', 'ssp-zoom', '100%');
    var find = el('input', 'ssp-find'); find.type = 'search'; find.placeholder = 'Find in document'; find.setAttribute('aria-label', 'Find in document');
    side.hidden = true; view.tabIndex = 0;
    tools.append(btn(null, 'Page thumbnails', function () { side.hidden = !side.hidden; relayout(); }, '☰'), num, count,
      btn(null, 'Zoom out', function () { setZoom(scale / 1.2); }, '−'), zoom, btn(null, 'Zoom in', function () { setZoom(scale * 1.2); }, '+'),
      btn(null, 'Fit width', function () { mode = 'width'; relayout(); }, 'Fit width'), btn(null, 'Fit page', function () { mode = 'page'; relayout(); }, 'Fit page'),
      btn(null, 'Rotate', function () { rotation = (rotation + 90) % 360; relayout(); }, '⟳'), find,
      btn('full', 'Full screen', function () { if (document.fullscreenElement) document.exitFullscreen(); else if (root.requestFullscreen) root.requestFullscreen(); }));
    body.append(side, view); root.insertBefore(tools, status); root.insertBefore(body, status);
    watermark(root, root.dataset.watermark);
    status.textContent = 'Opening document…';

    function go(n) { if (!pdf) return; n = Math.max(1, Math.min(pdf.numPages, n)); view.scrollTop = pages[n - 1].box.offsetTop - 12; current(n); }
    function current(n) { page = n; if (document.activeElement !== num) num.value = n; thumbs.forEach(function (t, i) { t.classList.toggle('is-on', i === n - 1); }); store('ssp-page:' + root.dataset.user + ':' + root.dataset.src, n); }
    function setZoom(v) { mode = null; scale = Math.max(0.4, Math.min(4, v)); relayout(); }
    function viewport(p, s) { return p.getViewport({ scale: s, rotation: (p.rotate + rotation) % 360 }); }
    function draw(item) {
      if (item.done || item.busy) return;
      item.busy = true;
      var version = item.version;
      pdf.getPage(item.n).then(function (p) {
        if (version !== item.version) return;
        var v = viewport(p, scale), r = Math.min(window.devicePixelRatio || 1, 2), c = el('canvas');
        c.width = v.width * r; c.height = v.height * r;
        item.box.style.width = v.width + 'px'; item.box.style.height = v.height + 'px';
        item.task = p.render({ canvasContext: c.getContext('2d', { alpha: false }), viewport: v, transform: [r, 0, 0, r, 0, 0] });
        return item.task.promise.then(function () {
          if (version !== item.version) return;
          item.box.replaceChildren(c); item.done = true; item.busy = false;
          mark(item, p, v);
        });
      }).catch(function (e) { if (e && e.name !== 'RenderingCancelledException') { item.busy = false; status.textContent = 'Page ' + item.n + ' could not be displayed.'; } });
    }
    function clear(item) { item.version++; if (item.task) item.task.cancel(); item.busy = item.done = false; item.box.replaceChildren(); }
    function mark(item, p, v) {
      item.box.querySelectorAll('.ssp-hit').forEach(function (h) { h.remove(); });
      if (!query) return;
      p.getTextContent().then(function (text) {
        text.items.forEach(function (t) {
          var i = t.str.toLowerCase().indexOf(query);
          if (i < 0) return;
          var x = t.transform[4] + t.width * i / t.str.length, y = t.transform[5], r = v.convertToViewportRectangle([x, y - 2, x + t.width * query.length / t.str.length, y + t.height]);
          var h = el('span', 'ssp-hit'); h.style.cssText = 'left:' + Math.min(r[0], r[2]) + 'px;top:' + Math.min(r[1], r[3]) + 'px;width:' + Math.abs(r[2] - r[0]) + 'px;height:' + Math.abs(r[3] - r[1]) + 'px';
          item.box.appendChild(h);
        });
      });
    }
    function relayout() {
      if (!pdf) return;
      var keep = page;
      pdf.getPage(1).then(function (p) {
        var base = viewport(p, 1), w = (view.clientWidth - 32) / base.width;
        if (mode) scale = Math.max(0.4, Math.min(mode === 'width' ? 2 : 4, mode === 'width' ? w : Math.min(w, (view.clientHeight - 32) / base.height)));
        var v = viewport(p, scale);
        zoom.textContent = Math.round(scale * 100) + '%';
        pages.forEach(function (item) { clear(item); item.box.style.width = v.width + 'px'; item.box.style.height = v.height + 'px'; });
        go(keep); visible();
      });
    }
    function visible() {
      var top = view.scrollTop, bottom = top + view.clientHeight, first = 0;
      pages.forEach(function (item) {
        var a = item.box.offsetTop, b = a + item.box.offsetHeight;
        if (b > top - view.clientHeight && a < bottom + view.clientHeight) draw(item);
        else if (item.done || item.busy) clear(item);
        if (!first && b > top + view.clientHeight / 3) first = item.n;
      });
      if (first && first !== page) current(first);
    }
    function search() {
      query = find.value.trim().toLowerCase();
      var wanted = query, n = page, tried = 0;
      pages.forEach(clear);
      if (!query || !pdf) { status.textContent = ''; visible(); return; }
      (function step() {
        if (wanted !== query) return;
        if (tried++ >= pdf.numPages) { status.textContent = 'No match for "' + find.value + '".'; visible(); return; }
        status.textContent = 'Searching page ' + n + '…';
        pdf.getPage(n).then(function (p) { return p.getTextContent(); }).then(function (t) {
          if (t.items.some(function (i) { return i.str.toLowerCase().indexOf(wanted) > -1; })) { status.textContent = 'Found on page ' + n + '. Press Enter for the next match.'; go(n); visible(); return; }
          n = n % pdf.numPages + 1; step();
        });
      })();
    }

    loadPdf().then(function (lib) {
      lib.GlobalWorkerOptions.workerSrc = WORKER;
      var task = lib.getDocument({ url: root.dataset.src, withCredentials: true, disableAutoFetch: true, disableStream: true, rangeChunkSize: 524288, isEvalSupported: false });
      task.onProgress = function (p) { if (p.total && !pdf) status.textContent = 'Loading ' + Math.min(100, Math.round(p.loaded / p.total * 100)) + '%'; };
      return task.promise;
    }).then(function (doc) {
      pdf = doc; count.textContent = '/ ' + doc.numPages; num.max = doc.numPages; status.textContent = '';
      for (var n = 1; n <= doc.numPages; n++) {
        var box = el('div', 'ssp-pdf-page'); view.appendChild(box); pages.push({ n: n, box: box, version: 0 });
        var t = btn(null, 'Go to page ' + n, go.bind(null, n), String(n)); t.className = 'ssp-thumb'; side.appendChild(t); thumbs.push(t);
      }
      var lazy = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          lazy.unobserve(entry.target);
          var i = thumbs.indexOf(entry.target);
          pdf.getPage(i + 1).then(function (p) { var v = viewport(p, 110 / viewport(p, 1).width), c = el('canvas'); c.width = v.width; c.height = v.height; entry.target.prepend(c); p.render({ canvasContext: c.getContext('2d'), viewport: v }); });
        });
      }, { root: side });
      thumbs.forEach(function (t) { lazy.observe(t); });
      page = Math.max(1, Math.min(doc.numPages, parseInt(store('ssp-page:' + root.dataset.user + ':' + root.dataset.src), 10) || 1));
      relayout();
    }).catch(function () { status.textContent = 'This document could not be opened. It may be damaged, password-protected, or your access may have expired.'; });

    var frame = 0, width = window.innerWidth;
    view.addEventListener('scroll', function () { cancelAnimationFrame(frame); frame = requestAnimationFrame(visible); });
    window.addEventListener('resize', function () { if (window.innerWidth !== width && mode) { width = window.innerWidth; relayout(); } });
    document.addEventListener('fullscreenchange', function () { setTimeout(relayout, 100); });
    view.addEventListener('wheel', function (e) { if (e.ctrlKey) { e.preventDefault(); setZoom(scale * (e.deltaY < 0 ? 1.1 : 0.9)); } }, { passive: false });
    num.addEventListener('change', function () { go(Number(num.value) || 1); });
    find.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      if (find.value.trim().toLowerCase() === query && query && pdf) { go(page % pdf.numPages + 1); }
      search();
    });
  }

  function textViewer(root) {
    var status = root.querySelector('[data-viewer-status]');
    status.textContent = 'Opening document…';
    fetch(root.dataset.src, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
      if (!r.ok) throw new Error();
      return r.text();
    }).then(function (t) { root.querySelector('[data-text-content]').textContent = t; status.textContent = ''; }).catch(function () { status.textContent = 'This document could not be opened.'; });
    watermark(root, root.dataset.watermark);
  }

  function imageViewer(root) {
    var img = root.querySelector('img'), status = root.querySelector('[data-viewer-status]'), scale = 1, tools = el('div', 'ssp-pdf-bar');
    function set(v) { scale = Math.max(0.5, Math.min(4, v)); img.style.transform = 'scale(' + scale + ')'; }
    tools.append(btn(null, 'Zoom out', function () { set(scale - 0.25); }, '−'), btn(null, 'Reset zoom', function () { set(1); }, 'Reset'), btn(null, 'Zoom in', function () { set(scale + 0.25); }, '+'));
    root.insertBefore(tools, status);
    img.addEventListener('error', function () { status.textContent = 'This image could not be displayed.'; });
    watermark(root, root.dataset.watermark);
  }

  var viewers = document.querySelectorAll('[data-ssp-viewer]');
  viewers.forEach(function (root) {
    if (root.dataset.ready) return;
    root.dataset.ready = '1';
    root.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    root.addEventListener('dragstart', function (e) { e.preventDefault(); });
    var type = root.dataset.viewer;
    if (type === 'video' || type === 'audio') player(root, type === 'video');
    else if (type === 'pdf') pdfViewer(root);
    else if (type === 'text') textViewer(root);
    else imageViewer(root);
  });
  if (viewers.length) document.addEventListener('keydown', function (e) {
    var k = e.key.toLowerCase();
    if ((e.ctrlKey || e.metaKey) && (k === 's' || k === 'p')) e.preventDefault();
  });
})();
