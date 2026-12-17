<?php
/* Fills in what rider/index.php expects from config.php and the database.
   Loaded right after config.php. Safe to run on every page view. */

if (!function_exists('db')) { function db() { global $pdo; return $pdo; } }
if (!function_exists('require_rider')) {
    function require_rider() {
        require_login();
        if ((user()['role'] ?? '') !== 'rider') { http_response_code(403); die('Riders only.'); }
    }
}

/* One-time database upgrade: new statuses, rider columns, rider role */
(function () use ($pdo) {
    $type = (string)($pdo->query("SHOW COLUMNS FROM orders LIKE 'status'")->fetch()['Type'] ?? '');
    if ($type !== '' && !str_contains($type, "'picked_up'")) {
        $pdo->exec("ALTER TABLE orders MODIFY status ENUM('pending','accepted','preparing','ready','picked_up','on_the_way','delivered','cancelled') NOT NULL DEFAULT 'pending'");
    }
    foreach (['rider_id' => 'INT NULL', 'picked_at' => 'DATETIME NULL', 'delivered_at' => 'DATETIME NULL'] as $col => $def) {
        if (!$pdo->query("SHOW COLUMNS FROM orders LIKE '$col'")->fetch()) $pdo->exec("ALTER TABLE orders ADD $col $def");
    }
    $role = (string)($pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch()['Type'] ?? '');
    if ($role !== '' && !str_contains($role, "'rider'")) {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('customer','admin','rider') NOT NULL DEFAULT 'customer'");
    }
})();

/* Small JSON answer for the new-order alert (only for logged-in riders) */
if (isset($_GET['poll'])) {
    header('Content-Type: application/json'); header('Cache-Control: no-store');
    if ((user()['role'] ?? '') !== 'rider') { http_response_code(403); echo '{}'; exit; }
    $st = $pdo->query("SELECT COUNT(*) AS n, COALESCE(MAX(id),0) AS latest FROM orders WHERE status IN ('ready','on_the_way') AND rider_id IS NULL");
    echo json_encode($st->fetch()); exit;
}
