<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/status_badge.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */

$tab = ($_GET['tab'] ?? 'ironing') === 'all' ? 'all' : 'ironing';
$search = trim((string) ($_GET['search'] ?? ''));
$successMsg = get_flash('emp_dash_success');
$errorMsg = '';

// Handle quick one-tap status update directly from queue (mobile friendly)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $orderCode = normalize_order_code((string) ($_POST['order_code'] ?? ''));
        $nextStage = (string) ($_POST['status_stage'] ?? '');
        if (!is_valid_stage_key($nextStage) || !is_employee_allowed_stage($nextStage)) {
            $errorMsg = 'Karyawan hanya bisa mengubah status antara Dikeringkan, Disetrika, dan Dikemas.';
        } else {
            try {
                $targetOrder = find_order_by_code($orderCode);
                if (!$targetOrder) {
                    $errorMsg = "Pesanan {$orderCode} tidak ditemukan.";
                } else {
                    update_order_status_record(
                        $targetOrder,
                        $nextStage,
                        $targetOrder['estimatedDate'],
                        $targetOrder['issueNote'],
                        $targetOrder['issueUpdatedAt'],
                        $currentUser['name']
                    );
                    $stageLabel = get_stage_label($nextStage);
                    set_flash('emp_dash_success', "{$orderCode} diubah menjadi {$stageLabel}.");
                    $redirectTab = ($_POST['return_tab'] ?? 'ironing') === 'all' ? '?tab=all' : '';
                    redirect_to('/karyawan' . $redirectTab);
                }
            } catch (Throwable $e) {
                $errorMsg = 'Gagal memperbarui status cucian.';
            }
        }
    }
}

$allOrders = [];
try {
    $allOrders = list_orders();
} catch (Throwable $e) {
    $errorMsg = $errorMsg !== '' ? $errorMsg : 'Gagal memuat antrean cucian.';
}

$searchedOrders = $search !== '' ? filter_orders_list($allOrders, ['search' => $search]) : $allOrders;

$waitingIronCount = 0;
$ironingNowCount = 0;
$packedCount = 0;
$ironQueueCount = 0;

foreach ($searchedOrders as $o) {
    if ($o['statusStage'] === 'dikeringkan') {
        $waitingIronCount++;
    } elseif ($o['statusStage'] === 'disetrika') {
        $ironingNowCount++;
    } elseif ($o['statusStage'] === 'dikemas') {
        $packedCount++;
    }
    if (is_employee_allowed_stage($o['statusStage'])) {
        $ironQueueCount++;
    }
}

$visibleOrders = array_values(array_filter($searchedOrders, function (array $o) use ($tab): bool {
    if ($tab === 'ironing') {
        return is_employee_allowed_stage($o['statusStage']);
    }
    return $o['statusStage'] !== 'selesai';
}));

render_layout_head('Antrean Cucian — Omah Laundry');
render_staff_shell_start($currentUser, '/karyawan');
?>
<div class="space-y-4 sm:space-y-5">
  <?php if ($successMsg !== ''): ?>
    <div data-dismissible-alert role="status" class="flex items-center justify-between gap-3 rounded-2xl border border-[#9EC7B5] bg-[#DCECE5] px-4 py-3 text-sm font-semibold text-[#1B4A36]">
      <span><?= e($successMsg) ?></span>
      <button type="button" data-dismiss-btn class="cursor-pointer p-1" aria-label="Tutup notifikasi">
        <?= lucide_icon('x', 'h-4 w-4') ?>
      </button>
    </div>
  <?php endif; ?>

  <?php if ($errorMsg !== ''): ?>
    <p role="alert" class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]">
      <?= e($errorMsg) ?>
    </p>
  <?php endif; ?>

  <!-- Unified Queue Summary Strip (single panel, NOT 3 twin cards) -->
  <section aria-label="Ringkasan Antrean">
    <div class="ol-stat-strip-3">
      <div class="ol-stat-cell-3">
        <p class="ol-stat-value"><?= (int) $waitingIronCount ?></p>
        <p class="ol-stat-label">Siap setrika</p>
      </div>
      <div class="ol-stat-cell-3">
        <p class="ol-stat-value"><?= (int) $ironingNowCount ?></p>
        <p class="ol-stat-label">Disetrika</p>
      </div>
      <div class="ol-stat-cell-3">
        <p class="ol-stat-value"><?= (int) $packedCount ?></p>
        <p class="ol-stat-label">Dikemas</p>
      </div>
    </div>
  </section>

  <!-- Main Queue Panel -->
  <section class="ol-panel p-4 sm:p-6 space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="inline-flex rounded-full border border-[#DDE5F1] bg-[#F4F6FB] p-1 self-start">
        <button
          type="button"
          data-emp-tab="ironing"
          class="min-h-[38px] cursor-pointer rounded-full px-4 py-1.5 text-xs font-bold transition-colors <?= $tab === 'ironing' ? 'bg-[#1F2D4D] text-[#FFFFFF]' : 'text-[#46609A]' ?>"
        >
          Antrean Setrika (<span id="emp-iron-count"><?= (int) $ironQueueCount ?></span>)
        </button>
        <button
          type="button"
          data-emp-tab="all"
          class="min-h-[38px] cursor-pointer rounded-full px-4 py-1.5 text-xs font-bold transition-colors <?= $tab === 'all' ? 'bg-[#1F2D4D] text-[#FFFFFF]' : 'text-[#46609A]' ?>"
        >
          Semua Aktif
        </button>
      </div>

      <div class="relative w-full sm:w-64">
        <?= lucide_icon('search', 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#4A7A99]') ?>
        <label for="emp-order-search" class="sr-only">Cari kode atau pelanggan</label>
        <input
          id="emp-order-search"
          type="text"
          value="<?= e($search) ?>"
          data-active-tab="<?= e($tab) ?>"
          placeholder="Cari kode atau nama..."
          class="ol-input min-h-[42px] rounded-full pl-10 pr-4 text-xs"
        />
      </div>
    </div>

    <div id="emp-orders-empty" class="<?= count($visibleOrders) === 0 ? '' : 'hidden ' ?>py-12 text-center">
      <p class="text-sm text-[#46609A]">
        Tidak ada antrean cucian saat ini.
      </p>
    </div>

    <div id="emp-orders-grid" class="<?= count($visibleOrders) === 0 ? 'hidden ' : '' ?>divide-y divide-[#DDE5F1]">
      <?php foreach ($allOrders as $order): ?>
        <?php
          if ($order['statusStage'] === 'selesai') {
              continue;
          }
          $isIronStage = is_employee_allowed_stage($order['statusStage']);
          $isVisible = in_array($order, $visibleOrders, true);
        ?>
        <article
          data-emp-order-card
          data-code="<?= e(mb_strtolower($order['orderCode'])) ?>"
          data-customer="<?= e(mb_strtolower($order['customerName'])) ?>"
          data-service="<?= e(mb_strtolower($order['service'])) ?>"
          data-iron-stage="<?= $isIronStage ? '1' : '0' ?>"
          class="<?= $isVisible ? '' : 'hidden ' ?>py-4 first:pt-2 last:pb-1 space-y-3"
        >
          <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-bold text-[#1F2D4D] tabular-nums">
                  <?= e($order['orderCode']) ?>
                </span>
                <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
              </div>
              <p class="mt-1 text-base font-bold text-[#1F2D4D]">
                <?= e($order['customerName']) ?>
              </p>
              <p class="text-xs text-[#4A7A99]">
                <?= e($order['service']) ?> · <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?> · Est. <?= e(format_indonesian_date($order['estimatedDate'])) ?>
              </p>
            </div>

            <a
              href="<?= e(app_url('/karyawan/orders/' . rawurlencode($order['orderCode']))) ?>"
              class="self-start text-xs font-bold text-[#46609A] underline underline-offset-4 hover:text-[#1F2D4D] whitespace-nowrap"
            >
              Detail &amp; timeline
            </a>
          </div>

          <?php if ($order['notes'] !== ''): ?>
            <p class="rounded-xl bg-[#F4F6FB] border border-[#DDE5F1] px-3.5 py-2 text-xs text-[#1F2D4D]">
              <strong class="text-[#4A7A99]">Catatan:</strong> <?= e($order['notes']) ?>
            </p>
          <?php endif; ?>

          <!-- Quick One-Tap Status Buttons (built for fast phone usage) -->
          <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
            <?php foreach (EMPLOYEE_IRON_STAGES as $stageKey): ?>
              <?php $isCurrent = ($order['statusStage'] === $stageKey); ?>
              <?php if ($isCurrent): ?>
                <span class="ol-stage-chip is-current">
                  <?= e(get_stage_short_label($stageKey)) ?>
                </span>
              <?php else: ?>
                <form method="post" action="<?= e(app_url('/karyawan')) ?>" class="contents">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_code" value="<?= e($order['orderCode']) ?>" />
                  <input type="hidden" name="status_stage" value="<?= e($stageKey) ?>" />
                  <input type="hidden" name="return_tab" value="<?= e($tab) ?>" />
                  <button type="submit" class="ol-stage-chip w-full sm:w-auto">
                    <?= e(get_stage_short_label($stageKey)) ?>
                  </button>
                </form>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
