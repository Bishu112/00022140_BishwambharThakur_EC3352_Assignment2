document.querySelectorAll('[data-image-preview]').forEach((input) => {
  const preview = document.getElementById(input.dataset.imagePreview);
  if (!preview) return;

  let previousUrl = null;
  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) return;

    if (previousUrl) URL.revokeObjectURL(previousUrl);
    previousUrl = URL.createObjectURL(file);
    preview.src = previousUrl;
    preview.hidden = false;
  });
});

document.querySelectorAll('form[data-auto-submit] select').forEach((select) => {
  select.addEventListener('change', () => select.form.requestSubmit());
});

// Add products to the bag without a page reload; retain the existing form route and field names.
document.querySelectorAll('form.detail-buy, form.catalog-quick-add-form, form.home-add-form').forEach((form) => {
  form.addEventListener('submit', async (event) => {
    if (event.submitter && event.submitter.name === 'buy_now') return;
    event.preventDefault();
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      const result = await response.json();
      const count = document.querySelector('.cart-count');
      if (count) count.textContent = String(result.count);
      const bag = document.querySelector('.header-bag');
      if (bag) bag.setAttribute('aria-label', `Cart, ${result.count} items`);
      let toast = document.getElementById('bag-toast');
      if (!toast) { toast = document.createElement('div'); toast.id = 'bag-toast'; toast.className = 'bag-toast'; toast.setAttribute('role', 'status'); toast.setAttribute('aria-live', 'polite'); document.body.append(toast); }
      toast.textContent = result.message;
      toast.classList.add('is-visible');
      window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
    } catch (_) { form.submit(); }
  });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
  button.addEventListener('click', () => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Hide' : 'Show';
    button.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${input.name.replace(/_/g, ' ')}`);
    button.setAttribute('aria-pressed', String(visible));
    input.focus({ preventScroll: true });
  });
});

// Responsive hamburger navigation
(() => {
  const header = document.querySelector('.site-header');
  const toggle = header && header.querySelector('.nav-toggle');
  if (!header || !toggle) return;

  const desktop = window.matchMedia('(min-width: 901px)');

  const closeMenu = (returnFocus = false) => {
    if (!header.classList.contains('is-open')) return;
    header.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Open menu');
    if (returnFocus) toggle.focus();
  };

  const openMenu = () => {
    header.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    toggle.setAttribute('aria-label', 'Close menu');
  };

  toggle.addEventListener('click', () => {
    if (header.classList.contains('is-open')) closeMenu();
    else openMenu();
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu(true);
  });

  document.addEventListener('click', (event) => {
    if (!header.contains(event.target)) closeMenu();
  });

  header.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => closeMenu());
  });

  const handleDesktop = (event) => {
    if (event.matches) closeMenu();
  };
  if (typeof desktop.addEventListener === 'function') desktop.addEventListener('change', handleDesktop);
  else if (typeof desktop.addListener === 'function') desktop.addListener(handleDesktop);
})();

// Delivery-only fields are required only while delivery is selected.
document.querySelectorAll('[data-fulfilment-form]').forEach((form) => {
  const radios = form.querySelectorAll('input[name="fulfillment"]');
  const fields = form.querySelectorAll('[data-delivery-field]');
  const collectionFields = form.querySelectorAll('[data-collection-only]');
  if (!radios.length || !fields.length) return;

  const sync = () => {
    const delivery = Array.from(radios).some((radio) => radio.checked && radio.value === 'delivery');
    fields.forEach((field) => {
      if (delivery) field.setAttribute('required', '');
      else field.removeAttribute('required');
      field.setAttribute('aria-required', String(delivery));
      const group = field.closest('[data-delivery-only]');
      if (group) group.hidden = !delivery;
    });
    form.querySelectorAll('[data-delivery-only]').forEach((group) => { group.hidden = !delivery; });
    collectionFields.forEach((group) => { group.hidden = delivery; });
    collectionFields.forEach((group) => { group.querySelectorAll('select,input').forEach((c) => { c.disabled = delivery; }); });
    // Keep the order summary in step with the chosen fulfilment method.
    const summary = document.querySelector('.checkout-summary[data-subtotal]');
    if (summary) {
      const fee = delivery ? Number(summary.dataset.deliveryFee || 0) : 0;
      const money = (n) => 'Rs. ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const feeEl = summary.querySelector('[data-delivery-cost]');
      const totalEl = summary.querySelector('[data-order-total]');
      if (feeEl) feeEl.textContent = fee ? money(fee) : 'Free';
      if (totalEl) totalEl.textContent = money(Number(summary.dataset.subtotal) + fee);
    }
  };

  radios.forEach((radio) => radio.addEventListener('change', sync));
  sync();
});

// Ask before a destructive action such as cancelling an order.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

// Filter the vendor catalogue without reloading the product management page.
document.querySelectorAll('[data-product-search]').forEach((input) => {
  input.addEventListener('input', () => {
    const query = input.value.trim().toLocaleLowerCase();
    document.querySelectorAll('[data-product-row]').forEach((row) => {
      row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
    });
  });
});

// Expand the requested product panel when a catalogue action is selected.
const openProductPanel = () => {
  if (!location.hash) return;
  const target = document.querySelector(location.hash);
  if (target instanceof HTMLDetailsElement) target.open = true;
};
window.addEventListener('hashchange', openProductPanel);
openProductPanel();

// Global accessibility semantics for tables, filter tabs and scrollable regions.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('table thead th').forEach((th) => th.setAttribute('scope', 'col'));
  document.querySelectorAll('table tbody tr').forEach((tr) => {
    const rowHeader = tr.querySelector('th');
    if (rowHeader) rowHeader.setAttribute('scope', 'row');
  });
  document.querySelectorAll('.portal-table-wrap').forEach((wrap) => {
    if (!wrap.hasAttribute('role')) wrap.setAttribute('role', 'region');
    if (!wrap.hasAttribute('tabindex')) wrap.setAttribute('tabindex', '0');
    if (!wrap.hasAttribute('aria-label')) wrap.setAttribute('aria-label', 'Scrollable data table');
  });
  document.querySelectorAll('a.is-selected').forEach((link) => {
    if (!link.hasAttribute('aria-current')) link.setAttribute('aria-current', 'page');
  });
});
