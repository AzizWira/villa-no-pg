(() => {
  const $ = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => [...r.querySelectorAll(s)];
  window.N2KMapPin = (color,kind) => {
    const symbols={villa:'<path d="M9 14l7-6 7 6v9h-5v-6h-4v6H9z"/>',tourism:'<path d="M8 21l6-10 4 6 3-4 5 8z"/><circle cx="22" cy="10" r="2"/>',landmark:'<path d="M16 9a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm-1 4h2v2h-2zm0 3h2v5h-2z" fill-rule="evenodd"/>'};
    return L.divIcon({className:'n2k-map-pin',html:`<svg width="34" height="44" viewBox="0 0 32 42" xmlns="http://www.w3.org/2000/svg"><path d="M16 40C12 33 2 23 2 16a14 14 0 1 1 28 0c0 7-10 17-14 24z" fill="${color}" stroke="white" stroke-width="2"/><g fill="white">${symbols[kind]}</g></svg>`,iconSize:[34,44],iconAnchor:[17,42],popupAnchor:[0,-40]});
  };
  const base = window.N2K?.baseUrl || '';
  const csrf = window.N2K?.csrf || '';
  const read = (key, fallback=[]) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
  const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch {} };
  const uniqueNumbers = arr => [...new Set(arr.map(Number).filter(Boolean))];

  window.N2KStore = {
    favorites: () => uniqueNumbers(read('n2k_favorites_real_catalog')),
    compare: () => uniqueNumbers(read('n2k_compare_real_catalog')),
    plan: () => read('n2k_plan_real_catalog'),
    setFavorites: ids => { write('n2k_favorites_real_catalog', uniqueNumbers(ids)); refreshCounts(); },
    setCompare: ids => { write('n2k_compare_real_catalog', uniqueNumbers(ids).slice(0,4)); refreshCounts(); },
    setPlan: rows => { write('n2k_plan_real_catalog', rows); refreshCounts(); },
  };

  function refreshCounts() {
    $$('[data-favorite-count]').forEach(el => el.textContent = N2KStore.favorites().length);
    $$('[data-compare-count]').forEach(el => el.textContent = N2KStore.compare().length);
    $$('[data-plan-count]').forEach(el => el.textContent = N2KStore.plan().length);
    $$('[data-favorite-id]').forEach(btn => {
      const active = N2KStore.favorites().includes(Number(btn.dataset.favoriteId));
      btn.classList.toggle('active', active);
      if (!$('[data-favorite-icon]',btn)) btn.textContent = active ? 'â™¥' : 'â™¡';
      btn.setAttribute('aria-pressed',String(active));
      btn.setAttribute('aria-label',active?'Hapus dari favorit':'Simpan favorit');
      btn.title=active?'Hapus dari favorit':'Simpan favorit';
    });
    $$('[data-compare-id]').forEach(btn => {
      const active = N2KStore.compare().includes(Number(btn.dataset.compareId));
      btn.classList.toggle('active',active);
      btn.setAttribute('aria-pressed',String(active));
      btn.title=active?'Hapus dari perbandingan':'Bandingkan';
      btn.setAttribute('aria-label',btn.title);
    });
    const compareUrl = `${base}/bandingkan?ids=${N2KStore.compare().join(',')}`;
    $$('[data-compare-link]').forEach(a => a.href = compareUrl);
  }

  async function track(event, villaId=null, metadata={}) {
    const body = new URLSearchParams({_token:csrf,event,metadata:JSON.stringify(metadata)});
    if (villaId) body.set('villa_id', villaId);
    try { await fetch(`${base}/api/analytics`, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body, keepalive:true}); } catch {}
  }
  window.N2KTrack = track;

  function toggleModal(name, open=true) {
    const modal = $(`[data-modal="${name}"]`); if (!modal) return;
    modal.classList.toggle('open', open); modal.setAttribute('aria-hidden', open?'false':'true');
    document.body.style.overflow = open ? 'hidden' : '';
  }
  $$('[data-close-modal]').forEach(el => el.addEventListener('click', () => { const modal=el.closest('.modal'); if(modal){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');} document.body.style.overflow=''; }));

  function normalizePhone(phone) {
    let p = String(phone||'').replace(/\D/g,'');
    if (p.startsWith('0')) p = '62' + p.slice(1);
    return p;
  }
  function waLink(phone, message='') { return `https://wa.me/${normalizePhone(phone)}?text=${encodeURIComponent(message)}`; }
  window.N2KWaLink = waLink;

  window.openAdminPicker = function(admins, message='', context={}) {
    admins = (admins||[]).filter(a=>a.whatsapp);
    if (!admins.length) { N2KDialog.show('Belum ada admin aktif untuk unit ini. Gunakan tombol WhatsApp umum.',{kind:'warning'}); return; }
    const go = admin => {
      track('whatsapp_click', context.villaId||null, {source:context.source||'unit',admin_id:admin.id,unit_ids:context.unitIds||[]});
      window.open(waLink(admin.whatsapp, message),'_blank','noopener');
    };
    if (admins.length === 1) { go(admins[0]); return; }
    let modal = $('[data-modal="admin-picker"]');
    if (!modal) {
      modal = document.createElement('div'); modal.className='modal'; modal.dataset.modal='admin-picker'; modal.innerHTML='<div class="modal-backdrop" data-dynamic-close></div><div class="modal-panel compact"><div class="modal-head"><div><small>Admin Penanggung Jawab</small><h3>Pilih Admin</h3></div><button class="icon-btn" type="button" data-dynamic-close aria-label="Tutup dialog"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div><div class="admin-list" data-picker-list></div></div>';
      document.body.appendChild(modal);
      modal.addEventListener('click',e=>{if(e.target.closest('[data-dynamic-close]')){modal.classList.remove('open');document.body.style.overflow='';}});
    }
    const list=$('[data-picker-list]',modal); list.innerHTML='';
    admins.forEach(admin=>{
      const row=document.createElement('div');row.className='admin-row';
      row.innerHTML=`<div><strong>${escapeHtml(admin.name)}</strong><small class="muted" style="display:block">${escapeHtml(admin.whatsapp)}${admin.unit_names?` Â· ${escapeHtml(admin.unit_names)}`:''}</small></div><button class="btn btn-primary btn-sm">Pilih</button>`;
      $('button',row).onclick=()=>{modal.classList.remove('open');document.body.style.overflow='';go(admin)};list.appendChild(row);
    });
    modal.classList.add('open'); document.body.style.overflow='hidden';
  };

  function escapeHtml(v='') { const d=document.createElement('div');d.textContent=v;return d.innerHTML.replaceAll('\"','&quot;').replaceAll("'", '&#39;'); }
  window.N2KEscape = escapeHtml;

  // Date cells use the API's reason, while checkout may legally fall on a booked night.
  window.N2KCalendar = {
    dayClass(days, checkout = false) {
      return (_selected, _dateStr, picker, day) => {
        const date = picker.formatDate(day.dateObj, 'Y-m-d');
        const row = days[date];
        if (!row || day.dateObj < new Date(new Date().setHours(0,0,0,0))) return;
        let kind = row.kind || (row.can_check_in ? 'available' : 'unavailable');
        let label = row.reason || 'Tersedia';
        if (checkout && picker.config.maxDate && picker.formatDate(picker.config.maxDate,'Y-m-d') === date && !row.can_check_in && !day.classList.contains('flatpickr-disabled') && !day.classList.contains('notAllowed')) {
          kind='checkout';label='Dapat check-out; malam ini '+(row.reason||'tidak tersedia').toLowerCase();
        }
        day.classList.add('n2k-calendar-'+kind);
        day.title = label;
        day.setAttribute('aria-label', (day.getAttribute('aria-label') || date)+', '+label);
      };
    },
    legend() {
      return '<div class="calendar-legend" aria-label="Legenda kalender"><span><i class="calendar-dot available"></i>Tersedia</span><span><i class="calendar-dot booked"></i>Terpesan</span><span><i class="calendar-dot blocked"></i>Diblokir</span><span><i class="calendar-dot maintenance"></i>Perawatan</span><span><i class="calendar-dot unavailable"></i>Tidak tersedia</span><span><i class="calendar-dot checkout"></i>Hanya check-out</span></div>';
    }
  };

  window.N2KInitDatePickers = function(root=document) {
    if (!window.flatpickr) return;
    $$('input[type="date"]:not([data-native-date])', root).forEach(input => {
      if (input._flatpickr) return;
      flatpickr(input, {
        locale: 'id', dateFormat: 'Y-m-d', altInput: true, altFormat: 'j F Y', allowInput: false,
        minDate: input.min || null, maxDate: input.max || null,
      });
    });
  };
  window.N2KInitDatePickers();

  const mobileMenuButton = $('[data-mobile-menu]');
  mobileMenuButton?.addEventListener('click', () => {
    const nav = $('[data-main-nav]');
    if (!nav) return;
    const open = nav.classList.toggle('open');
    mobileMenuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    mobileMenuButton.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  });
  const sidebar = $('[data-sidebar]');
  const sidebarToggle = $('[data-sidebar-toggle]');
  if(sidebar && sidebarToggle){
    const sidebarMedia=window.matchMedia('(max-width: 760px)');
    const sidebarOverlay=$('.sidebar-overlay');
    function toggleSidebar(open,restoreFocus=true){
      sidebar.classList.toggle('open',open);
      sidebarOverlay?.classList.toggle('open',open);
      sidebarToggle.setAttribute('aria-expanded',String(open));
      sidebar.inert=sidebarMedia.matches&&!open;
      document.body.classList.toggle('sidebar-open',open&&sidebarMedia.matches);
      if(open) $('[data-sidebar-close]',sidebar)?.focus();
      else if(restoreFocus&&sidebarMedia.matches) sidebarToggle.focus();
    }
    toggleSidebar(false,false);
    sidebarToggle.addEventListener('click',()=>toggleSidebar(!sidebar.classList.contains('open')));
    $$('[data-sidebar-close]').forEach(btn=>btn.addEventListener('click',()=>toggleSidebar(false)));
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&sidebar.classList.contains('open'))toggleSidebar(false);});
    sidebarMedia.addEventListener('change',()=>toggleSidebar(false,false));
  }

  const filterPanel = $('[data-filter-panel]');
  const filterToggle = $('[data-filter-open]');
  const filterOverlay = $('.filter-overlay');
  if(filterPanel && filterToggle){
    const filterMedia=window.matchMedia('(max-width: 1050px)');
    function syncFilterHeight(){
      if(filterMedia.matches)return;
      const available=Math.max(120,window.innerHeight-filterPanel.getBoundingClientRect().top-16);
      filterPanel.style.setProperty('--filter-available-height',available+'px');
    }
    syncFilterHeight();
    window.addEventListener('scroll',syncFilterHeight,{passive:true});
    window.addEventListener('resize',syncFilterHeight);
    function toggleFilter(open,restoreFocus=true){
      filterPanel.classList.toggle('open',open);
      filterOverlay?.classList.toggle('open',open);
      filterToggle.setAttribute('aria-expanded',String(open));
      document.body.classList.toggle('filter-open',open);
      filterPanel.inert=filterMedia.matches&&!open;
      if(open) $('[data-filter-close]',filterPanel)?.focus();
      else if(restoreFocus&&filterMedia.matches) filterToggle.focus();
    }
    toggleFilter(false,false);
    filterToggle.addEventListener('click',()=>toggleFilter(true));
    $$('[data-filter-close]').forEach(btn=>btn.addEventListener('click',()=>toggleFilter(false)));
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&filterPanel.classList.contains('open'))toggleFilter(false);});
    filterMedia.addEventListener('change',()=>toggleFilter(false,false));
  }

  const themeIcons = {
    light: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"></path></svg>',
    dark: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>'
  };

  function syncThemeToggle() {
    const theme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
    $$('[data-theme-toggle]').forEach(btn => {
      const icon = $('[data-theme-icon]', btn);
      if (icon) icon.innerHTML = themeIcons[theme];
      const target = theme === 'dark' ? 'terang' : 'gelap';
      btn.setAttribute('aria-label', `Ganti ke mode ${target}`);
      btn.setAttribute('title', `Ganti ke mode ${target}`);
    });
  }

  syncThemeToggle();
  $$('[data-theme-toggle]').forEach(btn => btn.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try{localStorage.setItem('n2k_theme', next);}catch{}
    syncThemeToggle();
  }));

  const passwordIcons = {
    show: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>',
    hide: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.4 0 2.6-.3 3.7-.7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  };
  $$('[data-password-toggle]').forEach(btn => {
    const field = btn.closest('.password-field');
    const input = field?.querySelector('input');
    const icon = $('[data-password-icon]', btn);
    if (!input) return;
    if (icon) icon.innerHTML = passwordIcons.show;
    btn.addEventListener('click', () => {
      const visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      if (icon) icon.innerHTML = visible ? passwordIcons.show : passwordIcons.hide;
      btn.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
      btn.setAttribute('title', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
    });
  });

  document.addEventListener('click', e => {
    const fav=e.target.closest('[data-favorite-id]');
    if (fav) {
      const id=Number(fav.dataset.favoriteId); let ids=N2KStore.favorites();
      const exists=ids.includes(id); ids=exists?ids.filter(x=>x!==id):[...ids,id]; N2KStore.setFavorites(ids); track(exists?'favorite_remove':'favorite_add',id); return;
    }
    const cmp=e.target.closest('[data-compare-id]');
    if (cmp) {
      const id=Number(cmp.dataset.compareId); let ids=N2KStore.compare();
      const exists=ids.includes(id); if(!exists&&ids.length>=4){N2KDialog.show('Maksimal 4 unit dapat dibandingkan.',{kind:'warning'});return;}
      ids=exists?ids.filter(x=>x!==id):[...ids,id];N2KStore.setCompare(ids);track(exists?'compare_remove':'compare_add',id);return;
    }
    const openWa=e.target.closest('[data-open-general-wa]');
    if(openWa){loadGeneralAdmins();return;}
    const openChat=e.target.closest('[data-open-chat]');
    if(openChat){const panel=$('[data-chat-panel]');panel?.classList.add('open');panel?.setAttribute('aria-hidden','false');setTimeout(()=>chatForm?.elements.question?.focus(),50);return;}
    if(e.target.closest('[data-close-chat]')){const panel=$('[data-chat-panel]');panel?.classList.remove('open');panel?.setAttribute('aria-hidden','true');return;}
    const external=e.target.closest('[data-track-external]');
    if(external){track(external.dataset.event,external.dataset.villaId||null,{platform:external.dataset.platform||'',url:external.href});}
  });

  async function loadGeneralAdmins(){
    const list=$('[data-general-admin-list]');toggleModal('general-wa',true);window.N2KLoading.busy(list,'Memuat kontak admin',3);
    try{
      const res=await window.N2KLoading.fetch(`${base}/api/admins/general`);if(!res.ok)throw new Error();const json=await res.json();const admins=json.data||[];
      if(!admins.length){list.innerHTML='<p class="muted">Belum ada admin aktif.</p>';return;}
      if(admins.length===1){toggleModal('general-wa',false);track('whatsapp_click',null,{source:'floating_general',admin_id:admins[0].id});window.open(waLink(admins[0].whatsapp,'Halo Admin N2K, saya ingin bertanya mengenai villa N2K.'),'_blank','noopener');return;}
      list.innerHTML='';admins.forEach(a=>{const row=document.createElement('div');row.className='admin-row';row.innerHTML=`<div><strong>${escapeHtml(a.name)}</strong><small class="muted" style="display:block">${escapeHtml(a.whatsapp)}</small></div><a class="btn btn-primary btn-sm" target="_blank" rel="noopener">Hubungi</a>`;const link=$('a',row);link.href=waLink(a.whatsapp,'Halo Admin N2K, saya ingin bertanya mengenai villa N2K.');link.onclick=()=>track('whatsapp_click',null,{source:'floating_general',admin_id:a.id});list.appendChild(row);});
    }catch{list.innerHTML='<p class="text-danger">Kontak gagal dimuat. Coba kembali.</p>'}finally{window.N2KLoading.ready(list);}
  }

  const CHAT_HISTORY_KEY = 'n2k_chat_history_v2';
  const CHAT_HISTORY_ENABLED_KEY = 'n2k_chat_history_enabled';
  const chatMessages = $('[data-chat-messages]');
  const chatForm = $('[data-chat-form]');
  const chatHistoryToggle = $('[data-chat-history-toggle]');
  const chatMode = $('[data-chat-mode]');
  let chatSession = [];
  let chatPending = false;
  let chatRequestId = 0;
  const chatSubmit = chatForm?.querySelector("button[type=submit]");

  function chatHistoryEnabled() {
    try { return localStorage.getItem(CHAT_HISTORY_ENABLED_KEY) === '1'; } catch { return false; }
  }
  function storedChatHistory() {
    const rows = read(CHAT_HISTORY_KEY, []);
    return Array.isArray(rows) ? rows.filter(x => x && ['user','assistant'].includes(x.role) && typeof x.content === 'string').slice(-40) : [];
  }
  function persistChatSession() {
    if (!chatHistoryEnabled()) return;
    write(CHAT_HISTORY_KEY, chatSession.slice(-40));
  }
  function defaultChatGreeting() {
    return {role:'assistant',content:'Halo, saya dapat membantu mencari vila berdasarkan jumlah tamu, fasilitas, budget, tanggal, atau destinasi di Kota Batu.',system:true};
  }
  function addVillaLinks(container, villas=[]) {
    if (!Array.isArray(villas) || !villas.length) return;
    const links=document.createElement('div');links.className='chat-links';
    villas.forEach(v=>{
      const row=document.createElement('div');row.className='chat-link-row';
      const a=document.createElement('a');a.href=v.url;a.textContent=`Lihat ${v.name}`;
      const add=document.createElement('button');add.type='button';add.className='btn btn-soft btn-sm';add.textContent='Tambah ke Rencana';
      const already=N2KStore.plan().some(x=>Number(x.villa_id)===Number(v.id));
      if(already){add.textContent='Sudah ditambahkan';add.disabled=true;}
      add.onclick=()=>{const plan=N2KStore.plan();if(!plan.some(x=>Number(x.villa_id)===Number(v.id))){plan.push({villa_id:Number(v.id),check_in:'',check_out:'',guests:1,notes:''});N2KStore.setPlan(plan);track('plan_add',v.id);add.textContent='Sudah ditambahkan';add.disabled=true;}};
      row.append(a,add);links.appendChild(row);
    });
    container.appendChild(links);
  }
  function renderChatMessage(row) {
    if (!chatMessages) return null;
    const bubble=document.createElement('div');bubble.className=`chat-bubble ${row.role==='user'?'user':'bot'}`;bubble.textContent=row.content;
    if(row.role==='assistant') addVillaLinks(bubble,row.villas||[]);
    chatMessages.appendChild(bubble);
    return bubble;
  }
  function renderChatSession() {
    if (!chatMessages) return;
    chatMessages.innerHTML='';
    if (!chatSession.length) renderChatMessage(defaultChatGreeting());
    else chatSession.forEach(renderChatMessage);
    chatMessages.scrollTop=chatMessages.scrollHeight;
  }
  function setChatMode(mode, model='') {
    if (!chatMode) return;
    if (mode === 'openai') {
      chatMode.textContent = model ? `OpenAI Â· ${model}` : 'OpenAI aktif';
      chatMode.classList.add('ai-live');
    } else if (mode === 'database') {
      chatMode.textContent = 'Data langsung N2K';
      chatMode.classList.remove('ai-live');
    } else {
      chatMode.textContent = 'AI N2K';
      chatMode.classList.remove('ai-live');
    }
  }

  if (chatMessages) {
    chatSession = chatHistoryEnabled() ? storedChatHistory() : [];
    if (chatHistoryToggle) chatHistoryToggle.checked = chatHistoryEnabled();
    renderChatSession();
  }

  chatHistoryToggle?.addEventListener('change', () => {
    try { localStorage.setItem(CHAT_HISTORY_ENABLED_KEY, chatHistoryToggle.checked ? '1' : '0'); } catch {}
    if (chatHistoryToggle.checked) persistChatSession();
    else { try { localStorage.removeItem(CHAT_HISTORY_KEY); } catch {} }
  });

  $('[data-clear-chat]')?.addEventListener('click', () => {
    chatRequestId++; chatPending=false; if(chatSubmit) chatSubmit.disabled=false;
    chatSession=[];
    try { localStorage.removeItem(CHAT_HISTORY_KEY); } catch {}
    setChatMode('', '');
    renderChatSession();
  });

  chatForm?.addEventListener('submit',async e=>{
    e.preventDefault();
    const input=chatForm.elements.question;
    const q=input.value.trim();
    if(!q || chatPending)return;
    chatPending=true; const requestId=++chatRequestId; if(chatSubmit) chatSubmit.disabled=true;

    const priorHistory=chatSession.slice(-12).map(({role,content})=>({role,content}));
    const userRow={role:'user',content:q,ts:Date.now()};
    chatSession.push(userRow);persistChatSession();renderChatMessage(userRow);input.value='';

    const loading=document.createElement('div');loading.className='chat-bubble bot chat-typing';loading.setAttribute('role','status');loading.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-2a9 9 0 0 1 18 0v2M3 13h2a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H4a1 1 0 0 1-1-1zm18 0h-2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1a1 1 0 0 0 1-1zm0 5a4 4 0 0 1-4 4h-4"/></svg><span>Sedang memproses<span class="chat-typing-dots" aria-hidden="true">...</span></span>';chatMessages.appendChild(loading);chatMessages.scrollTop=chatMessages.scrollHeight;
    const body=new URLSearchParams({_token:csrf,question:q,history:JSON.stringify(priorHistory)});

    try{
      const res=await window.N2KLoading.fetch(`${base}/api/chat`,{timeoutMs:25000,method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body});
      const json=await res.json().catch(()=>({}));
      loading.remove();
      if(requestId!==chatRequestId)return;
      if(!res.ok||!json.ok){throw new Error(json.message||'Asisten sedang tidak dapat dihubungi.');}
      const botRow={role:'assistant',content:json.answer||'Jawaban belum tersedia.',villas:json.villas||[],ts:Date.now()};
      chatSession.push(botRow);persistChatSession();renderChatMessage(botRow);setChatMode(json.mode,json.model);chatMessages.scrollTop=chatMessages.scrollHeight;
    }catch(err){
      loading.remove();
      if(requestId!==chatRequestId)return;
      const message={role:'assistant',content:err?.message||'Asisten sedang tidak dapat dihubungi. Coba kembali.'};
      renderChatMessage(message);chatMessages.scrollTop=chatMessages.scrollHeight;
    }finally{if(requestId===chatRequestId){chatPending=false;if(chatSubmit)chatSubmit.disabled=false;}}
  });

  $$('form').forEach(form=>form.addEventListener('submit',event=>{
    const btn=event.submitter || Array.from(form.elements).find(element=>element.type==='submit');
    if(!btn||form.dataset.noLoading)return;
    setTimeout(()=>{
      if(event.defaultPrevented)return;
      btn.disabled=true;btn.classList.add('loading');
      if(!btn.dataset.original)btn.dataset.original=btn.innerHTML;
      btn.innerHTML='<span class="spinner"></span> Memproses';
    },10);
  }));

  refreshCounts();
})();

;(() => {
  const carousel = document.querySelector('[data-hero-carousel]');
  if (!carousel) return;
  const photos = JSON.parse(carousel.dataset.heroCarousel || '[]');
  if (photos.length < 2) return;
  const control = document.querySelector('[data-hero-pause]');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let paused = motion.matches, visible = true, index = 0, timer, prepared;
  function syncControl() {
    if (!control) return;
    control.textContent = paused ? '▶' : 'Ⅱ';
    control.setAttribute('aria-label', paused ? 'Putar slideshow' : 'Jeda slideshow');
    control.setAttribute('aria-pressed', String(paused));
  }
  function schedule() {
    clearTimeout(timer);
    if (paused || !visible || document.hidden) return;
    const nextIndex = (index + 1) % photos.length;
    if (prepared?.index !== nextIndex) {
      const photo = new Image();
      photo.alt = photos[nextIndex].alt;
      photo.decoding = 'async';
      photo.src = photos[nextIndex].url;
      prepared = {index:nextIndex, photo, ready:photo.decode().then(() => true, () => false)};
    }
    timer = setTimeout(() => advance(prepared), 2000);
  }
  async function advance(next) {
    const ready = await next.ready;
    if (next !== prepared || paused || !visible || document.hidden) return;
    const {index:nextIndex, photo} = next;
    if (!ready) { index = nextIndex; schedule(); return; }
    const previous = carousel.querySelector('img:last-child');
    photo.className = 'hero-slide-enter';
    carousel.appendChild(photo);
    index = nextIndex;
    requestAnimationFrame(() => requestAnimationFrame(() => photo.classList.add('hero-slide-visible')));
    setTimeout(() => previous?.remove(), 400);
    schedule();
  }
  control?.addEventListener('click', () => { paused = !paused; syncControl(); schedule(); });
  document.addEventListener('visibilitychange', schedule);
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; schedule(); }).observe(carousel);
  }
  syncControl();
  schedule();
})();
