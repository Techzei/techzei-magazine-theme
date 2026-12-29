/* Load Google only near a real slot and after any client consent gate. */
(function () {
  'use strict';
  var loading;
  function collapse(ins) {
    var slot = ins.closest('.tz-ad-slot');
    if (slot) slot.setAttribute('data-tz-unfilled', '');
  }
  function load(client) {
    if (!loading) {
      loading = new Promise(function (resolve, reject) {
        var script = document.createElement('script');
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(client);
        script.onload = resolve;
        script.onerror = reject;
        document.head.appendChild(script);
      });
    }
    return loading;
  }
  function request(ins) {
    if (!ins.isConnected || ins.closest('[data-tz-unfilled]')) return;
    var consent = typeof window.techzeiAdsConsent === 'function' ? window.techzeiAdsConsent(ins) : true;
    Promise.resolve(consent).then(function (allowed) {
      if (!allowed) { collapse(ins); return; }
      return load(ins.dataset.adClient).then(function () {
        var observer = new MutationObserver(function () {
          if (ins.getAttribute('data-ad-status') === 'unfilled') { collapse(ins); observer.disconnect(); }
          else if (ins.getAttribute('data-ad-status') === 'filled') observer.disconnect();
        });
        observer.observe(ins, { attributes: true, attributeFilter: ['data-ad-status'] });
        try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) { collapse(ins); }
      });
    }).catch(function () { collapse(ins); });
  }
  function schedule(ins) {
    if (!ins.closest('.tz-ad-slot--below-hero')) { request(ins); return; }
    // Do not compete with the homepage hero during the initial page load.
    function idle() {
      if ('requestIdleCallback' in window) window.requestIdleCallback(function () { request(ins); }, { timeout: 2000 });
      else window.setTimeout(function () { request(ins); }, 200);
    }
    if (document.readyState === 'complete') idle();
    else window.addEventListener('load', idle, { once: true });
  }
  function start() {
    var slots = document.querySelectorAll('.tz-ad-slot ins.adsbygoogle');
    if (!('IntersectionObserver' in window)) return; // Do not eagerly load ads on old browsers.
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { observer.unobserve(entry.target); schedule(entry.target); }
      });
    }, { rootMargin: '400px 0px' });
    slots.forEach(function (slot) { observer.observe(slot); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
}());
