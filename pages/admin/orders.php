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

$search = trim((string) ($_GET['search'] ?? ''));
$statusParam = (string) ($_GET['status'] ?? 'all');
$statusFilter = ($statusParam === 'all' || $statusParam === 'issue' || is_valid_stage_key($statusParam))
    ? $statusParam
    : 'all';

$allOrders = [];
$errorMsg = '';
try {
    $allOrders = list_orders();
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat daftar pesanan.';
}

$filteredOrders = filter_orders_list($allOrders, [
    'search' => $search,
    'status' => $statusFilter,
]);

render_layout_head('Data Pesanan — Omah Laundry');
render_staff_shell_start($currentUser, '/admin/orders');
?>
<div class="space-y-5">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-[#46609A]">
      Pantau seluruh pesanan laundry, filter tahap proses, dan buka detail pesanan.
    </p>

    <a
      href="<?= e(app_url('/admin/orders/new')) ?>"
      class="ol-btn-navy min-h-[42px] px-5 self-start sm:self-auto"
    >
      <?= lucide_icon('package-plus', 'h-4 w-4') ?>
      <span>Tambah Pesanan</span>
    </a>
  </div>

  <?php if ($errorMsg !== ''): ?>
    <p
      role="alert"
      class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]"
    >
      <?= e($errorMsg) ?>
    </p>
  <?php endif; ?>

  <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-6 space-y-4">
    <form method="get" action="<?= e(app_url('/admin/orders')) ?>" id="orders-filter-form" class="grid grid-cols-1 gap-3 md:grid-cols-12">
      <div class="relative md:col-span-8">
        <?= lucide_icon('search', 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7B695E]') ?>
        <label for="orders-search" class="sr-only">
          Cari pesanan
        </label>
        <input
          id="orders-search"
          name="search"
          type="text"
          value="<?= e($search) ?>"
          placeholder="Cari kode pesanan, nama pelanggan, atau layanan..."
          class="w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] py-2.5 pl-10 pr-4 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
        />
      </div>

      <div class="md:col-span-4">
        <label for="orders-status-filter" class="sr-only">
          Filter status pesanan
        </label>
        <select
          id="orders-status-filter"
          name="status"
          class="w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2.5 text-sm font-semibold text-[#472F26] focus:border-[#472F26] focus:outline-none"
        >
          <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>>Semua Status</option>
          <option value="issue"<?= $statusFilter === 'issue' ? ' selected' : '' ?>>Ada Kendala</option>
          <?php foreach (LAUNDRY_STAGES as $stage): ?>
            <option value="<?= e($stage['key']) ?>"<?= $statusFilter === $stage['key'] ? ' selected' : '' ?>>
              <?= e($stage['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>

    <div id="orders-empty-state" class="<?= count($filteredOrders) === 0 ? '' : 'hidden ' ?>py-10 text-center">
      <p class="text-sm text-[#6E594E]">
        Tidak ada pesanan yang cocok dengan pencarian atau filter saat ini.
      </p>
    </div>

    <?php if (count($allOrders) > 0): ?>
      <div id="orders-list-wrapper" class="<?= count($filteredOrders) === 0 ? 'hidden' : '' ?>">
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-[#E7DDC7] text-xs font-bold text-[#6E594E]">
                <th class="py-3 pr-4">Kode Pesanan</th>
                <th class="py-3 pr-4">Pelanggan</th>
                <th class="py-3 pr-4">Layanan</th>
                <th class="py-3 pr-4">Berat / Jumlah</th>
                <th class="py-3 pr-4">Status</th>
                <th class="py-3 pr-4">Pembayaran</th>
                <th class="py-3 pr-4">Tgl Masuk</th>
                <th class="py-3 pr-4">Estimasi Selesai</th>
                <th class="py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E7DDC7]/70 text-sm">
              <?php foreach ($allOrders as $order): ?>
                <?php
                  $isVisible = in_array($order, $filteredOrders, true);
                  $hasIssueFlag = trim((string) $order['issueNote']) !== '' ? '1' : '0';
                ?>
                <tr
                  data-order-item
                  data-code="<?= e(mb_strtolower($order['orderCode'])) ?>"
                  data-customer="<?= e(mb_strtolower($order['customerName'])) ?>"
                  data-service="<?= e(mb_strtolower($order['service'])) ?>"
                  data-stage="<?= e($order['statusStage']) ?>"
                  data-has-issue="<?= $hasIssueFlag ?>"
                  class="<?= $isVisible ? '' : 'hidden ' ?>hover:bg-[#FEF0B6]/25"
                >
                  <td class="py-3.5 pr-4 font-mono font-semibold text-[#472F26] tabular-nums whitespace-nowrap">
                    <?= e($order['orderCode']) ?>
                  </td>
                  <td class="py-3.5 pr-4 font-semibold text-[#472F26]">
                    <?= e($order['customerName']) ?>
                  </td>
                  <td class="py-3.5 pr-4 text-[#472F26]"><?= e($order['service']) ?></td>
                  <td class="py-3.5 pr-4 text-[#6E594E] tabular-nums whitespace-nowrap">
                    <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?>
                  </td>
                  <td class="py-3.5 pr-4">
                    <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
                  </td>
                  <td class="py-3.5 pr-4">
                    <?= render_payment_status_badge($order['paymentStatus'], true) ?>
                  </td>
                  <td class="py-3.5 pr-4 text-[#6E594E] tabular-nums whitespace-nowrap">
                    <?= e(format_indonesian_date($order['receivedDate'])) ?>
                  </td>
                  <td class="py-3.5 pr-4 text-[#472F26] tabular-nums whitespace-nowrap">
                    <?= e(format_indonesian_date($order['estimatedDate'])) ?>
                  </td>
                  <td class="py-3.5 text-right">
                    <a
                      href="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
                      class="inline-block cursor-pointer rounded-lg border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1.5 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]"
                    >
                      Detail
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Tablet / Mobile Cards -->
        <div class="space-y-3 lg:hidden">
          <?php foreach ($allOrders as $order): ?>
            <?php
              $isVisible = in_array($order, $filteredOrders, true);
              $hasIssueFlag = trim((string) $order['issueNote']) !== '' ? '1' : '0';
            ?>
            <div
              data-order-item
              data-code="<?= e(mb_strtolower($order['orderCode'])) ?>"
              data-customer="<?= e(mb_strtolower($order['customerName'])) ?>"
              data-service="<?= e(mb_strtolower($order['service'])) ?>"
              data-stage="<?= e($order['statusStage']) ?>"
              data-has-issue="<?= $hasIssueFlag ?>"
              class="<?= $isVisible ? '' : 'hidden ' ?>rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-4 space-y-2.5"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-sm font-bold text-[#472F26] tabular-nums">
                  <?= e($order['orderCode']) ?>
                </span>
                <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
              </div>
              <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-bold text-[#472F26]"><?= e($order['customerName']) ?></p>
                <?= render_payment_status_badge($order['paymentStatus'], true) ?>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E594E]">
                <span>
                  <?= e($order['service']) ?> · <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?>
                </span>
                <span class="tabular-nums">
                  Masuk: <?= e(format_indonesian_date($order['receivedDate'])) ?> · Est:
                  <?= e(format_indonesian_date($order['estimatedDate'])) ?>
                </span>
              </div>
              <a
                href="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
                class="flex items-center justify-center w-full min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-4 py-2 text-xs font-bold text-[#FFFDF7]"
              >
                Buka Detail Pesanan
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
