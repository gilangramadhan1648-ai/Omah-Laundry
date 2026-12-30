<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/layout_head.php';
require_once __DIR__ . '/../includes/layout_foot.php';

$existingUser = current_auth_user();
if ($existingUser) {
    redirect_to($existingUser['role'] === 'admin' ? '/admin' : '/karyawan');
}

$errorMsg = '';
$needsAdminSetup = false;
try {
    $needsAdminSetup = (count_admins() === 0 && !has_configured_env_passcode());
} catch (Throwable $e) {
    $errorMsg = 'Tidak dapat terhubung ke database MySQL. Pastikan MySQL berjalan dan database sudah di-import.';
}

$identifier = '';
$setupName = '';
$setupUsername = '';
$setupEmail = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $action = (string) ($_POST['action'] ?? 'login');

        if ($action === 'setup_admin') {
            $setupName = trim((string) ($_POST['name'] ?? ''));
            $setupUsername = mb_strtolower(trim((string) ($_POST['username'] ?? '')));
            $setupEmail = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $setupPassword = (string) ($_POST['password'] ?? '');
            $setupConfirm = (string) ($_POST['confirm_password'] ?? '');

            if (count_admins() > 0 || has_configured_env_passcode()) {
                $errorMsg = 'Akun Admin utama sudah terdaftar. Silakan masuk melalui form login.';
                $needsAdminSetup = false;
            } elseif (
                mb_strlen($setupName) < 2 ||
                mb_strlen($setupUsername) < 3 ||
                strpos($setupEmail, '@') === false ||
                strlen($setupPassword) < 6
            ) {
                $errorMsg = 'Lengkapi nama, username (min 3 karakter), email valid, dan password minimal 6 karakter.';
            } elseif ($setupPassword !== $setupConfirm) {
                $errorMsg = 'Konfirmasi password tidak cocok.';
            } elseif (find_user_by_identifier($setupUsername) || find_user_by_identifier($setupEmail)) {
                $errorMsg = 'Username atau email sudah digunakan.';
            } else {
                $pdo = get_db();
                $pdo->beginTransaction();
                try {
                    if (count_admins() > 0) {
                        $pdo->rollBack();
                        $errorMsg = 'Akun Admin utama sudah terdaftar.';
                        $needsAdminSetup = false;
                    } else {
                        $pdo->commit();
                        $safeUser = create_user_record([
                            'name' => $setupName,
                            'username' => $setupUsername,
                            'email' => $setupEmail,
                            'password' => $setupPassword,
                            'role' => 'admin',
                            'isActive' => true,
                        ]);
                        set_auth_session($safeUser);
                        redirect_to('/admin');
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errorMsg = 'Terjadi kesalahan saat menyimpan akun admin.';
                }
            }
        } else {
            $identifier = trim((string) ($_POST['identifier'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($identifier === '' || $password === '') {
                $errorMsg = 'Username/email dan password wajib diisi.';
            } else {
                try {
                    if (
                        (mb_strtolower($identifier) === 'admin' || mb_strtolower($identifier) === 'owner') &&
                        verify_env_passcode($password)
                    ) {
                        $existingAdmin = find_user_by_identifier('admin');
                        $userPayload = $existingAdmin
                            ? map_safe_user($existingAdmin)
                            : [
                                'id' => 0,
                                'name' => 'Pemilik Omah Laundry',
                                'username' => 'admin',
                                'email' => 'admin@omahlaundry.local',
                                'role' => 'admin',
                                'isActive' => true,
                                'createdAt' => gmdate('Y-m-d\TH:i:s.000\Z'),
                            ];
                        set_auth_session($userPayload);
                        redirect_to('/admin');
                    } else {
                        $user = find_user_by_identifier($identifier);
                        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                            $errorMsg = 'Username/email atau password salah.';
                        } elseif ((int) $user['is_active'] !== 1) {
                            $errorMsg = 'Akun sedang dinonaktifkan. Hubungi Admin.';
                        } else {
                            $safeUser = map_safe_user($user);
                            set_auth_session($safeUser);
                            redirect_to($safeUser['role'] === 'admin' ? '/admin' : '/karyawan');
                        }
                    }
                } catch (Throwable $e) {
                    $errorMsg = 'Gagal terhubung ke database MySQL. Pastikan MySQL berjalan dan database sudah di-import.';
                }
            }
        }
    }
}

render_layout_head('Masuk — Omah Laundry');
?>
<main class="ol-login-canvas">
  <div class="ol-login-panel">
    <!-- Logo -->
    <div class="flex justify-center mb-8">
      <a href="<?= e(app_url('/')) ?>" aria-label="Beranda Omah Laundry">
        <?= render_brand_mark('light', true) ?>
      </a>
    </div>

    <?php if ($needsAdminSetup): ?>
      <form method="post" action="<?= e(app_url('/login')) ?>" class="space-y-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="setup_admin" />

        <p class="text-center text-xs font-semibold text-[#4A7A99]">
          Buat akun pemilik pertama
        </p>

        <div>
          <label for="setup-name" class="sr-only">Nama Lengkap</label>
          <input id="setup-name" name="name" type="text" value="<?= e($setupName) ?>" placeholder="Nama lengkap" class="ol-input" required />
        </div>
        <div>
          <label for="setup-username" class="sr-only">Username</label>
          <input id="setup-username" name="username" type="text" value="<?= e($setupUsername) ?>" placeholder="Username" class="ol-input" required />
        </div>
        <div>
          <label for="setup-email" class="sr-only">Email</label>
          <input id="setup-email" name="email" type="email" value="<?= e($setupEmail) ?>" placeholder="Email" class="ol-input" required />
        </div>
        <div>
          <label for="setup-password" class="sr-only">Password</label>
          <input id="setup-password" name="password" type="password" placeholder="Password (min. 6 karakter)" class="ol-input" required />
        </div>
        <div>
          <label for="setup-confirm" class="sr-only">Konfirmasi Password</label>
          <input id="setup-confirm" name="confirm_password" type="password" placeholder="Ulangi password" class="ol-input" required />
        </div>

        <?php if ($errorMsg !== ''): ?>
          <p role="alert" class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]">
            <?= e($errorMsg) ?>
          </p>
        <?php endif; ?>

        <button type="submit" class="ol-btn-navy w-full rounded-[14px]">
          Masuk
        </button>
      </form>
    <?php else: ?>
      <!-- Strict minimalist login: ONLY logo, 2 inputs, and Masuk button -->
      <form method="post" action="<?= e(app_url('/login')) ?>" class="space-y-3.5" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login" />

        <div>
          <label for="login-identifier" class="sr-only">Username atau Email</label>
          <input
            id="login-identifier"
            name="identifier"
            type="text"
            value="<?= e($identifier) ?>"
            placeholder="Username atau email"
            class="ol-input"
            autocomplete="username"
            required
          />
        </div>

        <div class="relative">
          <label for="login-password" class="sr-only">Password</label>
          <input
            id="login-password"
            name="password"
            type="password"
            placeholder="Password"
            class="ol-input pr-11"
            autocomplete="current-password"
            required
          />
          <button
            type="button"
            id="toggle-login-password"
            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-2 text-[#4A7A99] hover:text-[#1F2D4D] cursor-pointer"
            aria-label="Lihat password"
          >
            <span data-eye="show"><?= lucide_icon('eye', 'h-4 w-4') ?></span>
            <span data-eye="hide" class="hidden"><?= lucide_icon('eye-off', 'h-4 w-4') ?></span>
          </button>
        </div>

        <?php if ($errorMsg !== ''): ?>
          <p role="alert" class="rounded-xl border border-[#D9822B] bg-[#FCE8D5] px-3.5 py-2.5 text-xs font-semibold text-[#7A3E0A]">
            <?= e($errorMsg) ?>
          </p>
        <?php endif; ?>

        <button type="submit" class="ol-btn-navy w-full rounded-[14px] mt-2">
          Masuk
        </button>
      </form>
    <?php endif; ?>
  </div>

  <a href="<?= e(app_url('/')) ?>" class="mt-6 text-xs font-semibold text-[#46609A] hover:text-[#1F2D4D]">
    Kembali ke beranda
  </a>
</main>
<?php
render_layout_foot();
