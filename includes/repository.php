<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

function map_safe_user(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'username' => (string) $row['username'],
        'email' => (string) $row['email'],
        'role' => (string) $row['role'],
        'isActive' => ((int) $row['is_active']) === 1,
        'createdAt' => (string) $row['created_at'],
    ];
}

function get_business_settings(): array
{
    $defaults = [
        'businessName' => 'Omah Laundry',
        'whatsappNumber' => '6283856081527',
        'businessAddress' => '[Alamat lengkap outlet — Sukoharjo, Jawa Tengah]',
        'businessHours' => '[Jam buka outlet — contoh: Setiap hari, 07.00–21.00 WIB]',
    ];

    try {
        $pdo = get_db();
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM settings');
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = $r['setting_value'];
        }
        return [
            'businessName' => $map['business_name'] ?? $defaults['businessName'],
            'whatsappNumber' => $map['whatsapp_number'] ?? $defaults['whatsappNumber'],
            'businessAddress' => $map['business_address'] ?? $defaults['businessAddress'],
            'businessHours' => $map['business_hours'] ?? $defaults['businessHours'],
        ];
    } catch (Throwable $e) {
        return $defaults;
    }
}

function update_business_settings(array $input): array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    $mapping = [
        'businessName' => 'business_name',
        'whatsappNumber' => 'whatsapp_number',
        'businessAddress' => 'business_address',
        'businessHours' => 'business_hours',
    ];

    foreach ($mapping as $field => $dbKey) {
        if (isset($input[$field]) && is_string($input[$field]) && trim($input[$field]) !== '') {
            $stmt->execute([$dbKey, trim($input[$field])]);
        }
    }

    return get_business_settings();
}

function get_public_outlet_stats(): array
{
    try {
        $pdo = get_db();
        $completedStmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt
             FROM orders
             WHERE status_stage = 'selesai'
               AND YEAR(updated_at) = YEAR(CURDATE())
               AND MONTH(updated_at) = MONTH(CURDATE())"
        );
        $completedStmt->execute();
        $completedRow = $completedStmt->fetch();

        $custStmt = $pdo->query('SELECT COUNT(*) AS cnt FROM customers');
        $custRow = $custStmt->fetch();

        return [
            'completedThisMonth' => (int) ($completedRow['cnt'] ?? 0),
            'totalCustomers' => (int) ($custRow['cnt'] ?? 0),
            'connected' => true,
        ];
    } catch (Throwable $e) {
        return [
            'completedThisMonth' => null,
            'totalCustomers' => null,
            'connected' => false,
        ];
    }
}

function count_admins(): int
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'admin' AND is_active = 1");
    $row = $stmt->fetch();
    return (int) ($row['cnt'] ?? 0);
}

function list_users(): array
{
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT id, name, username, email, password_hash, role, is_active, created_at FROM users ORDER BY id ASC'
    );
    return array_map('map_safe_user', $stmt->fetchAll());
}

function find_user_by_identifier(string $identifier): ?array
{
    $pdo = get_db();
    $norm = mb_strtolower(trim($identifier));
    $stmt = $pdo->prepare(
        'SELECT id, name, username, email, password_hash, role, is_active, created_at
         FROM users
         WHERE LOWER(username) = ? OR LOWER(email) = ?
         LIMIT 1'
    );
    $stmt->execute([$norm, $norm]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_user_by_id(int $id): ?array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, name, username, email, password_hash, role, is_active, created_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function create_user_record(array $params): array
{
    $pdo = get_db();
    $hash = password_hash($params['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, username, email, password_hash, role, is_active, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $params['name'],
        mb_strtolower($params['username']),
        mb_strtolower($params['email']),
        $hash,
        $params['role'],
        $params['isActive'] ? 1 : 0,
    ]);
    $id = (int) $pdo->lastInsertId();
    $row = find_user_by_id($id);
    if (!$row) {
        throw new RuntimeException('Gagal memuat akun yang baru dibuat.');
    }
    return map_safe_user($row);
}

function update_user_account(int $id, string $name, string $email, ?string $newPassword = null): array
{
    $pdo = get_db();
    if ($newPassword !== null && $newPassword !== '') {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?');
        $stmt->execute([$name, mb_strtolower($email), $hash, $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, mb_strtolower($email), $id]);
    }
    $row = find_user_by_id($id);
    if (!$row) {
        throw new RuntimeException('Akun tidak ditemukan setelah pembaruan.');
    }
    return map_safe_user($row);
}

function update_employee_record(int $id, array $params): array
{
    $pdo = get_db();
    if (!empty($params['password'])) {
        $hash = password_hash((string) $params['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'UPDATE users SET name = ?, username = ?, email = ?, role = ?, is_active = ?, password_hash = ? WHERE id = ?'
        );
        $stmt->execute([
            $params['name'],
            mb_strtolower($params['username']),
            mb_strtolower($params['email']),
            $params['role'],
            $params['isActive'] ? 1 : 0,
            $hash,
            $id,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE users SET name = ?, username = ?, email = ?, role = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([
            $params['name'],
            mb_strtolower($params['username']),
            mb_strtolower($params['email']),
            $params['role'],
            $params['isActive'] ? 1 : 0,
            $id,
        ]);
    }
    $row = find_user_by_id($id);
    if (!$row) {
        throw new RuntimeException('Akun karyawan tidak ditemukan.');
    }
    return map_safe_user($row);
}

function is_email_taken_by_other(string $email, int $excludeId): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id != ? LIMIT 1');
    $stmt->execute([mb_strtolower($email), $excludeId]);
    return (bool) $stmt->fetch();
}

function is_username_or_email_taken_by_other(string $username, string $email, int $excludeId): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id FROM users WHERE (LOWER(username) = ? OR LOWER(email) = ?) AND id != ? LIMIT 1'
    );
    $stmt->execute([mb_strtolower($username), mb_strtolower($email), $excludeId]);
    return (bool) $stmt->fetch();
}

function list_customers(string $search = ''): array
{
    $pdo = get_db();
    $q = mb_strtolower(trim($search));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare(
            'SELECT id, name, phone, address, created_at
             FROM customers
             WHERE LOWER(name) LIKE ? OR LOWER(phone) LIKE ? OR LOWER(address) LIKE ?
             ORDER BY id DESC'
        );
        $stmt->execute([$like, $like, $like]);
    } else {
        $stmt = $pdo->query('SELECT id, name, phone, address, created_at FROM customers ORDER BY id DESC');
    }

    return array_map(function (array $r): array {
        return [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'phone' => (string) $r['phone'],
            'address' => (string) $r['address'],
            'createdAt' => (string) $r['created_at'],
        ];
    }, $stmt->fetchAll());
}

function find_customer_by_id(int $id): ?array
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, phone, address, created_at FROM customers WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) {
        return null;
    }
    return [
        'id' => (int) $r['id'],
        'name' => (string) $r['name'],
        'phone' => (string) $r['phone'],
        'address' => (string) $r['address'],
        'createdAt' => (string) $r['created_at'],
    ];
}

function create_customer_record(string $name, string $phone, string $address): array
{
    $pdo = get_db();
    $stmt = $pdo->prepare('INSERT INTO customers (name, phone, address, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$name, $phone, $address]);
    $id = (int) $pdo->lastInsertId();
    $created = find_customer_by_id($id);
    if (!$created) {
        throw new RuntimeException('Gagal memuat pelanggan yang baru dibuat.');
    }
    return $created;
}

function update_customer_record(int $id, string $name, string $phone, string $address): ?array
{
    $pdo = get_db();
    $existing = find_customer_by_id($id);
    if (!$existing) {
        return null;
    }
    $stmt = $pdo->prepare('UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?');
    $stmt->execute([$name, $phone, $address, $id]);
    return find_customer_by_id($id);
}

function map_order_row(array $row): array
{
    $history = json_decode((string) $row['stage_history_json'], true);
    if (!is_array($history)) {
        $history = [];
    }

    $quantity = (float) $row['quantity'];
    $pricePerUnit = (int) $row['price_per_unit'];
    $subtotalCost = (int) round($quantity * $pricePerUnit);
    $pickupMethod = is_valid_pickup_method((string) ($row['pickup_method'] ?? ''))
        ? (string) $row['pickup_method']
        : 'ambil_sendiri';
    $deliveryDistanceKm = isset($row['delivery_distance_km']) ? (float) $row['delivery_distance_km'] : 0.0;
    $shippingFee = isset($row['shipping_fee']) ? (int) $row['shipping_fee'] : 0;
    $paymentMethod = is_valid_payment_method((string) ($row['payment_method'] ?? ''))
        ? (string) $row['payment_method']
        : 'tunai';
    $paymentStatus = is_valid_payment_status((string) ($row['payment_status'] ?? ''))
        ? (string) $row['payment_status']
        : 'belum_dibayar';
    $paidAt = isset($row['paid_at']) && $row['paid_at'] !== null ? (string) $row['paid_at'] : null;

    return [
        'id' => (int) $row['id'],
        'orderCode' => (string) $row['order_code'],
        'customerId' => (int) $row['customer_id'],
        'customerName' => (string) $row['customer_name'],
        'customerPhone' => (string) $row['customer_phone'],
        'customerAddress' => (string) $row['customer_address'],
        'service' => (string) $row['service'],
        'quantity' => $quantity,
        'unit' => (string) $row['unit'],
        'pricePerUnit' => $pricePerUnit,
        'subtotalCost' => $subtotalCost,
        'pickupMethod' => $pickupMethod,
        'deliveryDistanceKm' => $deliveryDistanceKm,
        'shippingFee' => $shippingFee,
        'totalCost' => (int) $row['total_cost'],
        'paymentMethod' => $paymentMethod,
        'paymentStatus' => $paymentStatus,
        'paidAt' => $paidAt,
        'statusStage' => (string) $row['status_stage'],
        'receivedDate' => (string) $row['received_date'],
        'estimatedDate' => (string) $row['estimated_date'],
        'notes' => (string) $row['notes'],
        'issueNote' => (string) $row['issue_note'],
        'issueUpdatedAt' => $row['issue_updated_at'] !== null ? (string) $row['issue_updated_at'] : null,
        'stageHistory' => $history,
        'createdAt' => (string) $row['created_at'],
        'updatedAt' => (string) $row['updated_at'],
    ];
}

function list_orders(): array
{
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT
            o.id, o.order_code, o.customer_id,
            c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address,
            o.service, o.quantity, o.unit, o.price_per_unit, o.total_cost,
            o.pickup_method, o.delivery_distance_km, o.shipping_fee,
            o.payment_method, o.payment_status, o.paid_at,
            o.status_stage, o.received_date, o.estimated_date, o.notes,
            o.issue_note, o.issue_updated_at, o.stage_history_json,
            o.created_at, o.updated_at
         FROM orders o
         INNER JOIN customers c ON c.id = o.customer_id
         ORDER BY o.id DESC'
    );
    return array_map('map_order_row', $stmt->fetchAll());
}

function find_order_by_code(string $orderCode): ?array
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT
            o.id, o.order_code, o.customer_id,
            c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address,
            o.service, o.quantity, o.unit, o.price_per_unit, o.total_cost,
            o.pickup_method, o.delivery_distance_km, o.shipping_fee,
            o.payment_method, o.payment_status, o.paid_at,
            o.status_stage, o.received_date, o.estimated_date, o.notes,
            o.issue_note, o.issue_updated_at, o.stage_history_json,
            o.created_at, o.updated_at
         FROM orders o
         INNER JOIN customers c ON c.id = o.customer_id
         WHERE UPPER(o.order_code) = UPPER(?)
         LIMIT 1'
    );
    $stmt->execute([trim($orderCode)]);
    $row = $stmt->fetch();
    return $row ? map_order_row($row) : null;
}

function create_order_record(array $params): array
{
    $pdo = get_db();
    $service = $params['service'];
    $serviceDef = LAUNDRY_SERVICES[$service];
    $quantity = (float) $params['quantity'];
    $subtotalCost = calculate_order_total($service, $quantity);
    $pickupMethod = is_valid_pickup_method((string) ($params['pickupMethod'] ?? ''))
        ? (string) $params['pickupMethod']
        : 'ambil_sendiri';
    $deliveryDistanceKm = $pickupMethod === 'diantar'
        ? max(0.0, (float) ($params['deliveryDistanceKm'] ?? 0))
        : 0.0;
    $shippingFee = calculate_shipping_fee($pickupMethod, $deliveryDistanceKm);
    $totalCost = $subtotalCost + $shippingFee;
    $paymentMethod = is_valid_payment_method((string) ($params['paymentMethod'] ?? ''))
        ? (string) $params['paymentMethod']
        : 'tunai';
    $paymentStatus = is_valid_payment_status((string) ($params['paymentStatus'] ?? ''))
        ? (string) $params['paymentStatus']
        : 'belum_dibayar';
    $nowIso = gmdate('Y-m-d\TH:i:s.000\Z');
    $nowSql = date('Y-m-d H:i:s');
    $paidAt = $paymentStatus === 'lunas' ? $nowSql : null;

    $pdo->beginTransaction();
    try {
        $existingCodes = $pdo->query('SELECT order_code FROM orders FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
        $orderCode = generate_order_code($params['receivedDate'], $existingCodes ?: []);

        $history = [
            [
                'stage' => 'diterima',
                'timestamp' => $nowIso,
                'updatedBy' => $params['updatedBy'],
            ],
        ];

        $stmt = $pdo->prepare(
            "INSERT INTO orders (
                order_code, customer_id, service, quantity, unit, price_per_unit,
                total_cost, pickup_method, delivery_distance_km, shipping_fee,
                payment_method, payment_status, paid_at,
                status_stage, received_date, estimated_date, notes,
                issue_note, issue_updated_at, stage_history_json, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', NULL, ?, ?, ?)"
        );
        $stmt->execute([
            $orderCode,
            (int) $params['customerId'],
            $service,
            $quantity,
            $serviceDef['unit'],
            $serviceDef['pricePerUnit'],
            $totalCost,
            $pickupMethod,
            $deliveryDistanceKm,
            $shippingFee,
            $paymentMethod,
            $paymentStatus,
            $paidAt,
            'diterima',
            $params['receivedDate'],
            $params['estimatedDate'],
            $params['notes'],
            json_encode($history, JSON_UNESCAPED_UNICODE),
            $nowSql,
            $nowSql,
        ]);

        $pdo->commit();
        $created = find_order_by_code($orderCode);
        if (!$created) {
            throw new RuntimeException('Gagal memuat pesanan yang baru dibuat.');
        }
        return $created;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function update_order_status_record(
    array $order,
    string $nextStage,
    string $estimatedDate,
    string $issueNote,
    ?string $issueUpdatedAt,
    string $updatedBy
): array {
    $pdo = get_db();
    $nowIso = gmdate('Y-m-d\TH:i:s.000\Z');
    $nowSql = date('Y-m-d H:i:s');

    $history = $order['stageHistory'];
    $nextIdx = get_stage_index($nextStage);

    for ($i = 0; $i <= $nextIdx; $i++) {
        $stageKey = LAUNDRY_STAGES[$i]['key'];
        $found = false;
        foreach ($history as $h) {
            if (($h['stage'] ?? '') === $stageKey) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $history[] = [
                'stage' => $stageKey,
                'timestamp' => $nowIso,
                'updatedBy' => $updatedBy,
            ];
        }
    }

    $filteredHistory = array_values(array_filter($history, function (array $h) use ($nextIdx): bool {
        return get_stage_index((string) ($h['stage'] ?? '')) <= $nextIdx;
    }));

    $stmt = $pdo->prepare(
        'UPDATE orders
         SET status_stage = ?,
             estimated_date = ?,
             issue_note = ?,
             issue_updated_at = ?,
             stage_history_json = ?,
             updated_at = ?
         WHERE UPPER(order_code) = UPPER(?)'
    );
    $stmt->execute([
        $nextStage,
        $estimatedDate,
        $issueNote,
        $issueUpdatedAt,
        json_encode($filteredHistory, JSON_UNESCAPED_UNICODE),
        $nowSql,
        $order['orderCode'],
    ]);

    $updated = find_order_by_code($order['orderCode']);
    if (!$updated) {
        throw new RuntimeException('Gagal memuat pesanan setelah pembaruan.');
    }
    return $updated;
}

function update_order_payment_pickup_record(
    array $order,
    string $pickupMethod,
    float $deliveryDistanceKm,
    string $paymentMethod,
    string $paymentStatus
): array {
    $pdo = get_db();
    $nowSql = date('Y-m-d H:i:s');

    $safePickup = is_valid_pickup_method($pickupMethod) ? $pickupMethod : 'ambil_sendiri';
    $safeDistance = $safePickup === 'diantar' ? max(0.0, $deliveryDistanceKm) : 0.0;
    $shippingFee = calculate_shipping_fee($safePickup, $safeDistance);
    $subtotal = (int) round(((float) $order['quantity']) * ((int) $order['pricePerUnit']));
    $grandTotal = $subtotal + $shippingFee;

    $safePayMethod = is_valid_payment_method($paymentMethod) ? $paymentMethod : 'tunai';
    $safePayStatus = is_valid_payment_status($paymentStatus) ? $paymentStatus : 'belum_dibayar';

    $paidAt = $order['paidAt'];
    if ($safePayStatus === 'lunas' && ($paidAt === null || $order['paymentStatus'] !== 'lunas')) {
        $paidAt = $nowSql;
    } elseif ($safePayStatus !== 'lunas') {
        $paidAt = null;
    }

    $stmt = $pdo->prepare(
        'UPDATE orders
         SET pickup_method = ?,
             delivery_distance_km = ?,
             shipping_fee = ?,
             total_cost = ?,
             payment_method = ?,
             payment_status = ?,
             paid_at = ?,
             updated_at = ?
         WHERE UPPER(order_code) = UPPER(?)'
    );
    $stmt->execute([
        $safePickup,
        $safeDistance,
        $shippingFee,
        $grandTotal,
        $safePayMethod,
        $safePayStatus,
        $paidAt,
        $nowSql,
        $order['orderCode'],
    ]);

    $updated = find_order_by_code($order['orderCode']);
    if (!$updated) {
        throw new RuntimeException('Gagal memuat pesanan setelah memperbarui pembayaran.');
    }
    return $updated;
}
