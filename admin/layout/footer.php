<?php
if (!defined('BASE_URL')) {
    http_response_code(403);
    exit;
}
?>
  </main>
</div>
<?php foreach ((array) ($jsTrang ?? []) as $f): ?>
<script src="<?= e(BASE_URL) ?>/assets/js/admin/<?= e($f) ?>.js?v=<?= (int) @filemtime(__DIR__ . '/../../assets/js/admin/' . $f . '.js') ?>"></script>
<?php endforeach; ?>
<script src="<?= e(BASE_URL) ?>/assets/js/admin/tu_capnhat.js?v=<?= (int) @filemtime(__DIR__ . '/../../assets/js/admin/tu_capnhat.js') ?>"></script>
</body>
</html>
