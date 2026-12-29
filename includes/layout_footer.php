
    </main>
    <footer class="foot">
      <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> · {{YEAR}}
    </footer>
  </div>
</div>
<div id="toast-root"></div>
<script src="<?= base_url('js/app.js') ?>"></script>
<?= $scripts ?? '' ?>
</body>
</html>
