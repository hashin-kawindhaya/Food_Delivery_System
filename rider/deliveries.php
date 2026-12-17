<?php
require __DIR__ . '/_shell.php';
rider_actions('deliveries.php');
$st = $pdo->prepare("SELECT o.*, r.name AS restaurant, u.name AS customer FROM orders o
    LEFT JOIN restaurants r ON r.id=o.restaurant_id LEFT JOIN users u ON u.id=o.user_id
    WHERE o.rider_id=? AND o.status IN ('ready','on_the_way','picked_up') ORDER BY o.created_at ASC");
$st->execute([$rid]);
$orders = $st->fetchAll(PDO::FETCH_ASSOC);
$flash_now = flash();
rider_top('My Deliveries', 'mine', count($orders) ? 'Your current orders' : '');
?>
<div class="rx-bar"><input type="search" id="rxSearch" placeholder="Search your deliveries" aria-label="Search deliveries"></div>
<?php if ($orders): ?><div class="rd-grid"><?php foreach ($orders as $o) order_card($o, 'mine'); ?></div>
<?php else: ?><div class="rd-empty">You have no active deliveries. <a href="available.php">Find an order</a>.</div><?php endif; ?>
<?php rider_bottom(); rider_js(false, 60); require_once __DIR__ . '/../footer.php'; ?>
