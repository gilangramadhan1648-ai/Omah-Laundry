<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/status_badge.php';
require_once __DIR__ . '/../../includes/order_timeline.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */
/** @var string $routeOrderCode */

$code = normalize_order_code($routeOrderCode ?? '');
$order = null;
$errorMsg = '';
$successMsg = get_flash('order_detail_success');

try {
    $order = find_order_by_code($code);
    if (!$order) {
        $errorMsg = 'Pesanan tidak ditemukan.';
    }
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat detail pesanan.';
}

$modalOpen = false;
$modalError = '';
$paymentError = '';
$nextStage = $order ? $order['statusStage'] : 'diterima';
$nextEstimatedDate = $order ? $order['estimatedDate'] : '';
$nextIssueNote = $order ? $order['issueNote'] : '';
$nextPickupMethod = $order ? $order['pickupMethod'] : 'ambil_sendiri';
$nextDistanceKm = $order ? format_quantity($order['deliveryDistanceKm']) : '0';
$nextPaymentMethod = $order ? $order['paymentMethod'] : 'tunai';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $order) {
    $formAction = (string) ($_POST['form_action'] ?? 'update_status');

    if (!verify_csrf()) {
        if ($formAction === 'update_status') {
            $modalOpen = true;
            $modalError = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            $paymentError = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        }
    } elseif ($formAction === 'update_payment' || $formAction === 'mark_paid' || $formAction === 'mark_unpaid') {
        $nextPickupMethod = (string) ($_POST['pickup_method'] ?? $order['pickupMethod']);
        $nextDistanceKm = trim((string) ($_POST['delivery_distance_km'] ?? (string) $order['deliveryDistanceKm']));
        $numericDistance = $nextPickupMethod === 'diantar' ? (float) str_replace(',', '.', $nextDistanceKm) : 0.0;
        $nextPaymentMethod = (string) ($_POST['payment_method'] ?? $order['paymentMethod']);

        $targetPayStatus = $order['paymentStatus'];
        if ($formAction === 'mark_paid') {
            $targetPayStatus = 'lunas';
        } elseif ($formAction === 'mark_unpaid') {
            $targetPayStatus = 'belum_dibayar';
        }

        if (!is_valid_pickup_method($nextPickupMethod)) {
            $paymentError = 'Pilihan pengambilan tidak valid.';
        } elseif ($nextPickupMethod === 'diantar' && (!is_finite($numericDistance) || $numericDistance < 0 || $numericDistance > 200)) {
            $paymentError = 'Masukkan jarak antar (km) yang valid (minimal 0 km).';
        } elseif (!is_valid_payment_method($nextPaymentMethod)) {
            $paymentError = 'Metode pembayaran tidak valid.';
        } else {
            try {
                update_order_payment_pickup_record(
                    $order,
                    $nextPickupMethod,
                    $numericDistance,
                    $nextPaymentMethod,
                    $targetPayStatus
                );
                if ($formAction === 'mark_paid') {
                    set_flash('order_detail_success', 'Pesanan berhasil ditandai Lunas.');
                } elseif ($formAction === 'mark_unpaid') {
                    set_flash('order_detail_success', 'Status pembayaran dikembalikan ke Belum Dibayar.');
                } else {
                    set_flash('order_detail_success', 'Pengambilan, ongkir, dan metode pembayaran berhasil diperbarui.');
                }
                redirect_to('/admin/orders/' . rawurlencode($order['orderCode']));
            } catch (Throwable $e) {
                $paymentError = 'Gagal menyimpan perubahan pengambilan dan pembayaran.';
            }
        }
    } else {
        $nextStage = (string) ($_POST['status_stage'] ?? $order['statusStage']);
        $nextEstimatedDate = trim((string) ($_POST['estimated_date'] ?? $order['estimatedDate']));
        $nextIssueNote = trim((string) ($_POST['issue_note'] ?? ''));

        if (!is_valid_stage_key($nextStage)) {
            $modalOpen = true;
            $modalError = 'Status tahap laundry tidak valid.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextEstimatedDate)) {
            $modalOpen = true;
            $modalError = 'Format tanggal estimasi selesai tidak valid.';
        } else {
            try {
                $issueUpdatedAt = $order['issueUpdatedAt'];
                if ($nextIssueNote !== $order['issueNote']) {
                    $issueUpdatedAt = $nextIssueNote !== '' ? date('Y-m-d H:i:s') : null;
                }
                update_order_status_record(
                    $order,
                    $nextStage,
                    $nextEstimatedDate,
                    $nextIssueNote,
                    $issueUpdatedAt,
                    $currentUser['name']
                );
                set_flash('order_detail_success', 'Status pesanan dan informasi progres berhasil diperbarui.');
                redirect_to('/admin/orders/' . rawurlencode($order['orderCode']));
            } catch (Throwable $e) {
                $modalOpen = true;
                $modalError = 'Gagal memperbarui status pesanan.';
            }
        }
    }
}

$issuePresets = [
    'Pengeringan tertunda karena hujan deras.',
    'Antrean setrika sedang padat, estimasi mundur 1 hari.',
    'Perlu penanganan ulang untuk noda membandel.',
];

render_layout_head(($order ? $order['orderCode'] . ' — ' : '') . 'Detail Pesanan · Omah Laundry');
render_staff_shell_start($currentUser, '/admin/orders/' . ($order ? $order['orderCode'] : $code));
?>
<?php if ($errorMsg !== '' || !$order): ?>
  <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-8 text-center space-y-4">
    <p class="text-base font-bold text-[#472F26]">
      <?= e($errorMsg !== '' ? $errorMsg : 'Pesanan tidak ditemukan.') ?>
    </p>
    <a
      href="<?= e(app_url('/admin/orders')) ?>"
      class="inline-flex items-center min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7]"
    >
      Kembali ke Data Pesanan
    </a>
  </div>
<?php else: ?>
  <div class="space-y-5">
    <!-- Top Action Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <a
          href="<?= e(app_url('/admin/orders')) ?>"
          class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]/50"
        >
          <?= lucide_icon('arrow-left', 'h-4 w-4') ?>
          <span>Kembali</span>
        </a>
        <h1 class="font-display text-2xl font-bold text-[#472F26]">
          Detail Pesanan
        </h1>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <a
          href="<?= e(app_url('/track/' . rawurlencode($order['orderCode']))) ?>"
          class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-4 py-2 text-xs font-bold text-[#472F26] hover:bg-[#FAF5E4]"
        >
          <?= lucide_icon('external-link', 'h-4 w-4') ?>
          <span>Tampilan Pelanggan</span>
        </a>

        <button
          type="button"
          id="btn-open-update-status"
          class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-xl bg-[#472F26] px-4 py-2.5 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32]"
        >
          <?= lucide_icon('refresh-cw', 'h-4 w-4') ?>
          <span>Update Status</span>
        </button>
      </div>
    </div>

    <?php if ($successMsg !== ''): ?>
      <div
        data-dismissible-alert
        role="status"
        class="flex items-center justify-between gap-3 rounded-2xl border border-[#9ECAAB] bg-[#DFECE6] px-4 py-3 text-sm font-semibold text-[#1D4428]"
      >
        <span><?= e($successMsg) ?></span>
        <button
          type="button"
          data-dismiss-btn
          class="cursor-pointer p-1"
          aria-label="Tutup notifikasi"
        >
          <?= lucide_icon('x', 'h-4 w-4') ?>
        </button>
      </div>
    <?php endif; ?>

    <!-- Main Detail Card -->
    <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-7 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E7DDC7] pb-5">
        <div>
          <div class="flex items-center gap-2">
            <span class="font-mono text-2xl font-extrabold text-[#472F26] tabular-nums">
              <?= e($order['orderCode']) ?>
            </span>
            <button
              type="button"
              data-copy-code="<?= e($order['orderCode']) ?>"
              class="cursor-pointer rounded-lg border border-[#E7DDC7] bg-[#FAF5E4] p-1.5 text-[#472F26] hover:bg-[#FEF0B6]"
              aria-label="Salin kode pesanan"
            >
              <span data-copy-icon="copy"><?= lucide_icon('copy', 'h-4 w-4') ?></span>
              <span data-copy-icon="copied" class="hidden"><?= lucide_icon('check', 'h-4 w-4 text-[#3C7A52]') ?></span>
            </button>
          </div>
          <p class="mt-1.5 text-sm text-[#6E594E] tabular-nums">
            Masuk: <?= e(format_indonesian_date($order['receivedDate'], true)) ?> | Estimasi:
            <?= e(format_indonesian_date($order['estimatedDate'], true)) ?>
          </p>
        </div>

        <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '') ?>
      </div>

      <!-- 2x2 Grid -->
      <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Customer Data -->
        <div class="lg:col-span-6 rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-5 space-y-2.5">
          <h2 class="flex items-center gap-2 font-display text-base font-bold text-[#472F26]">
            <?= lucide_icon('user', 'h-4 w-4') ?>
            <span>Data Pelanggan</span>
          </h2>
          <p class="text-sm font-bold text-[#472F26]"><?= e($order['customerName']) ?></p>
          <p class="flex items-center gap-2 text-sm text-[#6E594E] tabular-nums">
            <?= lucide_icon('phone', 'h-3.5 w-3.5 shrink-0') ?>
            <span><?= e($order['customerPhone']) ?></span>
          </p>
          <p class="flex items-start gap-2 text-sm text-[#6E594E]">
            <?= lucide_icon('map-pin', 'mt-0.5 h-3.5 w-3.5 shrink-0') ?>
            <span><?= e($order['customerAddress']) ?></span>
          </p>
        </div>

        <!-- Service & Cost -->
        <div class="lg:col-span-6 rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 font-display text-base font-bold text-[#472F26]">
              <?= lucide_icon('shirt', 'h-4 w-4') ?>
              <span>Layanan &amp; Detail</span>
            </h2>
            <?= render_payment_status_badge($order['paymentStatus'], true) ?>
          </div>
          <p class="text-sm font-bold text-[#472F26]"><?= e($order['service']) ?></p>
          <p class="text-sm text-[#6E594E] tabular-nums">
            <?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?> × <?= e(format_rupiah($order['pricePerUnit'])) ?>/<?= e($order['unit']) ?>
            = <?= e(format_rupiah($order['subtotalCost'])) ?>
          </p>
          <?php if ($order['pickupMethod'] === 'diantar'): ?>
            <p class="text-xs text-[#6E594E] tabular-nums">
              Ongkir antar (<?= e(format_quantity($order['deliveryDistanceKm'])) ?> km): <?= $order['shippingFee'] > 0 ? e(format_rupiah($order['shippingFee'])) : 'Gratis' ?>
            </p>
          <?php endif; ?>
          <p class="font-display text-base font-extrabold text-[#472F26] tabular-nums">
            Total Tagihan: <?= e(format_rupiah($order['totalCost'])) ?>
          </p>
          <?php if ($order['notes'] !== ''): ?>
            <p class="text-xs text-[#6E594E] pt-1 border-t border-[#E7DDC7]">
              Catatan: <?= e($order['notes']) ?>
            </p>
          <?php endif; ?>
        </div>

        <!-- 7-Stage Timeline -->
        <div class="lg:col-span-6 rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-5">
          <h2 class="font-display text-base font-bold text-[#472F26] mb-4">
            Progres Laundry
          </h2>
          <?= render_order_timeline($order['statusStage'], $order['stageHistory']) ?>
        </div>

        <!-- Operational Issue & Estimated Date -->
        <div class="lg:col-span-6 space-y-4">
          <div
            class="rounded-2xl border p-5 <?= $order['issueNote'] !== ''
                ? 'border-[#D9822B] bg-[#FCE8D5] text-[#5D2E05]'
                : 'border-[#9EBAC9] bg-[#BBD3E0] text-[#472F26]' ?>"
          >
            <div class="flex items-start gap-2.5">
              <?= lucide_icon('alert-triangle', 'mt-0.5 h-5 w-5 shrink-0') ?>
              <div>
                <h2 class="font-display text-base font-bold">
                  Informasi Kendala (Jika Ada)
                </h2>
                <p class="mt-1.5 text-sm leading-relaxed">
                  <?= e($order['issueNote'] !== '' ? $order['issueNote'] : 'Tidak ada kendala operasional yang tercatat.') ?>
                </p>
              </div>
            </div>
          </div>

          <div class="rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/65 p-5 flex items-center gap-3.5">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#FEF0B6] border border-[#E7DDC7] text-[#472F26]">
              <?= lucide_icon('calendar', 'h-5 w-5') ?>
            </div>
            <div>
              <p class="text-xs font-bold text-[#6E594E]">Estimasi Selesai</p>
              <p class="font-display text-lg font-bold text-[#472F26] tabular-nums">
                <?= e(format_indonesian_date($order['estimatedDate'], true)) ?>
              </p>
            </div>
          </div>

          <!-- Pickup & Payment Management Panel (Admin Only) -->
          <?php
            $previewDist = $nextPickupMethod === 'diantar' ? max(0.0, (float) str_replace(',', '.', $nextDistanceKm)) : 0.0;
            $previewShip = calculate_shipping_fee($nextPickupMethod, $previewDist);
            $previewGrand = $order['subtotalCost'] + $previewShip;
          ?>
          <form
            id="admin-payment-form"
            method="post"
            action="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
            data-subtotal="<?= (int) $order['subtotalCost'] ?>"
            class="rounded-2xl border border-[#DDE5F1] bg-[#FFFFFF] p-5 space-y-4"
            novalidate
          >
            <?= csrf_field() ?>
            <input type="hidden" id="detail-pickup-input" name="pickup_method" value="<?= e($nextPickupMethod) ?>" />
            <input type="hidden" id="detail-pay-method-input" name="payment_method" value="<?= e($nextPaymentMethod) ?>" />

            <div class="space-y-2">
              <p class="ol-section-eyebrow">Pengambilan</p>
              <div class="ol-toggle-grid">
                <?php foreach (PICKUP_METHODS as $key => $label): ?>
                  <?php $active = ($nextPickupMethod === $key); ?>
                  <button
                    type="button"
                    data-detail-pickup-btn="<?= e($key) ?>"
                    class="ol-toggle-pill<?= $active ? ' is-active' : '' ?>"
                  >
                    <?= e($label) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div id="detail-delivery-panel" class="<?= $nextPickupMethod === 'diantar' ? '' : 'hidden ' ?>grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div>
                <label for="detail-distance-input" class="block text-xs font-bold text-[#1F2D4D]">
                  Jarak Antar (km)
                </label>
                <input
                  id="detail-distance-input"
                  name="delivery_distance_km"
                  type="number"
                  step="0.1"
                  min="0"
                  max="200"
                  value="<?= e($nextDistanceKm) ?>"
                  class="mt-1.5 w-full min-h-[42px] rounded-xl border border-[#DDE5F1] bg-[#F4F6FB] px-3 py-2 text-sm font-semibold text-[#1F2D4D] tabular-nums"
                />
                <p class="mt-1 text-[11px] text-[#46609A]">
                  Gratis s/d 5 km. Lebihnya Rp 2.000/km (dibulatkan ke atas).
                </p>
              </div>
              <div>
                <p class="block text-xs font-bold text-[#1F2D4D]">Ongkir</p>
                <div
                  id="detail-shipping-fee"
                  class="mt-1.5 flex min-h-[42px] items-center rounded-xl border border-[#DDE5F1] bg-[#F4F6FB] px-3 py-2 font-mono text-sm font-bold text-[#1F2D4D] tabular-nums"
                >
                  <?= e(format_rupiah($previewShip)) ?>
                </div>
              </div>
            </div>

            <div class="space-y-2">
              <p class="ol-section-eyebrow">Metode Bayar</p>
              <div class="ol-toggle-grid">
                <?php foreach (PAYMENT_METHODS as $key => $label): ?>
                  <?php $active = ($nextPaymentMethod === $key); ?>
                  <button
                    type="button"
                    data-detail-pay-method-btn="<?= e($key) ?>"
                    class="ol-toggle-pill<?= $active ? ' is-active' : '' ?>"
                  >
                    <?= e($label) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#DDE5F1]">
              <span class="text-xs font-semibold text-[#46609A]">Status:</span>
              <div class="flex items-center gap-2">
                <?= render_payment_status_badge($order['paymentStatus'], true) ?>
                <?php if ($order['paymentStatus'] === 'lunas' && $order['paidAt'] !== null): ?>
                  <span class="text-[11px] text-[#46609A] tabular-nums"><?= e(format_indonesian_datetime($order['paidAt'])) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="rounded-xl bg-[#F4F6FB] border border-[#DDE5F1] px-4 py-3 flex items-center justify-between gap-3">
              <span class="text-xs font-bold text-[#46609A]">Total tagihan</span>
              <span id="detail-grand-total" class="font-display text-2xl font-extrabold text-[#1F2D4D] tabular-nums">
                <?= e(format_rupiah($previewGrand)) ?>
              </span>
            </div>

            <?php if ($paymentError !== ''): ?>
              <p
                role="alert"
                class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2 text-xs font-semibold text-[#7A3E0A]"
              >
                <?= e($paymentError) ?>
              </p>
            <?php endif; ?>

            <div class="flex flex-col gap-2">
              <?php if ($order['paymentStatus'] !== 'lunas'): ?>
                <button
                  type="submit"
                  name="form_action"
                  value="mark_paid"
                  class="ol-btn-steel w-full min-h-[44px]"
                >
                  <?= lucide_icon('check-circle-2', 'h-4 w-4') ?>
                  <span>Tandai Lunas</span>
                </button>
              <?php else: ?>
                <button
                  type="submit"
                  name="form_action"
                  value="mark_unpaid"
                  class="ol-btn-outline w-full min-h-[42px] text-xs"
                >
                  Kembalikan ke Belum Dibayar
                </button>
              <?php endif; ?>

              <button
                type="submit"
                name="form_action"
                value="update_payment"
                class="ol-btn-outline w-full min-h-[42px]"
              >
                <?= lucide_icon('save', 'h-4 w-4') ?>
                <span>Simpan Pengambilan &amp; Bayar</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Update Status & Issue Modal -->
    <div
      id="update-status-modal"
      class="<?= $modalOpen ? '' : 'hidden ' ?>fixed inset-0 z-50 flex items-center justify-center bg-[#472F26]/50 p-4 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-labelledby="update-status-title"
    >
      <div class="w-full max-w-lg rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-[#E7DDC7]">
          <h2 id="update-status-title" class="font-display text-lg font-bold text-[#472F26]">
            Update Status &amp; Kendala (<?= e($order['orderCode']) ?>)
          </h2>
          <button
            type="button"
            data-close-modal="update-status-modal"
            class="rounded-lg p-1.5 text-[#6E594E] hover:bg-[#FAF5E4]"
            aria-label="Tutup dialog"
          >
            <?= lucide_icon('x', 'h-5 w-5') ?>
          </button>
        </div>

        <form method="post" action="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>" class="mt-4 space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="form_action" value="update_status" />

          <div>
            <label for="modal-stage-select" class="block text-xs font-bold text-[#472F26]">
              Tahap Progres Saat Ini
            </label>
            <select
              id="modal-stage-select"
              name="status_stage"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm font-semibold text-[#472F26]"
            >
              <?php foreach (LAUNDRY_STAGES as $idx => $stage): ?>
                <option value="<?= e($stage['key']) ?>"<?= $nextStage === $stage['key'] ? ' selected' : '' ?>>
                  <?= $idx + 1 ?>. <?= e($stage['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="modal-est-date" class="block text-xs font-bold text-[#472F26]">
              Estimasi Tanggal Selesai
            </label>
            <input
              id="modal-est-date"
              name="estimated_date"
              type="date"
              value="<?= e($nextEstimatedDate) ?>"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
              required
            />
          </div>

          <div>
            <div class="flex items-center justify-between">
              <label for="modal-issue-note" class="block text-xs font-bold text-[#472F26]">
                Catatan Kendala Operasional (Opsional)
              </label>
              <button
                type="button"
                id="btn-clear-issue-note"
                class="<?= $nextIssueNote !== '' ? '' : 'hidden ' ?>cursor-pointer text-xs font-bold text-[#7A3E0A] underline"
              >
                Hapus Kendala
              </button>
            </div>
            <textarea
              id="modal-issue-note"
              name="issue_note"
              rows="3"
              placeholder="Kosongkan jika tidak ada kendala. Jika diisi, info ini tampil di halaman tracking pelanggan."
              class="mt-1.5 w-full rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2.5 text-sm text-[#472F26]"
            ><?= e($nextIssueNote) ?></textarea>
            <div class="mt-2 flex flex-wrap gap-1.5">
              <?php foreach ($issuePresets as $preset): ?>
                <button
                  type="button"
                  data-issue-preset="<?= e($preset) ?>"
                  class="cursor-pointer rounded-lg border border-[#E7DDC7] bg-[#FAF5E4] px-2.5 py-1 text-[11px] font-semibold text-[#472F26] hover:bg-[#FEF0B6]"
                >
                  + <?= e($preset) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if ($modalError !== ''): ?>
            <p
              role="alert"
              class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]"
            >
              <?= e($modalError) ?>
            </p>
          <?php endif; ?>

          <div class="flex items-center justify-end gap-2.5 pt-2">
            <button
              type="button"
              data-close-modal="update-status-modal"
              class="min-h-[44px] cursor-pointer rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-4 py-2 text-sm font-bold text-[#472F26]"
            >
              Batal
            </button>
            <button
              type="submit"
              class="min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
            >
              Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php
render_staff_shell_end();
render_layout_foot();
