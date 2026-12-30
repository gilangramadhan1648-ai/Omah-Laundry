<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function render_layout_head(string $title = 'Omah Laundry — Sukoharjo'): void
{
    $cssVer = static function (string $rel): string {
        $file = dirname(__DIR__) . '/' . $rel;
        return asset_url($rel) . '?v=' . (is_file($file) ? filemtime($file) : '0');
    };
    $cssHref = $cssVer('assets/css/app.css');
    $reportCssHref = $cssVer('assets/css/report.css');
    $themeCssHref = $cssVer('assets/css/theme.css');
    $basePathAttr = e(base_path());
    ?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($title) ?></title>
    <meta name="description" content="Omah Laundry Sukoharjo, Jawa Tengah — layanan cuci harian untuk mahasiswa dan masyarakat umum. Cek status cucianmu langsung dengan kode pesanan tanpa login." />
    <meta property="og:title" content="Omah Laundry — Laundry Bersih &amp; Terpantau di Sukoharjo" />
    <meta property="og:description" content="Pantau progres cucianmu tanpa login dengan kode pesanan unik di Omah Laundry Sukoharjo." />
    <meta property="og:type" content="website" />
    <meta name="app-base-path" content="<?= $basePathAttr ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="<?= e($cssHref) ?>" />
    <link rel="stylesheet" href="<?= e($reportCssHref) ?>" />
    <link rel="stylesheet" href="<?= e($themeCssHref) ?>" />
  </head>
  <body class="omah-theme antialiased">
    <?php
}
