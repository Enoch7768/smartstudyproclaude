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
      script.async = true;
      script.onload = function () {
        if (window.pdfjsLib) resolve(window.pdfjsLib);
        else reject(new Error('The PDF engine loaded without its viewer API.'));
      };
      script.onerror = function () { reject(new Error('The PDF engine could not be downloaded. Check your connection or content blocker.')); };
      document.head.appendChild(script);
    });
    return pdfPromise;
  }

  function button(label, title, action) {
    var el = document.createElement('button');
    el.type = 'button';
    el.className = 'ssp-viewer-btn';
    el.textContent = label;
    el.title = title;
    el.setAttribute('aria-label', title);
    el.addEventListener('click', action);
    return el;
  }

  function formatTime(value) {
    if (!isFinite(value)) return '0:00';
    var n = Math.max(0, Math.floor(value));
    return Math.floor(n / 60) + ':' + String(n % 60).padStart(2, '0');
  }

  function initVideo(root) {
    var media = root.querySelector('video, audio');
    var bar = root.querySelector('[data-viewer-controls]');
    var status = root.querySelector('[data-viewer-status]');
    if (!media || !bar) return;

    // Native controls remain available until every custom control is ready.
    media.controls = true;
    try {
      var play = button('Play', 'Play or pause', function () {
        if (media.paused) media.play().catch(function () { if (status) status.textContent = 'Playback was blocked. Press play again to start.'; });
        else media.pause();
      });
      var back = button('−10s', 'Back 10 seconds', function () { media.currentTime = Math.max(0, media.currentTime - 10); });
      var current = document.createElement('span');
      current.className = 'ssp-viewer-time';
      current.textContent = '0:00';
      var seek = document.createElement('input');
      seek.type = 'range'; seek.min = '0'; seek.max = '1000'; seek.value = '0';
      seek.className = 'ssp-viewer-seek'; seek.setAttribute('aria-label', 'Seek through media');
      var duration = document.createElement('span');
      duration.className = 'ssp-viewer-time'; duration.textContent = '0:00';
      var forward = button('+10s', 'Forward 10 seconds', function () {
        if (isFinite(media.duration)) media.currentTime = Math.min(media.duration, media.currentTime + 10);
      });
      var mute = button('Mute', 'Mute or unmute', function () {
        media.muted = !media.muted; mute.textContent = media.muted ? 'Unmute' : 'Mute';
      });
      var volume = document.createElement('input');
      volume.type = 'range'; volume.min = '0'; volume.max = '1'; volume.step = '.05';
      volume.value = String(media.volume); volume.className = 'ssp-viewer-volume'; volume.setAttribute('aria-label', 'Volume');
      var speed = document.createElement('select');
      speed.className = 'ssp-viewer-speed'; speed.setAttribute('aria-label', 'Playback speed');
      [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2].forEach(function (rate) {
        var option = document.createElement('option');
        option.value = String(rate); option.textContent = rate + '×';
        if (rate === 1) option.selected = true;
        speed.appendChild(option);
      });
      speed.addEventListener('change', function () { media.playbackRate = Number(speed.value); });
      var fullscreen = button('Full screen', 'Enter full screen', function () {
        var target = root.querySelector('.ssp-viewer-screen') || root;
        if (target.requestFullscreen) target.requestFullscreen();
      });

      bar.replaceChildren(play, back, current, seek, duration, forward, mute, volume, speed, fullscreen);
      media.addEventListener('loadedmetadata', function () { duration.textContent = formatTime(media.duration); });
      media.addEventListener('durationchange', function () { duration.textContent = formatTime(media.duration); });
      media.addEventListener('timeupdate', function () {
        current.textContent = formatTime(media.currentTime);
        if (isFinite(media.duration) && media.duration > 0 && !seek.matches(':active')) {
          seek.value = String(Math.round(media.currentTime / media.duration * 1000));
        }
      });
      media.addEventListener('play', function () { play.textContent = 'Pause'; });
      media.addEventListener('pause', function () { play.textContent = media.ended ? 'Replay' : 'Play'; });
      media.addEventListener('ended', function () { play.textContent = 'Replay'; });
      seek.addEventListener('input', function () {
        if (isFinite(media.duration)) media.currentTime = Number(seek.value) / 1000 * media.duration;
      });
      volume.addEventListener('input', function () {
        media.volume = Number(volume.value); media.muted = media.volume === 0;
        mute.textContent = media.muted ? 'Unmute' : 'Mute';
      });
      media.addEventListener('error', function () {
        if (status) status.textContent = 'This file could not be played. The browser may not support its video/audio codec, or your access may have expired.';
      });
      media.addEventListener('waiting', function () { if (status) status.textContent = 'Buffering…'; });
      media.addEventListener('playing', function () { if (status) status.textContent = ''; });
      media.addEventListener('canplay', function () { if (status && media.error === null) status.textContent = ''; });
      media.addEventListener('keydown', function (event) {
        if (event.target !== media) return;
        if (event.key === 'ArrowLeft') { event.preventDefault(); media.currentTime = Math.max(0, media.currentTime - 10); }
        else if (event.key === 'ArrowRight' && isFinite(media.duration)) { event.preventDefault(); media.currentTime = Math.min(media.duration, media.currentTime + 10); }
        else if (event.key === ' ') { event.preventDefault(); if (media.paused) media.play().catch(function () {}); else media.pause(); }
      });
      media.controls = false;
    } catch (error) {
      media.controls = true;
      if (status) status.textContent = 'Using your browser’s built-in media controls.';
    }
  }

  function initPdf(root) {
    var src = root.getAttribute('data-src');
    var screen = root.querySelector('.ssp-pdf-screen');
    var canvas = root.querySelector('canvas');
    var status = root.querySelector('[data-viewer-status]');
    var pageLabel = root.querySelector('[data-page-label]');
    var pageInput = root.querySelector('[data-page-input]');
    var zoomLabel = root.querySelector('[data-zoom-label]');
    var pdf = null, page = 1, scale = 1, renderTask = null, renderSerial = 0, resizeFrame = 0;
    if (!src || !screen || !canvas || !status || !pageInput) return;

    function setStatus(message) { status.textContent = message || ''; }
    function fitScale(pageProxy) {
      var base = pageProxy.getViewport({ scale: 1 });
      var available = Math.max(240, screen.clientWidth - 48);
      return Math.max(0.5, Math.min(2.25, available / base.width));
    }
    function render() {
      if (!pdf) return;
      var serial = ++renderSerial;
      var previous = renderTask;
      renderTask = null;
      setStatus('Preparing page ' + page + ' of ' + pdf.numPages + '…');

      var ready = previous && previous.promise
        ? previous.promise.catch(function () {})
        : Promise.resolve();

      ready.then(function () {
        if (serial !== renderSerial) return null;
        return pdf.getPage(page);
      }).then(function (pageProxy) {
        if (!pageProxy || serial !== renderSerial) return;
        var viewport = pageProxy.getViewport({ scale: scale });
        var ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.ceil(viewport.width * ratio);
        canvas.height = Math.ceil(viewport.height * ratio);
        canvas.style.width = Math.ceil(viewport.width) + 'px';
        canvas.style.height = Math.ceil(viewport.height) + 'px';
        var context = canvas.getContext('2d', { alpha: false });
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        renderTask = pageProxy.render({ canvasContext: context, viewport: viewport });
        return renderTask.promise;
      }).then(function () {
        if (serial !== renderSerial) return;
        pageInput.value = String(page);
        pageLabel.textContent = 'of ' + pdf.numPages;
        zoomLabel.textContent = Math.round(scale * 100) + '%';
        root.querySelector('[data-page-prev]').disabled = page <= 1;
        root.querySelector('[data-page-next]').disabled = page >= pdf.numPages;
        setStatus('');
      }).catch(function (error) {
        if (serial !== renderSerial || (error && error.name === 'RenderingCancelledException')) return;
        setStatus('This page could not be rendered. Try another zoom level or reload the document.');
      });
    }
    function fitToWidth() {
      if (!pdf) return;
      pdf.getPage(page).then(function (pageProxy) {
        scale = fitScale(pageProxy);
        render();
      }).catch(function () { setStatus('The page size could not be calculated.'); });
    }
    function changePage(next) {
      if (!pdf) return;
      page = Math.max(1, Math.min(pdf.numPages, next));
      pageInput.value = String(page);
      render();
    }

    loadPdf().then(function (lib) {
      if (lib.version && lib.version !== '3.11.174') throw new Error('The PDF engine and worker versions do not match.');
      lib.GlobalWorkerOptions.workerSrc = WORKER;
      setStatus('Loading your protected document…');
      var loading = lib.getDocument({
        url: src,
        withCredentials: true,
        // Render only requested pages; do not eagerly fetch the rest of a large PDF.
        disableAutoFetch: true,
        disableStream: true,
        rangeChunkSize: 262144,
        isEvalSupported: false
      });
      loading.onProgress = function (progress) {
        if (progress.total) setStatus('Loading document… ' + Math.round(progress.loaded / progress.total * 100) + '%');
      };
      return loading.promise;
    }).then(function (documentProxy) {
      pdf = documentProxy;
      pageInput.max = String(pdf.numPages);
      pageLabel.textContent = 'of ' + pdf.numPages;
      return pdf.getPage(1);
    }).then(function (firstPage) {
      scale = fitScale(firstPage);
      render();
    }).catch(function (error) {
      var message = error && error.message ? error.message : '';
      if (/password/i.test(message)) setStatus('This PDF is password-protected. Please contact the support team for an accessible copy.');
      else if (/worker/i.test(message)) setStatus('The PDF rendering worker failed to start. Refresh the page or check whether your network blocks the PDF viewer.');
      else setStatus('This PDF could not be opened. It may be damaged, unavailable, or your reading access may have expired.');
    });

    root.querySelector('[data-page-prev]').addEventListener('click', function () { changePage(page - 1); });
    root.querySelector('[data-page-next]').addEventListener('click', function () { changePage(page + 1); });
    pageInput.addEventListener('change', function () { changePage(Number(pageInput.value) || 1); });
    root.querySelector('[data-zoom-out]').addEventListener('click', function () { scale = Math.max(0.5, scale - 0.15); render(); });
    root.querySelector('[data-zoom-in]').addEventListener('click', function () { scale = Math.min(3, scale + 0.15); render(); });
    root.querySelector('[data-zoom-fit]').addEventListener('click', fitToWidth);
    var full = root.querySelector('[data-pdf-fullscreen]');
    if (full) full.addEventListener('click', function () {
      if (root.requestFullscreen) root.requestFullscreen();
    });
    window.addEventListener('resize', function () {
      if (!pdf) return;
      window.cancelAnimationFrame(resizeFrame);
      resizeFrame = window.requestAnimationFrame(fitToWidth);
    });
  }

  function initText(root) {
    var status = root.querySelector('[data-viewer-status]');
    var content = root.querySelector('[data-text-content]');
    fetch(root.getAttribute('data-src'), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (response) { if (!response.ok) throw new Error('Could not load this document.'); return response.text(); })
      .then(function (text) { content.textContent = text; status.textContent = ''; })
      .catch(function () { status.textContent = 'This document could not be opened. Check your access and try again.'; });
  }

  function initImage(root) {
    var img = root.querySelector('img'), scale = 1, label = root.querySelector('[data-zoom-label]');
    img.addEventListener('error', function () {
      var note = root.querySelector('[data-viewer-status]');
      if (note) note.textContent = 'This image format is not supported by this browser, or the protected image could not be loaded.';
    });
    function update() { img.style.transform = 'scale(' + scale + ')'; label.textContent = Math.round(scale * 100) + '%'; }
    root.querySelector('[data-zoom-out]').addEventListener('click', function () { scale = Math.max(0.5, scale - 0.25); update(); });
    root.querySelector('[data-zoom-in]').addEventListener('click', function () { scale = Math.min(4, scale + 0.25); update(); });
    root.querySelector('[data-zoom-fit]').addEventListener('click', function () { scale = 1; update(); });
  }

  document.querySelectorAll('[data-ssp-viewer]').forEach(function (root) {
    if (root.dataset.viewerReady) return;
    root.dataset.viewerReady = '1';
    var type = root.getAttribute('data-viewer');
    if (type === 'video' || type === 'audio') initVideo(root);
    else if (type === 'pdf') initPdf(root);
    else if (type === 'text') initText(root);
    else if (type === 'image') initImage(root);
  });
})();