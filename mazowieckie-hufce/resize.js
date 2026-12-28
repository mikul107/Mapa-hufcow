(() => {
  'use strict';
  const frames = () => [...document.querySelectorAll('iframe[data-mapa-hufcow]')];
  window.addEventListener('message', event => {
    const data = event.data;
    if (!data || typeof data !== 'object') return;
    const frame = frames().find(item => item.contentWindow === event.source);
    if (!frame) return;
    if (data.type === 'zhp-mapa-navigation-check' || data.type === 'zhp-mapa-navigate') {
      // Only a known, same-site plugin iframe may use the navigation bridge.
      let src;
      try { src = new URL(frame.src, location.href); } catch (_) { return; }
      if (src.origin !== location.origin || !src.pathname.endsWith('/mazowieckie-hufce/mapa.html')) return;
      if (event.origin !== 'null' && event.origin !== src.origin) return;
      if (data.type === 'zhp-mapa-navigation-check') {
        event.source.postMessage({type:'zhp-mapa-navigation-ready'}, '*');
      } else {
        try {
          if (typeof data.url !== 'string' || !/^https?:\/\//i.test(data.url)) return;
          const destination = new URL(data.url);
          if (!['http:','https:'].includes(destination.protocol) || destination.username || destination.password) return;
          window.location.assign(destination.href);
        } catch (_) {}
      }
      return;
    }
    if (data.type !== 'zhp-mapa-height' || !Number.isFinite(data.height)) return;
    const height = Math.min(3000, Math.max(350, Math.ceil(data.height)));
    frame.style.height = `${height}px`;
  });
  const request = frame => { if (frame.contentWindow) {
    frame.contentWindow.postMessage({type:'zhp-mapa-request-height'}, '*');
    try {
      const src = new URL(frame.src, location.href);
      if (src.origin === location.origin && src.pathname.endsWith('/mazowieckie-hufce/mapa.html')) {
        frame.contentWindow.postMessage({type:'zhp-mapa-navigation-ready'}, '*');
      }
    } catch (_) {}
  } };
  const init = () => frames().forEach(frame => {frame.addEventListener('load', () => request(frame)); request(frame);});
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
