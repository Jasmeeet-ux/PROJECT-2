  </main>

  <footer class="site-footer">
    <div class="container footer-wrap">
      <div>
        <h4><?= e(APP_NAME) ?></h4>
        <p><?= e(BUSINESS_NAME) ?> | <?= e(BUSINESS_ADDRESS) ?></p>
      </div>
      <div>
        <h4>Commerce Stack</h4>
        <p>Payments, coupons, delivery slots, reviews, admin moderation, and reminder automations.</p>
      </div>
    </div>
  </footer>

  <div id="toast-root" class="toast-root" aria-live="polite" aria-atomic="true"></div>
  <?php $jsVersion = (string) (@filemtime(__DIR__ . '/../assets/js/app.js') ?: time()); ?>
  <script src="/icecream/assets/js/app.js?v=<?= e($jsVersion) ?>"></script>
</body>
</html>
