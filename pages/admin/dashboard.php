<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/status_badge.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */

$orders = [];
$errorMsg = '';
try {
    $orders = list_orders();
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat ringkasan pesanan.';
}

$stats = compute_order_stats($orders);
$todayIso = date('Y-m-d');
$todayOrdersCount = 0;
foreach ($orders as $o) {
    if (($o['receivedDate'] ?? '') === $todayIso) {
        $todayOrdersCount++;
    }
}
$recentOrders = array_slice($orders, 0, 8);

render_layout_head('Dashboard Admin — Omah Laundry');
render_staff_shell_start($currentUser, '/admin');
?>
<div class="space-y-4 sm:space-y-5">
  <?php if ($errorMsg !== ''): ?>
    <p role="alert" class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]">
      <?= e($errorMsg) ?>
    </p>
  <?php endif; ?>

  <!-- Unified Summary Strip (single floating panel, NOT 4 twin cards) -->
  <section aria-label="Ringkasan Pesanan">
    <div class="ol-stat-strip">
      <a href="<?= e(app_url('/admin/orders')) ?>" class="ol-stat-cell">
        <p class="ol-stat-value"><?= (int) $stats['total'] ?></p>
        <p class="ol-stat-label">Total pesanan</p>
        <p class="ol-stat-note"><?= (int) $todayOrdersCount ?> masuk hari ini</p>
      </a>

      <a href="<?= e(app_url('/admin/orders')) ?>" class="ol-stat-cell">
        <p class="ol-stat-value"><?= (int) $stats['inProgress'] ?></p>
        <p class="ol-stat-label">Dalam proses</p>
        <p class="ol-stat-note">Aktif dikerjakan</p>
      </a>

      <a href="<?= e(app_url('/admin/orders?status=selesai')) ?>" class="ol-stat-cell">
        <p class="ol-stat-value"><?= (int) $stats['completed'] ?></p>
        <p class="ol-stat-label">Selesai</p>
        <p class="ol-stat-note">Sudah diterima</p>
      </a>

      <a href="<?= e(app_url('/admin/orders?status=issue')) ?>" class="ol-stat-cell">
        <p class="ol-stat-value"<?= $stats['hasIssue'] > 0 ? ' style="color:#9A4D0B;"' : '' ?>><?= (int) $stats['hasIssue'] ?></p>
        <p class="ol-stat-label">Ada kendala</p>
        <p class="ol-stat-note">Perlu dicek</p>
      </a>
    </div>
  </section>

  <!-- Asymmetric Content Layout: Largest panel = Daftar Pesanan (8-9 cols) -->
  <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12 items-start">
    <!-- Primary Large Floating Panel: Daftar Pesanan -->
    <section class="xl:col-span-9 ol-panel p-5 sm:p-6">
      <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#DDE5F1]">
        <div>
          <h2 class="font-display text-2xl font-bold uppercase text-[#1F2D4D] leading-none">
            Daftar Pesanan
          </h2>
          <p class="mt-1 text-xs text-[#4A7A99]">
            Pesanan terbaru yang tercatat di sistem
          </p>
        </div>

        <a href="<?= e(app_url('/admin/orders')) ?>" class="ol-btn-outline min-h-[38px] px-4 text-xs">
          <span>Lihat Semua</span>
          <?= lucide_icon('arrow-right', 'h-3.5 w-3.5') ?>
        </a>
      </div>

      <?php if (count($recentOrders) === 0): ?>
        <div class="py-12 text-center space-y-3">
          <p class="text-sm text-[#46609A]">
            Belum ada pesanan masuk. Buat pesanan pertama untuk mulai melacak cucian.
          </p>
          <a href="<?= e(app_url('/admin/orders/new')) ?>" class="ol-btn-navy">
            Tambah Pesanan
          </a>
        </div>
      <?php else: ?>
        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto mt-1">
          <table class="ol-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Status</th>
                <th>Estimasi</th>
                <th class="text-right pr-0">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentOrders as $order): ?>
                <tr>
                  <td class="font-mono text-xs font-bold text-[#1F2D4D] tabular-nums whitespace-nowrap">
                    <?= e($order['orderCode']) ?>
                  </td>
                  <td class="font-semibold text-[#1F2D4D]">
                    <?= e($order['customerName']) ?>
                  </td>
                  <td class="text-xs text-[#46609A] whitespace-nowrap">
                    <?= e($order['service']) ?> · <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?>
                  </td>
                  <td>
                    <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
                  </td>
                  <td class="text-xs font-medium text-[#1F2D4D] tabular-nums whitespace-nowrap">
                    <?= e(format_indonesian_date($order['estimatedDate'])) ?>
                  </td>
                  <td class="text-right pr-0">
                    <a
                      href="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
                      class="inline-flex min-h-[34px] items-center rounded-lg border border-[#DDE5F1] bg-[#FFFFFF] px-3 text-xs font-bold text-[#1F2D4D] hover:bg-[#DDE5F1]"
                    >
                      Detail
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile List -->
        <div class="mt-3 divide-y divide-[#DDE5F1] md:hidden">
          <?php foreach ($recentOrders as $order): ?>
            <a
              href="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
              class="block py-3.5 first:pt-2 last:pb-1 space-y-1.5"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-xs font-bold text-[#1F2D4D] tabular-nums">
                  <?= e($order['orderCode']) ?>
                </span>
                <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
              </div>
              <p class="text-sm font-bold text-[#1F2D4D]"><?= e($order['customerName']) ?></p>
              <div class="flex items-center justify-between text-xs text-[#4A7A99]">
                <span><?= e($order['service']) ?> · <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?></span>
                <span class="tabular-nums">Est. <?= e(format_indonesian_date($order['estimatedDate'])) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Secondary Compact Navy Action Panel (3 cols) -->
    <aside class="xl:col-span-3 ol-panel-navy-card p-5 sm:p-6 space-y-5">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#8EA6C6]">
          Aksi Cepat
        </p>
        <h2 class="mt-1 font-display text-2xl font-bold uppercase text-[#FFFFFF] leading-tight">
          Kelola Outlet
        </h2>
        <p class="mt-1.5 text-xs leading-relaxed text-[#AEBFD8]">
          Catat cucian baru atau cek data pelanggan dan karyawan.
        </p>
      </div>

      <a href="<?= e(app_url('/admin/orders/new')) ?>" class="ol-btn-light w-full rounded-[14px]">
        <?= lucide_icon('package-plus', 'h-4 w-4 shrink-0') ?>
        <span>Tambah Pesanan</span>
      </a>

      <div class="pt-3 border-t border-[#46609A] flex flex-col gap-1.5 text-xs font-semibold">
        <a href="<?= e(app_url('/admin/customers')) ?>" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[#FFFFFF] hover:bg-[#1F2D4D]">
          <span>Pelanggan</span>
          <?= lucide_icon('arrow-right', 'h-3.5 w-3.5 text-[#8EA6C6]') ?>
        </a>
        <a href="<?= e(app_url('/admin/employees')) ?>" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[#FFFFFF] hover:bg-[#1F2D4D]">
          <span>Karyawan</span>
          <?= lucide_icon('arrow-right', 'h-3.5 w-3.5 text-[#8EA6C6]') ?>
        </a>
        <a href="<?= e(app_url('/admin/reports')) ?>" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[#FFFFFF] hover:bg-[#1F2D4D]">
          <span>Laporan</span>
          <?= lucide_icon('arrow-right', 'h-3.5 w-3.5 text-[#8EA6C6]') ?>
        </a>
      </div>
    </aside>
  </div>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
