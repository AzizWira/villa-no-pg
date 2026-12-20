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

  // Shapes follow the destination page, while the existing navigation remains visible.
  const line = (kind = '') => `<span class="skeleton-line ${kind}"></span>`;
  const block = (kind = '') => `<div class="skeleton-block ${kind}"></div>`;
  const repeat = (count, render) => Array.from({length: count}, (_, index) => render(index)).join('');
  const panel = content => `<section class="panel loading-panel">${content}</section>`;
  const heading = () => `<div class="loading-heading">${line('loading-title')}${line('short')}</div>`;
  const fields = count => `<div class="loading-fields">${repeat(count, () => `<div>${line('loading-label')}${block('loading-input')}</div>`)}</div>`;
  const table = (columns = 4, rows = 5, photo = false) => `<div class="loading-table panel" style="--loading-columns:${columns}">${line('loading-title')}${repeat(rows, index => `<div class="loading-table-row">${repeat(columns, column => `<div>${photo && column===0 && index>0 ? `<div class="loading-table-photo">${block('loading-thumb')}${line()}</div>` : line(column === 0 ? '' : 'short')}</div>`)}</div>`)}</div>`;
  const metrics = count => `<div class="loading-metrics">${repeat(count, () => panel(line('short')+line('loading-value')))}</div>`;
  const chart = (type = 'trend') => panel(line('loading-title')+`<div class="loading-chart loading-chart-${type}">${type === 'donut' ? block('loading-donut') : type === 'trend' ? repeat(4, () => line('loading-chart-gridline')) : repeat(6, () => block('loading-chart-bar'))}</div>`);
  const analytics = () => heading()+metrics(6)+`<div class="loading-analytics-grid">${chart()}${chart('donut')}</div>`+table(5,4);
  const form = (count, extra = '') => panel(line('loading-title')+fields(count)+extra);
  const plans = count => repeat(count, () => `<article class="plan-item skeleton-card loading-plan-item">${block('loading-plan-photo')}<div>${line('loading-title')}${fields(3)}${line('short')}</div>${block('loading-small-button')}</article>`);
  window.N2KLoading.plans = plans;
  const catalogCards = count => `<div class="villa-grid villa-responsive-list loading-cards">${cards(count)}</div>`;
  const mapList = () => repeat(5, () => `<div class="map-list-card loading-map-list-card">${block('loading-map-thumb')}<div>${line()}${line('short')}${line('loading-label')}</div></div>`);
  const mapSurface = () => `<div class="loading-map-surface">${block('loading-map-canvas')}<div class="loading-map-controls">${block('loading-map-control')}${block('loading-map-control')}</div>${repeat(3, () => block('loading-map-marker'))}</div>`;

  function pageShape(path) {
    if (path === '/') return ['home', `<div class="loading-home-hero"><div>${line('loading-label')}${line('loading-hero-title')}${line('loading-hero-title short')}${line()}${line('short')}<div class="loading-actions">${block('loading-button')}${block('loading-button')}</div></div>${block('loading-home-photo')}</div>${panel(fields(4))}${heading()}${catalogCards(3)}`];
    if (path === '/villa') return ['catalog', heading()+`<div class="loading-catalog-layout"><aside class="loading-catalog-filter">${form(7)}</aside><section><div class="loading-toolbar">${line('loading-title')}${block('loading-small-button')}</div>${catalogCards(3)}</section></div>`];
    if (/^\/villa\/[^/]+$/.test(path)) return ['detail', `<div class="loading-detail-hero">${block('loading-banner')}<div>${line('loading-hero-title')}${line('short')}</div></div><div class="loading-detail-layout"><section>${metrics(4)}${panel(line('loading-title')+line()+line('short'))}${panel(line('loading-title')+`<div class="loading-gallery-grid">${repeat(3,()=>block('loading-gallery-photo'))}</div>`)}</section>${form(3,line()+block('loading-button'))}</div>`];
    if (path === '/peta') return ['map', `<div class="loading-map-layout"><aside class="loading-map-sidebar">${heading()}${block('loading-input')}${mapList()}</aside>${mapSurface()}</div>`];
    if (path === '/favorit') return ['favorites', heading()+catalogCards(3)];
    if (path === '/bandingkan') return ['compare', heading()+`<div class="panel loading-compare"><div class="loading-compare-row">${line('short')}${repeat(3,()=>`<div>${block('loading-compare-photo')}${line()}${line('short')}</div>`)}</div>${repeat(5,()=>`<div class="loading-compare-row">${repeat(4,()=>line('short'))}</div>`)}</div>`];
    if (path === '/rencana-menginap') return ['plan', heading()+`<div class="loading-plan-layout"><div class="plan-list">${plans(2)}</div>${panel(line('loading-title')+line()+line('short')+block('loading-input')+block('loading-button'))}</div>`];
    if (path === '/login') return ['login', `<div class="loading-centered">${form(2,block('loading-button'))}</div>`];
    if (path.startsWith('/ulasan/')) return ['review', `<div class="loading-centered">${form(4,block('loading-button'))}</div>`];
    if (path === '/admin' || path === '/dashboard') return ['dashboard',metrics(6)+`<div class="loading-analytics-grid">${table(4,5)}${chart('bars')}</div>`];
    if (path === '/mitra') return ['partner-home', metrics(3)+heading()+catalogCards(3)];
    if (path === '/admin/analitik' || path === '/mitra/statistik') return ['analytics', analytics()];
    if (path === '/admin/villa') return ['units', heading()+table(5,6,true)];
    if (/^\/admin\/villa\/(tambah|[^/]+\/edit)$/.test(path) || /^\/mitra\/(pengajuan\/tambah|unit\/[^/]+\/ajukan-perubahan)$/.test(path)) return ['unit-form',heading()+form(6)+form(3)+form(4)];
    if (/^\/admin\/villa\/[^/]+\/harga$/.test(path)) return ['pricing', heading()+form(2)+panel(line('loading-title')+`<div class="loading-weekdays">${repeat(7,()=>block('loading-input'))}</div>`)+form(3)+table(4,3)];
    if (path === '/admin/reservasi') return ['reservations',heading()+`<div class="loading-two-column">${form(6,block('loading-button'))}${form(4,block('loading-button'))}</div>`+table(5,4)];
    if (path === '/admin/master') return ['masters',heading()+`<div class="loading-two-column">${form(3)+table(3,4)}${form(3)+table(3,4)}</div>`];
    if (path === '/admin/destinasi') return ['destinations',heading()+`<div class="loading-two-column">${form(5)}${table(4,6)}</div>`];
    if (path === '/admin/pengguna') return ['users',heading()+form(5)+table(5,4)];
    if (path === '/admin/ulasan') return ['reviews',heading()+form(3)+table(5,5)];
    if (path === '/admin/pengajuan' || path === '/mitra/pengajuan') return ['submissions',heading()+table(5,5)];
    if (path === '/admin/audit') return ['audit',heading()+table(5,7)];
    return ['content',heading()+panel(line()+line('short'))];
  }

  let resetTimer, overlay, busyMain;
  function clearNavigation() {
    clearTimeout(resetTimer);
    overlay?.remove();
    overlay = null;
    doc.body?.classList.remove('page-navigation-pending');
    if (busyMain) { busyMain.removeAttribute('aria-busy'); busyMain.inert=false; busyMain=null; }
  }
  function navigationSkeleton(url) {
    clearNavigation();
    const main = doc.querySelector('[data-page-content]');
    if (!main) return;
    const openMenu = doc.querySelector('[data-mobile-menu][aria-expanded="true"]');
    openMenu?.click();
    doc.querySelector('.sidebar.open [data-sidebar-close]')?.click();
    doc.querySelector('[data-filter-panel].open [data-filter-close]')?.click();
    const shell = main.closest('.dashboard-shell');
    const header = doc.querySelector('.dashboard-topbar, .site-header');
    const [shape, content] = pageShape(url.pathname.replace(/\/$/, '') || '/');
    overlay = doc.createElement('div');
    overlay.className = `page-loading-overlay loading-page-${shape}${shell ? ' loading-dashboard-shell' : ''}`;
    overlay.style.top = Math.max(0, header?.getBoundingClientRect().bottom || 0)+'px';
    overlay.style.left = Math.max(0, shell?.getBoundingClientRect().left || 0)+'px';
    overlay.setAttribute('role', 'status');
    overlay.innerHTML = `<span class="sr-only">Memuat halaman</span><div class="page-loading-inner" aria-hidden="true">${content}</div>`;
    main.setAttribute('aria-busy', 'true');
    main.inert=true;
    busyMain=main;
    doc.body.classList.add('page-navigation-pending');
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
