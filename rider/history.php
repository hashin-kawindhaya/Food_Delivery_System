<?php
require __DIR__ . '/_shell.php';
$st = $pdo->prepare("SELECT o.id, o.total, o.delivery_fee, o.payment_method, o.delivered_at, r.name AS restaurant
    FROM orders o LEFT JOIN restaurants r ON r.id=o.restaurant_id
    WHERE o.rider_id=? AND o.status='delivered' ORDER BY o.delivered_at DESC LIMIT 500");
$st->execute([$rid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$flash_now = flash();
rider_top('Delivery History', 'history', count($rows) . ' completed deliver' . (count($rows) === 1 ? 'y' : 'ies'));
?>
<?php if (!$rows): ?><div class="rd-empty">No completed deliveries yet.</div><?php else: ?>
<div class="rx-bar">
  <input type="search" id="hSearch" placeholder="Search restaurant or order number" aria-label="Search history">
  <select id="hRange" aria-label="Period"><option value="">All time</option><option value="0">Today</option><option value="6">Last 7 days</option><option value="29">Last 30 days</option></select>
  <button type="button" id="hCsv">⬇ Download CSV</button>
</div>
<div class="rd-scroll"><table id="hTable">
  <tr><th>Order</th><th>Restaurant</th><th>Total</th><th>Delivery fee</th><th>Payment</th><th>Delivered at</th></tr>
  <?php foreach ($rows as $h): ?>
    <tr data-t="<?= strtotime($h['delivered_at']) * 1000 ?>"><td>#<?= (int)$h['id'] ?></td><td><?= e($h['restaurant'] ?? '—') ?></td>
      <td><?= e(money($h['total'])) ?></td><td><?= e(money($h['delivery_fee'])) ?></td><td><?= $h['payment_method'] === 'cash' ? 'Cash' : 'Card' ?></td><td><?= e($h['delivered_at']) ?></td></tr>
  <?php endforeach; ?>
</table></div>
<script>
(() => {
  const table = document.getElementById('hTable'), rows = [...table.rows].slice(1);
  const filter = () => { const t = hSearch.value.trim().toLowerCase(), d = hRange.value;
    const from = d === '' ? 0 : new Date(new Date().setHours(0, 0, 0, 0) - d * 864e5).getTime();
    rows.forEach(r => r.hidden = !r.textContent.toLowerCase().includes(t) || Number(r.dataset.t) < from); };
  hSearch.addEventListener('input', filter); hRange.addEventListener('input', filter);
  hCsv.addEventListener('click', () => { const lines = [...table.rows].filter(r => !r.hidden).map(r => [...r.cells].map(c => '"' + c.textContent.trim().replace(/"/g, '""') + '"').join(','));
    Object.assign(document.createElement('a'), { href: URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/csv' })), download: 'my-deliveries.csv' }).click(); });
})();
</script>
<?php endif; ?>
<?php rider_bottom(); require_once __DIR__ . '/../footer.php'; ?>
