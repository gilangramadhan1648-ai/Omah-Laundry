<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/repository.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/status_badge.php';
require_once __DIR__ . '/../../includes/staff_shell.php';
require_once __DIR__ . '/../../includes/layout_head.php';
require_once __DIR__ . '/../../includes/layout_foot.php';

/** @var array $currentUser */

$periodParam = (string) ($_GET['period'] ?? 'weekly');
if (!in_array($periodParam, ['weekly', 'monthly', 'custom'], true)) {
    $periodParam = 'weekly';
}

$finStart = trim((string) ($_GET['finStart'] ?? ''));
$finEnd = trim((string) ($_GET['finEnd'] ?? ''));
if ($periodParam === 'custom' && $finStart === '' && $finEnd === '') {
    $finEnd = date('Y-m-d');
    $finStart = add_days_to_iso_date($finEnd, -6);
}

$opStart = trim((string) ($_GET['startDate'] ?? ''));
$opEnd = trim((string) ($_GET['endDate'] ?? ''));

$rangeMeta = resolve_report_period_ranges($periodParam, $finStart, $finEnd);

$allOrders = [];
$errorMsg = '';
try {
    $allOrders = list_orders();
} catch (Throwable $e) {
    $errorMsg = 'Gagal memuat data laporan.';
}

// Financial period orders & previous period orders
$financialOrders = filter_orders_list($allOrders, [
    'startDate' => $rangeMeta['curStart'],
    'endDate' => $rangeMeta['curEnd'],
]);
$previousOrders = filter_orders_list($allOrders, [
    'startDate' => $rangeMeta['prevStart'],
    'endDate' => $rangeMeta['prevEnd'],
]);

$financial = compute_financial_report($financialOrders, $previousOrders, $rangeMeta);

// Operational section orders (uses bottom operational date filter, or all orders when empty)
$operationalOrders = filter_orders_list($allOrders, [
    'startDate' => $opStart,
    'endDate' => $opEnd,
]);
$opStats = compute_order_stats($operationalOrders);

// CSV Export handler
if (($_GET['export'] ?? '') === 'csv') {
    $filename = 'laporan-keuangan-omah-laundry-' . date('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    if ($out !== false) {
        // UTF-8 BOM for Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Laporan Keuangan Omah Laundry']);
        fputcsv($out, ['Periode', $rangeMeta['curStart'] . ' s/d ' . $rangeMeta['curEnd']]);
        fputcsv($out, ['Total Pemasukan', $financial['totalRevenue']]);
        fputcsv($out, ['Rata-rata Harian', $financial['averageDailyRevenue']]);
        fputcsv($out, ['Total Pesanan', $financial['totalOrders']]);
        fputcsv($out, []);
        fputcsv($out, ['Tanggal Masuk', 'Kode Pesanan', 'Pelanggan', 'Layanan', 'Kuantitas', 'Satuan', 'Status', 'Total (Rp)']);
        foreach ($financialOrders as $row) {
            fputcsv($out, [
                $row['receivedDate'],
                $row['orderCode'],
                $row['customerName'],
                $row['service'],
                $row['quantity'],
                $row['unit'],
                get_stage_short_label($row['statusStage']),
                $row['totalCost'],
            ]);
        }
        fclose($out);
    }
    exit;
}

// Recent transactions (latest 5 for compact card matching mockup)
$recentTransactions = array_slice($financialOrders, 0, 5);
if (count($recentTransactions) === 0 && count($allOrders) > 0 && $periodParam === 'weekly') {
    // Keep table helpful if current week has no orders yet, or stay strictly scoped:
    // strictly scoped to period keeps consistency with totals.
}

// Compute Y-axis ceiling for bar chart (nice rounded step)
$maxBarVal = max(1, (int) $financial['maxDailyRevenue']);
$stepRaw = $maxBarVal / 4;
$magnitude = pow(10, max(0, floor(log10($stepRaw))));
$niceStep = (int) (ceil($stepRaw / $magnitude) * $magnitude);
if ($niceStep < 50000 && $maxBarVal <= 200000) {
    $niceStep = max(10000, $niceStep);
}
$yCeiling = max(4, $niceStep * 4);
$yTicks = [$yCeiling, (int) ($yCeiling * 0.75), (int) ($yCeiling * 0.5), (int) ($yCeiling * 0.25), 0];

// Donut chart segments — Navy & Slate Blue palette
$donutColors = ['#1F2D4D', '#46609A', '#4A7A99', '#8EA6C6'];
$donutRadius = 52;
$donutCircumference = 2 * M_PI * $donutRadius;
$donutOffset = 0.0;
$donutSegments = [];
foreach ($financial['serviceBreakdown'] as $idx => $svcItem) {
    $color = $donutColors[$idx % count($donutColors)];
    $pct = $financial['totalRevenue'] > 0 ? ($svcItem['revenue'] / $financial['totalRevenue']) : 0.0;
    $dashLen = $pct * $donutCircumference;
    $donutSegments[] = [
        'service' => $svcItem['service'],
        'revenue' => $svcItem['revenue'],
        'sharePercent' => $svcItem['sharePercent'],
        'color' => $color,
        'dashLen' => $dashLen,
        'dashOffset' => $donutOffset,
    ];
    $donutOffset += $dashLen;
}

// Automated Evaluation headline & subtitle
$periodWord = $rangeMeta['period'] === 'monthly' ? 'bulan ini' : ($rangeMeta['period'] === 'weekly' ? 'minggu ini' : 'periode ini');
$revDelta = $financial['revenueDeltaPct'];
if ($financial['totalOrders'] === 0) {
    $evalTitle = 'Belum ada transaksi pada ' . $periodWord;
    $evalDesc = 'Tambahkan pesanan baru atau ubah rentang periode untuk melihat evaluasi performa.';
} elseif ($revDelta !== null && $revDelta > 0) {
    $evalTitle = 'Pendapatan ' . $periodWord . ' meningkat ' . number_format($revDelta, 0, ',', '.') . '%';
    $evalDesc = 'Performa bisnis dalam kategori baik! Pertahankan kecepatan layanan.';
} elseif ($revDelta !== null && $revDelta < 0) {
    $evalTitle = 'Pendapatan ' . $periodWord . ' turun ' . number_format(abs($revDelta), 0, ',', '.') . '%';
    $evalDesc = 'Perlu dorongan promosi atau percepatan penyelesaian pesanan aktif.';
} else {
    $evalTitle = 'Pendapatan ' . $periodWord . ' stabil di ' . format_rupiah($financial['totalRevenue']);
    if ($financial['topService'] !== null) {
        $evalDesc = 'Layanan ' . $financial['topService']['service'] . ' menjadi kontributor utama (' . number_format($financial['topService']['sharePercent'], 0, ',', '.') . '%).';
    } else {
        $evalDesc = 'Operasional berjalan stabil pada periode terpilih.';
    }
}

$exportParams = [
    'period' => $periodParam,
    'export' => 'csv',
];
if ($periodParam === 'custom') {
    $exportParams['finStart'] = $rangeMeta['curStart'];
    $exportParams['finEnd'] = $rangeMeta['curEnd'];
}
$exportUrl = app_url('/admin/reports') . '?' . http_build_query($exportParams);

$weeklyUrl = app_url('/admin/reports') . '?period=weekly';
$monthlyUrl = app_url('/admin/reports') . '?period=monthly';
$customUrl = app_url('/admin/reports') . '?period=custom&finStart=' . urlencode($rangeMeta['curStart']) . '&finEnd=' . urlencode($rangeMeta['curEnd']);

render_layout_head('Laporan Keuangan & Operasional — Omah Laundry');
render_staff_shell_start($currentUser, '/admin/reports');
?>
<div class="space-y-6">
  <?php if ($errorMsg !== ''): ?>
    <p
      role="alert"
      class="rounded-2xl border border-[#D9822B] bg-[#FCE8D5] px-4 py-3 text-sm font-semibold text-[#7A3E0A]"
    >
      <?= e($errorMsg) ?>
    </p>
  <?php endif; ?>

  <!-- SECTION 1: LAPORAN KEUANGAN -->
  <section aria-label="Laporan Keuangan" class="space-y-4">
    <!-- Header & Controls -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex items-start gap-3">
        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FAF5E4] border border-[#E7DDC7] text-[#472F26]">
          <?= lucide_icon('trending-up', 'h-5 w-5') ?>
        </span>
        <div>
          <h1 class="font-display text-2xl font-bold text-[#472F26]">
            Laporan Keuangan
          </h1>
          <p class="text-sm text-[#6E594E]">
            Pantau pemasukan dan evaluasi performa bisnis laundry Anda
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div class="omah-period-bar" role="navigation" aria-label="Pilih periode laporan">
          <span class="pl-2 pr-1 text-[#6E594E]">
            <?= lucide_icon('calendar', 'h-4 w-4') ?>
          </span>
          <a
            href="<?= e($weeklyUrl) ?>"
            class="omah-period-pill <?= $periodParam === 'weekly' ? 'is-active' : '' ?>"
          >
            Mingguan
          </a>
          <a
            href="<?= e($monthlyUrl) ?>"
            class="omah-period-pill <?= $periodParam === 'monthly' ? 'is-active' : '' ?>"
          >
            Bulanan
          </a>
          <a
            href="<?= e($customUrl) ?>"
            class="omah-period-pill <?= $periodParam === 'custom' ? 'is-active' : '' ?>"
          >
            Rentang Tanggal
          </a>
          <span class="pl-1 pr-2 text-[#6E594E]">
            <?= lucide_icon('calendar', 'h-4 w-4') ?>
          </span>
        </div>

        <a
          href="<?= e($exportUrl) ?>"
          class="omah-sage-btn inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold shadow-xs transition-colors whitespace-nowrap"
        >
          <?= lucide_icon('download', 'h-4 w-4') ?>
          <span>Unduh Laporan</span>
        </a>
      </div>
    </div>

    <!-- Custom Date Range Bar (visible when Rentang Tanggal is active) -->
    <?php if ($periodParam === 'custom'): ?>
      <form method="get" action="<?= e(app_url('/admin/reports')) ?>" class="rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="period" value="custom" />
        <div>
          <label for="fin-start" class="block text-xs font-bold text-[#472F26]">Dari Tanggal</label>
          <input
            id="fin-start"
            name="finStart"
            type="date"
            value="<?= e($rangeMeta['curStart']) ?>"
            class="mt-1 min-h-[40px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1.5 text-sm text-[#472F26]"
          />
        </div>
        <div>
          <label for="fin-end" class="block text-xs font-bold text-[#472F26]">Sampai Tanggal</label>
          <input
            id="fin-end"
            name="finEnd"
            type="date"
            value="<?= e($rangeMeta['curEnd']) ?>"
            class="mt-1 min-h-[40px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1.5 text-sm text-[#472F26]"
          />
        </div>
        <button
          type="submit"
          class="omah-sage-btn min-h-[40px] cursor-pointer rounded-xl px-4 py-2 text-xs font-bold"
        >
          Terapkan
        </button>
      </form>
    <?php endif; ?>

    <!-- 4 Financial KPI Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <!-- Card 1: Total Pemasukan -->
      <div class="rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-4 flex items-center gap-3.5">
        <span class="omah-sage-icon flex h-12 w-12 shrink-0 items-center justify-center rounded-full">
          <?= lucide_icon('coins', 'h-6 w-6') ?>
        </span>
        <div class="min-w-0">
          <p class="text-xs font-semibold text-[#6E594E]">Total Pemasukan</p>
          <p class="mt-0.5 font-display text-xl font-extrabold text-[#472F26] tabular-nums truncate">
            <?= e(format_rupiah($financial['totalRevenue'])) ?>
          </p>
          <p class="mt-0.5 text-[11px] text-[#6E594E] tabular-nums">
            <?php if ($financial['revenueDeltaPct'] !== null): ?>
              <?php $isPos = $financial['revenueDeltaPct'] >= 0; ?>
              <span class="font-bold <?= $isPos ? 'text-[#2B4568]' : 'text-[#B45309]' ?>">
                <?= $isPos ? '↑ +' : '↓ ' ?><?= number_format($financial['revenueDeltaPct'], 0, ',', '.') ?>%
              </span>
              <?= e($rangeMeta['vsLabel']) ?>
            <?php else: ?>
              <?= (int) $financial['totalOrders'] ?> pesanan masuk
            <?php endif; ?>
          </p>
        </div>
      </div>

      <!-- Card 2: Rata-rata Harian -->
      <div class="rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-4 flex items-center gap-3.5">
        <span class="omah-sage-icon flex h-12 w-12 shrink-0 items-center justify-center rounded-full">
          <?= lucide_icon('bar-chart-3', 'h-6 w-6') ?>
        </span>
        <div class="min-w-0">
          <p class="text-xs font-semibold text-[#6E594E]">Rata-rata Harian</p>
          <p class="mt-0.5 font-display text-xl font-extrabold text-[#472F26] tabular-nums truncate">
            <?= e(format_rupiah($financial['averageDailyRevenue'])) ?>
          </p>
          <p class="mt-0.5 text-[11px] text-[#6E594E] tabular-nums">
            <?php if ($financial['avgDailyDeltaPct'] !== null): ?>
              <?php $isPosAvg = $financial['avgDailyDeltaPct'] >= 0; ?>
              <span class="font-bold <?= $isPosAvg ? 'text-[#2B4568]' : 'text-[#B45309]' ?>">
                <?= $isPosAvg ? '↑ +' : '↓ ' ?><?= number_format($financial['avgDailyDeltaPct'], 0, ',', '.') ?>%
              </span>
              <?= e($rangeMeta['vsLabel']) ?>
            <?php else: ?>
              per hari aktif
            <?php endif; ?>
          </p>
        </div>
      </div>

      <!-- Card 3: Pemasukan Tertinggi -->
      <div class="rounded-2xl border border-[#E7DDC7] bg-[#FFFDF7] p-4 flex items-center gap-3.5">
        <span class="omah-sage-icon flex h-12 w-12 shrink-0 items-center justify-center rounded-full">
          <?= lucide_icon('trophy', 'h-6 w-6') ?>
        </span>
        <div class="min-w-0">
          <p class="text-xs font-semibold text-[#6E594E]">Pemasukan Tertinggi</p>
          <p class="mt-0.5 font-display text-xl font-extrabold text-[#472F26] tabular-nums truncate">
            <?= e($financial['peakDay'] !== null ? format_rupiah($financial['peakDay']['totalRevenue']) : 'Rp 0') ?>
          </p>
          <p class="mt-0.5 text-[11px] text-[#6E594E]">
            <?= $financial['peakDay'] !== null ? 'pada ' . e(format_indonesian_date($financial['peakDay']['date'])) : 'belum ada transaksi' ?>
          </p>
        </div>
      </div>

      <!-- Card 4: Perbandingan Periode -->
      <div class="omah-sage-card rounded-2xl border p-4 flex items-center justify-between gap-3">
        <div class="min-w-0">
          <p class="text-xs font-bold text-[#472F26]">Perbandingan Periode</p>
          <div class="mt-1 flex items-center gap-1.5">
            <?= lucide_icon('trending-up', 'h-5 w-5 text-[#4A7A99] shrink-0') ?>
            <p class="font-display text-2xl font-extrabold text-[#472F26] tabular-nums">
              <?php if ($financial['revenueDeltaPct'] !== null): ?>
                <?= ($financial['revenueDeltaPct'] >= 0 ? '+' : '') . number_format($financial['revenueDeltaPct'], 0, ',', '.') ?>%
              <?php else: ?>
                0%
              <?php endif; ?>
            </p>
          </div>
          <p class="mt-0.5 text-[11px] text-[#6E594E]">
            <?= e($rangeMeta['comparisonLabel']) ?>
          </p>
        </div>
        <span class="text-[#4A7A99] shrink-0" aria-hidden="true">
          <?= lucide_icon('trending-up', 'h-9 w-9') ?>
        </span>
      </div>
    </div>

    <!-- Middle Row: Grafik Pemasukan (Left) & Rincian Pemasukan (Right) -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
      <!-- Grafik Pemasukan -->
      <div class="lg:col-span-7 rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <?= lucide_icon('bar-chart-3', 'h-5 w-5 text-[#472F26]') ?>
            <h2 class="font-display text-base font-bold text-[#472F26]">
              Grafik Pemasukan
            </h2>
          </div>
          <span class="text-xs text-[#6E594E] tabular-nums">
            <?= e(format_indonesian_date($rangeMeta['curStart'])) ?> – <?= e(format_indonesian_date($rangeMeta['curEnd'])) ?>
          </span>
        </div>

        <?php if (count($financial['dailySeries']) === 0): ?>
          <p class="py-12 text-center text-sm text-[#6E594E]">
            Belum ada data pemasukan pada periode ini.
          </p>
        <?php else: ?>
          <div class="omah-bar-chart-wrap">
            <!-- Y-Axis Ticks -->
            <div class="omah-bar-yaxis" aria-hidden="true">
              <?php foreach ($yTicks as $tick): ?>
                <span><?= e(format_rupiah($tick)) ?></span>
              <?php endforeach; ?>
            </div>

            <!-- Scrollable Bars & X-Axis -->
            <div class="omah-bar-scroll">
              <div class="omah-bar-plot" role="img" aria-label="Grafik batang pemasukan harian">
                <?php foreach ($financial['dailySeries'] as $day): ?>
                  <?php
                    $barPct = $day['totalRevenue'] > 0
                        ? max(6, (int) round(($day['totalRevenue'] / $yCeiling) * 100))
                        : 0;
                    $barPct = min(100, $barPct);
                  ?>
                  <div class="omah-bar-col" title="<?= e(format_indonesian_short_day_date($day['date']) . ': ' . format_rupiah($day['totalRevenue'])) ?>">
                    <span class="omah-bar-val">
                      <?= $day['totalRevenue'] > 0 ? e(format_rupiah_compact($day['totalRevenue'])) : 'Rp0' ?>
                    </span>
                    <div class="omah-bar-fill" style="height: <?= $barPct ?>%;"></div>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="omah-bar-xlabels">
                <?php foreach ($financial['dailySeries'] as $day): ?>
                  <span class="omah-bar-xlabel">
                    <?= e(format_indonesian_short_day_date($day['date'])) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Rincian Pemasukan (Donut Chart + Legend) -->
      <div class="lg:col-span-5 rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 space-y-4">
        <div class="flex items-center gap-2">
          <?= lucide_icon('pie-chart', 'h-5 w-5 text-[#472F26]') ?>
          <h2 class="font-display text-base font-bold text-[#472F26]">
            Rincian Pemasukan
          </h2>
        </div>

        <div class="omah-donut-layout pt-1">
          <!-- SVG Donut Chart -->
          <div class="omah-donut-wrap">
            <svg viewBox="0 0 140 140" class="h-full w-full -rotate-90" role="img" aria-label="Diagram donat rincian pemasukan per layanan">
              <circle
                cx="70"
                cy="70"
                r="<?= $donutRadius ?>"
                fill="none"
                stroke="#FAF5E4"
                stroke-width="22"
              />
              <?php if ($financial['totalRevenue'] > 0): ?>
                <?php foreach ($donutSegments as $seg): ?>
                  <?php if ($seg['dashLen'] > 0): ?>
                    <circle
                      cx="70"
                      cy="70"
                      r="<?= $donutRadius ?>"
                      fill="none"
                      stroke="<?= e($seg['color']) ?>"
                      stroke-width="22"
                      stroke-dasharray="<?= number_format($seg['dashLen'], 2, '.', '') ?> <?= number_format($donutCircumference, 2, '.', '') ?>"
                      stroke-dashoffset="-<?= number_format($seg['dashOffset'], 2, '.', '') ?>"
                    />
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php endif; ?>
            </svg>
            <div class="omah-donut-center">
              <span class="text-[11px] font-semibold text-[#6E594E]">Rp</span>
              <span class="font-display text-sm font-extrabold text-[#472F26] tabular-nums leading-tight">
                <?= e(number_format($financial['totalRevenue'], 0, ',', '.')) ?>
              </span>
              <span class="text-[11px] text-[#6E594E]">Total</span>
            </div>
          </div>

          <!-- Legend List -->
          <div class="w-full flex-1 space-y-2.5 text-xs">
            <?php foreach ($donutSegments as $seg): ?>
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: <?= e($seg['color']) ?>;"></span>
                  <span class="font-semibold text-[#472F26] truncate"><?= e($seg['service']) ?></span>
                </div>
                <div class="flex items-center gap-3 shrink-0 tabular-nums">
                  <span class="font-bold text-[#472F26]"><?= e(format_rupiah($seg['revenue'])) ?></span>
                  <span class="w-9 text-right text-[#6E594E]"><?= number_format($seg['sharePercent'], 0, ',', '.') ?>%</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Third Row: Detail Transaksi Terbaru (Left) & Evaluasi Pemasukan (Right) -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
      <!-- Detail Transaksi Terbaru -->
      <div class="lg:col-span-7 rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <?= lucide_icon('clipboard-list', 'h-5 w-5 text-[#472F26]') ?>
            <h2 class="font-display text-base font-bold text-[#472F26]">
              Detail Transaksi Terbaru
            </h2>
          </div>
          <a
            href="<?= e(app_url('/admin/orders')) ?>"
            class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-[#E7DDC7] bg-[#FAF5E4] px-3 py-1.5 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]"
          >
            <span>Lihat Semua</span>
            <?= lucide_icon('arrow-right', 'h-3.5 w-3.5') ?>
          </a>
        </div>

        <?php if (count($recentTransactions) === 0): ?>
          <p class="py-6 text-center text-sm text-[#6E594E]">
            Belum ada transaksi pada periode ini.
          </p>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="border-b border-[#E7DDC7] text-xs font-bold text-[#6E594E]">
                  <th class="py-2.5 pr-3">Tanggal</th>
                  <th class="py-2.5 pr-3">Kode Pesanan</th>
                  <th class="py-2.5 pr-3">Layanan</th>
                  <th class="py-2.5 text-right">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[#E7DDC7]/70 text-xs sm:text-sm">
                <?php foreach ($recentTransactions as $tx): ?>
                  <tr class="hover:bg-[#FEF0B6]/25">
                    <td class="py-2.5 pr-3 text-[#6E594E] tabular-nums whitespace-nowrap">
                      <?= e(format_indonesian_date($tx['receivedDate'])) ?>
                    </td>
                    <td class="py-2.5 pr-3 font-mono font-semibold text-[#472F26] tabular-nums whitespace-nowrap">
                      <a
                        href="<?= e(app_url('/admin/orders/' . rawurlencode($tx['orderCode']))) ?>"
                        class="hover:underline"
                      >
                        <?= e($tx['orderCode']) ?>
                      </a>
                    </td>
                    <td class="py-2.5 pr-3 text-[#472F26]">
                      <?= e($tx['service']) ?>
                    </td>
                    <td class="py-2.5 text-right font-bold text-[#472F26] tabular-nums whitespace-nowrap">
                      <?= e(format_rupiah($tx['totalCost'])) ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Evaluasi Pemasukan -->
      <div class="lg:col-span-5 rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 space-y-3 flex flex-col justify-between">
        <div class="flex items-center gap-2">
          <?= lucide_icon('lightbulb', 'h-5 w-5 text-[#472F26]') ?>
          <h2 class="font-display text-base font-bold text-[#472F26]">
            Evaluasi Pemasukan
          </h2>
        </div>

        <div class="omah-sage-card rounded-2xl border p-4 flex items-center justify-between gap-4 flex-1">
          <div class="space-y-1">
            <p class="text-sm font-bold text-[#472F26] leading-snug">
              <?= e($evalTitle) ?>
            </p>
            <p class="text-xs text-[#6E594E] leading-relaxed">
              <?= e($evalDesc) ?>
            </p>
          </div>

          <!-- Decorative Growth Bars Illustration -->
          <svg width="64" height="52" viewBox="0 0 64 52" fill="none" class="shrink-0" aria-hidden="true">
            <rect x="6" y="34" width="8" height="14" rx="2" fill="#9EC0D6" />
            <rect x="19" y="28" width="8" height="20" rx="2" fill="#4A7A99" />
            <rect x="32" y="21" width="8" height="27" rx="2" fill="#46609A" />
            <rect x="45" y="13" width="8" height="35" rx="2" fill="#1F2D4D" />
            <path d="M8 26 L24 20 L38 14 L54 4" stroke="#1F2D4D" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M47 4 H54 V11" stroke="#1F2D4D" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>
      </div>
    </div>
  </section>

  <!-- SECTION 2: LAPORAN OPERASIONAL -->
  <section aria-label="Laporan Operasional" class="space-y-4 pt-2 border-t border-[#E7DDC7]">
    <div class="flex items-start gap-3">
      <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FAF5E4] border border-[#E7DDC7] text-[#472F26]">
        <?= lucide_icon('clipboard-list', 'h-5 w-5') ?>
      </span>
      <div>
        <h2 class="font-display text-xl font-bold text-[#472F26]">
          Laporan Operasional
        </h2>
        <p class="text-sm text-[#6E594E]">
          Ringkasan riwayat dan status pesanan berdasarkan catatan aktual Omah Laundry
        </p>
      </div>
    </div>

    <!-- Date Range Filter -->
    <form method="get" action="<?= e(app_url('/admin/reports')) ?>" id="reports-filter-form" class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 flex flex-wrap items-end gap-4">
      <input type="hidden" name="period" value="<?= e($periodParam) ?>" />
      <?php if ($periodParam === 'custom'): ?>
        <input type="hidden" name="finStart" value="<?= e($rangeMeta['curStart']) ?>" />
        <input type="hidden" name="finEnd" value="<?= e($rangeMeta['curEnd']) ?>" />
      <?php endif; ?>

      <div>
        <label for="report-start" class="block text-xs font-bold text-[#472F26]">
          Dari Tanggal Masuk
        </label>
        <div class="relative mt-1.5">
          <?= lucide_icon('calendar', 'pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7B695E]') ?>
          <input
            id="report-start"
            name="startDate"
            type="date"
            value="<?= e($opStart) ?>"
            class="min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] py-2 pl-9 pr-3 text-sm text-[#472F26]"
          />
        </div>
      </div>

      <div>
        <label for="report-end" class="block text-xs font-bold text-[#472F26]">
          Sampai Tanggal Masuk
        </label>
        <div class="relative mt-1.5">
          <?= lucide_icon('calendar', 'pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7B695E]') ?>
          <input
            id="report-end"
            name="endDate"
            type="date"
            value="<?= e($opEnd) ?>"
            class="min-h-[44px] rounded-xl border border-[#E7DDC7] bg-[#FFFDF7] py-2 pl-9 pr-3 text-sm text-[#472F26]"
          />
        </div>
      </div>

      <?php if ($opStart !== '' || $opEnd !== ''): ?>
        <a
          href="<?= e(app_url('/admin/reports') . '?period=' . urlencode($periodParam)) ?>"
          class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-xl border border-[#E7DDC7] bg-[#FEF0B6] px-4 py-2 text-xs font-bold text-[#472F26]"
        >
          <?= lucide_icon('rotate-ccw', 'h-3.5 w-3.5') ?>
          <span>Reset Filter</span>
        </a>
      <?php endif; ?>
    </form>

    <!-- Operational Summary Counts -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <div class="rounded-2xl border border-[#A2BDCD] bg-[#BBD3E0] p-5">
        <p class="text-xs font-bold text-[#472F26]/80">Total Pesanan</p>
        <p class="mt-1 font-display text-3xl font-extrabold text-[#472F26] tabular-nums">
          <?= (int) $opStats['total'] ?>
        </p>
      </div>
      <div class="rounded-2xl border border-[#A2BDCD] bg-[#BBD3E0] p-5">
        <p class="text-xs font-bold text-[#472F26]/80">Dalam Proses</p>
        <p class="mt-1 font-display text-3xl font-extrabold text-[#472F26] tabular-nums">
          <?= (int) $opStats['inProgress'] ?>
        </p>
      </div>
      <div class="rounded-2xl border border-[#A2BDCD] bg-[#BBD3E0] p-5">
        <p class="text-xs font-bold text-[#472F26]/80">Pesanan Selesai</p>
        <p class="mt-1 font-display text-3xl font-extrabold text-[#472F26] tabular-nums">
          <?= (int) $opStats['completed'] ?>
        </p>
      </div>
      <div class="rounded-2xl border border-[#A2BDCD] bg-[#BBD3E0] p-5">
        <p class="text-xs font-bold text-[#472F26]/80">Ada Kendala</p>
        <p class="mt-1 font-display text-3xl font-extrabold text-[#472F26] tabular-nums">
          <?= (int) $opStats['hasIssue'] ?>
        </p>
      </div>
    </div>

    <!-- Order History Table -->
    <div class="rounded-3xl border border-[#E7DDC7] bg-[#FFFDF7] p-5 sm:p-6">
      <h3 class="font-display text-base font-bold text-[#472F26] pb-3 border-b border-[#E7DDC7]">
        Riwayat Pesanan (<?= count($operationalOrders) ?>)
      </h3>

      <?php if (count($operationalOrders) === 0): ?>
        <p class="py-8 text-center text-sm text-[#6E594E]">
          Tidak ada pesanan pada rentang tanggal yang dipilih.
        </p>
      <?php else: ?>
        <div class="overflow-x-auto mt-2">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-[#E7DDC7] text-xs font-bold text-[#6E594E]">
                <th class="py-3 pr-4">Kode</th>
                <th class="py-3 pr-4">Pelanggan</th>
                <th class="py-3 pr-4">Layanan</th>
                <th class="py-3 pr-4">Tgl Masuk</th>
                <th class="py-3 pr-4">Estimasi</th>
                <th class="py-3 pr-4">Status</th>
                <th class="py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E7DDC7]/70 text-sm">
              <?php foreach ($operationalOrders as $order): ?>
                <tr class="hover:bg-[#FEF0B6]/25">
                  <td class="py-3 pr-4 font-mono font-semibold text-[#472F26] tabular-nums whitespace-nowrap">
                    <?= e($order['orderCode']) ?>
                  </td>
                  <td class="py-3 pr-4 font-semibold text-[#472F26]">
                    <?= e($order['customerName']) ?>
                  </td>
                  <td class="py-3 pr-4 text-[#6E594E]">
                    <?= e($order['service']) ?> (<?= e(format_quantity($order['quantity'])) ?> <?= e($order['unit']) ?>)
                  </td>
                  <td class="py-3 pr-4 text-[#6E594E] tabular-nums whitespace-nowrap">
                    <?= e(format_indonesian_date($order['receivedDate'])) ?>
                  </td>
                  <td class="py-3 pr-4 text-[#472F26] tabular-nums whitespace-nowrap">
                    <?= e(format_indonesian_date($order['estimatedDate'])) ?>
                  </td>
                  <td class="py-3 pr-4">
                    <?= render_status_badge($order['statusStage'], $order['issueNote'] !== '', true) ?>
                  </td>
                  <td class="py-3 text-right">
                    <a
                      href="<?= e(app_url('/admin/orders/' . rawurlencode($order['orderCode']))) ?>"
                      class="inline-block cursor-pointer rounded-lg border border-[#E7DDC7] bg-[#FFFDF7] px-3 py-1.5 text-xs font-bold text-[#472F26] hover:bg-[#FEF0B6]"
                    >
                      Detail
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php
render_staff_shell_end();
render_layout_foot();
