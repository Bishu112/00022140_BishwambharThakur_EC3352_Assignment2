<?php
$inWorkspace = in_array(($workspaceType ?? ''), ['vendor', 'customer', 'admin'], true);
if ($inWorkspace) { echo '</div></div>'; }
?>
</main>
<footer class="site-footer" role="contentinfo">
  <p class="footer-copy">&copy; 2026 Redline Royale. All rights reserved.</p>
  <p class="footer-copy">Redline Royale is a fictitious business. This website was created for educational purposes as part of a university course (EC3352 Dynamic Web Programming).</p>
</footer>
<script src="<?=e(app_url('assets/js/app.js'))?>" defer></script>
</body>
</html>
