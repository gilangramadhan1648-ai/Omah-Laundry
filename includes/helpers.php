<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

const LAUNDRY_STAGES = [
    [
        'key' => 'diterima',
        'label' => 'Pakaian Diterima',
        'shortLabel' => 'Diterima',
        'description' => 'Cucian telah dicatat dan diperiksa di kasir.',
    ],
    [
        'key' => 'dicuci',
        'label' => 'Dicuci',
        'shortLabel' => 'Dicuci',
        'description' => 'Cucian sedang dalam proses pencucian higienis.',
    ],
    [
        'key' => 'dikeringkan',
        'label' => 'Dikeringkan',
        'shortLabel' => 'Dikeringkan',
        'description' => 'Cucian sedang dikeringkan dengan suhu terjaga.',
    ],
    [
        'key' => 'disetrika',
        'label' => 'Disetrika',
        'shortLabel' => 'Disetrika',
        'description' => 'Cucian sedang disetrika agar rapi dan wangi.',
    ],
    [
        'key' => 'dikemas',
        'label' => 'Dikemas',
        'shortLabel' => 'Dikemas',
        'description' => 'Cucian telah dilipat dan dikemas rapi.',
    ],
    [
        'key' => 'siap',
        'label' => 'Siap Diambil atau Diantar',
        'shortLabel' => 'Siap Diambil',
        'description' => 'Cucian sudah siap diambil di outlet atau diantar.',
    ],
    [
        'key' => 'selesai',
        'label' => 'Selesai',
        'shortLabel' => 'Selesai',
        'description' => 'Pesanan telah diterima pelanggan dan selesai.',
    ],
];

const LAUNDRY_SERVICES = [
    'Reguler' => [
        'key' => 'Reguler',
        'label' => 'Reguler',
        'unit' => 'kg',
        'pricePerUnit' => 12000,
        'defaultDays' => 2,
        'description' => 'Cuci komplit harian dengan estimasi selesai 2 hari.',
    ],
    'Kilat' => [
        'key' => 'Kilat',
        'label' => 'Kilat',
        'unit' => 'kg',
        'pricePerUnit' => 20000,
        'defaultDays' => 1,
        'description' => 'Layanan prioritas selesai lebih cepat dalam 1 hari.',
    ],
    'Satuan' => [
        'key' => 'Satuan',
        'label' => 'Satuan',
        'unit' => 'pcs',
        'pricePerUnit' => 15000,
        'defaultDays' => 2,
        'description' => 'Perawatan khusus per potong pakaian seperti jas atau gaun.',
    ],
    'Treatment' => [
        'key' => 'Treatment',
        'label' => 'Treatment',
        'unit' => 'pcs',
        'pricePerUnit' => 35000,
        'defaultDays' => 3,
        'description' => 'Penanganan noda membandel atau bahan sensitif.',
    ],
];

const EMPLOYEE_IRON_STAGES = ['dikeringkan', 'disetrika', 'dikemas'];

const PICKUP_METHODS = [
    'ambil_sendiri' => 'Ambil Sendiri',
    'diantar' => 'Diantar',
];

const PAYMENT_METHODS = [
    'tunai' => 'Tunai',
    'qris' => 'QRIS',
];

const PAYMENT_STATUSES = [
    'belum_dibayar' => 'Belum Dibayar',
    'lunas' => 'Lunas',
];

const DELIVERY_FREE_KM = 5.0;
const DELIVERY_FEE_PER_EXTRA_KM = 2000;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $appRoot = realpath(dirname(__DIR__));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;

    if ($appRoot && $docRoot) {
        $appRootNorm = str_replace('\\', '/', $appRoot);
        $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        if ($docRootNorm !== '' && strpos($appRootNorm, $docRootNorm) === 0) {
            $rel = substr($appRootNorm, strlen($docRootNorm));
            $cached = $rel === '' ? '' : '/' . ltrim($rel, '/');
            $cached = rtrim($cached, '/');
            return $cached;
        }
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = dirname($scriptName);
    if (substr($dir, -4) === '/api') {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    $cached = ($dir === '' || $dir === '.' || $dir === '\\') ? '' : $dir;
    return $cached;
}

function app_url(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    $base = base_path();
    return $base . $path;
}

function asset_url(string $path): string
{
    $clean = '/' . ltrim($path, '/');
    return app_url($clean);
}

function redirect_to(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

function normalize_order_code(string $raw): string
{
    return strtoupper(trim($raw));
}

function is_valid_order_code_format(string $raw): bool
{
    $normalized = normalize_order_code($raw);
    return (bool) preg_match('/^OMH-\d{6}-\d{3,}$/', $normalized);
}

function is_valid_stage_key(string $stageKey): bool
{
    foreach (LAUNDRY_STAGES as $stage) {
        if ($stage['key'] === $stageKey) {
            return true;
        }
    }
    return false;
}

function is_valid_service_key(string $serviceKey): bool
{
    return array_key_exists($serviceKey, LAUNDRY_SERVICES);
}

function get_stage_index(string $stageKey): int
{
    foreach (LAUNDRY_STAGES as $idx => $stage) {
        if ($stage['key'] === $stageKey) {
            return $idx;
        }
    }
    return 0;
}

function get_stage_label(string $stageKey): string
{
    foreach (LAUNDRY_STAGES as $stage) {
        if ($stage['key'] === $stageKey) {
            return $stage['label'];
        }
    }
    return $stageKey;
}

function get_stage_short_label(string $stageKey): string
{
    foreach (LAUNDRY_STAGES as $stage) {
        if ($stage['key'] === $stageKey) {
            return $stage['shortLabel'];
        }
    }
    return $stageKey;
}

function is_employee_allowed_stage(string $stageKey): bool
{
    return in_array($stageKey, EMPLOYEE_IRON_STAGES, true);
}

function calculate_order_total(string $service, float $quantity): int
{
    if (!isset(LAUNDRY_SERVICES[$service]) || !is_finite($quantity) || $quantity <= 0) {
        return 0;
    }
    return (int) round(LAUNDRY_SERVICES[$service]['pricePerUnit'] * $quantity);
}

function is_valid_pickup_method(string $method): bool
{
    return array_key_exists($method, PICKUP_METHODS);
}

function is_valid_payment_method(string $method): bool
{
    return array_key_exists($method, PAYMENT_METHODS);
}

function is_valid_payment_status(string $status): bool
{
    return array_key_exists($status, PAYMENT_STATUSES);
}

function get_pickup_method_label(string $method): string
{
    return PICKUP_METHODS[$method] ?? 'Ambil Sendiri';
}

function get_payment_method_label(string $method): string
{
    return PAYMENT_METHODS[$method] ?? 'Tunai';
}

function get_payment_status_label(string $status): string
{
    return PAYMENT_STATUSES[$status] ?? 'Belum Dibayar';
}

function calculate_shipping_fee(string $pickupMethod, float $distanceKm): int
{
    if ($pickupMethod !== 'diantar' || !is_finite($distanceKm) || $distanceKm <= DELIVERY_FREE_KM) {
        return 0;
    }
    $extraKm = round($distanceKm - DELIVERY_FREE_KM, 6);
    if ($extraKm <= 0) {
        return 0;
    }
    return (int) ceil($extraKm) * DELIVERY_FEE_PER_EXTRA_KM;
}

function calculate_grand_total(string $service, float $quantity, string $pickupMethod, float $distanceKm): int
{
    return calculate_order_total($service, $quantity) + calculate_shipping_fee($pickupMethod, $distanceKm);
}

function generate_order_code(string $dateStr, array $existingCodes): string
{
    if (preg_match('/^(\d{4})-(\d{2})/', $dateStr, $m)) {
        $ym = $m[1] . $m[2];
    } else {
        $ym = date('Ym');
    }
    $prefix = 'OMH-' . $ym . '-';
    $maxSeq = 0;

    foreach ($existingCodes as $code) {
        $normalized = normalize_order_code((string) $code);
        if (strpos($normalized, $prefix) === 0) {
            $seqPart = (int) substr($normalized, strlen($prefix));
            if ($seqPart > $maxSeq) {
                $maxSeq = $seqPart;
            }
        }
    }

    $nextSeq = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    return $prefix . $nextSeq;
}

function compute_order_stats(array $orders): array
{
    $total = 0;
    $inProgress = 0;
    $completed = 0;
    $hasIssue = 0;

    foreach ($orders as $order) {
        $total++;
        if (($order['statusStage'] ?? '') === 'selesai') {
            $completed++;
        } else {
            $inProgress++;
        }
        $issueNote = trim((string) ($order['issueNote'] ?? ''));
        if ($issueNote !== '' && ($order['statusStage'] ?? '') !== 'selesai') {
            $hasIssue++;
        }
    }

    return [
        'total' => $total,
        'inProgress' => $inProgress,
        'completed' => $completed,
        'hasIssue' => $hasIssue,
    ];
}

function format_rupiah_compact(int|float $amount): string
{
    $val = (float) $amount;
    if ($val >= 1000000) {
        $jt = $val / 1000000;
        $formatted = fmod($jt, 1.0) === 0.0
            ? number_format($jt, 0, ',', '.')
            : rtrim(rtrim(number_format($jt, 1, ',', '.'), '0'), ',');
        return 'Rp' . $formatted . 'jt';
    }
    if ($val >= 1000) {
        return 'Rp' . number_format(round($val / 1000), 0, ',', '.') . 'k';
    }
    return 'Rp' . number_format((int) round($val), 0, ',', '.');
}

function format_indonesian_short_day_date(string $isoDate): string
{
    $ts = strtotime($isoDate);
    if ($ts === false) {
        return $isoDate;
    }
    $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $w = (int) date('w', $ts);
    $d = (int) date('j', $ts);
    $m = (int) date('n', $ts);
    return ($days[$w] ?? '') . ', ' . $d . ' ' . ($months[$m] ?? '');
}

/**
 * Resolve current and previous date ranges for 'weekly', 'monthly', or 'custom' periods.
 */
function resolve_report_period_ranges(string $period, string $startDate, string $endDate): array
{
    $today = date('Y-m-d');

    if ($period === 'monthly') {
        $curStart = date('Y-m-01');
        $curEnd = date('Y-m-t');
        $prevStart = date('Y-m-01', strtotime('-1 month', strtotime($curStart)));
        $prevEnd = date('Y-m-t', strtotime($prevStart));
        return [
            'period' => 'monthly',
            'label' => 'bulan',
            'comparisonLabel' => 'dibanding bulan lalu',
            'vsLabel' => 'vs bulan sebelumnya',
            'curStart' => $curStart,
            'curEnd' => $curEnd,
            'prevStart' => $prevStart,
            'prevEnd' => $prevEnd,
        ];
    }

    if ($period === 'custom' && ($startDate !== '' || $endDate !== '')) {
        $curStart = $startDate !== '' ? $startDate : $endDate;
        $curEnd = $endDate !== '' ? $endDate : $startDate;
        if ($curStart > $curEnd) {
            [$curStart, $curEnd] = [$curEnd, $curStart];
        }
        $diffDays = (int) round((strtotime($curEnd) - strtotime($curStart)) / 86400) + 1;
        $prevEnd = add_days_to_iso_date($curStart, -1);
        $prevStart = add_days_to_iso_date($prevEnd, -($diffDays - 1));
        return [
            'period' => 'custom',
            'label' => 'periode',
            'comparisonLabel' => 'dibanding periode lalu',
            'vsLabel' => 'vs periode sebelumnya',
            'curStart' => $curStart,
            'curEnd' => $curEnd,
            'prevStart' => $prevStart,
            'prevEnd' => $prevEnd,
        ];
    }

    // Default: weekly (last 7 days including today)
    $curEnd = $today;
    $curStart = add_days_to_iso_date($curEnd, -6);
    $prevEnd = add_days_to_iso_date($curStart, -1);
    $prevStart = add_days_to_iso_date($prevEnd, -6);
    return [
        'period' => 'weekly',
        'label' => 'minggu',
        'comparisonLabel' => 'dibanding minggu lalu',
        'vsLabel' => 'vs minggu sebelumnya',
        'curStart' => $curStart,
        'curEnd' => $curEnd,
        'prevStart' => $prevStart,
        'prevEnd' => $prevEnd,
    ];
}

/**
 * Compute financial metrics, daily income series, service revenue breakdown,
 * and period-over-period comparisons for the admin reports page.
 */
function compute_financial_report(array $orders, array $previousOrders = [], ?array $rangeMeta = null): array
{
    $totalRevenue = 0;
    $completedRevenue = 0;
    $pendingRevenue = 0;
    $issueRevenue = 0;
    $issueCount = 0;
    $totalOrders = count($orders);

    $dailyMap = [];
    $serviceStats = [];
    foreach (array_keys(LAUNDRY_SERVICES) as $svcKey) {
        $serviceStats[$svcKey] = [
            'service' => $svcKey,
            'unit' => LAUNDRY_SERVICES[$svcKey]['unit'],
            'count' => 0,
            'quantity' => 0.0,
            'revenue' => 0,
            'completedRevenue' => 0,
            'sharePercent' => 0.0,
        ];
    }

    foreach ($orders as $order) {
        $cost = (int) ($order['totalCost'] ?? 0);
        $stage = (string) ($order['statusStage'] ?? '');
        $isCompleted = $stage === 'selesai';
        $hasIssue = trim((string) ($order['issueNote'] ?? '')) !== '' && !$isCompleted;
        $receivedDate = (string) ($order['receivedDate'] ?? '');
        $svc = (string) ($order['service'] ?? '');
        $qty = (float) ($order['quantity'] ?? 0);

        $totalRevenue += $cost;
        if ($isCompleted) {
            $completedRevenue += $cost;
        } else {
            $pendingRevenue += $cost;
        }
        if ($hasIssue) {
            $issueRevenue += $cost;
            $issueCount++;
        }

        if ($receivedDate !== '') {
            if (!isset($dailyMap[$receivedDate])) {
                $dailyMap[$receivedDate] = [
                    'date' => $receivedDate,
                    'totalRevenue' => 0,
                    'completedRevenue' => 0,
                    'pendingRevenue' => 0,
                    'orderCount' => 0,
                ];
            }
            $dailyMap[$receivedDate]['totalRevenue'] += $cost;
            if ($isCompleted) {
                $dailyMap[$receivedDate]['completedRevenue'] += $cost;
            } else {
                $dailyMap[$receivedDate]['pendingRevenue'] += $cost;
            }
            $dailyMap[$receivedDate]['orderCount']++;
        }

        if (!isset($serviceStats[$svc])) {
            $serviceStats[$svc] = [
                'service' => $svc,
                'unit' => (string) ($order['unit'] ?? 'kg'),
                'count' => 0,
                'quantity' => 0.0,
                'revenue' => 0,
                'completedRevenue' => 0,
                'sharePercent' => 0.0,
            ];
        }
        $serviceStats[$svc]['count']++;
        $serviceStats[$svc]['quantity'] += $qty;
        $serviceStats[$svc]['revenue'] += $cost;
        if ($isCompleted) {
            $serviceStats[$svc]['completedRevenue'] += $cost;
        }
    }

    ksort($dailyMap);
    $dailySeries = array_values($dailyMap);

    $maxDailyRevenue = 0;
    $peakDay = null;
    foreach ($dailySeries as $day) {
        if ($day['totalRevenue'] > $maxDailyRevenue) {
            $maxDailyRevenue = $day['totalRevenue'];
            $peakDay = $day;
        }
    }

    $topService = null;
    foreach ($serviceStats as &$svcItem) {
        $svcItem['sharePercent'] = $totalRevenue > 0
            ? round(($svcItem['revenue'] / $totalRevenue) * 100, 1)
            : 0.0;
        if ($svcItem['revenue'] > 0 && ($topService === null || $svcItem['revenue'] > $topService['revenue'])) {
            $topService = $svcItem;
        }
    }
    unset($svcItem);

    $averageOrderValue = $totalOrders > 0 ? (int) round($totalRevenue / $totalOrders) : 0;
    $realizationRate = $totalRevenue > 0 ? round(($completedRevenue / $totalRevenue) * 100, 1) : 0.0;
    $activeDays = count($dailySeries);
    $averageDailyRevenue = $activeDays > 0 ? (int) round($totalRevenue / $activeDays) : 0;

    // Fill 7-day continuous series when weekly period is active so chart always shows 7 days
    if ($rangeMeta !== null && ($rangeMeta['period'] ?? '') === 'weekly') {
        $filledSeries = [];
        for ($i = 0; $i < 7; $i++) {
            $d = add_days_to_iso_date($rangeMeta['curStart'], $i);
            $filledSeries[] = $dailyMap[$d] ?? [
                'date' => $d,
                'totalRevenue' => 0,
                'completedRevenue' => 0,
                'pendingRevenue' => 0,
                'orderCount' => 0,
            ];
        }
        $dailySeries = $filledSeries;
        $averageDailyRevenue = (int) round($totalRevenue / 7);
    }

    // Previous period comparison
    $prevTotalRevenue = 0;
    $prevDaysMap = [];
    foreach ($previousOrders as $po) {
        $prevCost = (int) ($po['totalCost'] ?? 0);
        $prevTotalRevenue += $prevCost;
        $pd = (string) ($po['receivedDate'] ?? '');
        if ($pd !== '') {
            $prevDaysMap[$pd] = true;
        }
    }
    $prevDaysCount = ($rangeMeta !== null && ($rangeMeta['period'] ?? '') === 'weekly')
        ? 7
        : max(1, count($prevDaysMap));
    $prevAvgDaily = $prevTotalRevenue > 0 ? (int) round($prevTotalRevenue / $prevDaysCount) : 0;

    $revenueDeltaPct = null;
    if ($prevTotalRevenue > 0) {
        $revenueDeltaPct = round((($totalRevenue - $prevTotalRevenue) / $prevTotalRevenue) * 100, 1);
    } elseif ($totalRevenue > 0) {
        $revenueDeltaPct = 100.0;
    }

    $avgDailyDeltaPct = null;
    if ($prevAvgDaily > 0) {
        $avgDailyDeltaPct = round((($averageDailyRevenue - $prevAvgDaily) / $prevAvgDaily) * 100, 1);
    } elseif ($averageDailyRevenue > 0) {
        $avgDailyDeltaPct = 100.0;
    }

    return [
        'totalRevenue' => $totalRevenue,
        'completedRevenue' => $completedRevenue,
        'pendingRevenue' => $pendingRevenue,
        'issueRevenue' => $issueRevenue,
        'issueCount' => $issueCount,
        'totalOrders' => $totalOrders,
        'averageOrderValue' => $averageOrderValue,
        'realizationRate' => $realizationRate,
        'activeDays' => $activeDays,
        'averageDailyRevenue' => $averageDailyRevenue,
        'previousTotalRevenue' => $prevTotalRevenue,
        'revenueDeltaPct' => $revenueDeltaPct,
        'avgDailyDeltaPct' => $avgDailyDeltaPct,
        'dailySeries' => $dailySeries,
        'maxDailyRevenue' => $maxDailyRevenue,
        'peakDay' => $peakDay,
        'serviceBreakdown' => array_values($serviceStats),
        'topService' => $topService,
    ];
}

function build_timeline_steps(string $currentStage, array $stageHistory): array
{
    $currentIdx = get_stage_index($currentStage);
    $historyMap = [];
    foreach ($stageHistory as $entry) {
        if (isset($entry['stage'], $entry['timestamp'])) {
            $historyMap[$entry['stage']] = $entry['timestamp'];
        }
    }

    $steps = [];
    foreach (LAUNDRY_STAGES as $idx => $stage) {
        $state = 'upcoming';
        if ($currentStage === 'selesai') {
            $state = 'completed';
        } elseif ($idx < $currentIdx) {
            $state = 'completed';
        } elseif ($idx === $currentIdx) {
            $state = 'current';
        }

        $steps[] = [
            'key' => $stage['key'],
            'label' => $stage['label'],
            'description' => $stage['description'],
            'state' => $state,
            'timestamp' => $historyMap[$stage['key']] ?? null,
        ];
    }
    return $steps;
}

function mask_customer_name(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts || count($parts) === 0) {
        return 'Pelanggan';
    }
    if (count($parts) === 1) {
        return $parts[0];
    }
    $first = $parts[0];
    $rest = [];
    foreach (array_slice($parts, 1) as $p) {
        $rest[] = strtoupper(mb_substr($p, 0, 1)) . '.';
    }
    return $first . ' ' . implode(' ', $rest);
}

function normalize_whatsapp_number(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '6281234567890';
    }
    if ($digits[0] === '0') {
        return '62' . substr($digits, 1);
    }
    if (strpos($digits, '62') === 0) {
        return $digits;
    }
    return '62' . $digits;
}

function build_whatsapp_url(string $phone, ?string $orderCode = null): string
{
    $normalized = normalize_whatsapp_number($phone);
    $message = $orderCode
        ? 'Halo Admin Omah Laundry, saya ingin menanyakan status pesanan dengan kode ' . normalize_order_code($orderCode) . '.'
        : 'Halo Admin Omah Laundry, saya ingin menanyakan informasi layanan laundry.';
    return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
}

function build_payment_proof_whatsapp_url(string $phone, string $orderCode): string
{
    $normalized = normalize_whatsapp_number($phone);
    $code = normalize_order_code($orderCode);
    $message = 'Halo Admin Omah Laundry, saya ingin mengirim bukti pembayaran untuk pesanan dengan kode ' . $code . '.';
    return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
}

function format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_quantity(int|float|string $qty): string
{
    $num = (float) $qty;
    if (floor($num) == $num) {
        return (string) (int) $num;
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
}

function format_indonesian_date(?string $isoDate, bool $longMonth = false): string
{
    if (!$isoDate) {
        return '-';
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $isoDate, $m)) {
        return $isoDate;
    }
    $monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $monthsLong = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $year = $m[1];
    $monthIdx = (int) $m[2] - 1;
    $day = (int) $m[3];
    $monthName = $longMonth
        ? ($monthsLong[$monthIdx] ?? $m[2])
        : ($monthsShort[$monthIdx] ?? $m[2]);
    return "{$day} {$monthName} {$year}";
}

function format_indonesian_datetime(?string $isoTimestamp): string
{
    if (!$isoTimestamp) {
        return '';
    }
    $ts = strtotime($isoTimestamp);
    if ($ts === false) {
        return $isoTimestamp;
    }
    $monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $day = (int) date('j', $ts);
    $month = $monthsShort[(int) date('n', $ts) - 1] ?? '';
    $year = date('Y', $ts);
    $hours = date('H', $ts);
    $mins = date('i', $ts);
    return "{$day} {$month} {$year}, {$hours}.{$mins}";
}

function add_days_to_iso_date(string $isoDate, int $days): string
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $isoDate)) {
        $isoDate = date('Y-m-d');
    }
    $dt = new DateTimeImmutable($isoDate . ' 00:00:00', new DateTimeZone('UTC'));
    return $dt->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

function filter_orders_list(array $orders, array $options): array
{
    $q = mb_strtolower(trim((string) ($options['search'] ?? '')));
    $status = (string) ($options['status'] ?? 'all');
    $startDate = trim((string) ($options['startDate'] ?? ''));
    $endDate = trim((string) ($options['endDate'] ?? ''));

    return array_values(array_filter($orders, function (array $order) use ($q, $status, $startDate, $endDate): bool {
        if ($q !== '') {
            $matchCode = mb_strpos(mb_strtolower($order['orderCode']), $q) !== false;
            $matchCust = mb_strpos(mb_strtolower($order['customerName']), $q) !== false;
            $matchSvc = mb_strpos(mb_strtolower($order['service']), $q) !== false;
            if (!$matchCode && !$matchCust && !$matchSvc) {
                return false;
            }
        }

        if ($status === 'issue') {
            if (trim((string) ($order['issueNote'] ?? '')) === '') {
                return false;
            }
        } elseif ($status !== 'all') {
            if (($order['statusStage'] ?? '') !== $status) {
                return false;
            }
        }

        if ($startDate !== '' && ($order['receivedDate'] ?? '') < $startDate) {
            return false;
        }
        if ($endDate !== '' && ($order['receivedDate'] ?? '') > $endDate) {
            return false;
        }

        return true;
    }));
}

function set_flash(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function get_flash(string $key): string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return '';
    }
    $msg = (string) $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $msg;
}
