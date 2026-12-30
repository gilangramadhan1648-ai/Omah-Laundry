<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/repository.php';

start_secure_session();

$requestUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && strpos($requestUriPath, $base) === 0) {
    $pathname = substr($requestUriPath, strlen($base));
} else {
    $pathname = $requestUriPath;
}
$pathname = '/' . ltrim((string) $pathname, '/');
if ($pathname !== '/') {
    $pathname = rtrim($pathname, '/');
}

// Public Home
if ($pathname === '/' || $pathname === '/index.php') {
    require __DIR__ . '/pages/home.php';
    exit;
}

// Public API compatibility for tracking
if (preg_match('#^/api/public/track/(.+)$#', $pathname, $m)) {
    $_GET['code'] = rawurldecode($m[1]);
    require __DIR__ . '/api/track.php';
    exit;
}

// Customer Tracking (/track or /track/{code})
if ($pathname === '/track') {
    $queryCode = trim((string) ($_GET['code'] ?? ''));
    if ($queryCode !== '') {
        redirect_to('/track/' . rawurlencode(normalize_order_code($queryCode)));
    }
    $routeOrderCode = '';
    require __DIR__ . '/pages/track.php';
    exit;
}

if (preg_match('#^/track/(.+)$#', $pathname, $m)) {
    $routeOrderCode = rawurldecode($m[1]);
    require __DIR__ . '/pages/track.php';
    exit;
}

// Login / First-run Admin Setup
if ($pathname === '/login') {
    require __DIR__ . '/pages/login.php';
    exit;
}

// Logout
if ($pathname === '/logout') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && verify_csrf()) {
        clear_auth_session();
    } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        clear_auth_session();
    }
    redirect_to('/login');
}

// Protected Admin & Employee Routes
$isAdminPath = ($pathname === '/admin' || strpos($pathname, '/admin/') === 0);
$isEmployeePath = ($pathname === '/karyawan' || strpos($pathname, '/karyawan/') === 0);

if ($isAdminPath || $isEmployeePath) {
    $currentUser = require_auth_user();

    if ($isAdminPath && $currentUser['role'] !== 'admin') {
        require __DIR__ . '/pages/admin/forbidden.php';
        exit;
    }

    if ($isAdminPath) {
        if ($pathname === '/admin') {
            require __DIR__ . '/pages/admin/dashboard.php';
            exit;
        }
        if ($pathname === '/admin/customers') {
            require __DIR__ . '/pages/admin/customers.php';
            exit;
        }
        if ($pathname === '/admin/orders') {
            require __DIR__ . '/pages/admin/orders.php';
            exit;
        }
        if ($pathname === '/admin/orders/new') {
            require __DIR__ . '/pages/admin/order_create.php';
            exit;
        }
        if (preg_match('#^/admin/orders/(.+)$#', $pathname, $m)) {
            $routeOrderCode = rawurldecode($m[1]);
            require __DIR__ . '/pages/admin/order_detail.php';
            exit;
        }
        if ($pathname === '/admin/employees') {
            require __DIR__ . '/pages/admin/employees.php';
            exit;
        }
        if ($pathname === '/admin/reports') {
            require __DIR__ . '/pages/admin/reports.php';
            exit;
        }
        if ($pathname === '/admin/settings') {
            $currentPath = '/admin/settings';
            require __DIR__ . '/pages/settings.php';
            exit;
        }
    }

    if ($isEmployeePath) {
        if ($pathname === '/karyawan') {
            require __DIR__ . '/pages/employee/dashboard.php';
            exit;
        }
        if (preg_match('#^/karyawan/orders/(.+)$#', $pathname, $m)) {
            $routeOrderCode = rawurldecode($m[1]);
            require __DIR__ . '/pages/employee/order_detail.php';
            exit;
        }
        if ($pathname === '/karyawan/settings') {
            $currentPath = '/karyawan/settings';
            require __DIR__ . '/pages/settings.php';
            exit;
        }
    }
}

// Fallback 404 -> Public Home
require __DIR__ . '/pages/home.php';
