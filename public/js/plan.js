document.addEventListener('DOMContentLoaded', () => {
  const root=document.querySelector('[data-plan-root]');if(!root)return;
  const base=window.N2K.baseUrl,$=(s,r=document)=>r.querySelector(s);
  const list=$('[data-plan-list]'),summary=$('[data-plan-summary]'),empty=$('[data-plan-empty]');
  let plan=window.N2KStore.plan();let villas=[];
  const safeDate=value=>typeof value==='string' && /^\d{4}-\d{2}-\d{2}$/.test(value) && Number.isFinite(Date.parse(value)) ? value : '';
  const sanitizePlan=rows=>Array.isArray(rows)?rows.filter(row=>row && Number.isSafeInteger(Number(row.villa_id)) && Number(row.villa_id)>0).slice(0,100).map(row=>({
    villa_id:Number(row.villa_id), check_in:safeDate(row.check_in),check_out:safeDate(row.check_out),
    guests:Math.max(1,Math.floor(Number(row.guests)||1)),notes:String(row.notes||'').slice(0,500)
  })):[];
  plan=sanitizePlan(plan);
  const fmtDate=s=>{if(!s)return '-';return new Intl.DateTimeFormat('id-ID',{day:'numeric',month:'long',year:'numeric'}).format(new Date(s+'T00:00:00'))};
  const dateIso=date=>`${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
  const money=n=>'Rp'+Number(n||0).toLocaleString('id-ID');

  async function load(){
    const shared=new URLSearchParams(location.search).get('data');
    if(shared&&!plan.length){try{plan=sanitizePlan(JSON.parse(decodeURIComponent(escape(atob(shared)))));save();}catch{}}
    if(!plan.length){list.removeAttribute('aria-busy');$('[data-plan-placeholder]').classList.add('hidden');render();return;}
    list.innerHTML=window.N2KLoading.plans(Math.min(plan.length,3));list.setAttribute('aria-busy','true');const placeholder=$('[data-plan-placeholder]');placeholder.classList.remove('hidden');
    try{const res=await window.N2KLoading.fetch(`${base}/api/villas?ids=${plan.map(x=>x.villa_id).join(',')}`);if(!res.ok)throw new Error('Gagal');const json=await res.json();villas=json.data||[];}catch{list.innerHTML='<div class="status-note status-unavailable">Rencana gagal dimuat. Muat ulang halaman.</div>';return;}finally{list.removeAttribute('aria-busy');placeholder.classList.add('hidden');}
    render();
  }

  function render(){
    list.innerHTML='';
    plan=plan.filter(row=>villas.some(v=>Number(v.id)===Number(row.villa_id)));
    save();
    empty.classList.toggle('hidden',plan.length>0);summary.classList.toggle('hidden',plan.length===0);
    plan.forEach((row,index)=>{
      const villa=villas.find(v=>Number(v.id)===Number(row.villa_id));if(!villa)return;
      const item=document.createElement('article');item.className='plan-item';
      item.innerHTML=`<img data-n2k-image loading="lazy" src="${villa.image_url}" alt="${window.N2KEscape(villa.name)}"><div><h3 style="margin:0 0 5px"><a href="${villa.detail_url}">${window.N2KEscape(villa.name)}</a></h3>${villa.image_url.includes('/villas/illustration/')?'<small class="muted">Foto ilustrasi</small>':''}<div class="plan-item-fields"><div class="form-group"><label>Check-in</label><input class="form-control" type="date" disabled data-field="check_in" value="${row.check_in||''}"></div><div class="form-group"><label>Check-out</label><input class="form-control" type="date" disabled data-field="check_out" value="${row.check_out||''}"></div><div class="form-group"><label>Alokasi tamu</label><input class="form-control" type="number" min="1" ${villa.capacity>0?`max="${villa.capacity}"`:""} data-field="guests" value="${row.guests||1}"></div></div><div data-calendar-legend></div><div class="form-group"><label>Catatan unit (opsional)</label><input class="form-control" data-field="notes" value="${window.N2KEscape(row.notes||'')}" placeholder="Contoh: butuh extra bed"></div><div class="status-note" data-quote-status>${window.N2KLoading.lines("Memuat kalender unit")}</div></div><button class="btn btn-outline btn-sm" type="button" data-remove>Hapus</button>`;
      item.querySelector('[data-remove]').onclick=()=>{plan.splice(index,1);save();window.N2KTrack('plan_remove',villa.id);render();};
      ['guests','notes'].forEach(field=>item.querySelector(`[data-field="${field}"]`).addEventListener('change',e=>{row[field]=field==='guests'?Number(e.target.value):e.target.value;save();window.N2KTrack('plan_update',villa.id);updateSummary();}));
      list.appendChild(item);
      setupDateControls(item,row,villa);
    });
    updateSummary();
  }

  async function setupDateControls(item,row,villa){
    const ciInput=item.querySelector('[data-field="check_in"]'),coInput=item.querySelector('[data-field="check_out"]'),status=item.querySelector('[data-quote-status]');
    const today=dateIso(new Date()),until=dateIso(new Date(Date.now()+366*86400000));let days={};
    window.N2KLoading.busy(status,'Memuat kalender unit');
    let calendarFailed=false;
    try{const res=await window.N2KLoading.fetch(`${base}/api/villas/${villa.id}/calendar?from=${today}&to=${until}`);if(!res.ok)throw new Error();const json=await res.json();days=json.data||{};}catch{calendarFailed=true;}finally{window.N2KLoading.ready(status);ciInput.disabled=coInput.disabled=false;}
    const invalid=Object.values(days).filter(day=>!day.can_check_in).map(day=>day.date);let ci=null,co=null;
    const configureCheckout=()=>{
      row.check_out='';row.quote=null;save();updateSummary();
      if(!row.check_in)return;
      const start=new Date(row.check_in+'T00:00:00');let max=new Date(start.getTime()+366*86400000);
      for(let i=1;i<366;i++){const date=dateIso(new Date(start.getTime()+i*86400000));if(days[date]&&!days[date].can_check_in){max=new Date(date+'T00:00:00');break;}}
      const min=new Date(start.getTime()+86400000);
      if(co){co.clear();co.set('minDate',min);co.set('maxDate',max);}else{coInput.value='';coInput.min=dateIso(min);coInput.max=dateIso(max);}
      window.N2KLoading.ready(status);status.textContent='Pilih tanggal check-out.';
    };
    if(window.flatpickr){
      item.querySelector('[data-calendar-legend]').innerHTML=window.N2KCalendar.legend();
      ci=flatpickr(ciInput,{disableMobile:true,onDayCreate:window.N2KCalendar.dayClass(days),locale:'id',dateFormat:'Y-m-d',altInput:true,altFormat:'j F Y',minDate:'today',disable:invalid,defaultDate:row.check_in||null,onChange:dates=>{row.check_in=dates[0]?dateIso(dates[0]):'';configureCheckout();window.N2KTrack('plan_update',villa.id);}});
      co=flatpickr(coInput,{disableMobile:true,onDayCreate:window.N2KCalendar.dayClass(days,true),locale:'id',dateFormat:'Y-m-d',altInput:true,altFormat:'j F Y',defaultDate:row.check_out||null,onChange:dates=>{row.check_out=dates[0]?dateIso(dates[0]):'';save();window.N2KTrack('plan_update',villa.id);quote(item,row,villa);}});
      if(row.check_in){
        const oldCheckout=row.check_out;configureCheckout();
        if(oldCheckout){row.check_out=oldCheckout;co.setDate(oldCheckout,false);quote(item,row,villa);}
      }else status.textContent=calendarFailed?'Kalender gagal dimuat. Tanggal tetap diperiksa saat meminta harga.':'Pilih tanggal check-in.';
    }else{
      ciInput.min=today;
      ciInput.addEventListener('change',()=>{row.check_in=ciInput.value;configureCheckout();window.N2KTrack('plan_update',villa.id);});
      coInput.addEventListener('change',()=>{row.check_out=coInput.value;save();window.N2KTrack('plan_update',villa.id);quote(item,row,villa);});
      if(row.check_in&&row.check_out)quote(item,row,villa);else status.textContent='Lengkapi tanggal untuk memeriksa harga.';
    }
  }

  function save(){window.N2KStore.setPlan(plan)}

  async function quote(item,row,villa){
    const status=item.querySelector('[data-quote-status]');
    if(!row.check_in||!row.check_out){status.textContent='Lengkapi tanggal untuk memeriksa harga.';row.quote=null;save();updateSummary();return;}
    const checkIn=row.check_in,checkOut=row.check_out;row.quote=null;updateSummary();status.className='status-note';window.N2KLoading.busy(status,'Memeriksa harga dan tanggal');
    try{
      const res=await window.N2KLoading.fetch(`${base}/api/villas/${villa.id}/quote?check_in=${encodeURIComponent(row.check_in)}&check_out=${encodeURIComponent(row.check_out)}`),json=await res.json();if(row.check_in!==checkIn||row.check_out!==checkOut||!item.isConnected)return;row.quote=json.data||null;
      if(row.quote?.valid){status.className='status-note';status.textContent=`${row.quote.duration} malam · Estimasi ${money(row.quote.total)}`;}
      else{status.className='status-note status-unavailable';status.textContent=row.quote?.message||json.message||'Tanggal tidak tersedia.';}
      save();updateSummary();
    }catch{if(row.check_in!==checkIn||row.check_out!==checkOut||!item.isConnected)return;row.quote=null;save();status.className='status-note status-unavailable';status.textContent='Harga gagal diperiksa.';updateSummary();}finally{if(row.check_in===checkIn&&row.check_out===checkOut)window.N2KLoading.ready(status);}
  }

  function updateSummary(){
    const totalGuests=plan.reduce((sum,row)=>sum+Number(row.guests||0),0);
    const validTotal=plan.reduce((sum,row)=>sum+(row.quote?.valid?Number(row.quote.total):0),0);
    const incomplete=plan.filter(row=>!row.quote?.valid).length;
    $('[data-total-guests]').textContent=totalGuests;$('[data-total-price]').textContent=incomplete?'—':money(validTotal);
    $('[data-price-note]').textContent=incomplete?'Lengkapi dan validasi tanggal seluruh unit sebelum melanjutkan.':'Seluruh unit memiliki rentang tanggal dan estimasi yang valid.';
  }

  $('[data-plan-whatsapp]')?.addEventListener('click',async event=>{
    if(!plan.length)return;
    const incomplete=plan.find(row=>!row.check_in||!row.check_out||!Number.isInteger(row.guests)||row.guests<1||row.guests>Number(villas.find(v=>Number(v.id)===row.villa_id)?.capacity||Infinity)||!row.quote?.valid);
    if(incomplete){N2KDialog.show('Pastikan seluruh unit memiliki tanggal tersedia, harga lengkap, dan jumlah tamu yang valid.',{kind:'warning'});return;}
    const ids=plan.map(row=>row.villa_id),button=event.currentTarget,original=button.innerHTML;button.disabled=true;window.N2KLoading.busy(button,'Memuat kontak admin',1);
    try{const res=await window.N2KLoading.fetch(`${base}/api/admins?villa_ids=${ids.join(',')}`);if(!res.ok)throw new Error();const json=await res.json();
    let message='Halo Admin N2K, saya ingin menanyakan Rencana Menginap berikut:\n\n';
    plan.forEach((row,i)=>{const villa=villas.find(item=>Number(item.id)===Number(row.villa_id));message+=`${i+1}. ${villa?.name||'Villa'} — ${row.guests} orang — ${fmtDate(row.check_in)} sampai ${fmtDate(row.check_out)} — estimasi ${money(row.quote.total)}`;if(row.notes)message+=`\n   Catatan: ${row.notes}`;message+='\n';});
    message+=`\nTotal alokasi tamu: ${plan.reduce((sum,row)=>sum+Number(row.guests||0),0)} orang`;
    const general=$('[data-general-notes]').value.trim();if(general)message+=`\nCatatan umum: ${general}`;
    message+='\n\nMohon konfirmasi ketersediaan dan harga terbarunya.';
    window.openAdminPicker(json.data||[],message,{source:'plan',unitIds:ids});
    }catch{N2KDialog.show('Kontak admin gagal dimuat. Coba kembali.',{kind:'error'});}finally{button.disabled=false;button.innerHTML=original;window.N2KLoading.ready(button);}
  });

  $('[data-share-plan]')?.addEventListener('click',async()=>{
    const encoded=btoa(unescape(encodeURIComponent(JSON.stringify(plan)))),link=`${base}/rencana-menginap?data=${encodeURIComponent(encoded)}`;
    try{await navigator.clipboard.writeText(link);N2KDialog.show('Link Rencana Menginap berhasil disalin.',{kind:'success'});}catch{N2KDialog.link('Salin link berikut untuk membagikan rencana menginap.',link)}
  });

  load();
});
