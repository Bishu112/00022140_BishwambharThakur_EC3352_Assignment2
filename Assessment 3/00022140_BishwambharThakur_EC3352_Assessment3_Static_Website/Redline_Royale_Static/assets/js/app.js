// Redline Royale — shared storefront behaviour.
//
// Loaded with `defer` on every page. Each feature below is a small,
// independent enhancement: pages that do not contain the relevant markup
// simply skip that block, and every form still works without JavaScript
// by submitting to its original action URL.

(() => {
  'use strict';

  // ---------------------------------------------------------------------------
  // Image upload previews (account profile and product forms)
  // ---------------------------------------------------------------------------
  document.querySelectorAll('[data-image-preview]').forEach((input) => {
    const preview = document.getElementById(input.dataset.imagePreview);
    if (!preview) return;

    let previewUrl = null;

    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) return;

      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(file);
      preview.src = previewUrl;
      preview.hidden = false;
    });

    // Release the object URL if the user leaves the page early.
    window.addEventListener('pagehide', () => {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
    }, { once: true });
  });

  // ---------------------------------------------------------------------------
  // Filter forms: applying a <select> submits the surrounding form at once
  // ---------------------------------------------------------------------------
  document.querySelectorAll('form[data-auto-submit] select').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
  });

  // ---------------------------------------------------------------------------
  // Add to bag without a page reload.
  //
  // The form keeps its existing action, field names and "buy now" submitter,
  // so the plain (no-JavaScript) POST contract is unchanged. If the request
  // fails in any way we fall back to a normal form submission.
  // ---------------------------------------------------------------------------
  const TOAST_VISIBLE_MS = 2800;
  let toastTimer = null;

  function showBagToast(message) {
    let toast = document.getElementById('bag-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'bag-toast';
      toast.className = 'bag-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.append(toast);
    }

    toast.textContent = message;
    toast.classList.add('is-visible');

    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), TOAST_VISIBLE_MS);
  }

  document
    .querySelectorAll('form.detail-buy, form.catalog-quick-add-form, form.home-add-form')
    .forEach((form) => {
      form.addEventListener('submit', async (event) => {
        // "Buy now" goes through the regular checkout flow, not the bag request.
        if (event.submitter?.name === 'buy_now') return;

        event.preventDefault();

        try {
          const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
          });
          if (!response.ok) throw new Error(`Add-to-bag request failed (${response.status})`);

          const result = await response.json();
          if (typeof result.count !== 'number' || typeof result.message !== 'string') {
            throw new Error('Unexpected add-to-bag response');
          }

          const cartCount = document.querySelector('.cart-count');
          if (cartCount) cartCount.textContent = String(result.count);

          const bagLink = document.querySelector('.header-bag');
          if (bagLink) bagLink.setAttribute('aria-label', `Cart, ${result.count} items`);

          showBagToast(result.message);
        } catch {
          // Network error, non-2xx response or a non-JSON reply (for example
          // a static file server): submit the form the conventional way.
          form.submit();
        }
      });
    });

  // ---------------------------------------------------------------------------
  // Password visibility toggles ("Show" / "Hide" buttons next to password fields)
  // ---------------------------------------------------------------------------
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.getAttribute('aria-controls') ?? '');
      if (!input) return;

      const shouldShow = input.type === 'password';
      const action = shouldShow ? 'Show' : 'Hide';
      const fieldName = (input.name || 'password').replace(/_/g, ' ');

      input.type = shouldShow ? 'text' : 'password';
      button.textContent = shouldShow ? 'Hide' : 'Show';
      button.setAttribute('aria-label', `${action} ${fieldName}`);
      button.setAttribute('aria-pressed', String(shouldShow));
      input.focus({ preventScroll: true });
    });
  });

  // ---------------------------------------------------------------------------
  // Mobile navigation (hamburger menu)
  // ---------------------------------------------------------------------------
  (() => {
    const header = document.querySelector('.site-header');
    const toggle = header?.querySelector('.nav-toggle');
    if (!header || !toggle) return;

    const isOpen = () => header.classList.contains('is-open');

    const setMenuOpen = (open) => {
      header.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };

    const closeMenu = (returnFocus = false) => {
      if (!isOpen()) return;
      setMenuOpen(false);
      if (returnFocus) toggle.focus();
    };

    toggle.addEventListener('click', () => {
      if (isOpen()) closeMenu();
      else setMenuOpen(true);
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

    // Reset the menu when the viewport grows back to desktop width.
    const desktopLayout = window.matchMedia('(min-width: 901px)');
    const handleLayoutChange = (event) => {
      if (event.matches) closeMenu();
    };
    if (typeof desktopLayout.addEventListener === 'function') {
      desktopLayout.addEventListener('change', handleLayoutChange);
    } else if (typeof desktopLayout.addListener === 'function') {
      desktopLayout.addListener(handleLayoutChange); // Older Safari fallback.
    }
  })();

  // ---------------------------------------------------------------------------
  // Checkout: delivery-only fields are required (and shown) only while the
  // delivery option is selected; the order summary fee/total follow along.
  // ---------------------------------------------------------------------------
  const formatMoney = (amount) =>
    'Rs. ' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  document.querySelectorAll('[data-fulfilment-form]').forEach((form) => {
    const fulfilmentRadios = form.querySelectorAll('input[name="fulfillment"]');
    const deliveryFields = form.querySelectorAll('[data-delivery-field]');
    const collectionGroups = form.querySelectorAll('[data-collection-only]');
    if (!fulfilmentRadios.length || !deliveryFields.length) return;

    const syncFulfilmentFields = () => {
      const deliverySelected = Array.from(fulfilmentRadios)
        .some((radio) => radio.checked && radio.value === 'delivery');

      deliveryFields.forEach((field) => {
        if (deliverySelected) field.setAttribute('required', '');
        else field.removeAttribute('required');
        field.setAttribute('aria-required', String(deliverySelected));
      });

      form.querySelectorAll('[data-delivery-only]').forEach((group) => {
        group.hidden = !deliverySelected;
      });

      collectionGroups.forEach((group) => {
        group.hidden = deliverySelected;
        group.querySelectorAll('select, input').forEach((control) => {
          control.disabled = deliverySelected;
        });
      });

      const summary = document.querySelector('.checkout-summary[data-subtotal]');
      if (!summary) return;

      const deliveryFee = deliverySelected ? Number(summary.dataset.deliveryFee || 0) : 0;
      const deliveryCost = summary.querySelector('[data-delivery-cost]');
      const orderTotal = summary.querySelector('[data-order-total]');
      if (deliveryCost) deliveryCost.textContent = deliveryFee ? formatMoney(deliveryFee) : 'Free';
      if (orderTotal) orderTotal.textContent = formatMoney(Number(summary.dataset.subtotal) + deliveryFee);
    };

    fulfilmentRadios.forEach((radio) => radio.addEventListener('change', syncFulfilmentFields));
    syncFulfilmentFields();
  });

  // ---------------------------------------------------------------------------
  // Ask before a destructive action (for example cancelling an order)
  // ---------------------------------------------------------------------------
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  // ---------------------------------------------------------------------------
  // Vendor catalogue search: filter product rows as the user types
  // ---------------------------------------------------------------------------
  document.querySelectorAll('[data-product-search]').forEach((input) => {
    input.addEventListener('input', () => {
      const query = input.value.trim().toLocaleLowerCase();
      document.querySelectorAll('[data-product-row]').forEach((row) => {
        row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
      });
    });
  });

  // ---------------------------------------------------------------------------
  // Open the <details> panel named by the URL hash (management page actions)
  // ---------------------------------------------------------------------------
  const openPanelFromHash = () => {
    if (!location.hash) return;

    let target = null;
    try {
      target = document.querySelector(location.hash);
    } catch {
      return; // A malformed hash is not a selector — nothing to open.
    }
    if (target instanceof HTMLDetailsElement) target.open = true;
  };

  window.addEventListener('hashchange', openPanelFromHash);
  openPanelFromHash();
})();
