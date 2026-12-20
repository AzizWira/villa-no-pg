(() => {
  const forms = new WeakSet();
  const errors = new WeakMap();
  let errorId = 0;
  const groupSelector = '.form-group,.search-field,[data-validation-group]';
  const fieldHost = field => field.closest(groupSelector) || field.parentElement;
  const visualField = field => field._flatpickr?.altInput || field.closest('.search-select')?.querySelector('.search-select-trigger') || field;
  const labelFor = field => field.labels?.[0] || fieldHost(field)?.querySelector('label');
  const marker = label => {
    if (!label) return;
    let star = label.querySelector(':scope > .required-mark');
    if (!star) { star=document.createElement('span');star.className='required-mark';star.textContent=' *';star.setAttribute('aria-hidden','true');label.append(star); }
    return star;
  };
  function syncRequired(form) {
    const active=form.querySelector('[name="status"]')?.value==='active';
    for(const field of form.querySelectorAll('[data-required-active]')){
      field.required=active;const label=labelFor(field);const star=marker(label);if(star)star.hidden=!active;
    }
    for(const field of form.querySelectorAll('[data-required-partner]')){
      field.required=form.querySelector('[name="ownership_type"]')?.value==='partner';const star=marker(labelFor(field));if(star)star.hidden=!field.required;
    }
    const password=form.querySelector('[data-required-new-account]');
    if(password){password.required=!form.querySelector('[name="id"]')?.value;const star=marker(labelFor(password));if(star)star.hidden=!password.required;}
    const reviewName=form.querySelector('[data-required-review-name]');
    if(reviewName){reviewName.required=!form.querySelector('[name="anonymous"]')?.checked;const star=marker(labelFor(reviewName));if(star)star.hidden=!reviewName.required;}
    const specialFields=Array.from(form.querySelectorAll('[data-special-price-field]'));
    const specialRequired=specialFields.some(item=>item.value.trim());
    for(const field of specialFields){field.required=specialRequired;const star=marker(labelFor(field));if(star)star.hidden=!specialRequired;if(field._flatpickr?.altInput)field._flatpickr.altInput.required=specialRequired;}
    const capacity=form.querySelector('[data-active-capacity]');if(capacity)capacity.min=active?'1':'0';
    for(const group of form.querySelectorAll('[data-min-active-group]')){
      const star=marker(group.querySelector('[data-group-label]'));if(star)star.hidden=!active;
      const hint=group.querySelector('[data-required-hint]');if(hint)hint.hidden=!active;
    }
    for(const label of form.querySelectorAll('[data-active-marker]')){const star=marker(label);if(star)star.hidden=!active;}
    for(const field of form.querySelectorAll('[required]:not([type="hidden"])')){const star=marker(labelFor(field));if(star)star.hidden=false;}
  }
  function clear(field) {
    const record=errors.get(field);if(!record)return;
    record.message.remove();record.host.classList.remove('field-invalid');
    record.visual.removeAttribute('aria-invalid');field.removeAttribute('aria-invalid');
    for(const node of new Set([field,record.visual])) {
      const ids=(node.getAttribute('aria-describedby')||'').split(/\s+/).filter(x=>x&&x!==record.message.id);
      if(ids.length)node.setAttribute('aria-describedby',ids.join(' '));else node.removeAttribute('aria-describedby');
    }
    errors.delete(field);
  }
  function mark(field,text,host=fieldHost(field)) {
    if(!host)return;
    clear(field);
    const visual=visualField(field),message=document.createElement('small');message.className='field-error';message.id=`field-error-${++errorId}`;message.textContent=text;
    host.classList.add('field-invalid');host.append(message);
    field.setAttribute('aria-invalid','true');visual.setAttribute('aria-invalid','true');
    for(const node of new Set([field,visual]))node.setAttribute('aria-describedby',[node.getAttribute('aria-describedby'),message.id].filter(Boolean).join(' '));
    errors.set(field,{host,visual,message});
  }
  function focusFirst(field) {
    const host=errors.get(field)?.host || fieldHost(field),visual=visualField(field);
    const details=host?.closest('details');if(details)details.open=true;
    host?.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'center'});
    visual.focus({preventScroll:true});
  }
  function textFor(field) {
    const state=field.validity;
    if(state.valueMissing)return field.type==='file'?'Unggah foto yang diwajibkan.':field.tagName==='SELECT'?'Pilih salah satu opsi.':'Field ini wajib diisi.';
    if(state.rangeUnderflow)return `Nilai minimal ${field.min}.`;
    if(state.rangeOverflow)return `Nilai maksimal ${field.max}.`;
    if(state.typeMismatch)return field.type==='email'?'Masukkan alamat email yang valid.':'Masukkan tautan yang valid.';
    if(state.badInput||state.stepMismatch)return 'Masukkan nilai yang valid.';
    if(state.tooLong)return `Maksimal ${field.maxLength} karakter.`;
    if(state.tooShort)return `Minimal ${field.minLength} karakter.`;
    return 'Periksa kembali format isian ini.';
  }
  function groupRequired(group,form) {return group.hasAttribute('data-min-group') || (group.hasAttribute('data-min-active-group')&&form.querySelector('[name="status"]')?.value==='active');}
  function validate(form) {
    syncRequired(form);
    const invalid=[];
    const alternateDates=new Set(Array.from(form.elements).map(field=>field._flatpickr?.altInput).filter(Boolean));
    for(const field of Array.from(form.elements)){
      if(alternateDates.has(field))continue;
      if(!field.matches?.('input,select,textarea')||field.disabled||(field.type==='hidden'&&!field._flatpickr))continue;
      clear(field);
      if(!field.validity.valid){mark(field,textFor(field));invalid.push(field);}
      else if(field.required&&typeof field.value==='string'&&!field.value.trim()){mark(field,'Field ini wajib diisi.');invalid.push(field);}
      else if(field.type==='file'&&Array.from(field.files||[]).some(file=>file.size>5*1024*1024)){mark(field,'Ukuran setiap foto maksimal 5 MB.');invalid.push(field);}
    }
    for(const [startName,endName,inclusive] of [['check_in','check_out',false],['start_date','end_date',true],['special_start','special_end',true]]){
      const start=form.elements.namedItem(startName),end=form.elements.namedItem(endName);
      if(start?.value&&end?.value&&(inclusive?end.value<start.value:end.value<=start.value)){
        mark(end,inclusive?'Tanggal selesai tidak boleh sebelum tanggal mulai.':'Check-out harus setelah check-in.');invalid.push(end);
      }
    }
    for(const group of form.querySelectorAll('[data-min-group],[data-min-active-group]')){
      const choices=Array.from(group.querySelectorAll('input[type="checkbox"]:not(:disabled)'));
      if(!choices.length)continue;
      const first=choices[0];if(!groupRequired(group,form)||choices.some(item=>item.checked)){clear(first);continue;}
      mark(first,group.dataset.groupError||'Pilih minimal satu opsi.',group);invalid.push(first);
    }
    invalid.sort((a,b)=>a===b?0:a.compareDocumentPosition(b)&Node.DOCUMENT_POSITION_FOLLOWING?-1:1);
    if(invalid.length)focusFirst(invalid[0]);
    return invalid.length===0;
  }
  function enhance(form) {
    if(forms.has(form))return;
    forms.add(form);form.noValidate=true;syncRequired(form);
    form.addEventListener('input',event=>{const field=event.target;if(field.validity)clear(field);const group=field.closest?.('[data-min-group],[data-min-active-group]');if(group)for(const input of group.querySelectorAll('input'))clear(input);});
    form.addEventListener('change',event=>{
      const field=event.target;if(field.validity)clear(field);
      if(['status','ownership_type','anonymous','special_start','special_end','special_price'].includes(field.name)){syncRequired(form);for(const item of form.querySelectorAll('[data-required-active],[data-required-partner],[data-required-review-name],[data-special-price-field]'))if(!item.required)clear(item);}
      const group=field.closest?.('[data-min-group],[data-min-active-group]');if(group)for(const input of group.querySelectorAll('input'))clear(input);
    });
  }
  document.querySelectorAll('form').forEach(enhance);
  new MutationObserver(records=>records.forEach(record=>record.addedNodes.forEach(node=>{if(node.matches?.('form'))enhance(node);node.querySelectorAll?.('form').forEach(enhance);}))).observe(document.body,{childList:true,subtree:true});
  document.addEventListener('submit',event=>{const form=event.target;if(!validate(form)){event.preventDefault();event.stopImmediatePropagation();}},true);
  window.N2KValidation={sync:syncRequired,mark,clear,focusFirst,serverErrors(form, messages){if(!form)return;const invalid=[];for(const [key,text] of Object.entries(messages)){const name=key.split('.')[0],field=Array.from(form.elements).find(item=>item.name===name||item.name===`${name}[]`);if(!field)continue;const group=field.closest('[data-min-group],[data-min-active-group]');mark(field,Array.isArray(text)?text[0]:text,group||fieldHost(field));invalid.push(field);}invalid.sort((a,b)=>a===b?0:a.compareDocumentPosition(b)&Node.DOCUMENT_POSITION_FOLLOWING?-1:1);if(invalid.length)focusFirst(invalid[0]);}};
})();
