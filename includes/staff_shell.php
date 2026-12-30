<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

function is_staff_nav_active(string $itemPath, string $currentPath): bool
{
    if ($itemPath === '/admin') {
        return $currentPath === '/admin';
    }
    if ($itemPath === '/karyawan') {
        return $currentPath === '/karyawan' || strpos($currentPath, '/karyawan/orders/') === 0;
    }
    if ($itemPath === '/admin/orders') {
        return $currentPath === '/admin/orders'
            || (strpos($currentPath, '/admin/orders/') === 0 && $currentPath !== '/admin/orders/new');
    }
    return $currentPath === $itemPath;
}

function get_staff_page_title(string $role, string $currentPath): string
{
    if ($currentPath === '/admin') return 'Ringkasan';
    if ($currentPath === '/admin/orders/new') return 'Tambah Pesanan';
    if (strpos($currentPath, '/admin/orders/') === 0) return 'Detail Pesanan';
    if ($currentPath === '/admin/orders') return 'Daftar Pesanan';
    if ($currentPath === '/admin/customers') return 'Pelanggan';
    if ($currentPath === '/admin/employees') return 'Karyawan';
    if ($currentPath === '/admin/reports') return 'Laporan';
    if ($currentPath === '/admin/settings' || $currentPath === '/karyawan/settings') return 'Pengaturan';
    if (strpos($currentPath, '/karyawan/orders/') === 0) return 'Detail Cucian';
    if ($currentPath === '/karyawan') return 'Antrean Cucian';
    return $role === 'admin' ? 'Admin' : 'Karyawan';
}

function render_staff_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $initials .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        if (mb_strlen($initials) >= 2) break;
    }
    return $initials !== '' ? $initials : 'OL';
}

function render_staff_sidebar_inner(array $user, array $navItems, string $currentPath): string
{
    $homeDashboard = $user['role'] === 'admin' ? '/admin' : '/karyawan';
    ob_start();
    ?>
    <div class="flex h-full flex-col justify-between gap-6">
      <div>
        <div class="px-2 pt-1 pb-5 border-b border-[#DDE5F1]">
          <a href="<?= e(app_url($homeDashboard)) ?>" aria-label="Beranda Dashboard Omah Laundry">
            <?= render_brand_mark('light') ?>
          </a>
        </div>

        <nav class="mt-5 space-y-1" aria-label="Menu Dashboard">
          <?php foreach ($navItems as $item): ?>
            <?php $active = is_staff_nav_active($item['path'], $currentPath); ?>
            <a
              href="<?= e(app_url($item['path'])) ?>"
              class="ol-side-link<?= $active ? ' is-active' : '' ?>"
            >
              <?= lucide_icon($item['icon'], 'h-[18px] w-[18px] shrink-0') ?>
              <span><?= e($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="pt-4 border-t border-[#DDE5F1] space-y-1.5">
        <a href="<?= e(app_url('/')) ?>" class="ol-side-link text-xs">
          <?= lucide_icon('external-link', 'h-4 w-4 shrink-0') ?>
          <span>Halaman Publik</span>
        </a>
        <form method="post" action="<?= e(app_url('/logout')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="ol-side-logout">
            <?= lucide_icon('log-out', 'h-[18px] w-[18px] shrink-0') ?>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

function render_staff_shell_start(array $user, string $currentPath): void
{
    $isAdmin = $user['role'] === 'admin';
    $adminNav = [
        ['label' => 'Ringkasan', 'short' => 'Beranda', 'path' => '/admin', 'icon' => 'home'],
        ['label' => 'Pesanan', 'short' => 'Pesanan', 'path' => '/admin/orders', 'icon' => 'clipboard-list'],
        ['label' => 'Tambah', 'short' => 'Tambah', 'path' => '/admin/orders/new', 'icon' => 'package-plus'],
        ['label' => 'Pelanggan', 'short' => 'Pelanggan', 'path' => '/admin/customers', 'icon' => 'users'],
        ['label' => 'Karyawan', 'short' => 'Karyawan', 'path' => '/admin/employees', 'icon' => 'user-cog'],
        ['label' => 'Laporan', 'short' => 'Laporan', 'path' => '/admin/reports', 'icon' => 'bar-chart-3'],
        ['label' => 'Pengaturan', 'short' => 'Akun', 'path' => '/admin/settings', 'icon' => 'settings'],
    ];
    $employeeNav = [
        ['label' => 'Antrean Cucian', 'short' => 'Antrean', 'path' => '/karyawan', 'icon' => 'shirt'],
        ['label' => 'Pengaturan Akun', 'short' => 'Akun', 'path' => '/karyawan/settings', 'icon' => 'settings'],
    ];

    $navItems = $isAdmin ? $adminNav : $employeeNav;
    $sidebarHtml = render_staff_sidebar_inner($user, $navItems, $currentPath);
    $roleLabel = $isAdmin ? 'Admin' : 'Karyawan';
    $pageTitle = get_staff_page_title($user['role'], $currentPath);
    $initials = render_staff_initials((string) $user['name']);
    $settingsPath = $isAdmin ? '/admin/settings' : '/karyawan/settings';
    $searchAction = $isAdmin ? '/admin/orders' : '/karyawan';
    $searchValue = trim((string) ($_GET['search'] ?? ''));

    // Mobile bottom bar items
    $mobileItems = $isAdmin
        ? array_slice($adminNav, 0, 3) // Ringkasan, Pesanan, Tambah + Lainnya drawer button
        : $employeeNav;
    ?>
    <div class="ol-shell">
      <!-- Slim Floating Left Sidebar (Desktop) -->
      <aside class="ol-sidebar-float" aria-label="Navigasi Samping">
        <?= $sidebarHtml ?>
      </aside>

      <!-- Mobile More Drawer (when user taps Lainnya) -->
      <div id="staff-mobile-drawer" class="hidden fixed inset-0 z-50 flex lg:hidden">
        <div
          id="staff-drawer-backdrop"
          class="fixed inset-0 bg-[#1F2D4D]/40"
          aria-hidden="true"
        ></div>
        <aside class="relative z-10 m-3 w-64 max-w-[82vw] rounded-[22px] border border-[#DDE5F1] bg-[#FFFFFF] p-4 shadow-xl">
          <button
            type="button"
            id="staff-drawer-close"
            class="absolute right-3 top-3 rounded-xl p-2 text-[#4A7A99] hover:bg-[#F4F6FB] hover:text-[#1F2D4D] cursor-pointer"
            aria-label="Tutup menu"
          >
            <?= lucide_icon('x', 'h-5 w-5') ?>
          </button>
          <?= $sidebarHtml ?>
        </aside>
      </div>

      <!-- Main Column -->
      <div class="ol-shell-main-col">
        <!-- Floating Topbar (separate from sidebar): Page Title, Search, Profile -->
        <header class="ol-topbar-float">
          <div class="flex items-center gap-3 min-w-0">
            <a href="<?= e(app_url($isAdmin ? '/admin' : '/karyawan')) ?>" class="lg:hidden inline-flex items-center shrink-0" aria-label="Omah Laundry">
              <svg width="26" height="19" viewBox="0 0 42 28" fill="none" aria-hidden="true">
                <path d="M21 9.5C21 7.6 22.8 6.4 23.6 5.1C24.5 3.6 23.4 2 21.5 2C19.6 2 18.7 3.4 18.7 4.7" stroke="#4A7A99" stroke-width="2.8" stroke-linecap="round" />
                <path d="M21 9.5L4.5 20.5C2.8 21.6 3.6 24.2 5.6 24.2H36.4C38.4 24.2 39.2 21.6 37.5 20.5L21 9.5Z" stroke="#1F2D4D" stroke-width="2.8" stroke-linejoin="round" />
              </svg>
            </a>
            <h1 class="ol-topbar-title truncate"><?= e($pageTitle) ?></h1>
          </div>

          <form method="get" action="<?= e(app_url($searchAction)) ?>" class="ol-topbar-search">
            <?= lucide_icon('search', 'pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#4A7A99]') ?>
            <label for="topbar-search-input" class="sr-only">Cari pesanan</label>
            <input
              id="topbar-search-input"
              name="search"
              type="text"
              value="<?= e($searchValue) ?>"
              placeholder="Cari kode atau pelanggan..."
            />
          </form>

          <a href="<?= e(app_url($settingsPath)) ?>" class="ol-profile-chip" aria-label="Profil <?= e($user['name']) ?>">
            <span class="ol-profile-avatar"><?= e($initials) ?></span>
            <span class="hidden sm:flex flex-col leading-tight pr-1">
              <span class="text-xs font-bold text-[#1F2D4D] max-w-[130px] truncate"><?= e($user['name']) ?></span>
              <span class="text-[10.5px] font-semibold text-[#4A7A99]"><?= e($roleLabel) ?></span>
            </span>
          </a>
        </header>

        <!-- Page Content -->
        <main class="flex-1 min-w-0">
    <?php
}

function render_staff_shell_end(): void
{
    $user = current_auth_user();
    $isAdmin = $user && ($user['role'] === 'admin');
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && strpos($currentPath, $base) === 0) {
        $currentPath = substr($currentPath, strlen($base)) ?: '/';
    }

    $mobileItems = $isAdmin
        ? [
            ['label' => 'Beranda', 'path' => '/admin', 'icon' => 'home'],
            ['label' => 'Pesanan', 'path' => '/admin/orders', 'icon' => 'clipboard-list'],
            ['label' => 'Tambah', 'path' => '/admin/orders/new', 'icon' => 'package-plus'],
        ]
        : [
            ['label' => 'Antrean', 'path' => '/karyawan', 'icon' => 'shirt'],
            ['label' => 'Akun', 'path' => '/karyawan/settings', 'icon' => 'settings'],
        ];
    ?>
        </main>
      </div>

      <!-- Mobile Floating Bottom Navigation Bar -->
      <nav class="ol-bottom-nav" aria-label="Navigasi Bawah">
        <?php foreach ($mobileItems as $item): ?>
          <?php $active = is_staff_nav_active($item['path'], $currentPath); ?>
          <a href="<?= e(app_url($item['path'])) ?>" class="ol-bottom-link<?= $active ? ' is-active' : '' ?>">
            <?= lucide_icon($item['icon'], 'h-[19px] w-[19px] shrink-0') ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>

        <?php if ($isAdmin): ?>
          <button type="button" id="staff-drawer-open" class="ol-bottom-link" aria-label="Menu lainnya">
            <?= lucide_icon('menu', 'h-[19px] w-[19px] shrink-0') ?>
            <span>Menu</span>
          </button>
        <?php else: ?>
          <form method="post" action="<?= e(app_url('/logout')) ?>" class="flex-1 min-w-0 flex">
            <?= csrf_field() ?>
            <button type="submit" class="ol-bottom-link w-full">
              <?= lucide_icon('log-out', 'h-[19px] w-[19px] shrink-0') ?>
              <span>Keluar</span>
            </button>
          </form>
        <?php endif; ?>
      </nav>
    </div>
    <?php
}
