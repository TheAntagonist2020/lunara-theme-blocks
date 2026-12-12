/*!
 * Lunara Film · Edition 2027 · lunara-edition.js (under 6 KB)
 * Enhancement only: the page works in full without it. No dependencies. Safe with defer.
 * Safe to run twice (data-ed-ready): call lunaraEditionInit() after new markup. Hooks: SPEC.md.
 */
(function (w, d) {
  'use strict';

  var calm = w.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function one(sel, ctx) { return (ctx || d).querySelector(sel); }
  function all(sel, ctx) { return Array.prototype.slice.call((ctx || d).querySelectorAll(sel)); }
  function on(el, type, fn) { el.addEventListener(type, fn, { passive: true }); }
  function off(btn, yes) { btn.setAttribute('aria-disabled', String(!!yes)); }
  function fresh(el) {
    if (el.hasAttribute('data-ed-ready')) { return false; }
    el.setAttribute('data-ed-ready', '');
    return true;
  }
  function framed(fn) {
    var busy = 0;
    return function () {
      if (!busy) { busy = w.requestAnimationFrame(function () { busy = 0; fn(); }); }
    };
  }

  /* Header: MENU opens the panel (aria-expanded); Escape closes it and returns focus. The search
     link and its dialog leave it open, so focus can return. is-compact: the logo row is gone. */
  function header(el) {
    var btn = one('[data-ed-menu]', el);
    function isOpen() { return btn.getAttribute('aria-expanded') === 'true'; }
    function set(open, focus) {
      btn.setAttribute('aria-expanded', String(!!open));
      if (focus) { btn.focus(); }
    }
    function held(t) { return t.closest('[data-lunara-search-open],[role=dialog]'); }
    if (btn) {
      on(btn, 'click', function () { set(!isOpen()); });
      on(el, 'keydown', function (e) { if (e.key === 'Escape' && isOpen()) { set(false, true); } });
      on(el, 'click', function (e) { if (isOpen() && e.target.closest('a') && !held(e.target)) { set(false); } });
      on(el, 'focusout', function (e) {
        if (isOpen() && e.relatedTarget && !el.contains(e.relatedTarget) && !held(e.relatedTarget)) { set(false); }
      });
      on(d, 'click', function (e) { if (isOpen() && !el.contains(e.target) && !held(e.target)) { set(false); } });
    }
    var compact = framed(function () { el.classList.toggle('is-compact', w.scrollY > 60); });
    on(w, 'scroll', compact);
    compact();
  }

  /* Ticker: double the list; the CSS runs it. No Pause button, no run. A focused item is
     scrolled into the window. Reduced motion: a still strip. */
  function ticker(el) {
    var track = one('[data-ed-ticker-track]', el);
    var list = track && track.firstElementChild;
    var btn = one('[data-ed-ticker-toggle]', el);
    if (!list || !btn || calm) { return; }
    var copy = list.cloneNode(true);
    copy.setAttribute('aria-hidden', 'true');
    all('a', copy).forEach(function (a) { a.tabIndex = -1; });
    track.appendChild(copy);
    el.style.setProperty('--ed-tick', Math.max(30, Math.round(list.scrollWidth / 45)) + 's');
    el.classList.add('is-running');
    on(track, 'focusin', function (e) { e.target.scrollIntoView({ block: 'nearest', inline: 'start' }); });
    on(track, 'focusout', function () { track.parentNode.scrollLeft = 0; });
    btn.hidden = false;
    on(btn, 'click', function () {
      var stop = el.classList.toggle('is-paused');
      btn.textContent = btn.getAttribute(stop ? 'data-ed-play' : 'data-ed-pause') || (stop ? 'Play' : 'Pause');
    });
  }

  /* Rail: previous and next scroll the track by most of a screen. */
  function rail(el) {
    var track = one('[data-ed-rail-track]', el);
    var prev = one('[data-ed-rail-prev]', el);
    var next = one('[data-ed-rail-next]', el);
    if (!track || !prev || !next) { return; }
    var state = framed(function () {
      var max = track.scrollWidth - track.clientWidth;
      var x = track.scrollLeft;
      prev.hidden = next.hidden = max < 8;
      off(prev, x < 4);
      off(next, x > max - 4);
    });
    function go(dir) { track.scrollBy({ left: dir * track.clientWidth * 0.8, behavior: calm ? 'auto' : 'smooth' }); }
    on(prev, 'click', function () { go(-1); });
    on(next, 'click', function () { go(1); });
    on(track, 'scroll', state);
    on(w, 'resize', state);
    state();
  }

  /* Ceremony strip: a bar under the pointer, or previous and next, writes that ceremony
     into the readout and its link. */
  function strip(el) {
    var bars = all('[data-ed-bar]', el);
    var out = one('[data-ed-strip-readout]', el);
    var link = one('[data-ed-strip-link]', el);
    var prev = one('[data-ed-strip-prev]', el);
    var next = one('[data-ed-strip-next]', el);
    var at = bars.length - 1;
    if (at < 0 || !out) { return; }
    function show(n) {
      at = Math.max(0, Math.min(bars.length - 1, n));
      var bar = bars[at];
      var name = d.createElement('b');
      bars.forEach(function (b) { b.classList.toggle('is-current', b === bar); });
      name.textContent = bar.getAttribute('data-ed-name') || '';
      out.textContent = ' ' + (bar.getAttribute('data-ed-read') || '');
      out.insertBefore(name, out.firstChild);
      if (link && bar.getAttribute('data-ed-href')) { link.href = bar.getAttribute('data-ed-href'); }
      if (prev && next) { off(prev, at === 0); off(next, at === bars.length - 1); }
    }
    bars.forEach(function (bar, n) {
      on(bar, 'pointerenter', function () { show(n); });
      on(bar, 'click', function () { show(n); });
    });
    if (prev && next) {
      prev.hidden = next.hidden = false;
      on(prev, 'click', function () { show(at - 1); });
      on(next, 'click', function () { show(at + 1); });
    }
    show(at);
  }

  function init() {
    all('[data-ed-header]').filter(fresh).forEach(header);
    all('[data-ed-ticker]').filter(fresh).forEach(ticker);
    all('[data-ed-rail]').filter(fresh).forEach(rail);
    all('[data-ed-strip]').filter(fresh).forEach(strip);
  }

  w.lunaraEditionInit = init;
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
}(window, document));
