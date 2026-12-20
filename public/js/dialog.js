(() => {
  const dialog = document.createElement('dialog');
  dialog.className = 'n2k-dialog';
  dialog.setAttribute('aria-labelledby','n2k-dialog-title');
  dialog.setAttribute('aria-describedby','n2k-dialog-message');
  dialog.innerHTML = '<div class="n2k-dialog-symbol" aria-hidden="true"></div><h2 id="n2k-dialog-title"></h2><p id="n2k-dialog-message"></p><div class="n2k-dialog-value" hidden><label for="n2k-dialog-input">Link</label><input id="n2k-dialog-input" class="form-control" readonly></div><div class="n2k-dialog-actions"><button type="button" class="btn btn-outline" data-dialog-cancel>Batal</button><button type="button" class="btn btn-primary" data-dialog-accept>OK</button></div>';
  document.body.append(dialog);
  const title = dialog.querySelector('h2'), message = dialog.querySelector('p');
  const cancel = dialog.querySelector('[data-dialog-cancel]'), accept = dialog.querySelector('[data-dialog-accept]');
  const valueBox = dialog.querySelector('.n2k-dialog-value'), input = valueBox.querySelector('input');
  let resolveDialog = null;
  function finish(confirmed) {
    if (!resolveDialog) return;
    const resolve = resolveDialog;
    resolveDialog = null;
    if (dialog.open) dialog.close();
    resolve(confirmed);
  }
  function show(text, options = {}) {
    if (resolveDialog) finish(false);
    const kind = options.kind || 'info';
    dialog.dataset.kind = kind;
    title.textContent = options.title || ({success:'Berhasil',error:'Terjadi kesalahan',warning:'Perhatian',confirm:'Konfirmasi tindakan'}[kind] || 'Informasi');
    message.textContent = text;
    dialog.querySelector('.n2k-dialog-symbol').textContent = kind === 'success' ? '✓' : kind === 'info' ? 'i' : '!';
    cancel.hidden = !options.confirm;
    accept.className = 'btn '+(options.confirm && options.danger ? 'btn-danger' : 'btn-primary');
    accept.textContent = options.accept || (options.confirm ? 'Lanjutkan' : 'OK');
    valueBox.hidden = options.value === undefined;
    input.value = options.value || '';
    return new Promise(resolve => {
      resolveDialog = resolve;
      dialog.showModal();
      if (!valueBox.hidden) { input.focus();input.select(); }
      else if (options.confirm) cancel.focus();
      else accept.focus();
    });
  }
  accept.addEventListener('click',()=>finish(true));
  cancel.addEventListener('click',()=>finish(false));
  dialog.addEventListener('cancel',event=>{event.preventDefault();finish(false);});
  dialog.addEventListener('click',event=>{if(event.target===dialog)finish(false);});
  window.N2KDialog = {show, confirm:(text,options={})=>show(text,{kind:'confirm',confirm:true,...options}), link:(text,value)=>show(text,{value,accept:'Tutup'})};
  document.addEventListener('click',async event=>{
    const button=event.target.closest('[data-confirm]');
    if(!button || !button.form || event.defaultPrevented)return;
    event.preventDefault();
    if(await window.N2KDialog.confirm(button.dataset.confirm||'Lanjutkan tindakan ini?',{danger:button.classList.contains('btn-danger')||button.classList.contains('villa-photo-delete')}))button.form.requestSubmit(button);
  });
})();
