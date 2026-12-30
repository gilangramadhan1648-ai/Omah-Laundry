<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/repository.php';

header('Content-Type: application/json; charset=utf-8');

$rawCode = (string) ($_GET['code'] ?? '');
$code = normalize_order_code($rawCode);

if ($code === '' || !is_valid_order_code_format($code)) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Format kode pesanan tidak valid. Gunakan format seperti OMH-202612-101.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $order = find_order_by_code($code);
    if (!$order) {
        http_response_code(404);
        echo json_encode([
            'error' => "Pesanan dengan kode {$code} tidak ditemukan. Periksa kembali kode pesanan Anda.",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $settings = get_business_settings();
    echo json_encode([
        'orderCode' => $order['orderCode'],
        'customerInitials' => mask_customer_name($order['customerName']),
        'service' => $order['service'],
        'quantity' => $order['quantity'],
        'unit' => $order['unit'],
        'subtotalCost' => $order['subtotalCost'],
        'pickupMethod' => $order['pickupMethod'],
        'deliveryDistanceKm' => $order['deliveryDistanceKm'],
        'shippingFee' => $order['shippingFee'],
        'totalCost' => $order['totalCost'],
        'paymentMethod' => $order['paymentMethod'],
        'paymentStatus' => $order['paymentStatus'],
        'receivedDate' => $order['receivedDate'],
        'estimatedDate' => $order['estimatedDate'],
        'statusStage' => $order['statusStage'],
        'notes' => $order['notes'],
        'issueNote' => $order['issueNote'],
        'issueUpdatedAt' => $order['issueUpdatedAt'],
        'stageHistory' => $order['stageHistory'],
        'whatsappNumber' => $settings['whatsappNumber'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Tidak dapat memeriksa status pesanan saat ini. Coba beberapa saat lagi.',
    ], JSON_UNESCAPED_UNICODE);
}
