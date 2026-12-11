<?php
$inWorkspace = in_array(($workspaceType ?? ''), ['vendor', 'customer', 'admin'], true);
if ($inWorkspace) { echo '</div></div>'; }
?>
</main>
<footer class="site-footer" role="contentinfo">
  <p class="footer-copy">&copy; 2026 Redline Royale. All rights reserved.</p>
</footer>
<script src="<?=e(app_url('assets/js/app.js'))?>" defer></script>
</body>
</html>
