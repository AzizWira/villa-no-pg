(() => {
  const doc = document;
  doc.documentElement.dataset.loadingEnabled = 'true';
  const images = new WeakMap();
  const imageSelector = 'img[data-n2k-image]';
  const source = image => image.getAttribute('src') || image.getAttribute('srcset') || '';

  function prepare(image) {
    const url = source(image);
    if (!url) return;
    const previous = images.get(image);
    if (previous?.url === url) return;
    const request = {url, decoding: false};
    images.set(image, request);
    image.dataset.imageState = 'loading';
    if (image.complete) finish(image, request);
  }

  function finish(image, request = images.get(image)) {
    if (!request || request.url !== source(image) || request.decoding || !image.complete) return;
    if (!image.naturalWidth) {
      image.dataset.imageState = 'error';
      return;
    }
    request.decoding = true;
    const decode = image.decode ? image.decode() : Promise.resolve();
    decode.then(() => {
      if (images.get(image) === request && source(image) === request.url) image.dataset.imageState = 'loaded';
    }).catch(() => {
      if (images.get(image) === request && source(image) === request.url) image.dataset.imageState = 'error';
    });
  }

  function scan(node) {
    if (node.matches?.(imageSelector)) prepare(node);
    node.querySelectorAll?.(imageSelector).forEach(prepare);
  }

  for (const type of ['load', 'error']) {
    doc.addEventListener(type, event => {
      const image = event.target;
      if (!image.matches?.(imageSelector)) return;
      prepare(image);
      finish(image);
    }, true);
  }
  new MutationObserver(records => {
    for (const record of records) {
      if (record.type === 'attributes') scan(record.target);
      else record.addedNodes.forEach(scan);
    }
  }).observe(doc.documentElement, {childList: true, subtree: true, attributes: true, attributeFilter: ['src', 'srcset', 'data-n2k-image']});
  scan(doc);

  const lines = (label, count = 2) => `<div class="loading-lines" role="status"><span class="sr-only">${label}</span>${Array.from({length: count}, (_, i) => `<span class="skeleton-line${i === count - 1 ? ' short' : ''}" aria-hidden="true"></span>`).join('')}</div>`;
  const cards = count => '<article class="villa-card skeleton-card" aria-hidden="true"><div class="villa-image skeleton-image"></div><div class="villa-body"><span class="skeleton-line"></span><span class="skeleton-line short"></span><span class="skeleton-line"></span></div></article>'.repeat(count);

  function busy(element, label, count = 2) {
    element.setAttribute('aria-busy', 'true');
    element.innerHTML = lines(label, count);
  }
  function ready(element) {
    element.removeAttribute('aria-busy');
  }

  function fetchData(url, {timeoutMs = 30000, ...options} = {}) {
    if (options.signal) return fetch(url, options);
    if (typeof AbortSignal.timeout === 'function') return fetch(url, {...options, signal: AbortSignal.timeout(timeoutMs)});
    const controller = new AbortController();
    setTimeout(() => controller.abort(), timeoutMs);
    return fetch(url, {...options, signal: controller.signal});
  }

  function mapTiles(map, layer) {
    const element = map.getContainer();
    let timer, hasTile = false;
    const notice = document.createElement('div');
    notice.className = 'map-tile-notice';
    notice.setAttribute('role', 'status');
    notice.textContent = 'Peta dasar gagal dimuat. Coba periksa koneksi internet.';
    const stop = () => {
      clearTimeout(timer);
      element.classList.remove('map-loading');
      ready(element);
      if (!hasTile) element.append(notice);
    };
    layer.on('tileload', () => { hasTile = true; notice.remove(); });
    element.classList.add('map-loading');
    element.setAttribute('aria-busy', 'true');
    layer.once('load', stop);
    timer = setTimeout(stop, 15000);
    layer.addTo(map);
    return layer;
  }

  window.N2KLoading = {lines, cards, busy, ready, fetch: fetchData, mapTiles, image(image, url) {
    if (source(image) === url) return;
    image.dataset.imageState = 'loading';
    image.src = url;
    prepare(image);
  }};
  window.N2KSkeletonCards = cards;

  // Server-rendered GET pages keep the existing header while the next document is requested.
  let resetTimer, overlay;
  function clearNavigation() {
    clearTimeout(resetTimer);
    overlay?.remove();
    overlay = null;
    doc.querySelector('[data-page-content]')?.removeAttribute('aria-busy');
  }
  function navigationSkeleton(url) {
    clearNavigation();
    const main = doc.querySelector('[data-page-content]');
    if (!main) return;
    const rect = main.getBoundingClientRect();
    const header = doc.querySelector('.dashboard-topbar, .site-header');
    const top = Math.max(0, header?.getBoundingClientRect().bottom || 0);
    const dashboard = /^\/(admin|mitra|dashboard)(\/|$)/.test(url.pathname);
    const detail = /^\/villa\/[^/]+/.test(url.pathname);
    overlay = doc.createElement('div');
    overlay.className = 'page-loading-overlay';
    overlay.style.cssText = `top:${top}px;left:${Math.max(0,rect.left)}px;width:${Math.min(rect.width,innerWidth)}px;`;
    overlay.setAttribute('role', 'status');
    overlay.innerHTML = `<span class="sr-only">Memuat halaman</span><div class="page-loading-inner" aria-hidden="true"><div class="skeleton-line page-loading-title"></div><div class="skeleton-line short"></div>${dashboard ? '<div class="page-loading-stats">'+Array.from({length:3},()=>'<div class="panel"><span class="skeleton-line short"></span><span class="skeleton-line"></span></div>').join('')+'</div><div class="panel">'+Array.from({length:6},()=>'<div class="page-loading-row"><span class="skeleton-line"></span><span class="skeleton-line short"></span><span class="skeleton-line"></span></div>').join('')+'</div>' : detail ? '<div class="skeleton-image page-loading-hero"></div><div class="panel"><span class="skeleton-line"></span><span class="skeleton-line short"></span></div>' : '<div class="villa-grid villa-responsive-list">'+cards(3)+'</div>'}</div>`;
    main.setAttribute('aria-busy', 'true');
    doc.body.append(overlay);
    resetTimer = setTimeout(clearNavigation, 30000);
  }
  doc.addEventListener('click', event => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/^https?:$/.test(url.protocol) || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
    event.preventDefault();
    navigationSkeleton(url);
    // Give the browser one rendered frame before starting the full document request.
    requestAnimationFrame(() => requestAnimationFrame(() => location.assign(url.href)));
  });
  doc.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || form.method.toLowerCase() !== 'get' || (form.target && form.target !== '_self')) return;
    navigationSkeleton(new URL(form.action, location.href));
  });
  window.addEventListener('pageshow', event => { if (event.persisted) clearNavigation(); });
})();
