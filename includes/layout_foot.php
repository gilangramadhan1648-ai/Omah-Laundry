<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function render_layout_foot(): void
{
    $jsSrc = asset_url('assets/js/app.js');
    ?>
    <script src="<?= e($jsSrc) ?>" defer></script>
  </body>
</html>
    <?php
}
