<?php
require __DIR__ . '/_layout.php';
// $statuses = ['pending', 'accepted', 'preparing', 'on_the_way', 'delivered', 'cancelled'];
$statuses = ['pending', 'accepted', 'preparing', 'ready', 'on_the_way', 'picked_up', 'delivered', 'cancelled'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $status = $_POST['status'] ?? '';
    $oid = (int)($_POST['id'] ?? 0);
    if ($oid > 0 && in_array($status, $statuses, true)) {
        $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status, $oid]);
        done('Order updated.', 'index.php');
    } else {
        done('Invalid order or status.', 'index.php');
    }
}
$s = $pdo->query("SELECT COUNT(*) n, COALESCE(SUM(status='pending'),0) p, COALESCE(SUM(IF(status='delivered',total,0)),0) t FROM orders")->fetch();
$orders = $pdo->query('SELECT o.*, r.name restaurant, u.name customer FROM orders o JOIN restaurants r ON r.id=o.restaurant_id JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 100')->fetchAll();
$items = $pdo->prepare('SELECT name, qty FROM order_items WHERE order_id=?');

$activeCount = count(array_filter($orders, fn($o) => !in_array($o['status'], ['delivered', 'cancelled'], true)));
$readyCount = count(array_filter($orders, fn($o) => in_array($o['status'], ['ready', 'picked_up', 'on_the_way'], true)));
$cancelledCount = count(array_filter($orders, fn($o) => ($o['status'] ?? '') === 'cancelled'));

top('Orders'); ?>
<style>
.ao-pills{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.ao-pill{padding:5px 12px;border-radius:99px;background:#f3e6fa;color:#3b1452;font-size:.85rem;font-weight:700}
.ao-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 16px}
.ao-bar input,.ao-bar select{padding:9px 14px;border:1.5px solid #d5c2e0;border-radius:10px;font:inherit;background:#fff}
.ao-bar input{flex:1 1 220px}
.ao-btn{padding:8px 14px;border:1.5px solid #3b1452;border-radius:10px;background:#fff;color:#3b1452;font:inherit;font-weight:700;cursor:pointer}
.ao-btn:hover{background:#3b1452;color:#fff}
.ao-meta{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-top:6px;font-size:.88rem;color:#52425c}
.ao-badge{display:inline-block;padding:2px 10px;border-radius:99px;background:#f3e6fa;color:#3b1452;font-size:.8rem;font-weight:700}
.ao-badge.delivered{background:#d9f7ec;color:#075c43}
.ao-badge.cancelled{background:#ffe3e8;color:#a3122a}
.ao-badge.ready,.ao-badge.picked_up,.ao-badge.on_the_way{background:#fff1d1;color:#8a5a00}
.ao-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.ao-mini{padding:5px 11px;border:1px solid #cbb2d8;border-radius:8px;background:#faf5fd;color:#3b1452;font:inherit;font-size:.8rem;font-weight:700;cursor:pointer}
.ao-mini:hover{background:#3b1452;color:#fff}
.ao-box[hidden]{display:none}
</style>

<div class="ad-stats">
  <div><small>All orders</small><?= (int)$s['n'] ?></div>
  <div><small>Pending</small><?= (int)$s['p'] ?></div>
  <div><small>Delivered sales</small><?= money($s['t']) ?></div>
</div>

<div class="ao-pills">
  <span class="ao-pill">Showing: <?= count($orders) ?></span>
  <span class="ao-pill">In progress: <?= $activeCount ?></span>
  <span class="ao-pill">Ready / Out: <?= $readyCount ?></span>
  <span class="ao-pill">Cancelled: <?= $cancelledCount ?></span>
</div>

<div class="ao-bar">
  <input type="search" id="aoSearch" placeholder="Search by order #, restaurant, customer, phone, address or dish" aria-label="Search orders">
  <select id="aoStatus" aria-label="Filter by status">
    <option value="">All statuses</option>
    <?php foreach ($statuses as $x): ?>
      <option value="<?= e($x) ?>"><?= e(ucwords(str_replace('_', ' ', $x))) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="button" class="ao-btn" id="aoReset">Reset</button>
  <button type="button" class="ao-btn" id="aoCsv">⬇ Export CSV</button>
</div>

<?php foreach ($orders as $o):
  $items->execute([$o['id']]);
  $orderItems = $items->fetchAll();
  $itemsText = implode('; ', array_map(fn($i) => (int)$i['qty'] . ' × ' . $i['name'], $orderItems));
  $stVal = (string)($o['status'] ?? 'pending');
  $badgeClass = in_array($stVal, ['delivered', 'cancelled', 'ready', 'picked_up', 'on_the_way'], true) ? $stVal : ''; ?>
<div class="ad-box ao-box" data-id="<?= (int)$o['id'] ?>" data-status="<?= e($stVal) ?>" data-restaurant="<?= e($o['restaurant']) ?>" data-customer="<?= e($o['customer']) ?>" data-phone="<?= e($o['phone']) ?>" data-address="<?= e($o['address']) ?>" data-total="<?= e($o['total']) ?>" data-items="<?= e($itemsText) ?>">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px">
    <strong>#<?= $o['id'] ?> · <?= e($o['restaurant']) ?> · <?= money($o['total']) ?></strong>
    <span class="ao-badge <?= e($badgeClass) ?>"><?= e(ucwords(str_replace('_', ' ', $stVal))) ?></span>
  </div>
  <div><?= e($o['customer']) ?> · <?= e($o['phone']) ?> · <?= e($o['address']) ?></div>
  <div><?php foreach ($orderItems as $i) echo (int)$i['qty'] . ' × ' . e($i['name']) . '; '; ?></div>
  <?php if ($o['note']): ?><div>Note: <?= e($o['note']) ?></div><?php endif; ?>
  <?php if (!empty($o['created_at'])): ?>
    <div class="ao-meta">
      <span>Placed: <?= e($o['created_at']) ?></span>
      <?php if (!empty($o['payment_method'])): ?><span>Payment: <?= e(strtoupper((string)$o['payment_method'])) ?></span><?php endif; ?>
    </div>
  <?php endif; ?>
  <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>">
    <select name="status" aria-label="Status"><?php foreach ($statuses as $x): ?><option value="<?= $x ?>" <?= $x === $o['status'] ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $x)) ?></option><?php endforeach; ?></select>
    <button>Save</button>
  </form>
  <div class="ao-actions">
    <button type="button" class="ao-mini ao-quick" data-id="<?= (int)$o['id'] ?>" data-set="ready">Mark Ready</button>
    <button type="button" class="ao-mini ao-quick" data-id="<?= (int)$o['id'] ?>" data-set="delivered">Mark Delivered</button>
    <button type="button" class="ao-mini ao-copy" data-copy="<?= e('#' . $o['id'] . ' | ' . $o['customer'] . ' | ' . $o['phone'] . ' | ' . $o['address']) ?>">📋 Copy details</button>
  </div>
</div>
<?php endforeach; if (!$orders) echo '<p>No orders yet.</p>'; ?>
<p class="ad-box ao-box" id="aoNone" hidden>No orders match the current search or status filter.</p>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const boxes = [...document.querySelectorAll('.ao-box[data-id]')];

  function filterOrders() {
    const q = ($('aoSearch')?.value || '').trim().toLowerCase();
    const st = $('aoStatus')?.value || '';
    let shown = 0;
    boxes.forEach(box => {
      const matchStatus = !st || box.dataset.status === st;
      const matchText = !q || box.textContent.toLowerCase().includes(q);
      const ok = matchStatus && matchText;
      box.hidden = !ok;
      if (ok) shown++;
    });
    if ($('aoNone')) $('aoNone').hidden = shown > 0 || !boxes.length;
  }

  $('aoSearch')?.addEventListener('input', filterOrders);
  $('aoStatus')?.addEventListener('change', filterOrders);
  $('aoReset')?.addEventListener('click', () => {
    if ($('aoSearch')) $('aoSearch').value = '';
    if ($('aoStatus')) $('aoStatus').value = '';
    filterOrders();
  });

  document.querySelectorAll('.ao-quick').forEach(btn => {
    btn.addEventListener('click', () => {
      const box = btn.closest('.ao-box[data-id]');
      const form = box?.querySelector('form');
      const sel = form?.querySelector('select[name="status"]');
      if (!form || !sel) return;
      sel.value = btn.dataset.set;
      form.submit();
    });
  });

  document.querySelectorAll('.ao-copy').forEach(btn => {
    btn.addEventListener('click', async () => {
      const val = btn.dataset.copy || '';
      const orig = btn.textContent;
      try { await navigator.clipboard.writeText(val); btn.textContent = 'Copied ✓'; }
      catch (_) { prompt('Copy order details:', val); }
      setTimeout(() => { btn.textContent = orig; }, 1600);
    });
  });

  $('aoCsv')?.addEventListener('click', () => {
    const visible = boxes.filter(b => !b.hidden);
    const lines = [['Order ID', 'Restaurant', 'Customer', 'Phone', 'Address', 'Status', 'Total', 'Items']];
    visible.forEach(b => {
      lines.push([
        b.dataset.id || '',
        b.dataset.restaurant || '',
        b.dataset.customer || '',
        b.dataset.phone || '',
        b.dataset.address || '',
        b.dataset.status || '',
        b.dataset.total || '',
        b.dataset.items || ''
      ]);
    });
    const csv = lines.map(row => row.map(cell => '"' + String(cell).replace(/"/g, '""') + '"').join(',')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = 'orders-export.csv';
    a.click();
  });
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>