// Redline Royale — vendor demo authentication (static preview only).
//
// This script is included, without `defer`, in the <head> of every vendor
// page so the gate below runs before the page renders:
//
//   * A visitor who has not signed in is redirected to the vendor sign-in
//     page before any vendor content is shown. The requested page is kept
//     in the `next` query parameter and opened after sign-in.
//   * The sign-in page is a demonstration: any valid email address with a
//     password of 8+ characters signs in; registration takes the visitor
//     to sign-in. A sessionStorage flag records the demo session, and the
//     sign-out links clear it.
//   * Submit handling runs in the capture phase so it takes over the
//     auth form before static-demo.js (which would otherwise only show
//     its generic "submission disabled" note for POST forms).
//
// This is NOT real authentication — anyone can set the flag in their own
// browser. It only demonstrates the access-control flow for the static
// design. The dynamic application must replace it with server-side PHP
// session authentication (password hashing, session cookies, and checks
// on every vendor page) before any real data is involved.

(() => {
  'use strict';

  const AUTH_STORAGE_KEY = 'rr_vendor_auth';
  const AUTH_FLAG_VALUE = '1';
  const MIN_PASSWORD_LENGTH = 8;
  const DEFAULT_NEXT_PAGE = 'dashboard.html';

  const currentFile = (window.location.pathname.split('/').pop() || '').toLowerCase();
  const isAuthPage = currentFile === 'login.html' || currentFile === 'register.html';

  function isSignedIn() {
    try {
      return window.sessionStorage.getItem(AUTH_STORAGE_KEY) === AUTH_FLAG_VALUE;
    } catch {
      return false; // Storage unavailable (for example, blocked cookies).
    }
  }

  function setSignedIn(signedIn) {
    try {
      if (signedIn) window.sessionStorage.setItem(AUTH_STORAGE_KEY, AUTH_FLAG_VALUE);
      else window.sessionStorage.removeItem(AUTH_STORAGE_KEY);
    } catch {
      // Nothing else we can do — the gate will simply ask again next time.
    }
  }

  // Access gate for protected vendor pages (runs immediately, in <head>).
  if (!isAuthPage && !isSignedIn()) {
    document.documentElement.style.visibility = 'hidden';
    const nextPage = encodeURIComponent(currentFile || DEFAULT_NEXT_PAGE);
    window.location.replace(`login.html?next=${nextPage}`);
    return;
  }

  // Sign-out links (in the workspace header and portal navigation) end the
  // demo session; the link itself continues to the storefront home page.
  document.addEventListener('click', (event) => {
    const link = event.target.closest?.('.workspace-signout, .portal-logout');
    if (link) setSignedIn(false);
  }, true);

  // Only the sign-in / registration pages need the handlers below.
  if (!isAuthPage) return;

  const isSignInPage = currentFile === 'login.html';

  // Replace the generic static-preview note with demo sign-in guidance.
  document.addEventListener('DOMContentLoaded', () => {
    const note = document.querySelector('form.auth-form .static-demo-note');
    if (!note) return;
    note.textContent = isSignInPage
      ? 'Demo sign-in: any valid email and a password of 8+ characters will work.'
      : 'Demo registration: submitting takes you to the vendor sign-in page.';
  });

  // Clear the demo-password message as soon as the password is long enough,
  // otherwise the stale custom validity would keep blocking the form.
  document.addEventListener('input', (event) => {
    const input = event.target;
    if (input instanceof HTMLInputElement && input.name === 'password' && input.value.length >= MIN_PASSWORD_LENGTH) {
      input.setCustomValidity('');
    }
  }, true);

  // Auth form submission, captured before static-demo.js sees the event.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('auth-form')) return;

    event.preventDefault();
    event.stopPropagation();

    if (!isSignInPage) {
      window.location.href = 'login.html';
      return;
    }

    const password = form.querySelector('input[name="password"]');
    if (password && password.value.length < MIN_PASSWORD_LENGTH) {
      password.setCustomValidity(`Use at least ${MIN_PASSWORD_LENGTH} characters for the demo password.`);
      form.reportValidity();
      return;
    }
    password?.setCustomValidity('');

    setSignedIn(true);

    // Only allow same-folder page names as the post-sign-in destination.
    const requestedNext = new URLSearchParams(window.location.search).get('next') || '';
    const nextPage = /^[a-z0-9-]+\.html$/i.test(requestedNext) ? requestedNext : DEFAULT_NEXT_PAGE;
    window.location.href = nextPage;
  }, true);
})();
