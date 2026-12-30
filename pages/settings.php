<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/staff_shell.php';
require_once __DIR__ . '/../includes/layout_head.php';
require_once __DIR__ . '/../includes/layout_foot.php';

/** @var array $currentUser */
/** @var string $currentPath */

$businessSettings = get_business_settings();

$name = $currentUser['name'];
$email = $currentUser['email'];
$accountMsg = get_flash('account_msg');
$accountErr = '';

$businessName = $businessSettings['businessName'];
$whatsappNumber = $businessSettings['whatsappNumber'];
$businessAddress = $businessSettings['businessAddress'];
$businessHours = $businessSettings['businessHours'];
$bizMsg = get_flash('biz_msg');
$bizErr = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $accountErr = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'update_account') {
            $name = trim((string) ($_POST['name'] ?? $currentUser['name']));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? $currentUser['email'])));
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');

            if ((int) $currentUser['id'] === 0) {
                $accountErr = 'Akun berbasis passcode env tidak dapat diubah dari sini.';
            } elseif (mb_strlen($name) < 2 || strpos($email, '@') === false) {
                $accountErr = 'Nama dan email harus valid.';
            } elseif (is_email_taken_by_other($email, (int) $currentUser['id'])) {
                $accountErr = 'Email sudah digunakan oleh akun lain.';
            } else {
                $row = find_user_by_id((int) $currentUser['id']);
                if (!$row) {
                    $accountErr = 'Akun tidak ditemukan.';
                } elseif ($newPassword !== '') {
                    if (!password_verify($currentPassword, (string) $row['password_hash'])) {
                        $accountErr = 'Password saat ini tidak sesuai.';
                    } elseif (strlen($newPassword) < 6) {
                        $accountErr = 'Password baru minimal 6 karakter.';
                    } else {
                        $updated = update_user_account((int) $row['id'], $name, $email, $newPassword);
                        set_auth_session($updated);
                        set_flash('account_msg', 'Informasi akun berhasil disimpan.');
                        redirect_to($currentPath);
                    }
                } else {
                    $updated = update_user_account((int) $row['id'], $name, $email, null);
                    set_auth_session($updated);
                    set_flash('account_msg', 'Informasi akun berhasil disimpan.');
                    redirect_to($currentPath);
                }
            }
        } elseif ($action === 'update_business' && $currentUser['role'] === 'admin') {
            $businessName = trim((string) ($_POST['business_name'] ?? ''));
            $whatsappNumber = trim((string) ($_POST['whatsapp_number'] ?? ''));
            $businessAddress = trim((string) ($_POST['business_address'] ?? ''));
            $businessHours = trim((string) ($_POST['business_hours'] ?? ''));

            if ($businessName === '' || $whatsappNumber === '' || $businessAddress === '') {
                $bizErr = 'Nama usaha, nomor WhatsApp, dan alamat wajib diisi.';
            } else {
                update_business_settings([
                    'businessName' => $businessName,
                    'whatsappNumber' => $whatsappNumber,
                    'businessAddress' => $businessAddress,
                    'businessHours' => $businessHours,
                ]);
                set_flash('biz_msg', 'Pengaturan kontak dan outlet berhasil diperbarui.');
                redirect_to($currentPath);
            }
        }
    }
}

render_layout_head('Pengaturan Akun — Omah Laundry');
render_staff_shell_start($currentUser, $currentPath);
?>
<div class="mx-auto max-w-3xl space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-[#46609A]">
      Kelola profil pengguna Anda<?= $currentUser['role'] === 'admin' ? ' dan informasi kontak Omah Laundry' : '' ?>.
    </p>

    <form method="post" action="<?= e(app_url('/logout')) ?>">
      <?= csrf_field() ?>
      <button
        type="submit"
        class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-2 text-sm font-bold text-[#7A3E0A] hover:bg-[#F9D8BC]"
      >
        <?= lucide_icon('log-out', 'h-4 w-4') ?>
        <span>Logout</span>
      </button>
    </form>
  </div>

  <!-- Account Settings -->
  <form
    method="post"
    action="<?= e(app_url($currentPath)) ?>"
    class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-7 space-y-4"
    novalidate
  >
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_account" />

    <h2 class="flex items-center gap-2 font-display text-lg font-bold text-[#472F26]">
      <?= lucide_icon('user', 'h-5 w-5') ?>
      <span>Informasi Akun (<?= e($currentUser['username']) ?>)</span>
    </h2>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div>
        <label for="acc-name" class="block text-xs font-bold text-[#472F26]">
          Nama Lengkap
        </label>
        <input
          id="acc-name"
          name="name"
          type="text"
          value="<?= e($name) ?>"
          class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
          required
        />
      </div>
      <div>
        <label for="acc-email" class="block text-xs font-bold text-[#472F26]">
          Email
        </label>
        <input
          id="acc-email"
          name="email"
          type="email"
          value="<?= e($email) ?>"
          class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
          required
        />
      </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 border-t border-[#E7DDC7] pt-4">
      <div>
        <label for="acc-cur-pw" class="block text-xs font-bold text-[#472F26]">
          Password Saat Ini (jika ubah password)
        </label>
        <input
          id="acc-cur-pw"
          name="current_password"
          type="password"
          class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
        />
      </div>
      <div>
        <label for="acc-new-pw" class="block text-xs font-bold text-[#472F26]">
          Password Baru (min. 6 karakter)
        </label>
        <input
          id="acc-new-pw"
          name="new_password"
          type="password"
          class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
        />
      </div>
    </div>

    <?php if ($accountMsg !== ''): ?>
      <p
        role="status"
        class="rounded-xl border border-[#9ECAAB] bg-[#DFECE6] px-4 py-2.5 text-xs font-semibold text-[#1D4428]"
      >
        <?= e($accountMsg) ?>
      </p>
    <?php endif; ?>
    <?php if ($accountErr !== ''): ?>
      <p
        role="alert"
        class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-2.5 text-xs font-semibold text-[#7A3E0A]"
      >
        <?= e($accountErr) ?>
      </p>
    <?php endif; ?>

    <div class="flex justify-end">
      <button
        type="submit"
        class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
      >
        <?= lucide_icon('save', 'h-4 w-4') ?>
        <span>Simpan Profil</span>
      </button>
    </div>
  </form>

  <!-- Business Settings (Admin Only) -->
  <?php if ($currentUser['role'] === 'admin'): ?>
    <form
      method="post"
      action="<?= e(app_url($currentPath)) ?>"
      class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-7 space-y-4"
      novalidate
    >
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_business" />

      <h2 class="flex items-center gap-2 font-display text-lg font-bold text-[#472F26]">
        <?= lucide_icon('store', 'h-5 w-5') ?>
        <span>Pengaturan Outlet &amp; WhatsApp Resmi</span>
      </h2>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="biz-name" class="block text-xs font-bold text-[#472F26]">
            Nama Usaha
          </label>
          <input
            id="biz-name"
            name="business_name"
            type="text"
            value="<?= e($businessName) ?>"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            required
          />
        </div>

        <div>
          <label for="biz-wa" class="block text-xs font-bold text-[#472F26]">
            Nomor WhatsApp Admin (cth: 6283856081527)
          </label>
          <input
            id="biz-wa"
            name="whatsapp_number"
            type="text"
            value="<?= e($whatsappNumber) ?>"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 font-mono text-sm text-[#472F26]"
            required
          />
        </div>

        <div>
          <label for="biz-hours" class="block text-xs font-bold text-[#472F26]">
            Jam Operasional
          </label>
          <input
            id="biz-hours"
            name="business_hours"
            type="text"
            value="<?= e($businessHours) ?>"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            required
          />
        </div>

        <div>
          <label for="biz-address" class="block text-xs font-bold text-[#472F26]">
            Alamat Outlet
          </label>
          <input
            id="biz-address"
            name="business_address"
            type="text"
            value="<?= e($businessAddress) ?>"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            required
          />
        </div>
      </div>

      <?php if ($bizMsg !== ''): ?>
        <p
          role="status"
          class="rounded-xl border border-[#9ECAAB] bg-[#DFECE6] px-4 py-2.5 text-xs font-semibold text-[#1D4428]"
        >
          <?= e($bizMsg) ?>
        </p>
      <?php endif; ?>
      <?php if ($bizErr !== ''): ?>
        <p
          role="alert"
          class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-2.5 text-xs font-semibold text-[#7A3E0A]"
        >
          <?= e($bizErr) ?>
        </p>
      <?php endif; ?>

      <div class="flex justify-end">
        <button
          type="submit"
          class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-xl bg-[#472F26] px-5 py-2.5 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] disabled:opacity-60"
        >
          <?= lucide_icon('save', 'h-4 w-4') ?>
          <span>Simpan Pengaturan Outlet</span>
        </button>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
