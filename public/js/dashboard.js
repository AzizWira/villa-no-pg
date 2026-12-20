(() => {
  const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)],base=window.N2K?.baseUrl||'';

  const logoutForm=$('[data-logout-form]'), logoutDialog=$('[data-logout-dialog]');
  if(logoutForm && logoutDialog){
    let confirmed=false;
    logoutForm.addEventListener('submit', event=>{
      if(confirmed)return;
      event.preventDefault();
      logoutDialog.showModal();
    });
    $('[data-logout-cancel]',logoutDialog).addEventListener('click',()=>logoutDialog.close());
    $('[data-logout-confirm]',logoutDialog).addEventListener('click',()=>{
      confirmed=true;
      logoutDialog.close();
      logoutForm.requestSubmit();
    });
  }

  const mapEl=$('[data-map-picker]');
  if(mapEl&&window.L){
    const form=mapEl.closest('form');
    const latInput=$('[name="latitude"]',form),lngInput=$('[name="longitude"]',form);
    const verification=$('[name="location_verified"]',form);
    const readPoint=()=>{
      if(!latInput.value.trim()||!lngInput.value.trim())return null;
      const lat=Number(latInput.value),lng=Number(lngInput.value);
      return Number.isFinite(lat)&&Number.isFinite(lng)&&Math.abs(lat)<=90&&Math.abs(lng)<=180 ? [lat,lng] : null;
    };
    const point=readPoint()||[-7.8724,112.5250];
    const map=L.map(mapEl).setView(point,14);
    window.N2KLoading.mapTiles(map,L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}));
    const marker=L.marker(point,{draggable:true}).addTo(map);
    const clearVerification=()=>{if(verification)verification.checked=false;};
    const sync=ll=>{latInput.value=ll.lat.toFixed(7);lngInput.value=ll.lng.toFixed(7);clearVerification();};
    const syncFromInputs=()=>{
      const updated=readPoint();
      if(updated){marker.setLatLng(updated);map.setView(updated,Math.max(map.getZoom(),15));}
    };
    for(const input of [latInput,lngInput]){
      input.addEventListener('input',clearVerification);
      input.addEventListener('change',syncFromInputs);
    }
    marker.on('dragend',()=>sync(marker.getLatLng()));
    map.on('click',e=>{marker.setLatLng(e.latlng);sync(e.latlng);});
  }

  if(mapEl&&!window.L){mapEl.classList.remove('map-loading');mapEl.innerHTML='<div class="empty-state">Peta gagal dimuat. Isi koordinat secara manual.</div>';}

  $$('[data-map-link-field]').forEach(field=>{
    const form=field.closest('form');
    const latInput=$('[name="latitude"]',form),lngInput=$('[name="longitude"]',form);
    const urlInput=$('[data-map-link-input]',field),button=$('[data-map-link-convert]',field);
    const status=$('[data-map-link-status]',field);
    const feedback=(message,error=false)=>{
      status.textContent=message;
      status.hidden=false;
      status.classList.toggle('text-danger',error);
      status.classList.toggle('muted',!error);
    };
    async function convert(){
      if(!urlInput.value.trim()){feedback('Tempel tautan Google Maps terlebih dahulu.',true);urlInput.focus();return;}
      button.disabled=true;
      status.hidden=false;window.N2KLoading.busy(status,'Mencari koordinat',1);
      try{
        const response=await window.N2KLoading.fetch(base+'/api/maps/coordinates',{
          method:'POST',
          headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':window.N2K.csrf},
          body:JSON.stringify({url:urlInput.value.trim()})
        });
        const result=await response.json();
        if(!response.ok||!result.ok)throw new Error(result.message||'Koordinat belum ditemukan.');
        latInput.value=Number(result.data.latitude).toFixed(7);
        lngInput.value=Number(result.data.longitude).toFixed(7);
        for(const input of [latInput,lngInput]){
          input.dispatchEvent(new Event('input',{bubbles:true}));
          input.dispatchEvent(new Event('change',{bubbles:true}));
        }
        feedback('Koordinat berhasil diisi. Periksa titik lokasi sebelum menyimpan.');
      }catch(error){
        feedback(error.message||'Gagal membaca tautan. Coba lagi.',true);
      }finally{button.disabled=false;window.N2KLoading.ready(status);}
    }
    button.addEventListener('click',convert);
    urlInput.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();if(!button.disabled)convert();}});
    urlInput.addEventListener('input',()=>{status.hidden=true;});
  });

  const province=$('[data-region="province"]'),city=$('[data-region="city"]'),district=$('[data-region="district"]'),village=$('[data-region="village"]');
  async function loadRegion(type,parent,select){
    if(!select || !select.isConnected)return;
    select.disabled=true;
    const group=select.closest('.form-group');
    group?.classList.add('region-loading');group?.setAttribute('aria-busy','true');
    const old=select.dataset.current||select.value||'';
    try{
      const params=new URLSearchParams({type}); if(parent)params.set('parent_id',parent);
      const response=await window.N2KLoading.fetch(`${base}/api/wilayah?${params}`),json=await response.json();
      if(!json.ok || !Array.isArray(json.data))throw new Error('Data wilayah tidak tersedia');
      select.replaceChildren(new Option('Pilih',''));
      json.data.forEach(row=>{const option=new Option(String(row.name),String(row.name),false,row.name===old);option.dataset.id=String(row.id);select.add(option);});
      if(old && !Array.from(select.options).some(option=>option.value===old))select.add(new Option(old,old,true,true));
    }catch{
      const fields=[province,city,district,village];
      for (const field of fields.slice(fields.indexOf(select))) {
        if(!field || !field.isConnected)continue;
        const input=document.createElement('input');
        input.type='text';input.className=field.className;input.name=field.name;
        input.value=field.dataset.current||field.value||'';
        if(input.value==='Pilih')input.value='';
        input.placeholder='Isi wilayah secara manual';
        window.N2KSelect?.remove(field);
        field.replaceWith(input);
      }
    }finally{if(select.isConnected)select.disabled=false;group?.classList.remove('region-loading');group?.removeAttribute('aria-busy');}
  }
  if(province){loadRegion('provinsi','',province);province.addEventListener('change',()=>loadRegion('kabupaten',province.selectedOptions[0]?.dataset.id,city));city?.addEventListener('change',()=>loadRegion('kecamatan',city.selectedOptions[0]?.dataset.id,district));district?.addEventListener('change',()=>loadRegion('kelurahan',district.selectedOptions[0]?.dataset.id,village));}

  $$('[data-connection-form]').forEach(section=>{
    const toggle=$('[data-connection-toggle]',section),fields=$('[data-connection-fields]',section),hint=$('[data-connection-hint]',section);
    const sync=()=>{fields.disabled=!toggle.checked;if(hint)hint.hidden=toggle.checked;};
    toggle.addEventListener('change',sync);
    sync();
  });

  const userForm=$('[data-user-form]');
  const activeControl=userForm?.querySelector('[data-active-control]');
  const activeCheckbox=activeControl?.querySelector('[name="is_active"]');
  const ownerProtectedNote=userForm?.querySelector('[data-owner-protected-note]');
  const roleSelect=userForm?.querySelector('[data-user-role]');
  const userIdInput=userForm?.querySelector('[name="id"]');
  let editingCanToggleActive=true;
  let editingOriginalRole='';

  function syncOwnerActiveControl(){
    if(!userForm||!activeControl||!activeCheckbox||!roleSelect)return;
    const isNew=!String(userIdInput?.value||'').trim();
    const isOwner=roleSelect.value==='owner';
    const protectedOwner=!isNew&&editingOriginalRole==='owner'&&!editingCanToggleActive;

    roleSelect.querySelectorAll('option').forEach(option=>{
      option.disabled=protectedOwner&&option.value!=='owner';
    });

    if(protectedOwner){
      roleSelect.value='owner';
      activeCheckbox.checked=true;
      activeControl.classList.add('hidden');
      ownerProtectedNote?.classList.remove('hidden');
      return;
    }

    ownerProtectedNote?.classList.add('hidden');
    if(isNew&&isOwner){
      activeCheckbox.checked=true;
      activeControl.classList.add('hidden');
      return;
    }

    activeControl.classList.remove('hidden');
  }

  roleSelect?.addEventListener('change',syncOwnerActiveControl);
  syncOwnerActiveControl();

  $$('[data-edit-row]').forEach(btn=>btn.addEventListener('click',()=>{
    const data=JSON.parse(btn.dataset.editRow);
    editingCanToggleActive=Boolean(Number(data._can_toggle_active ?? 1));
    editingOriginalRole=data.role||'';
    const editForm=btn.dataset.editTarget ? document.querySelector(btn.dataset.editTarget) : document;
    Object.entries(data).forEach(([k,v])=>{
      if(k.startsWith('_'))return;
      const input=editForm.querySelector(`[name="${k}"]`);if(!input)return;
      if(input.type==='checkbox')input.checked=Boolean(Number(v));else input.value=v??'';
    });
    const password=userForm?.querySelector('[name="password"]');if(password)password.value='';
    syncOwnerActiveControl();
    if(userForm)window.N2KValidation?.sync(userForm);
    window.N2KSelect?.refresh();
    $$("[data-map-link-field]").forEach(field=>{const input=$("[data-map-link-input]",field),status=$("[data-map-link-status]",field);input.value="";status.hidden=true;});
    window.scrollTo({top:0,behavior:'smooth'});
  }));


})();


;(() => {
  const targets = document.querySelectorAll('[data-chart-tooltip]');
  const donuts = document.querySelectorAll('[data-analytics-donut]');
  if (!targets.length && !donuts.length) return;
  const tooltip = document.createElement('div');
  tooltip.className = 'analytics-tooltip';
  tooltip.setAttribute('role', 'tooltip');
  tooltip.hidden = true;
  document.body.appendChild(tooltip);
  let active;
  function hide() {
    tooltip.hidden = true;
    active?.closest('[data-analytics-line]')?.querySelector('.analytics-chart-guide')?.setAttribute('visibility','hidden');
    active = null;
  }
  function show(target, content, x, y) {
    if (active !== target) hide();
    active = target;
    tooltip.textContent = content;
    tooltip.hidden = false;
    const bounds = tooltip.getBoundingClientRect();
    const left = Math.max(8, Math.min(x + 12, innerWidth - bounds.width - 8));
    const top = Math.max(8, y - bounds.height - 12);
    tooltip.style.left = left + 'px';
    tooltip.style.top = top + 'px';
    const guide = target.closest('[data-analytics-line]')?.querySelector('.analytics-chart-guide');
    if (guide && target.dataset.chartX) {
      guide.setAttribute('x1',target.dataset.chartX);
      guide.setAttribute('x2',target.dataset.chartX);
      guide.setAttribute('visibility','visible');
    }
  }
  for (const target of targets) {
    const atTarget = () => {
      const rect = target.getBoundingClientRect();
      show(target,target.dataset.chartTooltip,rect.left + rect.width / 2,rect.top + rect.height / 2);
    };
    target.addEventListener('pointerenter', e => show(target,target.dataset.chartTooltip,e.clientX,e.clientY));
    target.addEventListener('pointermove', e => show(target,target.dataset.chartTooltip,e.clientX,e.clientY));
    target.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse') hide(); });
    target.addEventListener('click',atTarget);
    target.addEventListener('focus',atTarget);
    target.addEventListener('blur',hide);
    target.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); atTarget(); } });
  }
  for (const donut of donuts) {
    const items = JSON.parse(donut.dataset.analyticsDonut);
    const total = items.reduce((sum,item) => sum + Number(item.count),0);
    function atSegment(e) {
      if (!total) return;
      const rect = donut.getBoundingClientRect();
      const x = e.clientX - rect.left - rect.width/2;
      const y = e.clientY - rect.top - rect.height/2;
      const radius = Math.hypot(x,y);
      if (radius < rect.width*.365 || radius > rect.width/2) { hide(); return; }
      const angle = (Math.atan2(x,-y)*180/Math.PI+360)%360;
      let cursor = 0;
      for (const item of items) {
        cursor += Number(item.count)/total*360;
        if (angle < cursor) {
          const count = Number(item.count);
          show(donut,item.label + ': ' + count.toLocaleString('id-ID') + ' · ' + (count/total*100).toLocaleString('id-ID',{maximumFractionDigits:1}) + '%',e.clientX,e.clientY);
          break;
        }
      }
    }
    donut.addEventListener('pointermove',atSegment);
    donut.addEventListener('click',atSegment);
    donut.addEventListener('pointerleave',e => { if (e.pointerType === 'mouse') hide(); });
  }
  document.addEventListener('pointerdown',e => { if (!e.target.closest('[data-chart-tooltip],[data-analytics-donut]')) hide(); });
  document.addEventListener('keydown',e => { if (e.key === 'Escape') hide(); });
  window.addEventListener('scroll',hide,{passive:true});
  window.addEventListener('resize',hide);
})();
