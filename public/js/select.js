(() => {
  const controls = new Map();
  let opened = null;
  let counter = 0;

  function close(restoreFocus = false) {
    if (!opened) return;
    const { button, popup } = opened;
    button.setAttribute('aria-expanded', 'false');
    popup.remove();
    opened = null;
    if (restoreFocus) button.focus();
  }

  function position() {
    if (!opened) return;
    const { button, popup } = opened;
    const rect = button.getBoundingClientRect();
    const viewport = window.visualViewport;
    const top = viewport?.offsetTop || 0;
    const bottom = top + (viewport?.height || innerHeight);
    if (rect.bottom <= top || rect.top >= bottom) return close();
    const below = bottom - rect.bottom - 8;
    const above = rect.top - top - 8;
    const up = below < 220 && above > below;
    const height = Math.min(320, Math.max(92, up ? above : below));
    const width = Math.min(Math.max(rect.width, 200), innerWidth - 16);
    popup.style.width = width + 'px';
    popup.style.left = Math.max(8, Math.min(rect.left, innerWidth - width - 8)) + 'px';
    popup.style.maxHeight = height + 'px';
    popup.style.top = up ? Math.max(top + 4, rect.top - popup.offsetHeight - 4) + 'px' : rect.bottom + 4 + 'px';
  }

  function refresh(control) {
    const { select, button, text } = control;
    text.textContent = select.selectedOptions[0]?.textContent.trim() || 'Pilih';
    button.disabled = select.disabled;
    if (select.validity.valid) button.removeAttribute('aria-invalid');
    if (opened?.select === select) {
      if (select.disabled) close();
      else opened.render();
    }
  }

  function open(control, focusSearch) {
    if (opened?.select === control.select) return close(true);
    close();
    const { select, button } = control;
    const popup = document.createElement('div');
    popup.className = 'search-select-popup';
    const search = document.createElement('input');
    search.type = 'search';
    search.className = 'search-select-input';
    search.placeholder = 'Cari pilihan...';
    search.setAttribute('aria-label', 'Cari pilihan');
    search.autocomplete = 'off';
    const list = document.createElement('div');
    list.className = 'search-select-options';
    list.id = button.id + '-options';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', button.getAttribute('aria-label'));
    popup.append(search, list);
    document.body.append(popup);
    button.setAttribute('aria-expanded', 'true');
    button.setAttribute('aria-controls', list.id);

    function render() {
      const term = search.value.trim().toLocaleLowerCase('id');
      list.replaceChildren();
      Array.from(select.options).forEach((option, index) => {
        const label = option.textContent.trim();
        if (!label.toLocaleLowerCase('id').includes(term)) return;
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'search-select-option';
        item.textContent = label;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(option.selected));
        item.disabled = option.disabled || option.parentElement.disabled === true;
        item.addEventListener('click', () => {
          select.selectedIndex = index;
          close(true);
          refresh(control);
          select.dispatchEvent(new Event('input', { bubbles: true }));
          select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        list.append(item);
      });
      if (!list.children.length) {
        const empty = document.createElement('p');
        empty.className = 'search-select-empty';
        empty.textContent = 'Pilihan tidak ditemukan.';
        list.append(empty);
      }
      position();
    }

    opened = { ...control, popup, render };
    search.addEventListener('input', render);
    popup.addEventListener('keydown', event => {
      const options = [...list.querySelectorAll('button:not(:disabled)')];
      const index = options.indexOf(document.activeElement);
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const next = event.key === 'ArrowDown' ? Math.min(options.length - 1, index + 1) : index <= 0 ? -1 : index - 1;
        (options[next] || search).focus();
      } else if (event.key === 'Enter' && document.activeElement === search) {
        event.preventDefault();
        options[0]?.click();
      }
    });
    render();
    if (focusSearch) search.focus({ preventScroll: true });
  }

  function enhance(select) {
    if (controls.has(select) || select.multiple || select.size > 1) return;
    const wrapper = document.createElement('div');
    wrapper.className = 'search-select';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'form-control search-select-trigger';
    button.id = 'search-select-' + (++counter);
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-label', select.getAttribute('aria-label') || select.labels?.[0]?.textContent.trim() || select.closest('.form-group')?.querySelector('label')?.textContent.trim() || 'Pilih ' + (select.name || 'opsi').replaceAll('_', ' '));
    const text = document.createElement('span');
    text.id = button.id + '-value';
    button.setAttribute('aria-describedby', text.id);
    button.append(text);
    select.before(wrapper);
    wrapper.append(select, button);
    select.classList.add('search-select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    const control = { select, wrapper, button, text };
    const observer = new MutationObserver(() => refresh(control));
    observer.observe(select, { attributes: true, childList: true, subtree: true, characterData: true });
    control.observer = observer;
    controls.set(select, control);
    button.addEventListener('click', event => open(control, event.detail === 0 || !matchMedia('(pointer: coarse)').matches));
    select.addEventListener('change', () => refresh(control));
    select.addEventListener('invalid', event => {
      event.preventDefault();
      button.setAttribute('aria-invalid', 'true');
      button.focus();
      if (opened?.select !== select) open(control, true);
    });
    refresh(control);
  }

  document.querySelectorAll('select').forEach(enhance);
  document.addEventListener('reset', () => requestAnimationFrame(() => controls.forEach(refresh)));
  document.addEventListener('pointerdown', event => {
    if (opened && !opened.popup.contains(event.target) && !opened.button.contains(event.target)) close();
  });
  document.addEventListener('focusin', event => {
    if (opened && !opened.popup.contains(event.target) && !opened.button.contains(event.target)) close();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && opened) {
      event.preventDefault();
      event.stopImmediatePropagation();
      close(true);
    }
  }, true);
  window.addEventListener('scroll', event => {
    if (opened && (!(event.target instanceof Node) || !opened.popup.contains(event.target))) position();
  }, true);
  window.addEventListener('resize', position);
  window.visualViewport?.addEventListener('resize', position);
  window.visualViewport?.addEventListener('scroll', position);
  window.N2KSelect = {
    refresh: () => controls.forEach(refresh),
    remove(select) {
      const control = controls.get(select);
      if (!control) return;
      if (opened?.select === select) close();
      control.observer.disconnect();
      select.classList.remove('search-select-native');
      select.removeAttribute('aria-hidden');
      select.removeAttribute('tabindex');
      control.wrapper.replaceWith(select);
      controls.delete(select);
    }
  };
})();
