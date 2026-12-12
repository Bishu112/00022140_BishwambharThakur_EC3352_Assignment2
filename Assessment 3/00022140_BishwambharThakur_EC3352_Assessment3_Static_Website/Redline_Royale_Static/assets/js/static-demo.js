// Redline Royale — static preview handler.
//
// This file belongs to the static HTML export only (it is not part of the
// PHP application). POST forms have no server endpoint to submit to, so:
//
//   * shopping-journey forms navigate to the next step page — add-to-bag
//     forms to the cart (or straight to checkout for the "buy now" button),
//     the checkout delivery form to payment, payment to order review, and
//     the review "place order" form to the confirmation page — matching
//     the page the user expects to see next;
//   * every other POST form stays on the page and explains, in a status
//     note inside the form, that submission needs the PHP/database back end.
//
// It is loaded before app.js and stops the journey forms here, so the
// app.js fetch enhancement never POSTs to a static .html file.

(() => {
  'use strict';

  const BACKEND_REQUIRED_MESSAGE =
    'Static prototype: account creation and login require the PHP/database back end.';
  const SUBMISSION_DISABLED_MESSAGE =
    'This is a static HTML preview - form submission is disabled.';

  const currentPath = (window.location.pathname || '').replace(/\\/g, '/');
  const isVendorSection = /(^|\/)vendor\//i.test(currentPath);
  const currentFile = (currentPath.split('/').pop() || '').toLowerCase();
  const isVendorAuthPage = currentFile === 'login.html' || currentFile === 'register.html';

  function showPreviewNote(form, message) {
    let note = form.querySelector('.static-demo-note');
    if (!note) {
      note = document.createElement('p');
      note.className = 'static-demo-note';
      note.setAttribute('role', 'status');
      form.appendChild(note);
    }
    note.textContent = message;
    note.hidden = false;
  }

  function handleSubmit(event, form) {
    event.preventDefault();

    const action = form.getAttribute('action') || '';

    // Shopping-journey forms: continue to the next step with a page navigation.
    const isJourneyForm = /cart\.html|payment\.html|review\.html|thank-you-\d+\.html/.test(action);
    if (isJourneyForm) {
      event.stopImmediatePropagation(); // This preview handler owns this form.
      const buyNow = event.submitter?.name === 'buy_now';
      window.location.href = buyNow ? action.replace('cart.html', 'checkout.html') : action;
      return;
    }

    const isVendorAuthForm =
      isVendorSection && isVendorAuthPage && form.classList.contains('auth-form');

    showPreviewNote(form, isVendorAuthForm ? BACKEND_REQUIRED_MESSAGE : SUBMISSION_DISABLED_MESSAGE);
  }

  document.querySelectorAll('form').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    form.addEventListener('submit', (event) => handleSubmit(event, form));
  });
})();
