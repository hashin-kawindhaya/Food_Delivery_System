<?php
require __DIR__ . '/_shell.php';
rider_actions('available.php');
$q = $pdo->query("SELECT o.*, r.name AS restaurant, u.name AS customer FROM orders o
    LEFT JOIN restaurants r ON r.id=o.restaurant_id LEFT JOIN users u ON u.id=o.user_id
    WHERE o.status IN ('ready','on_the_way') AND o.rider_id IS NULL ORDER BY o.created_at ASC");
$orders = $q->fetchAll(PDO::FETCH_ASSOC);
$flash_now = flash();
rider_top('Available Deliveries', 'available', count($orders) . ' order' . (count($orders) === 1 ? '' : 's') . ' waiting for a rider');
?>
<div class="rx-banner" id="rxBanner" role="status"><span></span></div>
<div class="rx-bar">
  <input type="search" id="rxSearch" placeholder="Search by restaurant, customer or address" aria-label="Search orders">
  <button type="button" id="rxSound" aria-pressed="true">🔊 Sound on</button>
  <button type="button" id="rxNotify">🔔 Turn on alerts</button>
</div>
<?php if ($orders): ?><div class="rd-grid"><?php foreach ($orders as $o) order_card($o, 'available'); ?></div>
<?php else: ?><div class="rd-empty">No orders are waiting right now. This page checks for new ones every 15 seconds.</div><?php endif; ?>
<?php rider_bottom(); rider_js(true, 0, count($orders)); require_once __DIR__ . '/../footer.php'; ?>
