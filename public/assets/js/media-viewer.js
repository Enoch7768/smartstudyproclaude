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
      script.src = PDFJS;
      script.onload = function () { if (window.pdfjsLib) resolve(window.pdfjsLib); else reject(new Error('PDF viewer could not start.')); };
      script.onerror = function () { reject(new Error('PDF viewer library could not be loaded.')); };
      document.head.appendChild(script);
    });
    return pdfPromise;
  }
  function button(label, title, action) {
    var el = document.createElement('button'); el.type = 'button'; el.className = 'ssp-viewer-btn'; el.textContent = label; el.title = title; el.setAttribute('aria-label', title); el.addEventListener('click', action); return el;
  }
  function formatTime(value) {
    if (!isFinite(value)) return '0:00';
    var n = Math.max(0, Math.floor(value)); return Math.floor(n / 60) + ':' + String(n % 60).padStart(2, '0');
  }
  function initVideo(root) {
    var media = root.querySelector('video, audio'); if (!media) return;
    media.controls = false; media.removeAttribute('controls');
    var bar = root.querySelector('[data-viewer-controls]');
    var play = button('Play', 'Play or pause', function () { if (media.paused) media.play().catch(function () {}); else media.pause(); });
    var current = document.createElement('span'); current.className = 'ssp-viewer-time'; current.textContent = '0:00';
    var seek = document.createElement('input'); seek.type = 'range'; seek.min = '0'; seek.max = '1000'; seek.value = '0'; seek.className = 'ssp-viewer-seek'; seek.setAttribute('aria-label', 'Seek');
    var duration = document.createElement('span'); duration.className = 'ssp-viewer-time'; duration.textContent = '0:00';
    var mute = button('Mute', 'Mute or unmute', function () { media.muted = !media.muted; mute.textContent = media.muted ? 'Unmute' : 'Mute'; });
    var volume = document.createElement('input'); volume.type = 'range'; volume.min = '0'; volume.max = '1'; volume.step = '.05'; volume.value = String(media.volume); volume.className = 'ssp-viewer-volume'; volume.setAttribute('aria-label', 'Volume');
    var back = button('−10s', 'Back 10 seconds', function () { media.currentTime = Math.max(0, media.currentTime - 10); });
    var forward = button('+10s', 'Forward 10 seconds', function () { if (isFinite(media.duration)) media.currentTime = Math.min(media.duration, media.currentTime + 10); });
    var speed = document.createElement('select'); speed.className = 'ssp-viewer-speed'; speed.setAttribute('aria-label', 'Playback speed');
    [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2].forEach(function (rate) { var option = document.createElement('option'); option.value = String(rate); option.textContent = rate + '×'; if (rate === 1) option.selected = true; speed.appendChild(option); });
    speed.addEventListener('change', function () { media.playbackRate = Number(speed.value); });
    var fullscreen = button('Full screen', 'Enter full screen', function () { var target = root.querySelector('.ssp-viewer-screen') || root; if (target.requestFullscreen) target.requestFullscreen(); });
    bar.replaceChildren(play, back, current, seek, duration, forward, mute, volume, speed, fullscreen);
    media.addEventListener('loadedmetadata', function () { duration.textContent = formatTime(media.duration); });
    media.addEventListener('timeupdate', function () { current.textContent = formatTime(media.currentTime); if (isFinite(media.duration) && media.duration > 0 && !seek.matches(':active')) seek.value = String(Math.round(media.currentTime / media.duration * 1000)); });
    media.addEventListener('play', function () { play.textContent = 'Pause'; });
    media.addEventListener('pause', function () { play.textContent = 'Play'; });
    seek.addEventListener('input', function () { if (isFinite(media.duration)) media.currentTime = Number(seek.value) / 1000 * media.duration; });
    volume.addEventListener('input', function () { media.volume = Number(volume.value); media.muted = media.volume === 0; });
    media.addEventListener('error', function () { var note = root.querySelector('[data-viewer-status]'); if (note) note.textContent = 'This media format or codec is not supported by this browser, or the protected stream could not be reached.'; });
    media.addEventListener('waiting', function () { var note = root.querySelector('[data-viewer-status]'); if (note) note.textContent = 'Buffering…'; });
    media.addEventListener('playing', function () { var note = root.querySelector('[data-viewer-status]'); if (note) note.textContent = ''; });
    media.addEventListener('ended', function () { play.textContent = 'Replay'; });
    media.addEventListener('keydown', function (event) { if (event.target !== media) return; if (event.key === 'ArrowLeft') { event.preventDefault(); media.currentTime = Math.max(0, media.currentTime - 10); } else if (event.key === 'ArrowRight') { event.preventDefault(); if (isFinite(media.duration)) media.currentTime = Math.min(media.duration, media.currentTime + 10); } else if (event.key === ' ') { event.preventDefault(); if (media.paused) media.play().catch(function () {}); else media.pause(); } });
  }
  function initPdf(root) {
    var src = root.getAttribute('data-src'), canvas = root.querySelector('canvas'), status = root.querySelector('[data-viewer-status]'), pageLabel = root.querySelector('[data-page-label]'), pageInput = root.querySelector('[data-page-input]'), zoomLabel = root.querySelector('[data-zoom-label]');
    var pdf = null, page = 1, scale = 1.15, task = null, serial = 0;
    function render() {
      if (!pdf) return; var ticket = ++serial; if (task && task.cancel) task.cancel();
      status.textContent = 'Rendering page ' + page + '…';
      pdf.getPage(page).then(function (p) {
        if (ticket !== serial) return;
        var viewport = p.getViewport({ scale: scale });
        var ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(viewport.width * ratio); canvas.height = Math.floor(viewport.height * ratio);
        canvas.style.width = Math.floor(viewport.width) + 'px'; canvas.style.height = Math.floor(viewport.height) + 'px';
        var ctx = canvas.getContext('2d'); ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        task = p.render({ canvasContext: ctx, viewport: viewport });
        return task.promise;
      }).then(function () { if (ticket !== serial) return; status.textContent = ''; pageLabel.textContent = 'of ' + pdf.numPages; pageInput.value = String(page); zoomLabel.textContent = Math.round(scale * 100) + '%'; }).catch(function (err) { if (err && err.name !== 'RenderingCancelledException') status.textContent = 'Unable to render this page.'; });
    }
    loadPdf().then(function (lib) {
      lib.GlobalWorkerOptions.workerSrc = WORKER;
      return lib.getDocument({ url: src, withCredentials: true, disableAutoFetch: true, disableStream: false }).promise;
    }).then(function (doc) {
      pdf = doc; pageInput.max = String(pdf.numPages); pageLabel.textContent = 'of ' + pdf.numPages; render();
    }).catch(function () { status.textContent = 'This PDF could not be opened. Refresh the page or contact support.'; });
    root.querySelector('[data-page-prev]').addEventListener('click', function () { if (pdf && page > 1) { page--; pageInput.value = page; render(); } });
    root.querySelector('[data-page-next]').addEventListener('click', function () { if (pdf && page < pdf.numPages) { page++; pageInput.value = page; render(); } });
    pageInput.addEventListener('change', function () { if (!pdf) return; page = Math.max(1, Math.min(pdf.numPages, Number(pageInput.value) || 1)); pageInput.value = page; render(); });
    root.querySelector('[data-zoom-out]').addEventListener('click', function () { scale = Math.max(.5, scale - .15); render(); });
    root.querySelector('[data-zoom-in]').addEventListener('click', function () { scale = Math.min(2.5, scale + .15); render(); });
    root.querySelector('[data-zoom-fit]').addEventListener('click', function () { scale = 1.15; render(); });
  }
  function initText(root) {
    var status = root.querySelector('[data-viewer-status]'), content = root.querySelector('[data-text-content]');
    fetch(root.getAttribute('data-src'), { credentials: 'same-origin', cache: 'no-store' }).then(function (response) { if (!response.ok) throw new Error('Could not load this document.'); return response.text(); }).then(function (text) {
      content.textContent = text; status.textContent = '';
    }).catch(function () { status.textContent = 'This document could not be opened.'; });
  }
  function initImage(root) {
    var img = root.querySelector('img'), scale = 1, label = root.querySelector('[data-zoom-label]');
    img.addEventListener('error', function () { var note = root.querySelector('[data-viewer-status]'); if (note) note.textContent = 'This image format is not supported by this browser, or the protected image could not be loaded.'; });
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