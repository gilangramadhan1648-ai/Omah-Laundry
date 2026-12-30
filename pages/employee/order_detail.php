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
$successMsg = get_flash('emp_order_success');

try {
    $order = find_order_by_code($code);
    if (!$order) {
        $errorMsg = 'Pesanan tidak ditemukan.';
    }
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat detail pesanan.';
}

$selectedStage = ($order && is_employee_allowed_stage($order['statusStage']))
    ? $order['statusStage']
    : 'disetrika';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $order) {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $nextStage = (string) ($_POST['status_stage'] ?? '');
        if (!is_valid_stage_key($nextStage)) {
            $errorMsg = 'Status tahap laundry tidak valid.';
        } elseif (!is_employee_allowed_stage($nextStage)) {
            $errorMsg = 'Karyawan hanya dapat memperbarui tahap pengeringan hingga pengemasan setrika.';
        } else {
            try {
                update_order_status_record(
                    $order,
                    $nextStage,
                    $order['estimatedDate'],
                    $order['issueNote'],
                    $order['issueUpdatedAt'],
                    $currentUser['name']
                );
                $stageLabel = get_stage_label($nextStage);
                set_flash(
                    'emp_order_success',
                    "Status pesanan {$order['orderCode']} berhasil disimpan menjadi \"{$stageLabel}\"."
                );
                redirect_to('/karyawan/orders/' . rawurlencode($order['orderCode']));
            } catch (Throwable $e) {
                $errorMsg = 'Gagal menyimpan perubahan status.';
            }
        }
    }
}

render_layout_head(($order ? $order['orderCode'] . ' — ' : '') . 'Detail Tugas Setrika · Omah Laundry');
render_staff_shell_start($currentUser, '/karyawan/orders/' . ($order ? $order['orderCode'] : $code));
?>
<?php if (!$order): ?>
  <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-8 text-center space-y-4">
    <p class="text-base font-bold text-[#472F26]">
      <?= e($errorMsg !== '' ? $errorMsg : 'Pesanan tidak ditemukan.') ?>
    </p>
    <a
      href="<?= e(app_url('/karyawan')) ?>"
      class="inline-flex items-center min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7]"
    >
      Kembali ke Tugas Setrika
    </a>
  </div>
<?php else: ?>
  <div class="mx-auto max-w-4xl space-y-5">
    <div class="flex items-center gap-3">
      <a
        href="<?= e(app_url('/karyawan')) ?>"
        class="ol-btn-outline min-h-[40px] px-4 text-xs"
      >
        <?= lucide_icon('arrow-left', 'h-4 w-4') ?>
        <span>Kembali ke Antrean</span>
      </a>
    </div>

    <?php if ($successMsg !== ''): ?>
      <div
        data-dismissible-alert
        role="status"
        class="flex items-center justify-between gap-3 rounded-2xl border border-[#9ECAAB] bg-[#DFECE6] px-4 py-3 text-sm font-semibold text-[#1D4428]"
      >
        <span class="flex items-center gap-2">
          <?= lucide_icon('check-circle-2', 'h-4 w-4 shrink-0') ?>
          <span><?= e($successMsg) ?></span>
        </span>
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

    <?php if ($errorMsg !== ''): ?>
      <p
        role="alert"
        class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]"
      >
        <?= e($errorMsg) ?>
      </p>
    <?php endif; ?>

    <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-7 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E7DDC7] pb-4">
        <div>
          <p class="font-mono text-2xl font-extrabold text-[#472F26] tabular-nums">
            <?= e($order['orderCode']) ?>
          </p>
          <p class="mt-1 text-sm text-[#6E594E]">
            Pelanggan: <span class="font-bold text-[#472F26]"><?= e($order['customerName']) ?></span> ·
            <?= e($order['service']) ?> (<?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?>) · Estimasi selesai:
            <?= e(format_indonesian_date($order['estimatedDate'])) ?>
          </p>
          <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-[#6E594E]">
            <span class="font-semibold text-[#1F2D4D]">Status Pembayaran:</span>
            <?= render_payment_status_badge($order['paymentStatus'], true) ?>
          </div>
        </div>
        <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '') ?>
      </div>

      <?php if ($order['notes'] !== ''): ?>
        <div class="rounded-2xl border border-[#E7DDC7] bg-[#FEF0B6]/50 px-4 py-3 text-sm text-[#472F26]">
          <span class="font-bold">Catatan Pengerjaan: </span>
          <span><?= e($order['notes']) ?></span>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 gap-6 md:grid-cols-12">
        <!-- Update Ironing Status Form -->
        <form
          method="post"
          action="<?= e(app_url('/karyawan/orders/' . rawurlencode($order['orderCode']))) ?>"
          class="md:col-span-6 rounded-2xl border border-[#9EBAC9] bg-[#BBD3E0]/55 p-5 space-y-4 self-start"
        >
          <?= csrf_field() ?>

          <h2 class="flex items-center gap-2 font-display text-base font-bold text-[#472F26]">
            <?= lucide_icon('shirt', 'h-5 w-5') ?>
            <span>Update Progres Setrika</span>
          </h2>
          <p class="text-xs leading-relaxed text-[#472F26]/80">
            Pilih tahap pengerjaan setrika terbaru lalu tekan Simpan Perubahan.
          </p>

          <div class="space-y-2" id="emp-iron-stage-radios">
            <?php foreach (EMPLOYEE_IRON_STAGES as $stageKey): ?>
              <?php $checked = ($selectedStage === $stageKey); ?>
              <label
                data-iron-radio-card
                class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition-colors <?= $checked
                    ? 'border-[#472F26] bg-[#FEF0B6] text-[#472F26]'
                    : 'border-[#E7DDC7] bg-[#FFFDF7] text-[#472F26] hover:bg-[#FAF5E4]' ?>"
              >
                <input
                  type="radio"
                  name="status_stage"
                  value="<?= e($stageKey) ?>"
                  <?= $checked ? 'checked' : '' ?>
                  class="h-4 w-4 accent-[#472F26]"
                />
                <span><?= e(get_stage_label($stageKey)) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <button
            type="submit"
            class="flex w-full min-h-[46px] cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#472F26] px-5 py-3 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
          >
            <?= lucide_icon('save', 'h-4 w-4') ?>
            <span>Simpan Perubahan</span>
          </button>
        </form>

        <!-- Timeline -->
        <div class="md:col-span-6 rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-5">
          <h2 class="font-display text-base font-bold text-[#472F26] mb-4">
            Progres Laundry Saat Ini
          </h2>
          <?= render_order_timeline($order['statusStage'], $order['stageHistory']) ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php
render_staff_shell_end();
render_layout_foot();
