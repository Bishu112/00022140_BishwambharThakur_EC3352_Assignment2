// Admin dashboard enhancement. The dashboard works fully without this script.
//
// Changing an order's status to "discarded" (cancelled) restocks its items
// and voids the payment, so the admin is asked to confirm before submitting.

(() => {
  'use strict';

  const CONFIRM_DISCARD_MESSAGE =
    'Cancel this order? Its items will be returned to stock and the payment voided. This cannot be undone.';

  document.querySelectorAll('form.adm-status-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const statusSelect = form.querySelector('select[name="status"]');
      if (!statusSelect) return;

      const isDiscarding =
        statusSelect.value === 'discarded' && statusSelect.dataset.current !== 'discarded';

      if (isDiscarding && !window.confirm(CONFIRM_DISCARD_MESSAGE)) {
        event.preventDefault();
      }
    });
  });
})();
