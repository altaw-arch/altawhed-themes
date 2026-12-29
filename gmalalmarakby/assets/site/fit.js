/* The inner pages are the parent's, written in its own letters (Cairo), its own sizes in px and on white cards. This makes
   its styles follow this site: its letters (--font-body), the visitor's font size (أ− أ+: --fz) and its paper (--surface).
   It works on the styles as the browser has read them, so whatever the parent changes or adds is dressed here by itself,
   and none of its files is copied. Linked last in <head>, before anything is drawn. Not touched: this theme's own files,
   libraries (/vendor/), the editors' bar, and a value that already follows a variable
   (but --fs, the parent's own size of a text being read: the visitor's size goes over it). */
(function () {
  'use strict';
  var me = document.currentScript ? document.currentScript.src : '';
  var own = me.replace(/assets\/site\/fit\.js.*$/, '');
  var done = new WeakMap(); /* sheet → how many rules it had */
  var WHITE = /^(#fff|#ffffff|white|rgb\(255, 255, 255\))$/i;

  function dress(st) {
    var v = st.getPropertyValue('font-size');
    if (v && (v.indexOf('var(--fs)') >= 0 ? v.indexOf('--fz') < 0 : v.indexOf('px') > 0 && v.indexOf('var(') < 0)) st.setProperty('font-size', 'calc((' + v + ')*var(--fz,1))', st.getPropertyPriority('font-size'));
    v = st.getPropertyValue('font-family');
    if (v && /cairo/i.test(v)) {
      v = /^["']?cairo/i.test(v) ? 'var(--font-body)' : v.replace(/["']?cairo["']?(\s*,\s*sans-serif)?/i, 'var(--font-body)');
      st.setProperty('font-family', v, st.getPropertyPriority('font-family'));
    }
    if (WHITE.test(st.getPropertyValue('background-color'))) st.setProperty('background-color', 'var(--surface,#fff)', st.getPropertyPriority('background-color'));
  }
  function rules(list) {
    for (var i = 0; i < list.length; i++) {
      var r = list[i];
      if (r.type === 5) continue; /* @font-face */
      if (r.style) dress(r.style);
      if (r.cssRules && r.cssRules.length) rules(r.cssRules);
    }
  }
  function sheets() {
    for (var i = 0; i < document.styleSheets.length; i++) {
      var s = document.styleSheets[i], list, href = s.href || '';
      if (href && (href.indexOf(location.origin + '/') !== 0 || (own && href.indexOf(own) === 0) || /\/vendor\/|\/adminbar\.css|\/wp-(includes|admin)\//.test(href))) continue;
      try { list = s.cssRules; } catch (e) { continue; }
      if (!list || done.get(s) === list.length) continue;
      done.set(s, list.length);
      try { rules(list); } catch (e) { /* a rule the browser keeps to itself */ }
    }
  }
  function inline(el) {
    if (el.closest('.gm,.tab-bar,#wpadminbar')) return;
    if (el.hasAttribute('style')) dress(el.style);
    el.querySelectorAll('[style]').forEach(function (x) { if (!x.closest('.gm,.tab-bar,#wpadminbar')) dress(x.style); });
  }
  sheets();
  new MutationObserver(function (list) {
    var css = false;
    list.forEach(function (m) {
      if (m.target.nodeName === 'STYLE') css = true;
      m.addedNodes.forEach(function (n) {
        if (n.nodeType !== 1) return;
        if (n.nodeName === 'LINK') { n.addEventListener('load', sheets); css = true; return; }
        if (n.nodeName === 'STYLE' || n.querySelector('style,link')) css = true;
        inline(n);
      });
    });
    if (css) sheets();
  }).observe(document.documentElement, { childList: true, subtree: true });
  document.addEventListener('DOMContentLoaded', function () { sheets(); inline(document.body); });
  window.addEventListener('load', sheets);
})();
