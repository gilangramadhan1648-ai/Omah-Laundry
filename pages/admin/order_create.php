<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */

$customers = [];
try {
    $customers = list_customers();
} catch (Throwable $e) {
    $customers = [];
}

$todayIso = date('Y-m-d');
$customerMode = count($customers) > 0 ? 'existing' : 'new';
$selectedCustomerId = count($customers) > 0 ? (string) $customers[0]['id'] : '';
$newName = '';
$newPhone = '';
$newAddress = '';

$service = 'Reguler';
$quantity = '3';
$receivedDate = $todayIso;
$estimatedDate = add_days_to_iso_date($todayIso, LAUNDRY_SERVICES['Reguler']['defaultDays']);
$notes = '';
$pickupMethod = 'ambil_sendiri';
$deliveryDistanceKm = '0';
$paymentMethod = 'tunai';
$paymentStatus = 'belum_dibayar';
$errorMsg = '';
$createdOrder = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $customerMode = ($_POST['customer_mode'] ?? 'existing') === 'new' ? 'new' : 'existing';
        $selectedCustomerId = trim((string) ($_POST['customer_id'] ?? ''));
        $newName = trim((string) ($_POST['new_name'] ?? ''));
        $newPhone = trim((string) ($_POST['new_phone'] ?? ''));
        $newAddress = trim((string) ($_POST['new_address'] ?? ''));

        $service = (string) ($_POST['service'] ?? 'Reguler');
        $quantity = trim((string) ($_POST['quantity'] ?? '0'));
        $numericQty = (float) $quantity;
        $receivedDate = trim((string) ($_POST['received_date'] ?? ''));
        $estimatedDate = trim((string) ($_POST['estimated_date'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $pickupMethod = (string) ($_POST['pickup_method'] ?? 'ambil_sendiri');
        $deliveryDistanceKm = trim((string) ($_POST['delivery_distance_km'] ?? '0'));
        $numericDistance = $pickupMethod === 'diantar' ? (float) str_replace(',', '.', $deliveryDistanceKm) : 0.0;
        $paymentMethod = (string) ($_POST['payment_method'] ?? 'tunai');
        $paymentStatus = (string) ($_POST['payment_status'] ?? 'belum_dibayar');

        if ($customerMode === 'existing' && $selectedCustomerId === '') {
            $errorMsg = 'Pilih pelanggan terlebih dahulu atau tambahkan pelanggan baru.';
        } elseif (
            $customerMode === 'new' &&
            (mb_strlen($newName) < 2 || mb_strlen($newPhone) < 8 || mb_strlen($newAddress) < 4)
        ) {
            $errorMsg = 'Lengkapi nama, nomor telepon (min 8 digit), dan alamat pelanggan baru.';
        } elseif (!is_valid_service_key($service)) {
            $errorMsg = 'Jenis layanan laundry tidak valid.';
        } elseif (!is_finite($numericQty) || $numericQty <= 0 || $numericQty > 1000) {
            $errorMsg = 'Masukkan berat atau jumlah cucian yang valid (lebih dari 0).';
        } elseif (!is_valid_pickup_method($pickupMethod)) {
            $errorMsg = 'Pilihan cara pengambilan tidak valid.';
        } elseif ($pickupMethod === 'diantar' && (!is_finite($numericDistance) || $numericDistance < 0 || $numericDistance > 200)) {
            $errorMsg = 'Masukkan jarak antar (km) yang valid (minimal 0 km).';
        } elseif (!is_valid_payment_method($paymentMethod)) {
            $errorMsg = 'Metode pembayaran tidak valid.';
        } elseif (!is_valid_payment_status($paymentStatus)) {
            $errorMsg = 'Status pembayaran tidak valid.';
        } elseif (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $receivedDate) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $estimatedDate) ||
            $estimatedDate < $receivedDate
        ) {
            $errorMsg = 'Tanggal masuk dan estimasi selesai harus valid.';
        } else {
            try {
                $targetCustomerId = 0;
                if ($customerMode === 'new') {
                    $newCustomer = create_customer_record($newName, $newPhone, $newAddress);
                    $targetCustomerId = (int) $newCustomer['id'];
                } else {
                    $targetCustomerId = (int) $selectedCustomerId;
                    if (!find_customer_by_id($targetCustomerId)) {
                        $errorMsg = 'Pelanggan yang dipilih tidak ditemukan.';
                    }
                }

                if ($errorMsg === '' && $targetCustomerId > 0) {
                    $createdOrder = create_order_record([
                        'customerId' => $targetCustomerId,
                        'service' => $service,
                        'quantity' => $numericQty,
                        'receivedDate' => $receivedDate,
                        'estimatedDate' => $estimatedDate,
                        'notes' => $notes,
                        'pickupMethod' => $pickupMethod,
                        'deliveryDistanceKm' => $numericDistance,
                        'paymentMethod' => $paymentMethod,
                        'paymentStatus' => $paymentStatus,
                        'updatedBy' => $currentUser['name'],
                    ]);
                }
            } catch (Throwable $e) {
                $errorMsg = 'Gagal menyimpan pesanan baru.';
            }
        }
    }
}

$serviceDef = LAUNDRY_SERVICES[$service] ?? LAUNDRY_SERVICES['Reguler'];
$estimatedSubtotal = calculate_order_total($serviceDef['key'], (float) $quantity);
$numericDistPreview = $pickupMethod === 'diantar' ? max(0.0, (float) str_replace(',', '.', $deliveryDistanceKm)) : 0.0;
$estimatedShipping = calculate_shipping_fee($pickupMethod, $numericDistPreview);
$estimatedTotal = $estimatedSubtotal + $estimatedShipping;

render_layout_head('Tambah Pesanan Baru — Omah Laundry');
render_staff_shell_start($currentUser, '/admin/orders/new');
?>
<?php if ($createdOrder): ?>
  <div class="mx-auto max-w-xl rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-6 sm:p-8 text-center space-y-5">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#DFECE6] text-[#1D4428]">
      <?= lucide_icon('check-circle-2', 'h-8 w-8') ?>
    </div>
    <div>
      <h1 class="font-display text-2xl font-bold text-[#472F26]">
        Pesanan Berhasil Dibuat
      </h1>
      <p class="mt-1 text-sm text-[#6E594E]">
        Kode pesanan unik telah dibuat dan siap digunakan pelanggan untuk melacak status.
      </p>
    </div>

    <div class="rounded-2xl border border-[#E7DDC7] bg-[#FEF0B6] p-5">
      <p class="text-xs font-bold text-[#6E594E]">
        Kode Pesanan Unik
      </p>
      <p class="mt-1 font-mono text-2xl font-extrabold text-[#472F26] tabular-nums">
        <?= e($createdOrder['orderCode']) ?>
      </p>
      <p class="mt-2 text-sm font-semibold text-[#472F26]">
        <?= e($createdOrder['customerName']) ?> · <?= e($createdOrder['service']) ?> (<?= e(format_quantity($createdOrder['quantity'])) ?>
        <?= e($createdOrder['unit']) ?>) · <?= e(format_rupiah($createdOrder['totalCost'])) ?>
      </p>
      <p class="mt-1 text-xs text-[#6E594E]">
        <?= e(get_pickup_method_label($createdOrder['pickupMethod'])) ?><?= $createdOrder['pickupMethod'] === 'diantar' ? ' (' . e(format_quantity($createdOrder['deliveryDistanceKm'])) . ' km · Ongkir ' . e(format_rupiah($createdOrder['shippingFee'])) . ')' : '' ?>
        · <?= e(get_payment_method_label($createdOrder['paymentMethod'])) ?>
        · <?= e(get_payment_status_label($createdOrder['paymentStatus'])) ?>
      </p>
    </div>

    <div class="flex flex-col gap-2.5 sm:flex-row sm:justify-center">
      <a
        href="<?= e(app_url('/admin/orders/' . rawurlencode($createdOrder['orderCode']))) ?>"
        class="inline-flex items-center justify-center min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7]"
      >
        Lihat Detail Pesanan
      </a>
      <a
        href="<?= e(app_url('/track/' . rawurlencode($createdOrder['orderCode']))) ?>"
        class="inline-flex items-center justify-center min-h-[44px] cursor-pointer rounded-xl border border-[#E7DDC7] bg-[#BBD3E0] px-5 py-2.5 text-sm font-bold text-[#472F26]"
      >
        Buka Halaman Lacak
      </a>
      <a
        href="<?= e(app_url('/admin/orders/new')) ?>"
        class="inline-flex items-center justify-center min-h-[44px] cursor-pointer rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-5 py-2.5 text-sm font-bold text-[#472F26]"
      >
        Buat Lagi
      </a>
    </div>
  </div>
<?php else: ?>
  <div class="mx-auto max-w-3xl space-y-5">
    <div class="flex items-center gap-3">
      <a
        href="<?= e(app_url('/admin/orders')) ?>"
        class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]/40"
      >
        <?= lucide_icon('arrow-left', 'h-4 w-4') ?>
        <span>Kembali</span>
      </a>
      <div>
        <h1 class="font-display text-2xl font-bold text-[#472F26]">
          Tambah Pesanan Baru
        </h1>
        <p class="text-xs text-[#6E594E]">
          Kode pesanan OMH-YYYYMM-NNN dibuat otomatis saat pesanan disimpan.
        </p>
      </div>
    </div>

    <form
      method="post"
      action="<?= e(app_url('/admin/orders/new')) ?>"
      id="create-order-form"
      class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-8 space-y-6"
      novalidate
    >
      <?= csrf_field() ?>
      <input type="hidden" id="order-customer-mode" name="customer_mode" value="<?= e($customerMode) ?>" />
      <input type="hidden" id="order-service-input" name="service" value="<?= e($serviceDef['key']) ?>" />
      <input type="hidden" id="order-pickup-input" name="pickup_method" value="<?= e($pickupMethod) ?>" />
      <input type="hidden" id="order-payment-method-input" name="payment_method" value="<?= e($paymentMethod) ?>" />
      <input type="hidden" id="order-payment-status-input" name="payment_status" value="<?= e($paymentStatus) ?>" />

      <!-- Customer Section -->
      <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="font-display text-base font-bold text-[#472F26]">
            1. Data Pelanggan
          </h2>
          <div class="inline-flex rounded-xl border border-[#E7DDC7] bg-[#FAF5E4] p-1">
            <button
              type="button"
              data-cust-mode-btn="existing"
              class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-colors <?= $customerMode === 'existing' ? 'bg-[#472F26] text-[#FFFDF7]' : 'text-[#472F26]' ?>"
            >
              <?= lucide_icon('users', 'h-3.5 w-3.5') ?>
              <span>Pelanggan Terdaftar</span>
            </button>
            <button
              type="button"
              data-cust-mode-btn="new"
              class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-colors <?= $customerMode === 'new' ? 'bg-[#472F26] text-[#FFFDF7]' : 'text-[#472F26]' ?>"
            >
              <?= lucide_icon('user-plus', 'h-3.5 w-3.5') ?>
              <span>Pelanggan Baru</span>
            </button>
          </div>
        </div>

        <div id="cust-existing-panel" class="<?= $customerMode === 'existing' ? '' : 'hidden' ?>">
          <label for="order-customer-select" class="block text-xs font-bold text-[#472F26]">
            Pilih Pelanggan
          </label>
          <select
            id="order-customer-select"
            name="customer_id"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2.5 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
          >
            <?php if (count($customers) === 0): ?>
              <option value="">Belum ada pelanggan</option>
            <?php endif; ?>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int) $c['id'] ?>"<?= (string) $c['id'] === $selectedCustomerId ? ' selected' : '' ?>>
                <?= e($c['name']) ?> — <?= e($c['phone']) ?> (<?= e($c['address']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div id="cust-new-panel" class="<?= $customerMode === 'new' ? '' : 'hidden ' ?>grid grid-cols-1 gap-4 sm:grid-cols-2 rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-4">
          <div>
            <label for="new-cust-name" class="block text-xs font-bold text-[#472F26]">
              Nama Pelanggan Baru
            </label>
            <input
              id="new-cust-name"
              name="new_name"
              type="text"
              value="<?= e($newName) ?>"
              placeholder="Contoh: Nadia Putri"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            />
          </div>
          <div>
            <label for="new-cust-phone" class="block text-xs font-bold text-[#472F26]">
              Nomor Telepon
            </label>
            <input
              id="new-cust-phone"
              name="new_phone"
              type="tel"
              value="<?= e($newPhone) ?>"
              placeholder="08xxxxxxxxxx"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            />
          </div>
          <div class="sm:col-span-2">
            <label for="new-cust-address" class="block text-xs font-bold text-[#472F26]">
              Alamat
            </label>
            <input
              id="new-cust-address"
              name="new_address"
              type="text"
              value="<?= e($newAddress) ?>"
              placeholder="Alamat lengkap pelanggan"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            />
          </div>
        </div>
      </div>

      <!-- Service & Quantity -->
      <div class="space-y-4 border-t border-[#E7DDC7] pt-5">
        <h2 class="font-display text-base font-bold text-[#472F26]">
          2. Layanan &amp; Detail Cucian
        </h2>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <?php foreach (LAUNDRY_SERVICES as $svc): ?>
            <?php $selected = ($serviceDef['key'] === $svc['key']); ?>
            <button
              type="button"
              data-service-btn="<?= e($svc['key']) ?>"
              data-unit="<?= e($svc['unit']) ?>"
              data-price="<?= (int) $svc['pricePerUnit'] ?>"
              data-days="<?= (int) $svc['defaultDays'] ?>"
              class="cursor-pointer rounded-2xl border p-3.5 text-left transition-colors <?= $selected
                  ? 'border-[#472F26] bg-[#FEF0B6]'
                  : 'border-[#E7DDC7] bg-[#FFFDF7] hover:bg-[#FAF5E4]' ?>"
            >
              <p class="font-display text-sm font-bold text-[#472F26]">
                <?= e($svc['label']) ?>
              </p>
              <p class="mt-1 font-mono text-xs font-semibold text-[#6E594E] tabular-nums">
                <?= e(format_rupiah($svc['pricePerUnit'])) ?>/<?= e($svc['unit']) ?>
              </p>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div>
            <label for="order-qty" id="order-qty-label" class="block text-xs font-bold text-[#472F26]">
              <?= $serviceDef['unit'] === 'kg' ? 'Berat (kg)' : 'Jumlah (pcs)' ?>
            </label>
            <input
              id="order-qty"
              name="quantity"
              type="number"
              step="<?= $serviceDef['unit'] === 'kg' ? '0.5' : '1' ?>"
              min="0.5"
              value="<?= e($quantity) ?>"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm font-semibold text-[#472F26] tabular-nums"
              required
            />
          </div>

          <div>
            <label for="order-received" class="block text-xs font-bold text-[#472F26]">
              Tanggal Masuk
            </label>
            <input
              id="order-received"
              name="received_date"
              type="date"
              value="<?= e($receivedDate) ?>"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
              required
            />
          </div>

          <div>
            <label for="order-estimated" class="block text-xs font-bold text-[#472F26]">
              Estimasi Selesai
            </label>
            <input
              id="order-estimated"
              name="estimated_date"
              type="date"
              value="<?= e($estimatedDate) ?>"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
              required
            />
          </div>
        </div>

        <div>
          <label for="order-notes" class="block text-xs font-bold text-[#472F26]">
            Catatan Tambahan (Opsional)
          </label>
          <textarea
            id="order-notes"
            name="notes"
            rows="2"
            placeholder="Contoh: Pisahkan pakaian putih, parfum lavender, atau catatan khusus."
            class="mt-1.5 w-full rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2.5 text-sm text-[#472F26]"
          ><?= e($notes) ?></textarea>
        </div>
      </div>

      <!-- Pickup & Payment Section -->
      <div class="space-y-4 border-t border-[#E7DDC7] pt-5">
        <h2 class="font-display text-base font-bold text-[#472F26]">
          3. Pengambilan &amp; Pembayaran
        </h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <p class="block text-xs font-bold text-[#472F26] mb-1.5">Cara Pengambilan</p>
            <div class="ol-toggle-grid">
              <?php foreach (PICKUP_METHODS as $key => $label): ?>
                <?php $active = ($pickupMethod === $key); ?>
                <button
                  type="button"
                  data-pickup-btn="<?= e($key) ?>"
                  class="ol-toggle-pill<?= $active ? ' is-active' : '' ?>"
                >
                  <?= e($label) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div>
            <p class="block text-xs font-bold text-[#472F26] mb-1.5">Metode Bayar</p>
            <div class="ol-toggle-grid">
              <?php foreach (PAYMENT_METHODS as $key => $label): ?>
                <?php $active = ($paymentMethod === $key); ?>
                <button
                  type="button"
                  data-pay-method-btn="<?= e($key) ?>"
                  class="ol-toggle-pill<?= $active ? ' is-active' : '' ?>"
                >
                  <?= e($label) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div id="order-delivery-panel" class="<?= $pickupMethod === 'diantar' ? '' : 'hidden ' ?>grid grid-cols-1 gap-4 sm:grid-cols-2 rounded-2xl border border-[#DDE5F1] bg-[#F4F6FB] p-4">
          <div>
            <label for="order-distance" class="block text-xs font-bold text-[#472F26]">
              Jarak Antar (km)
            </label>
            <input
              id="order-distance"
              name="delivery_distance_km"
              type="number"
              step="0.1"
              min="0"
              max="200"
              value="<?= e($deliveryDistanceKm) ?>"
              placeholder="Contoh: 6.5"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#DDE5F1] bg-[#FFFFFF] px-3.5 py-2 text-sm font-semibold text-[#1F2D4D] tabular-nums"
            />
            <p class="mt-1 text-[11px] text-[#46609A]">
              Gratis ongkir sampai 5 km. Di atas 5 km: Rp 2.000/km tambahan (dibulatkan ke atas).
            </p>
          </div>
          <div>
            <p class="block text-xs font-bold text-[#472F26]">Ongkir Antar (Otomatis)</p>
            <div
              id="order-shipping-fee"
              class="mt-1.5 flex min-h-[44px] items-center rounded-xl border border-[#DDE5F1] bg-[#FFFFFF] px-3.5 py-2 font-mono text-sm font-bold text-[#1F2D4D] tabular-nums"
            >
              <?= e(format_rupiah($estimatedShipping)) ?>
            </div>
          </div>
        </div>

        <div>
          <p class="block text-xs font-bold text-[#472F26] mb-1.5">Status Pembayaran</p>
          <div class="ol-toggle-grid sm:max-w-sm">
            <?php foreach (PAYMENT_STATUSES as $key => $label): ?>
              <?php $active = ($paymentStatus === $key); ?>
              <button
                type="button"
                data-pay-status-btn="<?= e($key) ?>"
                class="ol-toggle-pill<?= $active ? ' is-active' : '' ?>"
              >
                <?= e($label) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="rounded-2xl border border-[#AEBFD8] bg-[#DDE5F1] px-4 py-3.5 space-y-1.5">
          <div class="flex items-center justify-between text-xs font-semibold text-[#46609A]">
            <span>Subtotal Cucian</span>
            <span id="order-estimated-subtotal" class="tabular-nums"><?= e(format_rupiah($estimatedSubtotal)) ?></span>
          </div>
          <div class="flex items-center justify-between text-xs font-semibold text-[#46609A]">
            <span>Ongkir Antar</span>
            <span id="order-estimated-shipping" class="tabular-nums"><?= e(format_rupiah($estimatedShipping)) ?></span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#AEBFD8]">
            <span class="text-sm font-bold text-[#1F2D4D]">
              Total Tagihan
            </span>
            <span id="order-estimated-total" class="font-display text-xl font-extrabold text-[#1F2D4D] tabular-nums">
              <?= e(format_rupiah($estimatedTotal)) ?>
            </span>
          </div>
        </div>
      </div>

      <?php if ($errorMsg !== ''): ?>
        <p
          role="alert"
          class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-xs font-semibold text-[#7A3E0A]"
        >
          <?= e($errorMsg) ?>
        </p>
      <?php endif; ?>

      <div class="flex items-center justify-end gap-3 pt-2">
        <a
          href="<?= e(app_url('/admin/orders')) ?>"
          class="inline-flex items-center min-h-[44px] cursor-pointer rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-5 py-2.5 text-sm font-bold text-[#472F26]"
        >
          Batal
        </a>
        <button
          type="submit"
          class="min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-6 py-2.5 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
        >
          Simpan Pesanan
        </button>
      </div>
    </form>
  </div>
<?php endif; ?>
<?php
render_staff_shell_end();
render_layout_foot();
