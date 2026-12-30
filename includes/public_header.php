<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

function render_public_header(string $activeSection = 'home'): string
{
    $homeUrl = app_url('/');
    $aboutUrl = app_url('/#tentang');
    $layananUrl = app_url('/#layanan');
    $cekStatusUrl = app_url('/#cek-status');
    $loginUrl = app_url('/login');

    ob_start();
    ?>
    <header class="ol-cap-header-wrap">
      <div class="ol-cap-header">
        <a href="<?= e($homeUrl) ?>" class="inline-flex items-center shrink-0" aria-label="Beranda Omah Laundry">
          <?= render_brand_mark('light') ?>
        </a>

        <nav class="ol-cap-nav" aria-label="Navigasi Utama">
          <a href="<?= e($aboutUrl) ?>" data-scroll-target="tentang" class="ol-cap-link">
            Tentang
          </a>
          <a href="<?= e($layananUrl) ?>" data-scroll-target="layanan" class="ol-cap-link">
            Layanan
          </a>
        </nav>

        <div class="flex items-center gap-2 shrink-0">
          <a href="<?= e($cekStatusUrl) ?>" data-scroll-target="cek-status" class="hidden sm:inline-flex ol-cap-btn-check">
            Cek Status
          </a>
          <a href="<?= e($loginUrl) ?>" class="hidden sm:inline-flex ol-cap-btn-login">
            Masuk
          </a>

          <button
            type="button"
            id="public-mobile-menu-toggle"
            class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#DDE5F1] bg-[#F4F6FB] text-[#1F2D4D] sm:hidden"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="public-mobile-menu"
          >
            <span data-icon="menu"><?= lucide_icon('menu', 'h-5 w-5') ?></span>
            <span data-icon="close" class="hidden"><?= lucide_icon('x', 'h-5 w-5') ?></span>
          </button>
        </div>
      </div>

      <div id="public-mobile-menu" class="hidden sm:hidden">
        <div class="ol-mobile-menu-card">
          <nav class="flex flex-col gap-1" aria-label="Menu Seluler">
            <a href="<?= e($aboutUrl) ?>" data-scroll-target="tentang" class="flex min-h-[44px] items-center rounded-xl px-4 text-sm font-semibold text-[#1F2D4D] hover:bg-[#F4F6FB]">
              Tentang
            </a>
            <a href="<?= e($layananUrl) ?>" data-scroll-target="layanan" class="flex min-h-[44px] items-center rounded-xl px-4 text-sm font-semibold text-[#1F2D4D] hover:bg-[#F4F6FB]">
              Layanan
            </a>
            <a href="<?= e($cekStatusUrl) ?>" data-scroll-target="cek-status" class="flex min-h-[44px] items-center rounded-xl px-4 text-sm font-semibold text-[#1F2D4D] hover:bg-[#F4F6FB]">
              Cek Status
            </a>
            <a href="<?= e($loginUrl) ?>" class="mt-2 flex min-h-[44px] items-center justify-center rounded-full bg-[#1F2D4D] px-4 text-sm font-bold text-[#FFFFFF]">
              Masuk
            </a>
          </nav>
        </div>
      </div>
    </header>
    <?php
    return (string) ob_get_clean();
}
