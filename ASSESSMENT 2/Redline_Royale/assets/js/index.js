/* External script for the static landing page (index.html). */
document.addEventListener('DOMContentLoaded', function () {
  var badge = document.getElementById('serverStatus');
  if (!badge) return;

  fetch('home.php', { method: 'HEAD', cache: 'no-store' })
    .then(function () {
      badge.textContent = 'Server Online';
      badge.classList.remove('offline');
    })
    .catch(function () {
      badge.textContent = 'Server Offline';
      badge.classList.add('offline');
    });
});
