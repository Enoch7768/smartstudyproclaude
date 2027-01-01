(function () {
  'use strict';
  var PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
  var WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  var pdfPromise = null;

  function loadPdf() {
    if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
    if (pdfPromise) return pdfPromise;
    pdfPromise = new Promise(function (resolve, reject) {
      var script = document.createElement('script');
      script.src = PDFJS; script.async = true;
      script.onload = function () { window.pdfjsLib ? resolve(window.pdfjsLib) : reject(new Error('PDF engine unavailable')); };
      script.onerror = function () { reject(new Error('PDF engine download failed')); };
      document.head.appendChild(script);
    });
    return pdfPromise;
  }
  function makeButton(label, title, className, action) {
    var b = document.createElement('button'); b.type = 'button'; b.textContent = label;
    b.className = className || 'ssp-viewer-btn'; b.title = title; b.setAttribute('aria-label', title);
    b.addEventListener('click', action); return b;
  }
  function time(value) {
    if (!isFinite(value)) return '0:00';
    var s = Math.max(0, Math.floor(value));
    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  }
  function fullscreen(el) {
    if (document.fullscreenElement) { document.exitFullscreen().catch(function () {}); return; }
    if (el.requestFullscreen) el.requestFullscreen().catch(function () {});
  }

  function initVideo(root) {
    var media = root.querySelector('video, audio'), bar = root.querySelector('[data-viewer-controls]');
    var status = root.querySelector('[data-viewer-status]');
    if (!media || !bar) return;
    media.controls = true;
    try {
      root.classList.add('ssp-player-ready');
      var isVideo = media.tagName === 'VIDEO';
      var overlay = document.createElement('button');
      overlay.type = 'button'; overlay.className = 'ssp-player-center';
      overlay.setAttribute('aria-label', 'Play video'); overlay.innerHTML = '<span aria-hidden="true">▶</span>';
      if (isVideo) root.querySelector('.ssp-viewer-screen').appendChild(overlay);

      var play = makeButton('▶', 'Play', 'ssp-player-control ssp-player-play', toggle);
      var skipBack = makeButton('↶ 10', 'Back 10 seconds', 'ssp-player-control', function () { media.currentTime = Math.max(0, media.currentTime - 10); });
      var skipForward = makeButton('10 ↷', 'Forward 10 seconds', 'ssp-player-control', function () { if (isFinite(media.duration)) media.currentTime = Math.min(media.duration, media.currentTime + 10); });
      var current = document.createElement('span'); current.className = 'ssp-player-time'; current.textContent = '0:00';
      var duration = document.createElement('span'); duration.className = 'ssp-player-time'; duration.textContent = '0:00';
      var seekWrap = document.createElement('div'); seekWrap.className = 'ssp-player-seek-wrap';
      var seek = document.createElement('input'); seek.type = 'range'; seek.min = '0'; seek.max = '1000'; seek.value = '0';
      seek.className = 'ssp-player-seek'; seek.setAttribute('aria-label', 'Video progress');
      var preview = document.createElement('output'); preview.className = 'ssp-player-preview'; preview.textContent = '0:00';
      seekWrap.append(seek, preview);
      var mute = makeButton('◖', 'Mute', 'ssp-player-control', function () { media.muted = !media.muted; syncMute(); });
      var volume = document.createElement('input'); volume.type = 'range'; volume.min = '0'; volume.max = '1'; volume.step = '.05'; volume.value = String(media.volume);
      volume.className = 'ssp-player-volume'; volume.setAttribute('aria-label', 'Volume');
      var settings = document.createElement('details'); settings.className = 'ssp-player-settings';
      var settingsToggle = document.createElement('summary'); settingsToggle.textContent = '⚙'; settingsToggle.setAttribute('aria-label', 'Playback settings');
      var settingsMenu = document.createElement('div'); settingsMenu.className = 'ssp-player-settings-menu';
      var speedLabel = document.createElement('label'); speedLabel.textContent = 'Playback speed';
      var speed = document.createElement('select'); speed.setAttribute('aria-label', 'Playback speed');
      [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2].forEach(function (rate) {
        var o = document.createElement('option'); o.value = String(rate); o.textContent = rate + '×';
        if (rate === 1) o.selected = true; speed.appendChild(o);
      });
      speedLabel.appendChild(speed); settingsMenu.appendChild(speedLabel);
      var captionTracks = Array.prototype.slice.call(media.querySelectorAll('track[kind="captions"],track[kind="subtitles"]'));
      if (captionTracks.length) {
        var captionLabel = document.createElement('label'); captionLabel.textContent = 'Subtitles';
        var captions = document.createElement('select'); captions.setAttribute('aria-label', 'Subtitles');
        var off = document.createElement('option'); off.value = '-1'; off.textContent = 'Off'; captions.appendChild(off);
        captionTracks.forEach(function (track, i) {
          var option = document.createElement('option'); option.value = String(i);
          option.textContent = track.label || track.srclang || ('Track ' + (i + 1)); captions.appendChild(option);
        });
        captions.addEventListener('change', function () {
          captionTracks.forEach(function (track, i) { track.track.mode = Number(captions.value) === i ? 'showing' : 'disabled'; });
        });
        captionLabel.appendChild(captions); settingsMenu.appendChild(captionLabel);
      }
      settings.append(settingsToggle, settingsMenu);
      speed.addEventListener('change', function () { media.playbackRate = Number(speed.value); });
      var pip = isVideo && document.pictureInPictureEnabled
        ? makeButton('▣', 'Picture in picture', 'ssp-player-control', function () {
            if (document.pictureInPictureElement) document.exitPictureInPicture().catch(function () {});
            else if (media.requestPictureInPicture) media.requestPictureInPicture().catch(function () {});
          }) : null;
      var full = makeButton('⛶', 'Full screen', 'ssp-player-control', function () { fullscreen(root); });
      var bottom = document.createElement('div'); bottom.className = 'ssp-player-controls';
      bottom.append(seekWrap);
      var row = document.createElement('div'); row.className = 'ssp-player-control-row';
      row.append(play, skipBack, skipForward, current, duration);
      var spacer = document.createElement('span'); spacer.className = 'ssp-player-spacer'; row.append(spacer, mute, volume, settings);
      if (pip) row.append(pip); row.append(full); bottom.append(row);
      bar.replaceChildren(bottom);
      if (isVideo) {
        var poster = media.getAttribute('poster');
        if (poster) root.style.setProperty('--ssp-player-poster', 'url("' + poster.replace(/["\\]/g, '') + '")');
      }
      function syncMute() { mute.textContent = media.muted || media.volume === 0 ? '◖̸' : '◖'; mute.setAttribute('aria-label', media.muted ? 'Unmute' : 'Mute'); }
      function toggle() { if (media.paused) media.play().catch(function () { if (status) status.textContent = 'Playback could not start. Try again.'; }); else media.pause(); }
      function updatePlay() {
        var paused = media.paused; play.textContent = paused ? '▶' : 'Ⅱ';
        play.setAttribute('aria-label', paused ? 'Play' : 'Pause');
        overlay.innerHTML = paused ? '<span aria-hidden="true">▶</span>' : '<span aria-hidden="true">Ⅱ</span>';
        overlay.setAttribute('aria-label', paused ? 'Play video' : 'Pause video');
        root.classList.toggle('ssp-player-paused', paused);
      }
      function reveal() {
        root.classList.add('ssp-controls-visible');
        clearTimeout(root._sspHideTimer);
        if (!media.paused && isVideo) root._sspHideTimer = setTimeout(function () {
          if (!settings.open) root.classList.remove('ssp-controls-visible');
        }, 2600);
      }
      if (isVideo) {
        overlay.addEventListener('click', toggle);
        root.addEventListener('pointermove', reveal);
        root.addEventListener('pointerdown', reveal);
        root.addEventListener('focusin', reveal);
        root.addEventListener('pointerleave', function () {
          if (!media.paused && !settings.open) root.classList.remove('ssp-controls-visible');
        });
        settings.addEventListener('toggle', function () { if (settings.open) reveal(); });
      }
      media.addEventListener('play', function () { updatePlay(); reveal(); });
      media.addEventListener('pause', updatePlay);
      media.addEventListener('ended', updatePlay);
      media.addEventListener('loadedmetadata', function () { duration.textContent = time(media.duration); });
      media.addEventListener('durationchange', function () { duration.textContent = time(media.duration); });
      media.addEventListener('timeupdate', function () {
        current.textContent = time(media.currentTime);
        if (isFinite(media.duration) && media.duration > 0 && !seek.matches(':active')) seek.value = String(Math.round(media.currentTime / media.duration * 1000));
        seek.style.setProperty('--seek-progress', (isFinite(media.duration) && media.duration > 0 ? media.currentTime / media.duration * 100 : 0) + '%');
      });
      seek.addEventListener('input', function () { if (isFinite(media.duration)) media.currentTime = Number(seek.value) / 1000 * media.duration; seek.style.setProperty('--seek-progress', seek.value / 10 + '%'); });
      seek.addEventListener('pointermove', function (event) {
        if (!isFinite(media.duration) || !seek.getBoundingClientRect().width) return;
        var rect = seek.getBoundingClientRect(), ratio = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
        preview.textContent = time(ratio * media.duration); preview.style.left = (ratio * 100) + '%'; preview.hidden = false;
      });
      seek.addEventListener('pointerleave', function () { preview.hidden = true; });
      volume.addEventListener('input', function () { media.volume = Number(volume.value); media.muted = media.volume === 0; syncMute(); });
      media.addEventListener('volumechange', syncMute);
      media.addEventListener('waiting', function () { if (status) status.textContent = 'Buffering…'; root.classList.add('ssp-player-buffering'); });
      media.addEventListener('playing', function () { if (status) status.textContent = ''; root.classList.remove('ssp-player-buffering'); updatePlay(); });
      media.addEventListener('canplay', function () { root.classList.remove('ssp-player-buffering'); });
      media.addEventListener('error', function () { if (status) status.textContent = 'This media could not be played. The format may not be supported, or your access may have expired.'; });
      root.addEventListener('keydown', function (event) {
        if (event.target.matches('button,input,select,textarea,summary')) return;
        var key = event.key.toLowerCase();
        if (key === ' ' || key === 'k') { event.preventDefault(); toggle(); }
        else if (key === 'arrowleft' || key === 'j') { event.preventDefault(); media.currentTime = Math.max(0, media.currentTime - 10); reveal(); }
        else if (key === 'arrowright' || key === 'l') { event.preventDefault(); if (isFinite(media.duration)) media.currentTime = Math.min(media.duration, media.currentTime + 10); reveal(); }
        else if (key === 'arrowup') { event.preventDefault(); media.volume = Math.min(1, media.volume + .05); volume.value = String(media.volume); }
        else if (key === 'arrowdown') { event.preventDefault(); media.volume = Math.max(0, media.volume - .05); volume.value = String(media.volume); }
        else if (key === 'm') { media.muted = !media.muted; syncMute(); }
        else if (key === 'f') { fullscreen(root); }
      });
      root.tabIndex = 0;
      media.controls = false;
      updatePlay(); syncMute();
    } catch (error) {
      media.controls = true;
      if (status) status.textContent = 'Using your browser’s built-in media controls.';
    }
  }

  function initPdf(root) {
    var src = root.getAttribute('data-src'), screen = root.querySelector('[data-pdf-screen]');
    var pagesHost = root.querySelector('[data-pdf-pages]'), status = root.querySelector('[data-viewer-status]');
    var pageInput = root.querySelector('[data-page-input]'), pageLabel = root.querySelector('[data-page-label]');
    var zoomLabel = root.querySelector('[data-zoom-label]'), thumbList = root.querySelector('[data-thumbnail-list]');
    var pdf = null, pageCount = 0, currentPage = 1, scale = 1, rotation = 0, fitMode = 'width', activeQuery = '';
    var pageNodes = new Map(), textCache = new Map(), searchMatches = [], searchIndex = -1, renderQueue = Promise.resolve();
    if (!src || !screen || !pagesHost || !status || !pageInput) return;
    function say(message) { status.textContent = message || ''; }
    function viewportFor(page, value) { return page.getViewport({ scale: value, rotation: (page.rotate + rotation) % 360 }); }
    function calcFit(page) {
      var v = page.getViewport({ scale: 1, rotation: (page.rotate + rotation) % 360 });
      return Math.max(.35, Math.min(2.4, (screen.clientWidth - 54) / v.width));
    }
    function createShell(number) {
      var shell = document.createElement('section'); shell.className = 'ssp-pdf-page'; shell.dataset.page = String(number);
      shell.setAttribute('aria-label', 'Page ' + number);
      var canvas = document.createElement('canvas'); canvas.className = 'ssp-pdf-canvas';
      var text = document.createElement('div'); text.className = 'textLayer ssp-pdf-text-layer';
      shell.append(canvas, text); pagesHost.appendChild(shell);
      var entry = { shell: shell, canvas: canvas, text: text, rendered: false, rendering: null, renderTask: null, viewport: null };
      pageNodes.set(number, entry); return entry;
    }
    function renderPage(number, priority) {
      if (!pdf || number < 1 || number > pageCount) return Promise.resolve();
      var entry = pageNodes.get(number) || createShell(number);
      if (entry.rendered) return Promise.resolve();
      if (entry.rendering) return entry.rendering;
      entry.rendering = pdf.getPage(number).then(function (page) {
        var viewport = viewportFor(page, scale), ratio = Math.min(window.devicePixelRatio || 1, 2);
        entry.viewport = viewport;
        entry.canvas.width = Math.ceil(viewport.width * ratio);
        entry.canvas.height = Math.ceil(viewport.height * ratio);
        entry.canvas.style.width = Math.ceil(viewport.width) + 'px';
        entry.canvas.style.height = Math.ceil(viewport.height) + 'px';
        entry.text.style.width = Math.ceil(viewport.width) + 'px';
        entry.text.style.height = Math.ceil(viewport.height) + 'px';
        entry.text.style.setProperty('--scale-factor', String(viewport.scale));
        var ctx = entry.canvas.getContext('2d', { alpha: false });
        var task = page.render({ canvasContext: ctx, viewport: viewport, transform: ratio !== 1 ? [ratio, 0, 0, ratio, 0, 0] : null });
        entry.renderTask = task;
        return task.promise.then(function () { entry.renderTask = null; return page.getTextContent(); }).then(function (textContent) {
          if (window.pdfjsLib.renderTextLayer) {
            var layer = window.pdfjsLib.renderTextLayer({ textContent: textContent, container: entry.text, viewport: viewport, textDivs: [] });
            return layer.promise || layer;
          }
        }).then(function () {
          entry.rendered = true; entry.rendering = null;
          if (entry.shell.dataset.searchHit === 'true') highlightSearch(entry);
        });
      }).catch(function (error) {
        entry.rendering = null;
        if (error && error.name !== 'RenderingCancelledException') entry.shell.classList.add('ssp-pdf-page-error');
      });
      return entry.rendering;
    }
    function ensureRendered(number) {
      var jobs = [];
      for (var n = Math.max(1, number - 1); n <= Math.min(pageCount, number + 1); n++) jobs.push(renderPage(n, n === number));
      return Promise.all(jobs);
    }
    function setCurrent(number) {
      currentPage = Math.max(1, Math.min(pageCount, number));
      pageInput.value = String(currentPage); pageLabel.textContent = 'of ' + pageCount;
      root.querySelector('[data-page-prev]').disabled = currentPage <= 1;
      root.querySelector('[data-page-next]').disabled = currentPage >= pageCount;
      if (thumbList) thumbList.querySelectorAll('[data-thumb-page]').forEach(function (b) {
        if (Number(b.dataset.thumbPage) === currentPage) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
      });
    }
    function goTo(number) {
      if (!pdf) return;
      number = Math.max(1, Math.min(pageCount, Math.round(number) || 1));
      setCurrent(number);
      var entry = pageNodes.get(number) || createShell(number);
      ensureRendered(number).then(function () { entry.shell.scrollIntoView({ block: 'start', behavior: 'smooth' }); });
    }
    function applyScale(next, mode) {
      scale = Math.max(.35, Math.min(3, next)); fitMode = mode || 'custom';
      zoomLabel.textContent = Math.round(scale * 100) + '%';
      var pending = [];
      pageNodes.forEach(function (entry) {
        entry.rendered = false;
        if (entry.renderTask && entry.renderTask.cancel) entry.renderTask.cancel();
        if (entry.rendering) pending.push(entry.rendering.catch(function () {}));
        entry.text.replaceChildren();
        entry.canvas.width = 0; entry.canvas.height = 0;
      });
      Promise.all(pending).then(function () {
        pageNodes.forEach(function (entry) { entry.rendering = null; entry.renderTask = null; });
        ensureRendered(currentPage);
      });
    }
    function fitWidth() {
      if (!pdf) return;
      pdf.getPage(currentPage).then(function (page) { applyScale(calcFit(page), 'width'); });
    }
    function fitPage() {
      if (!pdf) return;
      pdf.getPage(currentPage).then(function (page) {
        var v = page.getViewport({ scale: 1, rotation: (page.rotate + rotation) % 360 });
        var availableWidth = Math.max(180, screen.clientWidth - 54);
        var availableHeight = Math.max(220, screen.clientHeight - 48);
        applyScale(Math.min(availableWidth / v.width, availableHeight / v.height, 2.4), 'page');
      });
    }
    function buildThumbnails() {
      if (!thumbList) return;
      thumbList.replaceChildren();
      for (var n = 1; n <= pageCount; n++) {
        (function (number) {
          var button = document.createElement('button'); button.type = 'button'; button.className = 'ssp-pdf-thumb';
          button.dataset.thumbPage = String(number); button.innerHTML = '<span class="ssp-pdf-thumb-preview"></span><span>Page ' + number + '</span>';
          button.addEventListener('click', function () { goTo(number); });
          thumbList.appendChild(button);
          if (thumbnailObserver) thumbnailObserver.observe(button);
        })(n);
      }
    }
    function highlightSearch(entry) {
      entry.shell.classList.add('ssp-pdf-search-hit');
      if (!activeQuery) return;
      entry.text.querySelectorAll('span').forEach(function (span) {
        if ((span.textContent || '').toLocaleLowerCase().indexOf(activeQuery) !== -1) span.classList.add('ssp-pdf-text-match');
      });
    }
    function findText(query) {
      query = query.trim().toLocaleLowerCase(); activeQuery = query; searchMatches = []; searchIndex = -1;
      pageNodes.forEach(function (entry) { entry.shell.classList.remove('ssp-pdf-search-hit'); delete entry.shell.dataset.searchHit; entry.text.querySelectorAll('.ssp-pdf-text-match').forEach(function (span) { span.classList.remove('ssp-pdf-text-match'); }); });
      var count = root.querySelector('[data-search-count]');
      if (!query) { count.textContent = ''; pageNodes.forEach(function (entry) { entry.shell.classList.remove('ssp-pdf-search-hit'); delete entry.shell.dataset.searchHit; entry.text.querySelectorAll('.ssp-pdf-text-match').forEach(function (span) { span.classList.remove('ssp-pdf-text-match'); }); }); return; }
      say('Searching document…');
      var jobs = [];
      for (var n = 1; n <= pageCount; n++) jobs.push((function (number) {
        return pdf.getPage(number).then(function (page) { return page.getTextContent(); }).then(function (content) {
          var text = content.items.map(function (item) { return item.str || ''; }).join(' ').toLocaleLowerCase();
          if (text.indexOf(query) !== -1) searchMatches.push(number);
        });
      })(n));
      Promise.all(jobs).then(function () {
        searchMatches = Array.from(new Set(searchMatches)).sort(function (a, b) { return a - b; });
        count.textContent = searchMatches.length ? ' ' + searchMatches.length + ' page(s)' : ' No matches';
        say(searchMatches.length ? '' : 'No matches found.');
        if (searchMatches.length) {
          searchMatches.forEach(function (number) { var entry = pageNodes.get(number); if (entry) { entry.shell.dataset.searchHit = 'true'; if (entry.rendered) highlightSearch(entry); } });
          searchIndex = 0; goTo(searchMatches[0]); count.textContent = ' 1 / ' + searchMatches.length;
        }
      }).catch(function () { say('Search could not be completed.'); });
    }
    var searchTimer;
    var searchInput = root.querySelector('[data-pdf-search]');
    if (searchInput) searchInput.addEventListener('input', function () {
      clearTimeout(searchTimer); searchTimer = setTimeout(function () { findText(searchInput.value); }, 280);
    });
    searchInput.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' || !searchMatches.length) return;
      event.preventDefault();
      searchIndex = (searchIndex + (event.shiftKey ? -1 : 1) + searchMatches.length) % searchMatches.length;
      goTo(searchMatches[searchIndex]);
      root.querySelector('[data-search-count]').textContent = ' ' + (searchIndex + 1) + ' / ' + searchMatches.length;
    });
    var thumbnailObserver = thumbList ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var button = entry.target, number = Number(button.dataset.thumbPage);
        if (button.dataset.thumbnailReady) return;
        button.dataset.thumbnailReady = '1';
        pdf.getPage(number).then(function (page) {
          var v = page.getViewport({ scale: .18 }), canvas = document.createElement('canvas');
          canvas.width = Math.ceil(v.width); canvas.height = Math.ceil(v.height);
          button.querySelector('.ssp-pdf-thumb-preview').appendChild(canvas);
          return page.render({ canvasContext: canvas.getContext('2d'), viewport: v }).promise;
        }).catch(function () {});
        thumbnailObserver.unobserve(button);
      });
    }, { root: thumbList, rootMargin: '180px 0px' }) : null;
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var number = Number(entry.target.dataset.page); setCurrent(number); ensureRendered(number);
        }
      });
    }, { root: screen, rootMargin: '500px 0px', threshold: .01 });

    loadPdf().then(function (lib) {
      if (lib.version && lib.version !== '3.11.174') throw new Error('PDF engine version mismatch');
      lib.GlobalWorkerOptions.workerSrc = WORKER;
      say('Loading protected document…');
      var loading = lib.getDocument({ url: src, withCredentials: true, disableAutoFetch: false, disableStream: false, rangeChunkSize: 65536 });
      loading.onProgress = function (p) { if (p.total) say('Loading document… ' + Math.round(p.loaded / p.total * 100) + '%'); };
      return loading.promise;
    }).then(function (doc) {
      pdf = doc; pageCount = pdf.numPages; pageInput.max = String(pageCount);
      buildThumbnails();
      for (var n = 1; n <= pageCount; n++) { var entry = createShell(n); observer.observe(entry.shell); }
      pdf.getPage(1).then(function (first) { scale = calcFit(first); zoomLabel.textContent = Math.round(scale * 100) + '%'; ensureRendered(1).then(function () { say(''); }); });
    }).catch(function (error) {
      say(/worker/i.test(error.message) ? 'The PDF worker could not start. Check your connection or reload the page.' : 'This PDF could not be opened. It may be damaged, unavailable, or your reading access has expired.');
    });
    root.querySelector('[data-page-prev]').addEventListener('click', function () { goTo(currentPage - 1); });
    root.querySelector('[data-page-next]').addEventListener('click', function () { goTo(currentPage + 1); });
    pageInput.addEventListener('change', function () { goTo(Number(pageInput.value)); });
    root.querySelector('[data-zoom-out]').addEventListener('click', function () { applyScale(scale - .15); });
    root.querySelector('[data-zoom-in]').addEventListener('click', function () { applyScale(scale + .15); });
    root.querySelector('[data-zoom-fit]').addEventListener('click', fitWidth);
    root.querySelector('[data-zoom-page]').addEventListener('click', fitPage);
    root.querySelector('[data-pdf-sidebar]').addEventListener('click', function () { root.classList.toggle('ssp-doc-sidebar-open'); });
    root.querySelector('[data-pdf-rotate]').addEventListener('click', function () { rotation = (rotation + 90) % 360; if (fitMode === 'width') fitWidth(); else applyScale(scale); });
    root.querySelector('[data-pdf-fullscreen]').addEventListener('click', function () { fullscreen(root); });
    screen.addEventListener('keydown', function (event) {
      if (event.target.matches('input')) return;
      if (event.key === 'ArrowDown' || event.key === 'PageDown') { event.preventDefault(); goTo(currentPage + 1); }
      else if (event.key === 'ArrowUp' || event.key === 'PageUp') { event.preventDefault(); goTo(currentPage - 1); }
      else if (event.key === 'Home') { event.preventDefault(); goTo(1); }
      else if (event.key === 'End') { event.preventDefault(); goTo(pageCount); }
      else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'f') { event.preventDefault(); searchInput.focus(); }
      else if ((event.ctrlKey || event.metaKey) && (event.key === '+' || event.key === '=')) { event.preventDefault(); applyScale(scale + .15); }
      else if ((event.ctrlKey || event.metaKey) && event.key === '-') { event.preventDefault(); applyScale(scale - .15); }
    });
    window.addEventListener('resize', function () {
      if (!pdf || fitMode !== 'width') return;
      clearTimeout(root._sspResizeTimer); root._sspResizeTimer = setTimeout(fitWidth, 180);
    });
  }

  function initText(root) {
    var status = root.querySelector('[data-viewer-status]'), content = root.querySelector('[data-text-content]');
    var screen = root.querySelector('.ssp-text-screen');
    fetch(root.getAttribute('data-src'), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (response) { if (!response.ok) throw new Error('Unable to read document'); return response.text(); })
      .then(function (value) {
        content.textContent = value; status.textContent = '';
        var toolbar = document.createElement('div'); toolbar.className = 'ssp-text-toolbar';
        var search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Find in text'; search.setAttribute('aria-label', 'Find in text');
        var wordCount = document.createElement('span'); wordCount.textContent = value.trim() ? value.trim().split(/\s+/).length + ' words' : 'Empty document';
        var copy = makeButton('Copy text', 'Copy document text', 'ssp-viewer-btn', function () {
          navigator.clipboard && navigator.clipboard.writeText(value).then(function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy text'; }, 1600); }).catch(function () { search.focus(); });
        });
        var wrap = document.createElement('label'); wrap.className = 'ssp-text-wrap'; var check = document.createElement('input'); check.type = 'checkbox'; check.checked = true;
        check.addEventListener('change', function () { content.style.whiteSpace = check.checked ? 'pre-wrap' : 'pre'; });
        wrap.append(check, document.createTextNode(' Wrap lines'));
        toolbar.append(search, wordCount, wrap, copy); root.insertBefore(toolbar, screen);
        search.addEventListener('input', function () {
          var term = search.value; content.textContent = value;
          if (!term) return;
          var idx = value.toLocaleLowerCase().indexOf(term.toLocaleLowerCase());
          if (idx >= 0) {
            var before = value.slice(0, idx), match = value.slice(idx, idx + term.length), after = value.slice(idx + term.length);
            content.replaceChildren(document.createTextNode(before));
            var mark = document.createElement('mark'); mark.textContent = match; content.append(mark, document.createTextNode(after));
            mark.scrollIntoView({ block: 'center' });
          }
        });
      }).catch(function () { status.textContent = 'This text document could not be opened. Check your access and try again.'; });
  }
  function initImage(root) {
    var img = root.querySelector('img'), scale = 1, label = root.querySelector('[data-zoom-label]');
    img.addEventListener('error', function () { var note = root.querySelector('[data-viewer-status]'); if (note) note.textContent = 'This image format is not supported by this browser, or access has expired.'; });
    function update() { img.style.transform = 'scale(' + scale + ')'; label.textContent = Math.round(scale * 100) + '%'; }
    root.querySelector('[data-zoom-out]').addEventListener('click', function () { scale = Math.max(.5, scale - .25); update(); });
    root.querySelector('[data-zoom-in]').addEventListener('click', function () { scale = Math.min(4, scale + .25); update(); });
    root.querySelector('[data-zoom-fit]').addEventListener('click', function () { scale = 1; update(); });
  }
  document.querySelectorAll('[data-ssp-viewer]').forEach(function (root) {
    if (root.dataset.viewerReady) return; root.dataset.viewerReady = '1';
    var type = root.getAttribute('data-viewer');
    if (type === 'video' || type === 'audio') initVideo(root);
    else if (type === 'pdf') initPdf(root);
    else if (type === 'text') initText(root);
    else if (type === 'image') initImage(root);
  });
})();