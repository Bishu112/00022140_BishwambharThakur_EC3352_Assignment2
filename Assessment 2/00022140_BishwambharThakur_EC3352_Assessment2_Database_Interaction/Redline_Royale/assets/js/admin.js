// Admin dashboard enhancements. The page works fully without this script.
(function () {
  'use strict';

  // Cancelling an order restocks its items and voids the payment, so ask before submitting.
  document.querySelectorAll('form.adm-status-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var select = form.querySelector('select[name="status"]');
      if (!select) return;
      if (select.value === 'discarded' && select.dataset.current !== 'discarded') {
        var ok = window.confirm('Cancel this order? Its items will be returned to stock and the payment voided. This cannot be undone.');
        if (!ok) event.preventDefault();
      }
    });
  });
})();
