    <?php if (isset($extraJs)): foreach ((array)$extraJs as $js): ?>
    <script src="<?= APP_URL ?>/assets/js/<?= $js ?>?v=1" defer></script>
    <?php endforeach; endif; ?>
</body>
</html>
