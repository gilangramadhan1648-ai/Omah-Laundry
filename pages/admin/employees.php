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

$successMsg = get_flash('employee_success');
$errorMsg = '';

$modalOpen = false;
$editingId = 0;
$formName = '';
$formUsername = '';
$formEmail = '';
$formRole = 'karyawan';
$formIsActive = true;
$formError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $editingId = (int) ($_POST['employee_id'] ?? 0);
        $formName = trim((string) ($_POST['name'] ?? ''));
        $formUsername = mb_strtolower(trim((string) ($_POST['username'] ?? '')));
        $formEmail = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $formRole = ($_POST['role'] ?? 'karyawan') === 'admin' ? 'admin' : 'karyawan';
        $formIsActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';
        $formPassword = (string) ($_POST['password'] ?? '');

        if (mb_strlen($formName) < 2 || mb_strlen($formUsername) < 3 || strpos($formEmail, '@') === false) {
            $modalOpen = true;
            $formError = 'Lengkapi nama, username (min 3 karakter), dan email yang valid.';
        } elseif ($editingId === 0 && strlen($formPassword) < 6) {
            $modalOpen = true;
            $formError = 'Password akun baru minimal 6 karakter.';
        } elseif ($editingId > 0 && $formPassword !== '' && strlen($formPassword) < 6) {
            $modalOpen = true;
            $formError = 'Password baru minimal 6 karakter.';
        } else {
            try {
                if ($editingId > 0) {
                    $target = find_user_by_id($editingId);
                    if (!$target) {
                        $modalOpen = true;
                        $formError = 'Akun karyawan tidak ditemukan.';
                    } elseif ($target['role'] === 'admin' && (!$formIsActive || $formRole !== 'admin') && count_admins() <= 1) {
                        $modalOpen = true;
                        $formError = 'Minimal harus ada satu akun Admin yang aktif.';
                    } elseif (is_username_or_email_taken_by_other($formUsername, $formEmail, $editingId)) {
                        $modalOpen = true;
                        $formError = 'Username atau email sudah digunakan akun lain.';
                    } else {
                        update_employee_record($editingId, [
                            'name' => $formName,
                            'username' => $formUsername,
                            'email' => $formEmail,
                            'role' => $formRole,
                            'isActive' => $formIsActive,
                            'password' => $formPassword !== '' ? $formPassword : null,
                        ]);
                        set_flash('employee_success', "Akun {$formName} berhasil diperbarui.");
                        redirect_to('/admin/employees');
                    }
                } else {
                    if (find_user_by_identifier($formUsername) || find_user_by_identifier($formEmail)) {
                        $modalOpen = true;
                        $formError = 'Username atau email sudah terdaftar.';
                    } else {
                        create_user_record([
                            'name' => $formName,
                            'username' => $formUsername,
                            'email' => $formEmail,
                            'password' => $formPassword,
                            'role' => $formRole,
                            'isActive' => $formIsActive,
                        ]);
                        set_flash('employee_success', "Akun {$formName} berhasil ditambahkan.");
                        redirect_to('/admin/employees');
                    }
                }
            } catch (Throwable $e) {
                $modalOpen = true;
                $formError = 'Gagal menyimpan data karyawan.';
            }
        }
    }
}

$employees = [];
try {
    $employees = list_users();
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat data karyawan.';
}

render_layout_head('Manajemen Karyawan — Omah Laundry');
render_staff_shell_start($currentUser, '/admin/employees');
?>
<div class="space-y-5">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="font-display text-2xl font-bold text-[#472F26]">
        Manajemen Karyawan
      </h1>
      <p class="text-sm text-[#6E594E]">
        Buat dan kelola akun login untuk karyawan setrika maupun admin. Password tersimpan terenkripsi.
      </p>
    </div>

    <button
      type="button"
      id="btn-add-employee"
      class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#472F26] px-4 py-2.5 text-sm font-bold text-[#FFFDF7] hover:bg-[#5C3E32] whitespace-nowrap"
    >
      <?= lucide_icon('plus', 'h-4 w-4') ?>
      <span>Tambah Karyawan</span>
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
    <?php if (count($employees) === 0): ?>
      <p class="py-8 text-center text-sm text-[#6E594E]">
        Belum ada akun karyawan terdaftar.
      </p>
    <?php else: ?>
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <?php foreach ($employees as $emp): ?>
          <div class="flex flex-col justify-between gap-3 rounded-2xl border border-[#E7DDC7] bg-[#FAF5E4]/45 p-4">
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="font-display text-base font-bold text-[#472F26]">
                    <?= e($emp['name']) ?>
                  </h2>
                  <span
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold <?= $emp['role'] === 'admin'
                        ? 'border-[#E5D38A] bg-[#FEF0B6] text-[#472F26]'
                        : 'border-[#9EBAC9] bg-[#BBD3E0] text-[#472F26]' ?>"
                  >
                    <?= lucide_icon('shield', 'h-3 w-3') ?>
                    <span><?= $emp['role'] === 'admin' ? 'Admin' : 'Karyawan' ?></span>
                  </span>
                </div>
                <p class="mt-1 text-xs text-[#6E594E]">
                  Username: <span class="font-mono font-semibold"><?= e($emp['username']) ?></span> ·
                  <?= e($emp['email']) ?>
                </p>
              </div>

              <button
                type="button"
                data-edit-employee
                data-id="<?= (int) $emp['id'] ?>"
                data-name="<?= e($emp['name']) ?>"
                data-username="<?= e($emp['username']) ?>"
                data-email="<?= e($emp['email']) ?>"
                data-role="<?= e($emp['role']) ?>"
                data-active="<?= $emp['isActive'] ? '1' : '0' ?>"
                class="inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-lg border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]"
                aria-label="Edit akun <?= e($emp['name']) ?>"
              >
                <?= lucide_icon('edit-3', 'h-3.5 w-3.5') ?>
                <span>Edit</span>
              </button>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-[#E7DDC7] text-xs">
              <span
                class="inline-flex items-center gap-1.5 font-bold <?= $emp['isActive'] ? 'text-[#1D4428]' : 'text-[#7A3E0A]' ?>"
              >
                <?= lucide_icon($emp['isActive'] ? 'user-check' : 'user-x', 'h-3.5 w-3.5') ?>
                <span><?= $emp['isActive'] ? 'Akun Aktif' : 'Nonaktif' ?></span>
              </span>
              <?php if ((int) $emp['id'] === (int) $currentUser['id']): ?>
                <span class="font-semibold text-[#6E594E]">Akun Anda saat ini</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Add/Edit Employee Modal -->
  <div
    id="employee-modal"
    class="<?= $modalOpen ? '' : 'hidden ' ?>fixed inset-0 z-50 flex items-center justify-center bg-[#472F26]/50 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="emp-modal-title"
  >
    <div class="w-full max-w-md rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-6 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-[#E7DDC7]">
        <h2 id="emp-modal-title" class="font-display text-lg font-bold text-[#472F26]">
          <?= $editingId > 0 ? 'Edit Akun Karyawan' : 'Tambah Akun Karyawan' ?>
        </h2>
        <button
          type="button"
          data-close-modal="employee-modal"
          class="rounded-lg p-1.5 text-[#6E594E] hover:bg-[#FAF5E4]"
          aria-label="Tutup dialog"
        >
          <?= lucide_icon('x', 'h-5 w-5') ?>
        </button>
      </div>

      <form method="post" action="<?= e(app_url('/admin/employees')) ?>" class="mt-4 space-y-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" id="emp-id-input" name="employee_id" value="<?= (int) $editingId ?>" />

        <div>
          <label for="emp-name" class="block text-xs font-bold text-[#472F26]">
            Nama Lengkap
          </label>
          <input
            id="emp-name"
            name="name"
            type="text"
            value="<?= e($formName) ?>"
            placeholder="Contoh: Agus Setiawan"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            required
          />
        </div>

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
          <div>
            <label for="emp-username" class="block text-xs font-bold text-[#472F26]">
              Username
            </label>
            <input
              id="emp-username"
              name="username"
              type="text"
              value="<?= e($formUsername) ?>"
              placeholder="agus"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
              required
            />
          </div>

          <div>
            <label for="emp-role" class="block text-xs font-bold text-[#472F26]">
              Peran (Role)
            </label>
            <select
              id="emp-role"
              name="role"
              class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm font-semibold text-[#472F26]"
            >
              <option value="karyawan"<?= $formRole === 'karyawan' ? ' selected' : '' ?>>Karyawan</option>
              <option value="admin"<?= $formRole === 'admin' ? ' selected' : '' ?>>Admin</option>
            </select>
          </div>
        </div>

        <div>
          <label for="emp-email" class="block text-xs font-bold text-[#472F26]">
            Email
          </label>
          <input
            id="emp-email"
            name="email"
            type="email"
            value="<?= e($formEmail) ?>"
            placeholder="agus@omahlaundry.id"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
            required
          />
        </div>

        <div>
          <label for="emp-password" id="emp-password-label" class="block text-xs font-bold text-[#472F26]">
            <?= $editingId > 0 ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password Akun' ?>
          </label>
          <input
            id="emp-password"
            name="password"
            type="password"
            placeholder="Minimal 6 karakter"
            class="mt-1.5 w-full min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3.5 py-2 text-sm text-[#472F26]"
          />
        </div>

        <label class="flex items-center gap-2.5 text-sm font-semibold text-[#472F26] cursor-pointer">
          <input
            id="emp-active"
            name="is_active"
            type="checkbox"
            value="1"
            <?= $formIsActive ? 'checked' : '' ?>
            class="h-4 w-4 accent-[#472F26]"
          />
          <span>Akun Aktif (dapat login)</span>
        </label>

        <?php if ($formError !== ''): ?>
          <p
            id="emp-form-error"
            role="alert"
            class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]"
          >
            <?= e($formError) ?>
          </p>
        <?php endif; ?>

        <div class="flex items-center justify-end gap-2.5 pt-2">
          <button
            type="button"
            data-close-modal="employee-modal"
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
