<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/public_header.php';
require_once __DIR__ . '/../includes/status_badge.php';
require_once __DIR__ . '/../includes/order_timeline.php';
require_once __DIR__ . '/../includes/layout_head.php';
require_once __DIR__ . '/../includes/layout_foot.php';

/** @var string $routeOrderCode */
$rawCode = $routeOrderCode ?? '';
$normalized = normalize_order_code($rawCode);
$settings = get_business_settings();

$tracking = null;
$errorMsg = '';

if ($normalized === '' || !is_valid_order_code_format($normalized)) {
    $errorMsg = 'Format kode belum sesuai. Contoh yang benar: OMH-202612-101.';
} else {
    try {
        $order = find_order_by_code($normalized);
        if (!$order) {
            $errorMsg = "Kode {$normalized} belum ditemukan. Cek kembali tulisan pada nota atau chat admin.";
        } else {
            $tracking = [
                'orderCode' => $order['orderCode'],
                'customerInitials' => mask_customer_name($order['customerName']),
                'service' => $order['service'],
                'quantity' => $order['quantity'],
                'unit' => $order['unit'],
                'subtotalCost' => $order['subtotalCost'],
                'pickupMethod' => $order['pickupMethod'],
                'deliveryDistanceKm' => $order['deliveryDistanceKm'],
                'shippingFee' => $order['shippingFee'],
                'totalCost' => $order['totalCost'],
                'paymentMethod' => $order['paymentMethod'],
                'paymentStatus' => $order['paymentStatus'],
                'receivedDate' => $order['receivedDate'],
                'estimatedDate' => $order['estimatedDate'],
                'statusStage' => $order['statusStage'],
                'notes' => $order['notes'],
                'issueNote' => $order['issueNote'],
                'issueUpdatedAt' => $order['issueUpdatedAt'],
                'stageHistory' => $order['stageHistory'],
                'whatsappNumber' => $settings['whatsappNumber'],
            ];
        }
    } catch (Throwable $e) {
        $errorMsg = 'Tidak dapat terhubung ke database MySQL. Pastikan layanan MySQL berjalan dan database sudah di-import.';
    }
}

$retryValue = $tracking ? $tracking['orderCode'] : $rawCode;
$waPhone = $tracking ? $tracking['whatsappNumber'] : $settings['whatsappNumber'];
$waHref = build_whatsapp_url($waPhone, $tracking ? $tracking['orderCode'] : $normalized);
$waProofHref = $tracking ? build_payment_proof_whatsapp_url($waPhone, $tracking['orderCode']) : $waHref;
$qrisPlaceholderUrl = asset_url('assets/img/qris-placeholder.svg');

render_layout_head(($tracking ? $tracking['orderCode'] . ' — ' : '') . 'Lacak Pesanan · Omah Laundry');
?>
<div class="min-h-screen flex flex-col bg-[#F4F6FB] text-[#1F2D4D]">
  <?= render_public_header('track') ?>

  <main class="flex-1 mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 sm:py-12 space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <a href="<?= e(app_url('/')) ?>" class="ol-btn-outline min-h-[42px] px-4 self-start">
        <?= lucide_icon('arrow-left', 'h-4 w-4') ?>
        <span>Kembali</span>
      </a>

      <form id="track-retry-form" method="get" action="<?= e(app_url('/track')) ?>" class="flex flex-1 sm:max-w-xs items-center gap-2">
        <label for="track-retry-code" class="sr-only">Cari kode pesanan lain</label>
        <input
          id="track-retry-code"
          name="code"
          type="text"
          value="<?= e($retryValue) ?>"
          placeholder="Cari kode lain..."
          class="ol-input ol-input-white min-h-[42px] font-mono text-xs"
        />
        <button type="submit" class="ol-btn-navy min-h-[42px] px-5 shrink-0">
          Cek
        </button>
      </form>
    </div>

    <?php if ($errorMsg !== '' || !$tracking): ?>
      <div class="ol-panel p-8 sm:p-10 text-center space-y-4">
        <h1 class="ol-section-heading">Kode tidak ditemukan</h1>
        <p class="mx-auto max-w-md text-sm text-[#46609A]"><?= e($errorMsg) ?></p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
          <a href="<?= e(app_url('/#cek-status')) ?>" class="ol-btn-navy">
            Coba Lagi
          </a>
          <a href="<?= e($waHref) ?>" target="_blank" rel="noopener noreferrer" class="ol-btn-outline">
            <?= lucide_icon('message-circle', 'h-4 w-4') ?>
            <span>Tanya Admin</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="ol-panel p-6 sm:p-8 space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-[#DDE5F1]">
          <div>
            <p class="ol-section-eyebrow">Status Pesanan</p>
            <div class="mt-1.5 inline-flex items-center gap-2">
              <h1 class="font-mono text-2xl font-bold text-[#1F2D4D] tabular-nums">
                <?= e($tracking['orderCode']) ?>
              </h1>
              <button
                type="button"
                data-copy-code="<?= e($tracking['orderCode']) ?>"
                class="cursor-pointer rounded-lg border border-[#DDE5F1] bg-[#F4F6FB] p-1.5 text-[#46609A] hover:bg-[#DDE5F1] hover:text-[#1F2D4D]"
                aria-label="Salin kode pesanan"
              >
                <span data-copy-icon="copy"><?= lucide_icon('copy', 'h-3.5 w-3.5') ?></span>
                <span data-copy-icon="copied" class="hidden"><?= lucide_icon('check', 'h-3.5 w-3.5') ?></span>
              </button>
            </div>
          </div>

          <?= render_status_badge($tracking['statusStage'], $tracking['issueNote'] !== '') ?>
        </div>

        <?php if ($tracking['issueNote'] !== ''): ?>
          <div role="status" class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] p-4 text-[#5D2E05]">
            <p class="text-xs font-bold uppercase tracking-wide">Catatan Kendala</p>
            <p class="mt-1 text-sm leading-relaxed"><?= e($tracking['issueNote']) ?></p>
          </div>
        <?php endif; ?>

        <!-- Unified metadata strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-[#DDE5F1] rounded-2xl border border-[#DDE5F1] bg-[#F4F6FB]">
          <div class="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-[#4A7A99]">Pelanggan</p>
            <p class="mt-1 text-sm font-bold text-[#1F2D4D]"><?= e($tracking['customerInitials']) ?></p>
          </div>
          <div class="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-[#4A7A99]">Layanan</p>
            <p class="mt-1 text-sm font-bold text-[#1F2D4D] tabular-nums">
              <?= e($tracking['service']) ?> · <?= e(format_quantity($tracking['quantity'])) ?> <?= e($tracking['unit']) ?>
            </p>
          </div>
          <div class="p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-[#4A7A99]">Estimasi Selesai</p>
            <p class="mt-1 text-sm font-bold text-[#1F2D4D] tabular-nums">
              <?= e(format_indonesian_date($tracking['estimatedDate'])) ?>
            </p>
          </div>
        </div>

        <?php if ($tracking['notes'] !== ''): ?>
          <div class="rounded-2xl bg-[#F4F6FB] border border-[#DDE5F1] px-4 py-3 text-sm text-[#1F2D4D]">
            <span class="font-bold text-[#4A7A99]">Catatan: </span>
            <span><?= e($tracking['notes']) ?></span>
          </div>
        <?php endif; ?>

        <div class="pt-2">
          <h2 class="font-display text-2xl font-bold uppercase text-[#1F2D4D] mb-4">
            Progres Cucian
          </h2>
          <?= render_order_timeline($tracking['statusStage'], $tracking['stageHistory']) ?>
        </div>

        <!-- Payment & Pickup Summary (below progress) -->
        <div class="rounded-2xl border border-[#DDE5F1] bg-[#F4F6FB] p-5 sm:p-6 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#DDE5F1]">
            <h2 class="font-display text-2xl font-bold uppercase text-[#1F2D4D]">
              Pembayaran
            </h2>
            <?= render_payment_status_badge($tracking['paymentStatus']) ?>
          </div>

          <div class="space-y-2 text-sm">
            <div class="flex items-center justify-between gap-3">
              <span class="text-[#46609A]">
                Cucian <?= e(format_quantity($tracking['quantity'])) ?> <?= e($tracking['unit']) ?>
              </span>
              <span class="font-semibold text-[#1F2D4D] tabular-nums">
                <?= e(format_rupiah($tracking['subtotalCost'])) ?>
              </span>
            </div>

            <div class="flex items-center justify-between gap-3">
              <span class="text-[#46609A]">Pengambilan</span>
              <span class="font-semibold text-[#1F2D4D]">
                <?= e(get_pickup_method_label($tracking['pickupMethod'])) ?><?= $tracking['pickupMethod'] === 'diantar' && $tracking['deliveryDistanceKm'] > 0 ? ' (' . e(format_quantity($tracking['deliveryDistanceKm'])) . ' km)' : '' ?>
              </span>
            </div>

            <?php if ($tracking['pickupMethod'] === 'diantar'): ?>
              <div class="flex items-center justify-between gap-3">
                <span class="text-[#46609A]">Ongkir antar</span>
                <span class="font-semibold text-[#1F2D4D] tabular-nums">
                  <?= $tracking['shippingFee'] > 0 ? e(format_rupiah($tracking['shippingFee'])) : 'Gratis' ?>
                </span>
              </div>
            <?php endif; ?>

            <div class="flex items-center justify-between gap-3">
              <span class="text-[#46609A]">Metode bayar</span>
              <span class="font-semibold text-[#1F2D4D]">
                <?= e(get_payment_method_label($tracking['paymentMethod'])) ?>
              </span>
            </div>

            <div class="flex items-baseline justify-between gap-3 pt-3 border-t border-[#DDE5F1]">
              <span class="text-sm font-bold text-[#1F2D4D]">Total</span>
              <span class="font-display text-3xl font-bold text-[#1F2D4D] tabular-nums">
                <?= e(format_rupiah($tracking['totalCost'])) ?>
              </span>
            </div>
          </div>

          <div class="pt-2 flex flex-col items-center gap-2">
            <div class="ol-qris-box">
              <img
                src="<?= e($qrisPlaceholderUrl) ?>"
                alt="Contoh kode QRIS Omah Laundry (placeholder)"
                class="h-48 w-48 block"
              />
            </div>
            <p class="text-[11px] text-[#4A7A99] text-center">
              Placeholder QRIS — ganti dengan kode QRIS resmi outlet bila sudah siap.
            </p>
          </div>

          <div class="pt-1 space-y-2.5">
            <a
              href="<?= e($waProofHref) ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="ol-btn-navy w-full"
            >
              <?= lucide_icon('message-circle', 'h-4 w-4 shrink-0') ?>
              <span>Kirim Bukti via WhatsApp</span>
            </a>
            <p class="text-xs text-[#46609A] text-center">
              <?= $tracking['pickupMethod'] === 'diantar' ? 'atau bayar tunai saat diantar' : 'atau bayar tunai saat diambil di outlet' ?>
            </p>
          </div>
        </div>

        <div class="pt-1 flex flex-col sm:flex-row gap-3">
          <a href="<?= e($waHref) ?>" target="_blank" rel="noopener noreferrer" class="ol-btn-outline flex-1">
            <?= lucide_icon('message-circle', 'h-4 w-4 shrink-0') ?>
            <span>Tanya Admin via WhatsApp</span>
          </a>
        </div>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php
render_layout_foot();
