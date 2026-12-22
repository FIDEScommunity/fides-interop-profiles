/**
 * FIDES Interop Profiles
 * The comparison is rendered by PHP; this script only changes which columns and
 * rows are visible.
 * © 2026 FIDES Labs BV
 */
(function () {
  'use strict';

  var MAX = 3;
  var SELECTION_KEY = 'fides-interop-selected-profiles-v2';
  var ROWS_KEY = 'fides-interop-hide-empty';

  function read(key) {
    try { return window.localStorage.getItem(key); } catch (e) { return null; }
  }

  function write(key, value) {
    try { window.localStorage.setItem(key, value); } catch (e) { /* private mode */ }
  }

  function init(root) {
    var all = function (selector, scope) {
      return Array.prototype.slice.call((scope || root).querySelectorAll(selector));
    };
    var checks = all('[data-ip-check]');
    if (!checks.length) return;

    var drafts = all('[data-ip-draft]');
    var available = checks.map(function (input) { return input.value; });
    var defaults = (root.getAttribute('data-defaults') || '').split(',').filter(Boolean);
    var matrix = root.querySelector('[data-ip-matrix]');
    var table = matrix.querySelector('table');
    var rows = root.querySelector('[data-ip-rows]');
    var empty = root.querySelector('[data-ip-empty]');
    var showAll = root.querySelector('[data-ip-show-all]');
    var dialog = root.querySelector('[data-ip-dialog]');
    var pager = root.querySelector('[data-ip-pager]');
    var range = root.querySelector('[data-ip-range]');
    var scope = root.querySelector('[data-ip-scope]');
    var prev = root.querySelector('[data-ip-prev]');
    var next = root.querySelector('[data-ip-next]');
    var offset = 0;
    var linked = new URLSearchParams(window.location.search).get('profile');
    if (available.indexOf(linked) === -1) linked = null;

    function text(name, values) {
      var source = root.querySelector('[data-ip-string="' + name + '"]').textContent;
      return source.replace(/\{(\w+)\}/g, function (match, key) {
        return Object.prototype.hasOwnProperty.call(values || {}, key) ? values[key] : match;
      });
    }

    function setText(element, value) {
      if (element && element.textContent !== value) element.textContent = value;
    }

    /** Keep data order, drop unknown ids and duplicates. */
    function clean(ids) {
      return available.filter(function (id) { return ids.indexOf(id) !== -1; });
    }

    function initialSelection() {
      if (linked) {
        var ids = [linked].concat(defaults.filter(function (id) { return id !== linked; }));
        return clean(ids.slice(0, MAX));
      }
      try {
        var stored = JSON.parse(read(SELECTION_KEY));
        if (Array.isArray(stored)) {
          var valid = clean(stored).slice(0, MAX);
          if (valid.length) return valid;
        }
      } catch (e) { /* fall through to the defaults */ }
      return clean(defaults);
    }

    var selected = initialSelection();

    /** A choice made by the visitor is remembered and replaces the incoming link. */
    function choose(ids) {
      selected = clean(ids);
      write(SELECTION_KEY, JSON.stringify(selected));
      var url = new URL(window.location.href);
      if (url.searchParams.has('profile')) {
        url.searchParams.delete('profile');
        window.history.replaceState(window.history.state, '', url);
      }
      render();
    }

    function syncChecks(inputs, ids) {
      inputs.forEach(function (input) {
        var on = ids.indexOf(input.value) !== -1;
        var blocked = (!on && ids.length >= MAX) || (on && ids.length === 1);
        input.checked = on;
        // aria-disabled keeps the checkbox focusable, so the reason stays reachable.
        if (blocked) {
          input.setAttribute('aria-disabled', 'true');
          if (!on) input.setAttribute('aria-describedby', 'fides-ip-limit');
        } else {
          input.removeAttribute('aria-disabled');
          input.removeAttribute('aria-describedby');
        }
      });
    }

    function capacity() {
      var rem = parseFloat(window.getComputedStyle(document.documentElement).fontSize) || 16;
      var wide = window.matchMedia('(min-width: 1024px)').matches;
      var width = matrix.clientWidth;
      var first = wide ? Math.min(14.6875 * rem, width * 0.28) : Math.min(6.5 * rem, width * 0.34);
      var fit = Math.max(1, Math.min(MAX, Math.floor((width - first) / (7.5 * rem))));
      root.style.setProperty('--ip-first', Math.round(first) + 'px');
      return fit;
    }

    function renderColumns() {
      var fit = capacity();
      var visible = Math.min(fit, selected.length);
      offset = Math.max(0, Math.min(offset, selected.length - visible));
      var shown = selected.slice(offset, offset + visible);

      all('[data-ip-col]').forEach(function (cell) {
        cell.hidden = shown.indexOf(cell.getAttribute('data-ip-col')) === -1;
      });
      all('[data-ip-span]').forEach(function (cell) { cell.colSpan = visible + 1; });

      pager.hidden = selected.length <= visible;
      if (!pager.hidden) {
        setText(range, text(visible === 1 ? 'single' : 'range', { from: offset + 1, to: offset + visible, total: selected.length }));
      }
      // aria-disabled instead of disabled: the focused arrow must not lose focus at the end.
      prev.setAttribute('aria-disabled', offset === 0 ? 'true' : 'false');
      next.setAttribute('aria-disabled', offset + visible >= selected.length ? 'true' : 'false');
      renderScope();
    }

    /** Say so when "Differences only" also looks at profiles that are paged out of view. */
    function renderScope() {
      scope.hidden = pager.hidden || rows.value !== 'differences';
    }

    /** Differences compare every selected profile, also the ones paged out of view. */
    function differs(row) {
      var values = selected.map(function (id) {
        return row.querySelector('[data-ip-col="' + id + '"]').getAttribute('data-ip-sig');
      });
      return values.some(function (value) { return value !== values[0]; });
    }

    function storeRows() {
      write(ROWS_KEY, { supported: 'true', differences: 'differences' }[rows.value] || 'false');
    }

    function renderRows() {
      var comparable = selected.length > 1;
      rows.querySelector('[value="differences"]').disabled = !comparable;
      if (!comparable && rows.value === 'differences') {
        rows.value = 'all';
        storeRows();
      }
      var mode = rows.value;
      var found = 0;
      all('[data-ip-group]').forEach(function (group) {
        var any = false;
        all('[data-ip-row]', group).forEach(function (row) {
          var supported = (row.getAttribute('data-supported') || '').split(' ');
          var show = mode === 'differences' ? differs(row)
            : mode !== 'supported' || selected.some(function (id) { return supported.indexOf(id) !== -1; });
          row.hidden = !show;
          any = any || show;
          if (show) found += 1;
        });
        group.hidden = !any;
      });
      var none = mode === 'differences' && !found;
      empty.classList.toggle('is-active', none);
      setText(empty.querySelector('[data-ip-empty-text]'), none ? text('nodiff') : '');
      showAll.hidden = !none;
      renderScope();
    }

    function render() {
      var values = { n: selected.length, max: MAX };
      syncChecks(checks, selected);
      setText(root.querySelector('[data-ip-count="desktop"]'), text('desktop', values));
      setText(root.querySelector('[data-ip-count="mobile"]'), text('mobile', values));
      var limit = root.querySelector('.fides-ip__controls [data-ip-limit]');
      setText(limit, text('limit'));
      limit.hidden = selected.length < MAX;
      renderColumns();
      renderRows();
    }

    checks.forEach(function (input) {
      input.addEventListener('change', function () {
        var ids = checks.filter(function (box) { return box.checked; }).map(function (box) { return box.value; });
        if (!ids.length || ids.length > MAX) {
          syncChecks(checks, selected);
          var limit = root.querySelector('.fides-ip__controls [data-ip-limit]');
          limit.hidden = false;
          setText(limit, text(ids.length ? 'limit' : 'minimum'));
          return;
        }
        offset = 0;
        choose(ids);
      });
    });

    root.querySelector('[data-ip-reset]').addEventListener('click', function () {
      offset = 0;
      choose(defaults);
    });

    rows.value = { 'true': 'supported', differences: 'differences' }[read(ROWS_KEY)] || 'all';
    rows.addEventListener('change', function () {
      storeRows();
      renderRows();
    });
    showAll.addEventListener('click', function () {
      rows.value = 'all';
      storeRows();
      renderRows();
      rows.focus();
    });

    function step(direction) {
      offset += direction;
      renderColumns();
    }
    prev.addEventListener('click', function () { if (prev.getAttribute('aria-disabled') !== 'true') step(-1); });
    next.addEventListener('click', function () { if (next.getAttribute('aria-disabled') !== 'true') step(1); });

    var touch = null;
    matrix.addEventListener('touchstart', function (event) {
      touch = event.touches.length === 1 ? { x: event.touches[0].clientX, y: event.touches[0].clientY } : null;
    }, { passive: true });
    matrix.addEventListener('touchend', function (event) {
      if (!touch || pager.hidden) return;
      var dx = event.changedTouches[0].clientX - touch.x;
      var dy = event.changedTouches[0].clientY - touch.y;
      touch = null;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) step(dx < 0 ? 1 : -1);
    }, { passive: true });

    /* Profile dialog: choices are provisional until "Compare profiles". */
    var draft = [];
    var opener = root.querySelector('[data-ip-open]');

    function renderDraft(message) {
      syncChecks(drafts, draft);
      setText(dialog.querySelector('[data-ip-count="dialog"]'), text('dialog', { n: draft.length, max: MAX }));
      var limit = dialog.querySelector('[data-ip-limit]');
      setText(limit, text(message || 'limit'));
      limit.hidden = !message && draft.length < MAX;
    }

    opener.addEventListener('click', function () {
      draft = selected.slice();
      renderDraft();
      dialog.showModal();
      document.documentElement.classList.add('fides-ip-locked');
    });
    dialog.addEventListener('close', function () {
      document.documentElement.classList.remove('fides-ip-locked');
      opener.focus({ preventScroll: true });
    });
    drafts.forEach(function (input) {
      input.addEventListener('change', function () {
        var ids = drafts.filter(function (box) { return box.checked; }).map(function (box) { return box.value; });
        if (!ids.length) {
          renderDraft('minimum');
        } else if (ids.length > MAX) {
          renderDraft('limit');
        } else {
          draft = ids;
          renderDraft();
        }
      });
    });
    dialog.querySelector('[data-ip-close]').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('[data-ip-draft-reset]').addEventListener('click', function () {
      draft = clean(defaults);
      renderDraft();
    });
    dialog.querySelector('[data-ip-apply]').addEventListener('click', function () {
      offset = 0;
      choose(draft);
      dialog.close();
    });

    /* The column headers stick below whatever stays fixed at the top. */
    function stickyOffset() {
      var top = 0;
      var bar = document.getElementById('wpadminbar');
      if (bar && window.getComputedStyle(bar).position === 'fixed') top += bar.offsetHeight;
      var header = document.querySelector('.fides-ds-shell > header');
      if (header && /fixed|sticky/.test(window.getComputedStyle(header).position)) top += header.offsetHeight;
      root.style.setProperty('--ip-sticky-top', top + 'px');
    }

    var frame = 0;
    var width = 0;
    function onResize() {
      window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(function () {
        stickyOffset();
        if (matrix.clientWidth !== width) {
          width = matrix.clientWidth;
          renderColumns();
        }
        if (dialog.open && window.matchMedia('(min-width: 1024px)').matches) dialog.close();
      });
    }
    window.addEventListener('resize', onResize);
    // Text-only zoom changes the size of the table but not of the window.
    if (window.ResizeObserver) {
      var lastHeight = 0;
      new ResizeObserver(function () {
        var height = table.tHead.offsetHeight;
        if (height !== lastHeight) {
          lastHeight = height;
          width = 0;
          onResize();
        }
      }).observe(table.tHead);
    }

    window.addEventListener('pageshow', function (event) {
      if (event.persisted) render();
    });

    stickyOffset();
    render();
    // A linked profile is visible at once, also when not every column fits.
    if (linked) {
      var fit = capacity();
      offset = Math.max(0, selected.indexOf(linked) - fit + 1);
      renderColumns();
    }
    width = matrix.clientWidth;
    root.classList.add('is-ready');
  }

  function boot() {
    var root = document.getElementById('fides-interop-matrix-root');
    if (root) init(root);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
