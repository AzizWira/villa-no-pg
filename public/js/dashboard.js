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
    const latInput=$('[name="latitude"]'),lngInput=$('[name="longitude"]');let lat=parseFloat(latInput?.value)||-7.8724,lng=parseFloat(lngInput?.value)||112.5250;
    const map=L.map(mapEl).setView([lat,lng],14);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap contributors'}).addTo(map);const marker=L.marker([lat,lng],{draggable:true}).addTo(map);
    const verification=$('[name="location_verified"]');
    const clearVerification=()=>{if(verification)verification.checked=false;};
    const sync=ll=>{latInput.value=ll.lat.toFixed(7);lngInput.value=ll.lng.toFixed(7);clearVerification();};
    latInput?.addEventListener('input',clearVerification);lngInput?.addEventListener('input',clearVerification);marker.on('dragend',()=>sync(marker.getLatLng()));map.on('click',e=>{marker.setLatLng(e.latlng);sync(e.latlng)});
  }

  const province=$('[data-region="province"]'),city=$('[data-region="city"]'),district=$('[data-region="district"]'),village=$('[data-region="village"]');
  async function loadRegion(type,parent,select){
    if(!select || !select.isConnected)return;
    select.disabled=true;
    const old=select.dataset.current||select.value||'';
    try{
      const params=new URLSearchParams({type}); if(parent)params.set('parent_id',parent);
      const response=await fetch(`${base}/api/wilayah?${params}`),json=await response.json();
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
    }finally{if(select.isConnected)select.disabled=false;}
  }
  if(province){loadRegion('provinsi','',province);province.addEventListener('change',()=>loadRegion('kabupaten',province.selectedOptions[0]?.dataset.id,city));city?.addEventListener('change',()=>loadRegion('kecamatan',city.selectedOptions[0]?.dataset.id,district));district?.addEventListener('change',()=>loadRegion('kelurahan',district.selectedOptions[0]?.dataset.id,village));}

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
    window.N2KSelect?.refresh();
    window.scrollTo({top:0,behavior:'smooth'});
  }));

  $$('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm||'Lanjutkan tindakan ini?'))e.preventDefault()}));
})();
