document.addEventListener('DOMContentLoaded', () => {
  const menu = document.querySelector('[data-menu]');
  menu?.addEventListener('click', () => {
    const expanded = document.querySelector('.sidebar')?.classList.toggle('open');
    menu.setAttribute('aria-expanded', String(expanded));
  });
  document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
  const confirmation = document.querySelector('[data-confirmation]');
  let pendingForm = null;
  let pendingSubmitter = null;
  if (confirmation) {
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
      if (form.dataset.confirmed === 'true') { delete form.dataset.confirmed; return; }
      event.preventDefault();
      pendingForm = form;
      pendingSubmitter = event.submitter;
      confirmation.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
      confirmation.returnValue = 'cancel';
      confirmation.showModal();
    }));
    confirmation.addEventListener('close', () => {
      if (confirmation.returnValue === 'confirm' && pendingForm) {
        pendingForm.dataset.confirmed = 'true';
        pendingForm.requestSubmit(pendingSubmitter);
      }
      pendingForm = null;
      pendingSubmitter = null;
    });
  }
  document.querySelectorAll('form[data-submit-once], form[action$="/dat-hang"], form[action$="/gio-hang"], form[action*="/bao-chuyen-khoan"], form[action*="/ho-tro"]').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.submitting === 'true') {
      event.preventDefault();
      return;
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(button => { button.disabled = true; });
    const label = form.dataset.loadingLabel || (form.action.endsWith('/dat-hang') ? 'Đang tạo đơn...' : form.action.endsWith('/gio-hang') ? 'Đang thêm vào giỏ...' : form.action.includes('/ho-tro') ? 'Đang gửi yêu cầu...' : 'Đang gửi thông báo...');
    if (submitter instanceof HTMLInputElement) submitter.value = label;
    else if (submitter) submitter.textContent = label;
  }));
  const lines = document.querySelector('[data-lines]');
  const template = document.querySelector('#line-template');
  if (lines && template) {
    let index = Number(lines.dataset.nextIndex || 0);
    const update = () => {
      let total = 0;
      lines.querySelectorAll('.transaction-row').forEach(row => {
        const selected = row.querySelector('select')?.selectedOptions[0];
        const price = row.querySelector('[data-cost]')?.value ?? selected?.dataset.price ?? 0;
        const quantity = row.querySelector('[data-quantity]')?.value ?? 0;
        total += Number(price) * Number(quantity);
      });
      document.querySelector('[data-total]').textContent = new Intl.NumberFormat('vi-VN').format(total) + ' đ';
    };
    const add = () => {
      const element = document.createElement('div');
      element.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index++));
      lines.append(element.firstElementChild);
      update();
    };
    document.querySelector('[data-add-line]')?.addEventListener('click', add);
    lines.addEventListener('click', event => {
      const button = event.target.closest('[data-remove-line]');
      if (button && lines.children.length > 1) { button.closest('.transaction-row').remove(); update(); }
    });
    lines.addEventListener('input', update);
    lines.addEventListener('change', update);
    if (!lines.children.length) add();
    update();
  }
  const variant = document.querySelector('[data-shop-variant]');
  const updateVariant = () => {
    const option = variant.selectedOptions[0];
    document.querySelector('[data-variant-price]').textContent = new Intl.NumberFormat('vi-VN').format(Number(option.dataset.price || 0)) + ' đ';
    document.querySelector('[data-variant-stock]').textContent = 'Còn ' + (option.dataset.stock || 0) + ' đôi';
    const quantity = document.querySelector('[data-shop-quantity]');
    quantity.max = option.dataset.stock || 0;
    document.querySelector('[data-add-cart]').disabled = Number(option.dataset.stock || 0) < 1;
  };
  if (variant && variant.options.length) { variant.addEventListener('change', updateVariant); updateVariant(); }
});
