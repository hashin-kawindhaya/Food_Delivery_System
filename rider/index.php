<?php
require __DIR__ . '/../config.php';   // same bootstrap file your other pages load
require __DIR__ . '/_boot.php';       // fills in require_rider(), db() and the new statuses
require_rider();

$pdo = db();
$rid = (int) user()['id'];

/* ---------- Actions (POST only) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $oid = (int) ($_POST['order_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    if ($act === 'accept') {
        // Atomic: only succeeds if nobody else took it first
        $st = $pdo->prepare("UPDATE orders SET rider_id=? WHERE id=? AND rider_id IS NULL AND status IN ('ready','on_the_way')");
        $st->execute([$rid, $oid]);
        $_SESSION['flash'] = $st->rowCount()
            ? 'Order #' . $oid . ' accepted.'
            : 'Sorry, another rider took that order or it is no longer ready.';
    } elseif ($act === 'picked_up') {
        $st = $pdo->prepare("UPDATE orders SET status='picked_up', picked_at=NOW() WHERE id=? AND rider_id=? AND status IN ('ready','on_the_way')");
        $st->execute([$oid, $rid]);
        $_SESSION['flash'] = $st->rowCount()
            ? 'Order #' . $oid . ' marked as picked up.'
            : 'Could not mark order #' . $oid . ' as picked up.';
    } elseif ($act === 'delivered') {
        $st = $pdo->prepare("UPDATE orders SET status='delivered', delivered_at=NOW() WHERE id=? AND rider_id=? AND status='picked_up'");
        $st->execute([$oid, $rid]);
        $_SESSION['flash'] = $st->rowCount()
            ? 'Order #' . $oid . ' delivered. Great job!'
            : 'Could not mark order #' . $oid . ' as delivered.';
    }
    header('Location: ' . base_url() . 'rider/index.php');
    exit;
}

/* ---------- Data ---------- */
$one = function (string $sql, array $p = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return (int) $s->fetchColumn();
};
$sumFloat = function (string $sql, array $p = []) use ($pdo): float {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return (float) ($s->fetchColumn() ?? 0);
};
$stats = [
    'Available now'    => (string) $one("SELECT COUNT(*) FROM orders WHERE status IN ('ready','on_the_way') AND rider_id IS NULL"),
    'My active'        => (string) $one("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status IN ('ready','on_the_way','picked_up')", [$rid]),
    'Delivered today'  => (string) $one("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status='delivered' AND DATE(delivered_at)=CURDATE()", [$rid]),
    'Total deliveries' => (string) $one("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status='delivered'", [$rid]),
    'Today\'s earnings' => money($sumFloat("SELECT COALESCE(SUM(total), 0) FROM orders WHERE rider_id=? AND status='delivered' AND DATE(delivered_at)=CURDATE()", [$rid])),
    'Total earnings'   => money($sumFloat("SELECT COALESCE(SUM(total), 0) FROM orders WHERE rider_id=? AND status='delivered'", [$rid])),
];

$q = $pdo->prepare("SELECT o.*, r.name AS restaurant, u.name AS customer
    FROM orders o
    LEFT JOIN restaurants r ON r.id=o.restaurant_id
    LEFT JOIN users u ON u.id=o.user_id
    WHERE o.status IN ('ready','on_the_way') AND o.rider_id IS NULL ORDER BY o.created_at ASC");
$q->execute();
$available = $q->fetchAll(PDO::FETCH_ASSOC);

$q = $pdo->prepare("SELECT o.*, r.name AS restaurant, u.name AS customer
    FROM orders o
    LEFT JOIN restaurants r ON r.id=o.restaurant_id
    LEFT JOIN users u ON u.id=o.user_id
    WHERE o.rider_id=? AND o.status IN ('ready','on_the_way','picked_up') ORDER BY o.created_at ASC");
$q->execute([$rid]);
$active = $q->fetchAll(PDO::FETCH_ASSOC);

$q = $pdo->prepare("SELECT o.id, o.total, o.delivered_at, r.name AS restaurant
    FROM orders o LEFT JOIN restaurants r ON r.id=o.restaurant_id
    WHERE o.rider_id=? AND o.status='delivered' ORDER BY o.delivered_at DESC LIMIT 10");
$q->execute([$rid]);
$history = $q->fetchAll(PDO::FETCH_ASSOC);

$flash = flash();

$title = 'Rider Dashboard';
require __DIR__ . '/../header.php';

/* small renderer for an order card */
function rider_card(array $o, string $mode): void { ?>
    <article class="rd-card">
      <div class="rd-top">
        <strong>#<?= (int)$o['id'] ?> · <?= e($o['restaurant'] ?? 'Restaurant') ?></strong>
        <span class="rd-badge rd-<?= e($o['status']) ?>"><?= e(str_replace('_',' ',$o['status'])) ?></span>
      </div>
      <p><b>Customer:</b> <?= e($o['customer'] ?? '—') ?></p>
      <p><b>Deliver to:</b> <?= e($o['address'] ?? '—') ?>
        <?php if (!empty($o['address'])): ?>
          · <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($o['address']) ?>">Open map</a>
        <?php endif; ?></p>
      <p><b>Total:</b> <?= e(money($o['total'])) ?></p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
        <?php if ($mode === 'available'): ?>
          <button name="action" value="accept" class="rd-btn">Accept order</button>
        <?php elseif (in_array($o['status'], ['ready', 'on_the_way'], true)): ?>
          <button name="action" value="picked_up" class="rd-btn">Mark picked up</button>
        <?php else: ?>
          <button name="action" value="delivered" class="rd-btn rd-ok"
                  onclick="return confirm('Confirm delivery of order #<?= (int)$o['id'] ?>?')">Mark delivered</button>
        <?php endif; ?>
      </form>
    </article>
<?php } ?>

<meta http-equiv="refresh" content="45">
<style>
.rd{max-width:1100px;margin:0 auto;padding:28px 4vw 60px;font-family:'Bricolage Grotesque',system-ui,sans-serif;color:#2a1a33}
.rd h1{margin:0 0 4px;font-size:2rem;font-weight:800}
.rd h2{margin:34px 0 14px;font-size:1.3rem}
.rd .sub{margin:0 0 22px;color:#6b5a75}
.rd-flash{margin:0 0 18px;padding:12px 16px;border-radius:14px;background:#f3e6fa;border:1px solid #d5b6e6;color:#3b1452;font-weight:700}
.rd-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.rd-stat{padding:18px 20px;border-radius:18px;background:linear-gradient(100deg,#3b1452,#8a1c5e 60%,#e8344e);color:#fff}
.rd-stat b{display:block;font-size:2rem;color:#ffb627}
.rd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px}
.rd-card{padding:18px;border-radius:18px;background:#fff;border:1px solid #eadcf0;box-shadow:0 6px 18px rgba(59,20,82,.08)}
.rd-card p{margin:6px 0;font-size:.95rem}
.rd-card a{color:#8a1c5e;font-weight:600}
.rd-top{display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:6px}
.rd-badge{padding:3px 12px;border-radius:99px;font-size:.78rem;font-weight:700;text-transform:capitalize;background:#fff1d1;color:#8a5a00}
.rd-picked_up{background:#e0ecff;color:#1a4aa0}
.rd-btn{margin-top:10px;width:100%;padding:11px;border:0;border-radius:12px;background:#3b1452;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.rd-btn:hover{background:#8a1c5e}
.rd-ok{background:#0f9d74}
.rd-empty{padding:22px;border-radius:16px;background:#f7f0fa;color:#6b5a75;text-align:center}
.rd table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden}
.rd th,.rd td{padding:11px 14px;text-align:left;border-bottom:1px solid #f0e6f4}
.rd th{background:#f7f0fa}
.rd-scroll{overflow-x:auto}

/* Full-screen frame */
body{overflow-x:clip}
.rd{width:100vw;min-height:100vh;border-radius:0}
.rd-hero{min-height:40vh}
</style>

<section class="rd">
  <?php if ($flash): ?><div class="rd-flash" role="status"><?= e($flash) ?></div><?php endif; ?>
  <h1>Hello, <?= e(user()['name'] ?? 'Rider') ?> 🛵</h1>
  <p class="sub">Page refreshes automatically every 45 seconds.</p>

  <div class="rd-stats">
    <?php foreach ($stats as $label => $val): ?>
      <div class="rd-stat"><b><?= e($val) ?></b><?= e($label) ?></div>
    <?php endforeach; ?>
  </div>

  <h2>My active deliveries</h2>
  <?php if ($active): ?>
    <div class="rd-grid"><?php foreach ($active as $o) rider_card($o, 'mine'); ?></div>
  <?php else: ?>
    <div class="rd-empty">No active deliveries. Accept one below.</div>
  <?php endif; ?>

  <h2>Available orders</h2>
  <?php if ($available): ?>
    <div class="rd-grid"><?php foreach ($available as $o) rider_card($o, 'available'); ?></div>
  <?php else: ?>
    <div class="rd-empty">No orders waiting right now.</div>
  <?php endif; ?>

  <h2>Recent deliveries</h2>
  <?php if ($history): ?>
    <div class="rd-scroll"><table>
      <tr><th>Order</th><th>Restaurant</th><th>Total</th><th>Delivered at</th></tr>
      <?php foreach ($history as $h): ?>
        <tr><td>#<?= (int)$h['id'] ?></td><td><?= e($h['restaurant'] ?? '—') ?></td>
            <td><?= e(money($h['total'])) ?></td><td><?= e($h['delivered_at']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  <?php else: ?>
    <div class="rd-empty">No completed deliveries yet.</div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/_extras.php'; ?>
<?php // require __DIR__ . '/../footer.php'; ?>
