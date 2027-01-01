(function () {
  'use strict';
  var root = document.documentElement;
  var mobileLayout = window.matchMedia('(max-width: 960px)');

  function setDisclosure(button, panel, open) {
    if (!button || !panel) return;
    var visible = mobileLayout.matches && open;
    panel.classList.toggle('open', visible);
    button.setAttribute('aria-expanded', visible ? 'true' : 'false');
    button.setAttribute('aria-label', visible ? 'Close menu' : 'Open menu');
    panel.setAttribute('aria-hidden', mobileLayout.matches && !visible ? 'true' : 'false');
    panel.inert = mobileLayout.matches && !visible;
  }

  function closeDisclosure(button, panel, restoreFocus) {
    if (!button || !panel) return;
    setDisclosure(button, panel, false);
    if (restoreFocus) button.focus();
  }

  function focusFirst(panel) {
    var first = panel && panel.querySelector('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
    if (first) first.focus();
  }

  var navButton = document.querySelector('[data-nav-toggle]');
  var navPanel = navButton && document.getElementById(navButton.getAttribute('aria-controls'));
  var sideButtons = Array.prototype.slice.call(document.querySelectorAll('[data-sidebar-toggle]'));
  var sidePanels = sideButtons.map(function (button) {
    return document.getElementById(button.getAttribute('aria-controls'));
  });

  function syncDisclosureState() {
    if (navButton && navPanel) {
      setDisclosure(navButton, navPanel, mobileLayout.matches && navPanel.classList.contains('open'));
    }
    sideButtons.forEach(function (button, index) {
      var panel = sidePanels[index];
      setDisclosure(button, panel, mobileLayout.matches && panel && panel.classList.contains('open'));
    });
  }

  syncDisclosureState();
  if (mobileLayout.addEventListener) mobileLayout.addEventListener('change', syncDisclosureState);
  else if (mobileLayout.addListener) mobileLayout.addListener(syncDisclosureState);

  document.addEventListener('input', function (e) {
    var range = e.target.closest('[data-range-value]');
    if (!range) return;
    var output = range.parentElement.querySelector('[data-range-output]');
    if (output) output.textContent = range.value + '%';
  });
  document.addEventListener('click', function (e) {
    var focalOption = e.target.closest('[data-position-value]');
    if (focalOption) {
      var focalPicker = focalOption.closest('[data-position-picker]');
      var focalInput = focalPicker && focalPicker.parentElement.querySelector('[data-position-value-input]');
      if (focalInput) {
        focalInput.value = focalOption.getAttribute('data-position-value');
        focalPicker.querySelectorAll('[data-position-value]').forEach(function (option) {
          var active = option === focalOption;
          option.classList.toggle('is-active', active);
          option.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        focalInput.dispatchEvent(new Event('input', {bubbles:true}));
        focalInput.dispatchEvent(new Event('change', {bubbles:true}));
      }
      return;
    }
    var t = e.target.closest('[data-theme-toggle]');
    if (t) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ssp-theme', next); } catch (err) {}
      return;
    }
    var nav = e.target.closest('[data-nav-toggle]');
    if (nav) {
      var target = document.getElementById(nav.getAttribute('aria-controls'));
      var open = target && !target.classList.contains('open');
      setDisclosure(nav, target, open);
      if (open) focusFirst(target);
      return;
    }
    var side = e.target.closest('[data-sidebar-toggle]');
    if (side) {
      var panel = document.getElementById(side.getAttribute('aria-controls'));
      var isOpen = panel && !panel.classList.contains('open');
      sideButtons.forEach(function (button, index) {
        if (sidePanels[index] && sidePanels[index] !== panel) closeDisclosure(button, sidePanels[index], false);
      });
      setDisclosure(side, panel, isOpen);
      if (isOpen) focusFirst(panel);
      return;
    }
    var pw = e.target.closest('[data-toggle-password]');
    if (pw) {
      var input = document.getElementById(pw.getAttribute('data-toggle-password'));
      if (input) {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        pw.textContent = show ? 'Hide' : 'Show';
        pw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      }
      return;
    }
    if (mobileLayout.matches) {
      if (navPanel && navPanel.classList.contains('open') && !e.target.closest('#primary-nav') && !e.target.closest('[data-nav-toggle]')) {
        closeDisclosure(navButton, navPanel, false);
      }
      sideButtons.forEach(function (button, index) {
        var panel = sidePanels[index];
        if (panel && panel.classList.contains('open') && !panel.contains(e.target) && !button.contains(e.target)) {
          closeDisclosure(button, panel, false);
        }
      });
      if (navPanel && navPanel.contains(e.target) && e.target.closest('a')) closeDisclosure(navButton, navPanel, false);
    }
    var dismiss = e.target.closest('[data-dismiss]');
    if (dismiss) {
      var el = dismiss.closest('.toast');
      if (el) el.remove();
    }
  });

  document.querySelectorAll('.toast').forEach(function (el) {
    setTimeout(function () { el.remove(); }, 7000);
  });

  var dialog = document.getElementById('confirm-dialog');
  var pendingForm = null;
  if (dialog && typeof dialog.showModal === 'function') {
    document.addEventListener('submit', function (e) {
      var form = e.target;
      var message = form.getAttribute('data-confirm');
      if (!message || form.dataset.confirmed === '1') return;
      e.preventDefault();
      pendingForm = form;
      dialog.querySelector('[data-confirm-message]').textContent = message;
      dialog.showModal();
    });
    dialog.addEventListener('click', function (e) {
      if (e.target.closest('[data-confirm-yes]') && pendingForm) {
        pendingForm.dataset.confirmed = '1';
        dialog.close();
        pendingForm.submit();
      } else if (e.target.closest('[data-confirm-no]')) {
        dialog.close();
        pendingForm = null;
      }
    });
  } else {
    document.addEventListener('submit', function (e) {
      var message = e.target.getAttribute('data-confirm');
      if (message && !window.confirm(message)) e.preventDefault();
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.getAttribute('data-confirm') && form.dataset.confirmed !== '1') return;
    var btn = form.querySelector('button[type="submit"][data-loading], button[type="submit"].btn-primary');
    if (btn && !form.hasAttribute('data-no-loading')) {
      setTimeout(function () { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }, 0);
      setTimeout(function () { btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); }, 12000);
    }
  });

  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (navPanel && navPanel.classList.contains('open')) closeDisclosure(navButton, navPanel, true);
      sideButtons.forEach(function (button, index) {
        var panel = sidePanels[index];
        if (panel && panel.classList.contains('open')) closeDisclosure(button, panel, true);
      });
      return;
    }
    if (e.key !== 'Tab' || !mobileLayout.matches) return;
    var activePanel = (navPanel && navPanel.classList.contains('open') && navPanel) ||
      sidePanels.find(function (panel) { return panel && panel.classList.contains('open'); });
    if (!activePanel) return;
    var focusable = activePanel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
    if (!focusable.length) return;
    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (e.shiftKey && (document.activeElement === first || !activePanel.contains(document.activeElement))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  });

  var ready = document.querySelector('[data-focus-first-error]');
  if (ready) {
    var err = document.querySelector('.field.has-error input, .field.has-error select, .field.has-error textarea');
    if (err) err.focus();
  }
})();

/* Header gains a soft shadow once the page scrolls */
(function () {
  var header = document.querySelector('[data-site-header]');
  if (header) {
    var update = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    update();
    window.addEventListener('scroll', update, { passive: true });
  }

  var storefrontPreviewStage = document.querySelector('[data-storefront-preview-stage]');
  var storefrontPreviewFrame = storefrontPreviewStage && storefrontPreviewStage.querySelector('iframe');
  var storefrontPreviewUrl = '/products';
  document.querySelectorAll('[data-storefront-preview-page]').forEach(function (button) {
    button.addEventListener('click', function () {
      storefrontPreviewUrl = button.getAttribute('data-storefront-preview-page');
      document.querySelectorAll('[data-storefront-preview-page]').forEach(function (item) {
        var active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      if (storefrontPreviewFrame) storefrontPreviewFrame.src = storefrontPreviewUrl;
    });
  });
  document.querySelectorAll('[data-storefront-preview-width]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!storefrontPreviewStage) return;
      storefrontPreviewStage.setAttribute('data-viewport', button.getAttribute('data-storefront-preview-width'));
      document.querySelectorAll('[data-storefront-preview-width]').forEach(function (item) {
        var active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
  });
  var storefrontRefresh = document.querySelector('[data-storefront-preview-refresh]');
  if (storefrontRefresh && storefrontPreviewFrame) storefrontRefresh.addEventListener('click', function () {
    storefrontPreviewFrame.src = storefrontPreviewUrl.split('?')[0] + '?v=' + Date.now();
  });
  var storefrontEditorForm = document.querySelector('.ssp-admin-storefront-editor');
  var applyStorefrontDraftPreview = function () {
    if (!storefrontPreviewFrame || !storefrontPreviewFrame.contentDocument) return;
    var previewDoc = storefrontPreviewFrame.contentDocument;
    var pageType = storefrontPreviewUrl.indexOf('/products/') === 0 ? 'product' : (storefrontPreviewUrl.indexOf('/courses/') === 0 ? 'course' : 'catalogue');
    var editor = document.querySelector('[data-storefront-layout="' + pageType + '"]');
    var list = editor && editor.querySelector('[data-layout-list]');
    if (list) {
      var container = previewDoc.querySelector(pageType === 'catalogue' ? '.ssp-catalogue-layout' : (pageType === 'course' ? '.ssp-course-layout' : '.ssp-product-layout'));
      if (container) {
        Array.prototype.slice.call(list.querySelectorAll('[data-layout-row]')).forEach(function (row, index) {
          var keyInput = row.querySelector('input[type="hidden"][name$="_order[]"]');
          var key = keyInput && keyInput.value;
          var visibility = row.querySelector('input[type="checkbox"]');
          var section = key && container.querySelector('[data-storefront-section="' + key + '"]');
          if (!section) return;
          section.hidden = !!visibility && !visibility.checked && !visibility.disabled;
          if (pageType === 'catalogue') {
            section.style.order = String(index);
          } else {
            section.style.gridRow = pageType === 'product' && key === 'purchase' ? (index + 1) + ' / span 2' : (pageType === 'course' && key === 'enrollment' ? '1 / span 6' : String(index + 1));
            if (pageType === 'course') section.style.gridColumn = key === 'enrollment' ? '2' : '1';
          }
          container.appendChild(section);
        });
      }
    }
    previewDoc.querySelectorAll('[data-storefront-copy]').forEach(function (node) {
      var key = node.getAttribute('data-storefront-copy');
      var input = storefrontEditorForm && storefrontEditorForm.querySelector('[data-storefront-copy-input="' + key + '"]');
      if (input) node.textContent = input.value;
    });
    var status = document.querySelector('[data-storefront-preview-status]');
    if (status) status.textContent = 'Previewing unsaved changes';
  };
  if (storefrontPreviewFrame) {
    storefrontPreviewFrame.addEventListener('load', applyStorefrontDraftPreview);
    try { if (storefrontPreviewFrame.contentDocument && storefrontPreviewFrame.contentDocument.readyState === 'complete') applyStorefrontDraftPreview(); } catch (error) {}
  }
  if (storefrontEditorForm) {
    storefrontEditorForm.addEventListener('input', applyStorefrontDraftPreview);
    storefrontEditorForm.addEventListener('change', applyStorefrontDraftPreview);
    storefrontEditorForm.querySelectorAll('[data-layout-list]').forEach(function (list) {
      list.addEventListener('click', function (event) {
        if (event.target.closest('[data-layout-up], [data-layout-down]')) window.setTimeout(applyStorefrontDraftPreview, 0);
      });
      list.addEventListener('dragend', function () { window.setTimeout(applyStorefrontDraftPreview, 0); });
    });
  }

  document.querySelectorAll('[data-layout-editor]').forEach(function (editor) {
    var list = editor.querySelector('[data-layout-list]');
    if (!list) return;
    var dragged = null;
    var status = editor.querySelector('[data-layout-status]');
    var announce = function (row) {
      if (!status || !row) return;
      var rows = Array.prototype.slice.call(list.querySelectorAll('[data-layout-row]'));
      var index = rows.indexOf(row);
      var label = row.querySelector('.ssp-admin-layout-name strong');
      status.textContent = (label ? label.textContent : 'Section') + ' moved to position ' + (index + 1) + ' of ' + rows.length + '.';
    };
    var sync = function () {
      var rows = Array.prototype.slice.call(list.querySelectorAll('[data-layout-row]'));
      rows.forEach(function (row, index) {
        var up = row.querySelector('[data-layout-up]');
        var down = row.querySelector('[data-layout-down]');
        if (up) up.disabled = index === 0;
        if (down) down.disabled = index === rows.length - 1;
      });
    };
    list.addEventListener('click', function (event) {
      var up = event.target.closest('[data-layout-up]');
      var down = event.target.closest('[data-layout-down]');
      if (!up && !down) return;
      var row = event.target.closest('[data-layout-row]');
      if (!row) return;
      var sibling = up ? row.previousElementSibling : row.nextElementSibling;
      if (!sibling) return;
      list.insertBefore(up ? row : sibling, up ? sibling : row);
      sync();
      announce(row);
    });
    list.addEventListener('dragstart', function (event) {
      var row = event.target.closest('[data-layout-row]');
      if (!row || !event.target.closest('.ssp-admin-layout-handle')) { event.preventDefault(); return; }
      dragged = row;
      row.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragover', function (event) {
      if (!dragged) return;
      var target = event.target.closest('[data-layout-row]');
      if (!target || target === dragged) return;
      event.preventDefault();
      var rect = target.getBoundingClientRect();
      list.insertBefore(dragged, event.clientY > rect.top + rect.height / 2 ? target.nextSibling : target);
      sync();
    });
    list.addEventListener('dragend', function () {
      if (dragged) dragged.classList.remove('is-dragging');
      var moved = dragged;
      dragged = null;
      sync();
      announce(moved);
    });
    list.querySelectorAll('.ssp-admin-layout-handle').forEach(function (handle) {
      handle.addEventListener('pointerdown', function (event) {
        if (event.button !== 0) return;
        var row = handle.closest('[data-layout-row]');
        if (!row) return;
        event.preventDefault();
        dragged = row;
        row.classList.add('is-dragging');
        if (handle.setPointerCapture) handle.setPointerCapture(event.pointerId);
      });
      handle.addEventListener('pointermove', function (event) {
        if (!dragged || !handle.hasPointerCapture || !handle.hasPointerCapture(event.pointerId)) return;
        var under = document.elementFromPoint(event.clientX,event.clientY);
        var target = under && under.closest('[data-layout-row]');
        if (!target || target === dragged || !list.contains(target)) return;
        var rect = target.getBoundingClientRect();
        list.insertBefore(dragged,event.clientY > rect.top + rect.height / 2 ? target.nextSibling : target);
        sync();
      });
      var finish = function (event) {
        var moved = dragged;
        if (dragged) dragged.classList.remove('is-dragging');
        dragged = null;
        if (handle.hasPointerCapture && handle.hasPointerCapture(event.pointerId)) handle.releasePointerCapture(event.pointerId);
        sync();
        announce(moved);
      };
      handle.addEventListener('pointerup',finish);
      handle.addEventListener('pointercancel',finish);
    });
    sync();
  });

  document.querySelectorAll('[data-nav-editor]').forEach(function (editor) {
    var source = editor.querySelector('[data-nav-source]');
    var list = editor.querySelector('[data-nav-items]');
    var add = editor.querySelector('[data-nav-add]');
    if (!source || !list || !add) return;
    var items = source.value.split(/\r?\n/).map(function (line) {
      var parts = line.split('|');
      return {label:(parts.shift() || '').trim(), url:parts.join('|').trim()};
    }).filter(function (item) { return item.label || item.url; });
    var draggedIndex = null;
    editor.classList.add('is-enhanced');
    source.hidden = true;
    var serialize = function () {
      source.value = items.filter(function (item) { return item.label || item.url; }).map(function (item) { return item.label + ' | ' + item.url; }).join('\n');
    };
    var move = function (from, to) {
      if (to < 0 || to >= items.length || from === to) return;
      var item = items.splice(from, 1)[0];
      items.splice(to, 0, item);
      render();
    };
    var render = function () {
      list.textContent = '';
      add.disabled = items.length >= 10;
      items.forEach(function (item, index) {
        var row = document.createElement('div');
        row.className = 'ssp-admin-nav-item';
        row.draggable = true;
        row.dataset.navIndex = String(index);
        var handle = document.createElement('span');
        handle.className = 'ssp-admin-nav-handle';
        handle.textContent = '⠿';
        handle.setAttribute('aria-hidden', 'true');
        var label = document.createElement('input');
        label.type = 'text'; label.maxLength = 40; label.value = item.label; label.placeholder = 'Link label'; label.setAttribute('aria-label', 'Navigation label ' + (index + 1));
        label.addEventListener('input', function () { item.label = label.value; serialize(); });
        var url = document.createElement('input');
        url.type = 'text'; url.maxLength = 220; url.value = item.url; url.placeholder = '/page or https://…'; url.setAttribute('aria-label', 'Navigation URL ' + (index + 1));
        url.addEventListener('input', function () { item.url = url.value; serialize(); });
        var actions = document.createElement('div');
        actions.className = 'ssp-admin-nav-actions';
        [['↑','Move up',function(){move(index,index-1);} ],['↓','Move down',function(){move(index,index+1);} ],['×','Remove link',function(){items.splice(index,1);render();serialize();}]].forEach(function (entry) {
          var button = document.createElement('button');
          button.type = 'button'; button.className = 'btn btn-sm'; button.textContent = entry[0]; button.title = entry[1]; button.setAttribute('aria-label', entry[1] + ' ' + (index + 1)); button.disabled = (entry[0] === '↑' && index === 0) || (entry[0] === '↓' && index === items.length - 1); button.addEventListener('click', entry[2]); actions.appendChild(button);
        });
        row.append(handle,label,url,actions);
        list.appendChild(row);
      });
      serialize();
    };
    add.addEventListener('click', function () { if (items.length >= 10) return; items.push({label:'',url:''}); render(); var fields=list.querySelectorAll('input'); if(fields.length) fields[fields.length-2].focus(); });
    list.addEventListener('dragstart', function (event) {
      var row = event.target.closest('[data-nav-index]');
      if (!row || !event.target.closest('.ssp-admin-nav-handle')) { event.preventDefault(); return; }
      draggedIndex = Number(row.dataset.navIndex);
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', String(draggedIndex));
    });
    list.addEventListener('dragover', function (event) {
      if (draggedIndex === null) return;
      var row = event.target.closest('[data-nav-index]');
      if (!row) return;
      event.preventDefault();
      var targetIndex = Number(row.dataset.navIndex);
      if (targetIndex === draggedIndex) return;
      var rect = row.getBoundingClientRect();
      var insertAfter = event.clientY > rect.top + rect.height / 2;
      var destination = targetIndex + (insertAfter ? 1 : 0);
      var item = items.splice(draggedIndex,1)[0];
      if (destination > draggedIndex) destination--;
      items.splice(destination,0,item);
      var draggedRow = list.querySelector('[data-nav-index="' + draggedIndex + '"]');
      list.insertBefore(draggedRow, insertAfter ? row.nextSibling : row);
      draggedIndex = destination;
      Array.prototype.forEach.call(list.children, function (node, index) { node.dataset.navIndex = String(index); });
      serialize();
    });
    list.addEventListener('dragend', function () { draggedIndex = null; render(); });
    editor.closest('form').addEventListener('submit', serialize);
    render();
  });

  var blockSearch = document.querySelector('[data-block-search]');
  var blockChoices = document.querySelectorAll('[data-cms-block-choice]');
  var blockCategory = 'all';
  var blockFilters = document.querySelectorAll('[data-block-category-filter]');
  var filterBlockChoices = function () {
    var query = blockSearch ? blockSearch.value.trim().toLowerCase() : '';
    blockChoices.forEach(function (choice) {
      var matchesCategory = blockCategory === 'all' || choice.getAttribute('data-block-category') === blockCategory;
      var matchesQuery = !query || (choice.getAttribute('data-block-label') || '').indexOf(query) !== -1;
      choice.hidden = !(matchesCategory && matchesQuery);
    });
  };
  if (blockSearch) blockSearch.addEventListener('input', filterBlockChoices);
  blockFilters.forEach(function (button) {
    button.addEventListener('click', function () {
      blockCategory = button.getAttribute('data-block-category-filter');
      blockFilters.forEach(function (item) {
        var active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      filterBlockChoices();
    });
  });


  var mediaUploadInput = document.querySelector('[data-media-upload-input]');
  var mediaUploadDropzone = document.querySelector('[data-media-upload-dropzone]');
  var mediaUploadSelection = document.querySelector('[data-media-upload-selection]');
  var showUploadSelection = function (files) {
    if (!mediaUploadSelection) return;
    var names = Array.prototype.map.call(files || [], function (file) { return file.name; });
    mediaUploadSelection.textContent = names.length ? names.length + ' selected · ' + names.slice(0, 3).join(', ') + (names.length > 3 ? '…' : '') : 'No files selected';
  };
  if (mediaUploadInput) mediaUploadInput.addEventListener('change', function () {
    showUploadSelection(mediaUploadInput.files);
    if (mediaUploadInput.files.length > 20) {
      mediaUploadSelection.textContent = 'Select no more than 20 files.';
      mediaUploadInput.setCustomValidity('Upload up to 20 files at a time.');
    } else mediaUploadInput.setCustomValidity('');
  });
  if (mediaUploadDropzone && mediaUploadInput) {
    ['dragenter', 'dragover'].forEach(function (name) {
      mediaUploadDropzone.addEventListener(name, function (event) {
        event.preventDefault();
        mediaUploadDropzone.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach(function (name) {
      mediaUploadDropzone.addEventListener(name, function (event) {
        event.preventDefault();
        mediaUploadDropzone.classList.remove('is-dragover');
      });
    });
    mediaUploadDropzone.addEventListener('drop', function (event) {
      if (!event.dataTransfer || !event.dataTransfer.files) return;
      try {
        mediaUploadInput.files = event.dataTransfer.files;
        mediaUploadInput.dispatchEvent(new Event('change', {bubbles:true}));
      } catch (error) {}
    });
  }

  document.querySelectorAll('[data-media-select]').forEach(function (select) {
    select.addEventListener('change', function () {
      var wrap = select.parentElement.querySelector('[data-media-preview-wrap]');
      var image = wrap && wrap.querySelector('[data-media-preview]');
      var name = wrap && wrap.querySelector('[data-media-preview-name]');
      var option = select.options[select.selectedIndex];
      if (!wrap || !image) return;
      if (!select.value) {
        wrap.hidden = true;
        image.removeAttribute('src');
        return;
      }
      image.src = '/media/' + encodeURIComponent(select.value);
      image.alt = option ? option.getAttribute('data-alt') || '' : '';
      if (name) name.textContent = option ? option.textContent : '';
      wrap.hidden = false;
    });
  });


  var mediaPicker = document.querySelector('[data-media-picker]');
  var mediaPickerSearch = mediaPicker && mediaPicker.querySelector('[data-media-picker-search]');
  var mediaPickerGrid = mediaPicker && mediaPicker.querySelector('[data-media-picker-grid]');
  var mediaPickerTarget = null;
  var mediaPickerTrigger = null;
  var mediaPickerCount = mediaPicker && mediaPicker.querySelector('[data-media-picker-count]');
  var mediaPickerMore = mediaPicker && mediaPicker.querySelector('[data-media-picker-more]');
  var mediaPickerOffset = 0;
  var mediaPickerTotal = 0;
  var mediaPickerSearchTimer = null;
  var mediaPickerLoading = false;
  var mediaPickerRequest = 0;
  var chooseMediaPickerItem = function (item) {
    if (!mediaPickerTarget) return;
    mediaPickerTarget.value = item.getAttribute('data-media-id') || '';
    var targetForm = mediaPickerTarget.closest('form');
    var altFieldName = mediaPickerTarget.name === 'c[image]' ? 'c[image_alt]' : mediaPickerTarget.name.replace(/\[image\]$/, '[alt]');
    var altField = targetForm && targetForm.elements.namedItem(altFieldName);
    var pickedAlt = item.getAttribute('data-media-alt') || '';
    if (altField && !altField.value.trim() && pickedAlt) altField.value = pickedAlt;
    mediaPickerTarget.dispatchEvent(new Event('change', {bubbles:true}));
    mediaPickerTarget.dispatchEvent(new Event('input', {bubbles:true}));
    mediaPicker.close();
    if (mediaPickerTrigger) mediaPickerTrigger.focus();
    mediaPickerTarget = null;
  };
  var bindMediaPickerItem = function (item) {
    item.addEventListener('click', function () { chooseMediaPickerItem(item); });
  };
  if (mediaPickerGrid) {
    mediaPickerGrid.querySelectorAll('[data-media-picker-item]').forEach(bindMediaPickerItem);
  }
  var renderMediaPickerItem = function (asset) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'ssp-admin-media-picker-item';
    button.setAttribute('data-media-picker-item', '');
    button.setAttribute('data-media-id', asset.public_id);
    button.setAttribute('data-media-name', asset.original_name || '');
    button.setAttribute('data-media-alt', asset.alt_text || '');
    button.setAttribute('aria-label', 'Choose ' + (asset.original_name || 'image'));
    var thumb = document.createElement('span');
    thumb.className = 'ssp-admin-media-picker-thumb';
    var image = document.createElement('img');
    image.src = '/media/' + encodeURIComponent(asset.public_id);
    image.alt = '';
    image.loading = 'lazy';
    thumb.appendChild(image);
    var name = document.createElement('strong');
    name.textContent = asset.original_name || 'Untitled image';
    var description = document.createElement('span');
    description.className = 'small muted';
    description.textContent = asset.alt_text || 'No image description';
    button.appendChild(thumb);
    button.appendChild(name);
    button.appendChild(description);
    bindMediaPickerItem(button);
    return button;
  };
  var loadMediaPicker = function (reset) {
    if (!mediaPicker || !mediaPickerGrid) return;
    var request = ++mediaPickerRequest;
    var offset = reset ? 0 : mediaPickerOffset;
    var query = mediaPickerSearch ? mediaPickerSearch.value.trim() : '';
    mediaPickerLoading = true;
    if (mediaPickerMore) mediaPickerMore.disabled = true;
    var url = mediaPicker.getAttribute('data-media-picker-url') + '?q=' + encodeURIComponent(query) + '&offset=' + offset;
    return fetch(url, {credentials:'same-origin', headers:{'Accept':'application/json'}}).then(function (response) {
      if (!response.ok) throw new Error('Could not load the image library.');
      return response.json();
    }).then(function (data) {
      if (request !== mediaPickerRequest) return;
      if (reset) {
        mediaPickerGrid.querySelectorAll('[data-media-picker-item]:not(.ssp-admin-media-picker-none)').forEach(function (item) { item.remove(); });
        mediaPickerOffset = 0;
      }
      (data.items || []).forEach(function (asset) { mediaPickerGrid.appendChild(renderMediaPickerItem(asset)); });
      mediaPickerOffset = data.next_offset === null ? (offset + (data.items || []).length) : data.next_offset;
      mediaPickerTotal = Number(data.total || 0);
      if (mediaPickerMore) {
        mediaPickerMore.hidden = data.next_offset === null;
        mediaPickerMore.disabled = false;
      }
      var shown = mediaPickerGrid.querySelectorAll('[data-media-picker-item]:not(.ssp-admin-media-picker-none)').length;
      if (mediaPickerCount) mediaPickerCount.textContent = 'Showing ' + shown + ' of ' + mediaPickerTotal + ' images';
      var empty = mediaPickerGrid.querySelector('[data-media-picker-empty]');
      if (!data.items || !data.items.length) {
        if (!empty) {
          empty = document.createElement('p');
          empty.className = 'ssp-admin-media-picker-empty';
          empty.setAttribute('data-media-picker-empty', '');
          mediaPickerGrid.appendChild(empty);
        }
        empty.textContent = query ? 'No images match this search.' : 'No public images yet. Upload an image to begin.';
      } else if (empty) empty.remove();
    }).catch(function () {
      if (mediaPickerCount) mediaPickerCount.textContent = 'Could not refresh the image library. Showing available results.';
    }).finally(function () {
      if (request === mediaPickerRequest) {
        mediaPickerLoading = false;
        if (mediaPickerMore) mediaPickerMore.disabled = false;
      }
    });
  };
  document.querySelectorAll('[data-media-picker-open]').forEach(function (button) {
    button.addEventListener('click', function () {
      mediaPickerTarget = document.getElementById(button.getAttribute('data-media-target'));
      mediaPickerTrigger = button;
      if (!mediaPicker || !mediaPickerTarget) return;
      if (mediaPickerSearch) mediaPickerSearch.value = '';
      if (typeof mediaPicker.showModal === 'function') mediaPicker.showModal();
      else mediaPicker.setAttribute('open', '');
      loadMediaPicker(true);
      if (mediaPickerSearch) mediaPickerSearch.focus();
    });
  });
  if (mediaPicker) {
    mediaPicker.querySelectorAll('[data-media-picker-close]').forEach(function (button) {
      button.addEventListener('click', function () { mediaPicker.close(); });
    });
    if (mediaPickerSearch) mediaPickerSearch.addEventListener('input', function () {
      window.clearTimeout(mediaPickerSearchTimer);
      mediaPickerSearchTimer = window.setTimeout(function () { loadMediaPicker(true); }, 220);
    });
    if (mediaPickerMore) mediaPickerMore.addEventListener('click', function () { loadMediaPicker(false); });
    var pickerUpload = mediaPicker.querySelector('[data-media-picker-upload]');
    if (pickerUpload) pickerUpload.addEventListener('change', async function () {
      var file = pickerUpload.files && pickerUpload.files[0];
      pickerUpload.value = '';
      if (!file) return;
      if (typeof window.SSPUploadFile !== 'function') { if (mediaPickerCount) mediaPickerCount.textContent = 'Upload centre unavailable. Refresh and try again.'; return; }
      pickerUpload.disabled = true;
      if (mediaPickerCount) mediaPickerCount.textContent = 'Uploading ' + file.name + '…';
      try {
        var token = document.querySelector('input[name="_csrf"]');
        var saved = await window.SSPUploadFile(file, {csrf: token ? token.value : '', visibility:'public'});
        await loadMediaPicker(true);
        var uploaded = Array.from(mediaPickerGrid.querySelectorAll('[data-media-picker-item]')).find(function (item) { return item.getAttribute('data-media-id') === String(saved.publicId || saved.public_id || ''); });
        if (uploaded) uploaded.click();
        else if (mediaPickerCount) mediaPickerCount.textContent = 'Upload saved. Choose it from the refreshed library.';
      } catch (error) {
        if (mediaPickerCount) mediaPickerCount.textContent = error.message || 'Upload failed. Check the shared upload centre.';
      } finally { pickerUpload.disabled = false; }
    });

    mediaPicker.addEventListener('click', function (event) {
      if (event.target === mediaPicker) mediaPicker.close();
    });
    mediaPicker.addEventListener('close', function () {
      if (mediaPickerTrigger) mediaPickerTrigger.focus();
      mediaPickerTarget = null;
    });
  }

  document.querySelectorAll('[data-markdown-editor]').forEach(function (editor) {
    var textarea = editor.querySelector('[data-richtext-input]');
    if (!textarea) return;
    var insert = function (before, after, prefixMode) {
      var start = textarea.selectionStart;
      var end = textarea.selectionEnd;
      var value = textarea.value;
      var selected = value.slice(start, end);
      var replacement;
      var cursorStart;
      var cursorEnd;
      if (prefixMode) {
        var lines = (selected || 'List item').split('\n');
        replacement = lines.map(function (line) { return '- ' + line; }).join('\n');
        cursorStart = start;
        cursorEnd = start + replacement.length;
      } else {
        var content = selected || 'text';
        replacement = before + content + after;
        cursorStart = start + before.length;
        cursorEnd = cursorStart + content.length;
      }
      textarea.setRangeText(replacement, start, end, 'select');
      textarea.focus();
      textarea.setSelectionRange(cursorStart, cursorEnd);
      textarea.dispatchEvent(new Event('input', {bubbles:true}));
    };
    editor.querySelectorAll('[data-markdown-wrap]').forEach(function (button) {
      button.addEventListener('click', function () {
        var marker = button.getAttribute('data-markdown-wrap');
        insert(marker, marker, false);
      });
    });
    var link = editor.querySelector('[data-markdown-link]');
    if (link) link.addEventListener('click', function () {
      var start = textarea.selectionStart, end = textarea.selectionEnd;
      var selected = textarea.value.slice(start, end) || 'link text';
      var replacement = '[' + selected + '](https://example.com)';
      textarea.setRangeText(replacement, start, end, 'select');
      textarea.focus();
      textarea.setSelectionRange(start + selected.length + 3, start + selected.length + 22);
      textarea.dispatchEvent(new Event('input', {bubbles:true}));
    });
    var list = editor.querySelector('[data-markdown-list]');
    if (list) list.addEventListener('click', function () { insert('', '', true); });
  });

  var autosaveForms = document.querySelectorAll('[data-autosave-block]');
  var autosaveTimers = new WeakMap();
  var historyButtons = document.querySelectorAll('[data-cms-history-action]');
  var historyToken = document.querySelector('[data-reorder-token] [name="_csrf"]');
  var updateHistoryControls = function (history) {
    if (!history) return;
    historyButtons.forEach(function (button) {
      button.disabled = button.getAttribute('data-cms-history-action') === 'undo' ? !history.can_undo : !history.can_redo;
    });
  };
  historyButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var action = button.getAttribute('data-cms-history-action');
      button.disabled = true;
      var payload = new URLSearchParams();
      if (historyToken) payload.set('_csrf', historyToken.value);
      fetch(button.getAttribute('data-cms-history-url') + '/' + action, {
        method:'POST', credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
        body:payload
      }).then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok) throw new Error('No more draft changes are available in that direction.');
          window.location.reload();
        });
      }).catch(function (error) {
        button.disabled = false;
        var status = document.querySelector('[data-preview-status]');
        if (status) status.textContent = error.message;
      });
    });
  });
  var saveBlockForm = function (form) {
    var status = form.querySelector('[data-autosave-status]');
    if (form.__savePromise) {
      form.__saveAgain = true;
      return form.__savePromise;
    }
    var saveVersion = Number(form.dataset.saveVersion || 0);
    if (autosaveTimers.has(form)) {
      window.clearTimeout(autosaveTimers.get(form));
      autosaveTimers.delete(form);
    }
    if (status) status.textContent = 'Saving changes…';
    var payload = new URLSearchParams(new FormData(form));
    var request = fetch(form.action, {
      method: 'POST', credentials: 'same-origin',
      headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
      body: payload
    }).then(function (response) {
      return response.json().then(function (data) {
        if (!response.ok || !data.ok) throw new Error((data.errors || []).join(' ') || 'Could not save this section.');
        if (Number(form.dataset.saveVersion || 0) === saveVersion) {
          form.removeAttribute('data-dirty');
          if (status) status.textContent = 'Saved · draft updated';
        }
        updateHistoryControls(data.history);
        var frame = document.querySelector('[data-preview-stage] iframe');
        if (frame) frame.src = frame.src.split('?')[0] + '?v=' + Date.now();
        var previewStatus = document.querySelector('[data-preview-status]');
        if (previewStatus) previewStatus.textContent = 'Draft preview updated';
        return data;
      });
    }).catch(function (error) {
      if (status) status.textContent = error.message || 'Save failed. Retry your changes.';
      throw error;
    });
    form.__savePromise = request;
    var finish = function () {
      if (form.__savePromise !== request) return;
      form.__savePromise = null;
      if (form.__saveAgain) {
        form.__saveAgain = false;
        if (form.dataset.dirty === 'true') saveBlockForm(form).catch(function () {});
      }
    };
    request.then(finish, finish);
    return request;
  };
  autosaveForms.forEach(function (form) {
    var schedule = function () {
      form.dataset.saveVersion = String(Number(form.dataset.saveVersion || 0) + 1);
      form.setAttribute('data-dirty', 'true');
      var status = form.querySelector('[data-autosave-status]');
      if (status) status.textContent = 'Unsaved changes…';
      if (autosaveTimers.has(form)) window.clearTimeout(autosaveTimers.get(form));
      autosaveTimers.set(form, window.setTimeout(function () {
        saveBlockForm(form).catch(function () {});
      }, 850));
    };
    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      saveBlockForm(form).catch(function () {});
    });
  });
  window.addEventListener('beforeunload', function (event) {
    if (!document.querySelector('[data-autosave-block][data-dirty="true"]')) return;
    event.preventDefault();
    event.returnValue = '';
  });

  var sortableList = document.querySelector('[data-sortable-list]');
  if (sortableList) {
    var draggedBlock = null;
    var reorderToken = document.querySelector('[data-reorder-token] [name="_csrf"]');
    var previewStage = document.querySelector('[data-preview-stage]');
    var previewFrame = previewStage && previewStage.querySelector('iframe');
    var previewStatus = document.querySelector('[data-preview-status]');

    var pageRouteMatch = (sortableList.getAttribute('data-reorder-url') || '').match(/\/admin\/pages\/(\d+)\/blocks\/reorder/);
    var pageId = pageRouteMatch ? pageRouteMatch[1] : '';
    document.querySelectorAll('[data-cms-block-choice]').forEach(function (choice) {
      choice.addEventListener('dragstart', function (event) {
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('application/x-ssp-block-type', choice.getAttribute('data-block-type'));
        event.dataTransfer.setData('text/plain', choice.getAttribute('data-block-type'));
      });
    });
    var addDroppedBlock = function (type) {
      if (!pageId || !type) return;
      if (previewStatus) previewStatus.textContent = 'Adding section to your draft…';
      var payload = new URLSearchParams();
      payload.set('type', type);
      if (reorderToken) payload.set('_csrf', reorderToken.value);
      fetch('/admin/pages/' + pageId + '/blocks', {
        method:'POST', credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
        body:payload
      }).then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok || !data.ok || !data.id) throw new Error(data.message || 'Could not add this section.');
          window.location.assign('/admin/pages/' + pageId + '?block=' + data.id + '#block-' + data.id);
        });
      }).catch(function (error) {
        if (previewStatus) previewStatus.textContent = error.message || 'Could not add this section.';
      });
    };

    var bindPreviewEditor = function () {
      if (!previewFrame || !previewFrame.contentDocument) return;
      var previewDoc = previewFrame.contentDocument;
      if (previewDoc.getElementById('ssp-preview-editor-style')) return;
      var style = previewDoc.createElement('style');
      style.id = 'ssp-preview-editor-style';
      style.textContent = ".ssp-cms-drop-active:after{content:'Drop to add this section';position:fixed;z-index:9999;inset:auto 18px 18px;padding:14px 18px;border:2px dashed #d97724;border-radius:8px;background:#172b4d;color:#fff;text-align:center;font:700 15px/1.3 sans-serif;pointer-events:none;box-shadow:0 8px 30px rgba(0,0,0,.2)}" + '.ssp-cms-preview-block{position:relative;cursor:pointer;outline:2px solid transparent;outline-offset:-2px;transition:outline-color .12s ease}.ssp-cms-preview-block:hover{outline-color:#d97724}.ssp-cms-preview-block.is-selected{outline:3px solid #d97724;outline-offset:-3px}.ssp-cms-preview-block:after{content:"Select · double-click text to edit";position:absolute;z-index:20;top:8px;right:8px;padding:4px 8px;border-radius:4px;background:#172b4d;color:#fff;font:600 11px/1.2 sans-serif;opacity:0;pointer-events:none}.ssp-cms-preview-block:hover:after{opacity:1}.ssp-cms-preview-block [data-cms-editable]{cursor:text}.ssp-cms-preview-block [contenteditable=true]{outline:2px solid #d97724;outline-offset:3px;background:rgba(255,255,255,.92);color:#172b4d;min-width:1em}.ssp-cms-image-edit-host{position:relative}.ssp-cms-image-edit{position:absolute;z-index:30;top:12px;right:12px;padding:9px 12px;border:1px solid #fff;border-radius:5px;background:#172b4d;color:#fff;font:600 12px/1.2 sans-serif;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.2)}.ssp-cms-image-edit:focus-visible{outline:3px solid #d97724;outline-offset:3px}';
      previewDoc.head.appendChild(style);
      var openMediaPicker = function (mediaTarget) {
        var mediaBlock = mediaTarget.closest('[data-cms-block-id]');
        var mediaEditor = mediaBlock && document.getElementById('block-' + mediaBlock.getAttribute('data-cms-block-id'));
        var mediaForm = mediaEditor && mediaEditor.querySelector('form[data-autosave-block]');
        var mediaField = mediaTarget.getAttribute('data-cms-media-field');
        var itemIndex = mediaTarget.getAttribute('data-cms-item-index');
        var mediaName = itemIndex === null ? 'c[' + mediaField + ']' : 'c[items][' + itemIndex + '][' + mediaField + ']';
        var mediaSelect = mediaForm && mediaForm.elements.namedItem(mediaName);
        var mediaButton = mediaSelect && mediaEditor.querySelector('[data-media-picker-open][data-media-target="' + mediaSelect.id + '"]');
        if (!mediaButton) return;
        mediaEditor.open = true;
        mediaEditor.scrollIntoView({behavior:'smooth', block:'center'});
        mediaButton.click();
        if (previewStatus) previewStatus.textContent = 'Choose a replacement image from the media library';
      };
      previewDoc.querySelectorAll('[data-cms-media-field]').forEach(function (image) {
        var host = image.closest('figure') || image.closest('.hero-m');
        if (!host || host.querySelector('[data-cms-image-edit]')) return;
        host.classList.add('ssp-cms-image-edit-host');
        var button = previewDoc.createElement('button');
        button.type = 'button';
        button.className = 'ssp-cms-image-edit';
        button.setAttribute('data-cms-image-edit', image.getAttribute('data-cms-media-field'));
        button.setAttribute('aria-label', 'Change section image');
        button.textContent = 'Change image';
        button.addEventListener('click', function (event) {
          event.stopPropagation();
          openMediaPicker(image);
        });
        image.addEventListener('dblclick', function (event) {
          event.preventDefault();
          event.stopPropagation();
          openMediaPicker(image);
        }, true);
        host.appendChild(button);
      });
      previewDoc.querySelectorAll('[data-cms-block-id]').forEach(function (previewBlock) {
        previewBlock.addEventListener('click', function (event) {
          if (event.target.closest('[data-cms-image-edit]')) return;
          var editorBlock = document.getElementById('block-' + previewBlock.getAttribute('data-cms-block-id'));
          if (!editorBlock) return;
          event.preventDefault();
          editorBlock.open = true;
          editorBlock.scrollIntoView({behavior:'smooth', block:'center'});
          previewDoc.querySelectorAll('[data-cms-block-id].is-selected').forEach(function (node) { node.classList.remove('is-selected'); });
          document.querySelectorAll('[data-sortable-block]').forEach(function (node) { node.classList.remove('is-canvas-selected'); });
          previewBlock.classList.add('is-selected');
          editorBlock.classList.add('is-canvas-selected');
          if (previewStatus) previewStatus.textContent = 'Section selected · edit its fields below';
        }, true);
      });
      previewDoc.querySelectorAll('[data-cms-editable]').forEach(function (editable) {
        var interactionTarget = editable.closest('a') || editable;
        editable.setAttribute('data-cms-inline-ready', 'true');
        interactionTarget.addEventListener('dblclick', function (event) {
          var previewBlock = editable.closest('[data-cms-block-id]');
          var editorBlock = previewBlock && document.getElementById('block-' + previewBlock.getAttribute('data-cms-block-id'));
          var form = editorBlock && editorBlock.querySelector('form[data-autosave-block]');
          if (!form) return;
          var field = editable.getAttribute('data-cms-field');
          var itemIndex = editable.getAttribute('data-cms-item-index');
          var name = itemIndex === null ? 'c[' + field + ']' : 'c[items][' + itemIndex + '][' + field + ']';
          var input = form.elements.namedItem(name);
          if (!input || !('value' in input)) return;
          event.preventDefault();
          event.stopPropagation();
          editorBlock.open = true;
          editorBlock.scrollIntoView({behavior:'smooth', block:'center'});
          if (editable.hasAttribute('data-cms-richtext')) {
            input.focus({preventScroll:true});
            if (previewStatus) previewStatus.textContent = 'Rich text selected · use the formatting toolbar below';
            return;
          }
          editable.dataset.originalText = editable.innerText;
          editable.setAttribute('contenteditable', 'true');
          editable.setAttribute('spellcheck', 'true');
          editable.focus();
          editable.addEventListener('keydown', function cancelEdit(keyEvent) {
            if (keyEvent.key !== 'Escape') return;
            keyEvent.preventDefault();
            editable.innerText = editable.dataset.originalText || '';
            editable.removeAttribute('contenteditable');
            editable.removeAttribute('spellcheck');
            editable.removeEventListener('keydown', cancelEdit);
          });
          editable.addEventListener('blur', function finishEdit() {
            if (!editable.isContentEditable) return;
            input.value = editable.innerText.replace(/\u00a0/g, ' ').trim();
            editable.removeAttribute('contenteditable');
            editable.removeAttribute('spellcheck');
            input.dispatchEvent(new Event('input', {bubbles:true}));
            input.dispatchEvent(new Event('change', {bubbles:true}));
          }, {once:true});
        }, true);
      });
      previewDoc.addEventListener('dragover', function (event) {
        var types = event.dataTransfer && event.dataTransfer.types;
        if (!types || Array.prototype.indexOf.call(types, 'application/x-ssp-block-type') < 0) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        previewDoc.body.classList.add('ssp-cms-drop-active');
      });
      previewDoc.addEventListener('dragleave', function (event) {
        if (event.target === previewDoc.documentElement || event.target === previewDoc.body) previewDoc.body.classList.remove('ssp-cms-drop-active');
      });
      previewDoc.addEventListener('drop', function (event) {
        var type = event.dataTransfer && event.dataTransfer.getData('application/x-ssp-block-type');
        if (!type) return;
        event.preventDefault();
        previewDoc.body.classList.remove('ssp-cms-drop-active');
        addDroppedBlock(type);
      });
      previewDoc.documentElement.setAttribute('data-cms-editor-bound', 'true');
    };
    if (previewFrame) {
      previewFrame.addEventListener('load', bindPreviewEditor);
      try { if (previewFrame.contentDocument && previewFrame.contentDocument.readyState === 'complete') bindPreviewEditor(); } catch (error) {}
    }
    var renumberBlocks = function () {
      sortableList.querySelectorAll('[data-sortable-block]').forEach(function (block, index) {
        var title = block.querySelector('.ssp-admin-block-title');
        if (title) title.textContent = (index + 1) + '. ' + title.textContent.replace(/^\d+\.\s*/, '');
      });
    };
    sortableList.addEventListener('dragstart', function (event) {
      if (!event.target.closest('.ssp-admin-drag-handle')) { event.preventDefault(); return; }
      draggedBlock = event.target.closest('[data-sortable-block]');
      if (!draggedBlock) { event.preventDefault(); return; }
      draggedBlock.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', draggedBlock.getAttribute('data-block-id'));
    });
    sortableList.addEventListener('dragover', function (event) {
      if (!draggedBlock) return;
      var target = event.target.closest('[data-sortable-block]');
      if (!target || target === draggedBlock) return;
      event.preventDefault();
      var rect = target.getBoundingClientRect();
      sortableList.insertBefore(draggedBlock, event.clientY > rect.top + rect.height / 2 ? target.nextSibling : target);
    });
    sortableList.addEventListener('drop', function (event) {
      if (!draggedBlock) return;
      event.preventDefault();
      var order = Array.prototype.map.call(sortableList.querySelectorAll('[data-sortable-block]'), function (block) { return block.getAttribute('data-block-id'); });
      var params = new URLSearchParams();
      order.forEach(function (id) { params.append('order[]', id); });
      if (reorderToken) params.set('_csrf', reorderToken.value);
      if (previewStatus) previewStatus.textContent = 'Saving new section order…';
      fetch(sortableList.getAttribute('data-reorder-url'), {
        method: 'POST', credentials: 'same-origin',
        headers: {'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-CSRF-Token': reorderToken ? reorderToken.value : ''},
        body: params.toString()
      }).then(function (response) {
        if (!response.ok) throw new Error('The new order could not be saved.');
        return response.json();
      }).then(function (result) {
        if (!result.ok) throw new Error(result.message || 'The new order could not be saved.');
        updateHistoryControls(result.history);
        renumberBlocks();
        if (previewFrame) previewFrame.src = previewFrame.src.split('?')[0] + '?v=' + Date.now();
        if (previewStatus) previewStatus.textContent = 'Order saved · draft preview updated';
      }).catch(function () {
        if (previewStatus) previewStatus.textContent = 'Could not save the order. Refresh and try again.';
        window.setTimeout(function () { window.location.reload(); }, 900);
      });
    });
    sortableList.addEventListener('dragend', function () {
      if (draggedBlock) draggedBlock.classList.remove('is-dragging');
      draggedBlock = null;
    });
    sortableList.querySelectorAll('.ssp-admin-drag-handle').forEach(function (handle) {
      handle.addEventListener('pointerdown', function (event) {
        if (event.button !== 0) return;
        var block = handle.closest('[data-sortable-block]');
        if (!block) return;
        event.preventDefault();
        draggedBlock = block;
        block.classList.add('is-dragging');
        if (handle.setPointerCapture) handle.setPointerCapture(event.pointerId);
      });
      handle.addEventListener('pointermove', function (event) {
        if (!draggedBlock || !handle.hasPointerCapture || !handle.hasPointerCapture(event.pointerId)) return;
        var under = document.elementFromPoint(event.clientX, event.clientY);
        var target = under && under.closest('[data-sortable-block]');
        if (!target || target === draggedBlock || !sortableList.contains(target)) return;
        var rect = target.getBoundingClientRect();
        sortableList.insertBefore(draggedBlock, event.clientY > rect.top + rect.height / 2 ? target.nextSibling : target);
      });
      var finishPointerSort = function (event) {
        if (!draggedBlock) return;
        sortableList.dispatchEvent(new Event('drop', {bubbles:true,cancelable:true}));
        draggedBlock.classList.remove('is-dragging');
        draggedBlock = null;
        if (handle.hasPointerCapture && handle.hasPointerCapture(event.pointerId)) handle.releasePointerCapture(event.pointerId);
      };
      handle.addEventListener('pointerup', finishPointerSort);
      handle.addEventListener('pointercancel', finishPointerSort);
    });

    document.querySelectorAll('[data-preview-width]').forEach(function (button) {
      button.addEventListener('click', function () {
        var width = button.getAttribute('data-preview-width');
        if (!previewStage) return;
        previewStage.setAttribute('data-viewport', width);
        document.querySelectorAll('[data-preview-width]').forEach(function (item) {
          var active = item === button;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
      });
    });
    var refreshPreview = document.querySelector('[data-preview-refresh]');
    if (refreshPreview && previewFrame) refreshPreview.addEventListener('click', function () {
      previewFrame.src = previewFrame.src.split('?')[0] + '?v=' + Date.now();
      if (previewStatus) previewStatus.textContent = 'Preview refreshed';
    });
    renumberBlocks();
  }

})();
(function(){
  var dialog=document.querySelector('[data-drive-picker]');
  if(!dialog)return;
  var grid=dialog.querySelector('[data-drive-grid]'),search=dialog.querySelector('[data-drive-search]'),upload=dialog.querySelector('[data-drive-upload]'),status=dialog.querySelector('[data-drive-status]'),context=dialog.querySelector('[data-drive-context]');
  var target=null,visibility='public',category='images',request=0,timer=null;
  var csrf=function(){var field=document.querySelector('input[name="_csrf"]');return field?field.value:''};
  var load=function(){var current=++request;grid.replaceChildren();var loading=document.createElement('p');loading.className='muted';loading.textContent='Loading your library…';grid.append(loading);var query=search.value.trim();return fetch('/admin/media/search?q='+encodeURIComponent(query)+'&category='+encodeURIComponent(category)+'&visibility='+visibility,{credentials:'same-origin',headers:{Accept:'application/json'}}).then(function(r){if(!r.ok)throw new Error('Could not load your media library.');return r.json()}).then(function(data){if(current!==request)return;grid.replaceChildren();(data.items||[]).forEach(function(item){var button=document.createElement('button');button.type='button';button.className='ssp-drive-item';var icon=document.createElement('span');icon.className='ssp-drive-item-icon';if(item.media_category==='images'&&item.visibility==='public'&&item.public_id){var thumb=document.createElement('img');thumb.src='/media/'+encodeURIComponent(item.public_id);thumb.alt='';thumb.loading='lazy';icon.append(thumb)}else icon.textContent=item.media_category==='videos'?'▶':item.media_category==='audio'?'♫':'▤';var name=document.createElement('strong');name.textContent=item.original_name;var meta=document.createElement('small');meta.textContent=item.media_category+' · '+(Number(item.size_bytes||0)/1048576).toFixed(2)+' MB';button.dataset.mediaId=String(item.id);button.append(icon,name,meta);button.addEventListener('click',function(){if(!target)return;var value=String(item.id),option=Array.from(target.options).find(function(o){return o.value===value});if(!option){option=document.createElement('option');option.value=value;option.textContent=item.original_name;target.append(option)}target.value=value;target.dispatchEvent(new Event('change',{bubbles:true}));target.dispatchEvent(new Event('input',{bubbles:true}));dialog.close()});grid.append(button)});if(!data.items||!data.items.length){var empty=document.createElement('p');empty.className='muted';empty.textContent=query?'No files match your search.':'No files in this category yet. Upload one to get started.';grid.append(empty)}if(status)status.textContent=(data.total||0)+' files';}).catch(function(e){if(current!==request)return;grid.replaceChildren();var error=document.createElement('p');error.className='muted';error.textContent=e.message;grid.append(error)})};
  var open=function(select,button){target=select;visibility=select.name==='cover_media_id'?'public':'private';category=select.name==='cover_media_id'?'images':'all';context.textContent=visibility==='public'?'Website images selected here can appear on published public pages.':'Learning and product files selected here stay behind the relevant access checks.';dialog.querySelectorAll('[data-drive-category]').forEach(function(tab){var active=tab.dataset.driveCategory===category;tab.hidden=visibility==='public'&&tab.dataset.driveCategory!=='images';tab.classList.toggle('is-active',active)});search.value='';upload.accept=category==='images'?'image/*':'.pdf,.doc,.docx,.txt,.rtf,.zip,image/*,video/*,audio/*';load();dialog.showModal();search.focus()};
  document.querySelectorAll('select[name="cover_media_id"],select[name="media_id"]').forEach(function(select){if(select.dataset.driveEnhanced)return;select.dataset.driveEnhanced='1';var button=document.createElement('button');button.type='button';button.className='btn btn-sm ssp-drive-open';button.textContent='Browse library';button.addEventListener('click',function(){open(select,button)});select.insertAdjacentElement('afterend',button)});
  dialog.querySelector('[data-drive-close]').addEventListener('click',function(){dialog.close()});
  dialog.querySelectorAll('[data-drive-category]').forEach(function(tab){tab.addEventListener('click',function(){category=tab.dataset.driveCategory;dialog.querySelectorAll('[data-drive-category]').forEach(function(item){item.classList.toggle('is-active',item===tab)});load()})});
  search.addEventListener('input',function(){window.clearTimeout(timer);timer=window.setTimeout(load,180)});
  upload.addEventListener('change',async function(){var file=upload.files&&upload.files[0];upload.value='';if(!file)return;if(typeof window.SSPUploadFile!=='function'){status.textContent='Upload centre unavailable. Refresh and try again.';return}upload.disabled=true;status.textContent='Uploading '+file.name+'…';try{var saved=await window.SSPUploadFile(file,{csrf:csrf(),visibility:visibility});await load();var id=String(saved&&saved.id||'');var item=Array.from(grid.querySelectorAll('.ssp-drive-item')).find(function(button){return button.dataset.mediaId===id});if(item){item.click()}else status.textContent='Upload saved. Search for it or select it from the library.'}catch(error){status.textContent=error.message||'Upload failed. Check the shared upload centre.'}finally{upload.disabled=false}});
  dialog.addEventListener('click',function(event){if(event.target===dialog)dialog.close()});
})();
