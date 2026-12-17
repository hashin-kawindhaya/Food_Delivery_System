<?php
require __DIR__ . '/_shell.php';
$st = $pdo->prepare("SELECT o.*, r.name AS restaurant, u.name AS customer FROM orders o
    LEFT JOIN restaurants r ON r.id=o.restaurant_id LEFT JOIN users u ON u.id=o.user_id
    WHERE o.rider_id=? AND o.status IN ('ready','on_the_way','picked_up') ORDER BY o.created_at ASC");
$st->execute([$rid]);
$orders = $st->fetchAll(PDO::FETCH_ASSOC);
$flash_now = flash();
rider_top('Order Tracking', 'tracking', 'Follow each of your active orders. Updates every 30 seconds.');
?>
<?php if (!$orders): ?><div class="rd-empty">No active delivery to track. <a href="available.php">Accept an order</a> first.</div><?php endif; ?>
<div class="rd-grid">
<?php foreach ($orders as $o): $step = $o['status'] === 'picked_up' ? 1 : 0; ?>
  <article class="rd-card">
    <div class="rd-top"><strong>#<?= (int)$o['id'] ?> · <?= e($o['restaurant'] ?? 'Restaurant') ?></strong>
      <span class="rd-badge rd-<?= e($o['status']) ?>"><?= e(str_replace('_', ' ', $o['status'])) ?></span></div>
    <ol class="rx-track">
      <?php foreach (['Accepted', 'Picked up', 'Delivered'] as $n => $label): ?>
        <li class="<?= $n < $step ? 'done' : ($n === $step ? 'done now' : '') ?>"><?= $label ?><small><?= $n === 1 && $o['picked_at'] ? e(date('H:i', strtotime($o['picked_at']))) : '' ?></small></li>
      <?php endforeach; ?>
    </ol>
    <p><b>Customer:</b> <?= e($o['customer'] ?? '—') ?> · <a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></p>
    <p><b>Address:</b> <?= e($o['address']) ?></p>
    <?php if ($o['note']): ?><p><b>Note:</b> <?= e($o['note']) ?></p><?php endif; ?>
    <p><b>Collect:</b> <?= $o['payment_method'] === 'cash' ? 'Cash ' : 'Card on delivery ' ?><?= e(money($o['total'])) ?></p>
    <div class="rx-actions"><a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($o['address']) ?>" target="_blank" rel="noopener">🗺️ Directions</a>
      <a href="deliveries.php">Update status</a></div>
  </article>
<?php endforeach; ?>
</div>
<?php rider_bottom(); rider_js(false, 30); require_once __DIR__ . '/../footer.php'; ?>
