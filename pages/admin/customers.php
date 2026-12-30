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

$search = trim((string) ($_GET['search'] ?? ''));
$successMsg = get_flash('customer_success');
$errorMsg = '';

$modalOpen = false;
$editingId = 0;
$formName = '';
$formPhone = '';
$formAddress = '';
$formError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $editingId = (int) ($_POST['customer_id'] ?? 0);
        $formName = trim((string) ($_POST['name'] ?? ''));
        $formPhone = trim((string) ($_POST['phone'] ?? ''));
        $formAddress = trim((string) ($_POST['address'] ?? ''));
        $searchAfter = trim((string) ($_POST['current_search'] ?? ''));

        if (mb_strlen($formName) < 2 || mb_strlen($formPhone) < 8 || mb_strlen($formAddress) < 4) {
            $modalOpen = true;
            $formError = 'Lengkapi nama (min 2 karakter), nomor telepon (min 8 digit), dan alamat.';
        } else {
            try {
                if ($editingId > 0) {
                    $updated = update_customer_record($editingId, $formName, $formPhone, $formAddress);
                    if (!$updated) {
                        $modalOpen = true;
                        $formError = 'Pelanggan tidak ditemukan.';
                    } else {
                        set_flash('customer_success', "Data pelanggan {$formName} berhasil diperbarui.");
                        redirect_to('/admin/customers' . ($searchAfter !== '' ? '?search=' . rawurlencode($searchAfter) : ''));
                    }
                } else {
                    create_customer_record($formName, $formPhone, $formAddress);
                    set_flash('customer_success', "Pelanggan baru {$formName} berhasil ditambahkan.");
                    redirect_to('/admin/customers' . ($searchAfter !== '' ? '?search=' . rawurlencode($searchAfter) : ''));
                }
            } catch (Throwable $e) {
                $modalOpen = true;
                $formError = 'Gagal menyimpan data pelanggan.';
            }
        }
    }
}

$customers = [];
try {
    $customers = list_customers($search);
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat data pelanggan.';
}

render_layout_head('Data Pelanggan — Omah Laundry');
render_staff_shell_start($currentUser, '/admin/customers');
?>
<div class="space-y-5">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-[#46609A]">
      Kelola daftar pelanggan agar dapat langsung dipilih saat membuat pesanan baru.
    </p>

    <button
      type="button"
      id="btn-add-customer"
      class="ol-btn-navy min-h-[42px] px-5 self-start sm:self-auto"
    >
      <?= lucide_icon('plus', 'h-4 w-4') ?>
      <span>Tambah Pelanggan</span>
    </button>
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

  <?php if ($errorMsg !== ''): ?>
    <p
      role="alert"
      class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]"
    >
      <?= e($errorMsg) ?>
    </p>
  <?php endif; ?>

  <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-6">
    <form method="get" action="<?= e(app_url('/admin/customers')) ?>" class="flex flex-col gap-2 sm:flex-row sm:items-center">
      <div class="relative flex-1">
        <?= lucide_icon('search', 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7B695E]') ?>
        <label for="customer-search" class="sr-only">
          Cari pelanggan
        </label>
        <input
          id="customer-search"
          name="search"
          type="text"
          value="<?= e($search) ?>"
          placeholder="Cari nama, nomor telepon, atau alamat pelanggan..."
          class="w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] py-2.5 pl-10 pr-4 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
        />
      </div>
      <button
        type="submit"
        class="min-h-[44px] cursor-pointer rounded-xl border border-[#472F26] bg-[#FEF0B6] px-5 py-2.5 text-sm font-bold text-[#472F26] hover:bg-[#FBE794] whitespace-nowrap"
      >
        Cari
      </button>
    </form>

    <?php if (count($customers) === 0): ?>
      <div class="py-10 text-center">
        <p class="text-sm text-[#6E594E]">
          Tidak ada data pelanggan yang sesuai.
        </p>
      </div>
    <?php else: ?>
      <div class="mt-5 grid grid-cols-1 gap-3.5 md:grid-cols-2">
        <?php foreach ($customers as $customer): ?>
          <div class="flex flex-col justify-between gap-3 rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-4">
            <div class="space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <h2 class="flex items-center gap-2 font-display text-base font-bold text-[#472F26]">
                  <?= lucide_icon('user', 'h-4 w-4 text-[#7B695E] shrink-0') ?>
                  <span><?= e($customer['name']) ?></span>
                </h2>
                <button
                  type="button"
                  data-edit-customer
                  data-id="<?= (int) $customer['id'] ?>"
                  data-name="<?= e($customer['name']) ?>"
                  data-phone="<?= e($customer['phone']) ?>"
                  data-address="<?= e($customer['address']) ?>"
                  class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]"
                  aria-label="Edit pelanggan <?= e($customer['name']) ?>"
                >
                  <?= lucide_icon('edit-3', 'h-3.5 w-3.5') ?>
                  <span>Edit</span>
                </button>
              </div>
              <p class="flex items-center gap-2 text-sm text-[#472F26] tabular-nums">
                <?= lucide_icon('phone', 'h-3.5 w-3.5 text-[#7B695E] shrink-0') ?>
                <span><?= e($customer['phone']) ?></span>
              </p>
              <p class="flex items-start gap-2 text-xs text-[#6E594E]">
                <?= lucide_icon('map-pin', 'mt-0.5 h-3.5 w-3.5 text-[#7B695E] shrink-0') ?>
                <span><?= e($customer['address']) ?></span>
              </p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Add/Edit Customer Modal -->
  <div
    id="customer-modal"
    class="<?= $modalOpen ? '' : 'hidden ' ?>fixed inset-0 z-50 flex items-center justify-center bg-[#472F26]/50 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="customer-modal-title"
  >
    <div class="w-full max-w-md rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-6">
      <div class="flex items-center justify-between pb-3 border-b border-[#E7DDC7]">
        <h2
          id="customer-modal-title"
          class="font-display text-lg font-bold text-[#472F26]"
        >
          <?= $editingId > 0 ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru' ?>
        </h2>
        <button
          type="button"
          data-close-modal="customer-modal"
          class="rounded-lg p-1.5 text-[#6E594E] hover:bg-[#FAF5E4]"
          aria-label="Tutup dialog"
        >
          <?= lucide_icon('x', 'h-5 w-5') ?>
        </button>
      </div>

      <form method="post" action="<?= e(app_url('/admin/customers')) ?>" class="mt-4 space-y-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" id="cust-id-input" name="customer_id" value="<?= (int) $editingId ?>" />
        <input type="hidden" name="current_search" value="<?= e($search) ?>" />

        <div>
          <label for="cust-name" class="block text-xs font-bold text-[#472F26]">
            Nama Pelanggan
          </label>
          <input
            id="cust-name"
            name="name"
            type="text"
            value="<?= e($formName) ?>"
            placeholder="Contoh: Ratna Sari"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
            required
          />
        </div>

        <div>
          <label for="cust-phone" class="block text-xs font-bold text-[#472F26]">
            Nomor Telepon / WhatsApp
          </label>
          <input
            id="cust-phone"
            name="phone"
            type="tel"
            value="<?= e($formPhone) ?>"
            placeholder="Contoh: 081234567890"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
            required
          />
        </div>

        <div>
          <label for="cust-address" class="block text-xs font-bold text-[#472F26]">
            Alamat Lengkap
          </label>
          <textarea
            id="cust-address"
            name="address"
            rows="3"
            placeholder="Contoh: Jl. Jend. Sudirman No. 15, Sukoharjo"
            class="mt-1.5 w-full rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2.5 text-sm text-[#472F26] focus:border-[#472F26] focus:outline-none"
            required
          ><?= e($formAddress) ?></textarea>
        </div>

        <?php if ($formError !== ''): ?>
          <p
            id="cust-form-error"
            role="alert"
            class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]"
          >
            <?= e($formError) ?>
          </p>
        <?php endif; ?>

        <div class="flex items-center justify-end gap-2.5 pt-2">
          <button
            type="button"
            data-close-modal="customer-modal"
            class="min-h-[44px] cursor-pointer rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-4 py-2 text-sm font-bold text-[#472F26]"
          >
            Batal
          </button>
          <button
            type="submit"
            class="min-h-[44px] cursor-pointer rounded-xl bg-[#472F26] px-5 py-2 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
          >
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
