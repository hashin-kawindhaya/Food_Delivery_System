<?php
require 'config.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Customers can cancel only while the order is still pending
    $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'")
        ->execute([(int)$_POST['order_id'], user()['id']]);
    redirect('orders.php');
}
$st = $pdo->prepare('SELECT o.*, r.name AS restaurant FROM orders o JOIN restaurants r ON r.id=o.restaurant_id WHERE o.user_id=? ORDER BY o.created_at DESC');
$st->execute([user()['id']]);
$orders = $st->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');

/* Display only: your own restaurant photo first, otherwise an Unsplash photo */
function orderPhoto($id) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = "images/restaurants/" . (int)$id . ".$ext";
        if (is_file(__DIR__ . '/' . $path)) return $path;
    }
    $codes = ['1504674900247-0877df9cc836', '1546069901-ba9599a7e63c', '1555939594-58d7cb561ad1', '1565299624946-b28f40a0ae38'];
    return 'https://images.unsplash.com/photo-' . $codes[(int)$id % count($codes)] . '?auto=format&fit=crop&q=70&w=300';
}
$statuses = array_unique(array_column($orders, 'status'));
/* New: status steps and summary */
$steps = ['pending' => ['🧾', 'Placed'], 'accepted' => ['✅', 'Accepted'], 'preparing' => ['👨‍🍳', 'Preparing'],
          'on_the_way' => ['🛵', 'On the way'], 'delivered' => ['🏠', 'Delivered']];
$active = count(array_filter($orders, fn($o) => !in_array($o['status'], ['delivered', 'cancelled'])));
$spent = array_sum(array_map(fn($o) => $o['status'] === 'delivered' ? $o['total'] : 0, $orders));

$title = 'My orders'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .od){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.od{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;
    width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;background:#fff8ee;color:var(--plum)}
.od *{box-sizing:border-box}
.od-hero{padding:clamp(32px,6vw,64px) 5vw;color:#fff;background:linear-gradient(120deg,var(--chili),var(--plum))}
.od-hero h1{margin:0;font-size:clamp(2.2rem,6vw,3.6rem);color:#fff}
.od-wrap{max-width:1200px;margin:auto;padding:24px 5vw}
.od-bar{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px}
.od-chip{border:2px solid var(--plum);border-radius:99px;padding:8px 18px;background:none;color:var(--plum);font:inherit;font-weight:700;cursor:pointer}
.od-chip[aria-pressed="true"]{background:var(--plum);color:#fff}
.od-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;align-items:start}
.od-card{--tone:#2f6fdb;background:#fff;border-radius:18px;padding:18px;border-top:8px solid var(--tone)}
.od-card[hidden]{display:none}
.od-card[data-status="pending"]{--tone:#b96f00}
.od-card[data-status="delivered"],.od-card[data-status="completed"]{--tone:#0a7354}
.od-card[data-status="cancelled"]{--tone:#c4203a}
.od-head{display:flex;gap:12px;align-items:center}
.od-head img{width:70px;height:70px;object-fit:cover;border-radius:14px}
.od-head h2{margin:0 0 6px;font-size:1.15rem;color:var(--plum)}
.od-badge{display:inline-block;padding:4px 12px;border-radius:99px;background:var(--tone);color:#fff;font-size:.85rem;font-weight:700}
.od-list{margin:14px 0;padding:12px 0;border-top:2px dashed #eadcef;border-bottom:2px dashed #eadcef}
.od-total{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:center}
.od-total strong{font-size:1.4rem;color:var(--chili)}
.od-cancel{width:100%;margin-top:14px;padding:11px;border:2px solid #c4203a;border-radius:99px;background:none;color:#c4203a;font:inherit;font-weight:800;cursor:pointer}
.od-cancel:hover{background:#c4203a;color:#fff}
.od :focus-visible{outline:3px solid var(--chili);outline-offset:2px}
.od-empty{text-align:center;padding:60px 20px;font-size:1.2rem}
.od-btn{display:inline-block;padding:13px 26px;border-radius:99px;background:var(--leaf);color:#fff;font-weight:800;text-decoration:none}
.od-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:20px}
.od-stats div{background:#fff;border-radius:16px;padding:16px;border-left:6px solid var(--mango);font-weight:700}
.od-stats strong{display:block;font-size:1.7rem;color:var(--chili)}
.od-search{width:100%;margin:0 0 16px;padding:13px 20px;border:3px solid var(--mango);border-radius:99px;background:#fff;color:var(--plum);font:inherit}
.od-track{display:flex;list-style:none;margin:16px 0 0;padding:0;text-align:center;font-size:.72rem}
.od-track li{flex:1;color:#8a7a94;border-top:5px solid #eadcef;padding-top:8px}
.od-track li span{display:block;font-size:1.3rem;filter:grayscale(1);opacity:.45}
.od-track li.done{color:var(--plum);border-color:var(--leaf);font-weight:700}
.od-track li.done span{filter:none;opacity:1}
.od-track li[aria-current] span{animation:odPulse 1.2s infinite alternate}
@keyframes odPulse{to{transform:scale(1.3)}}
@media (prefers-reduced-motion:reduce){.od-track li span{animation:none!important}}
.od-card summary{cursor:pointer;font-weight:700;margin-top:12px}
.od-again{display:block;margin-top:12px;padding:11px;border-radius:99px;background:var(--leaf);color:#fff;text-align:center;font-weight:800;text-decoration:none}
</style>

<div class="od">
  <header class="od-hero"><h1>My orders</h1></header>
  <div class="od-wrap">
  <?php if (!$orders): ?>
    <div class="od-empty"><p>No orders yet.</p><a class="od-btn" href="index.php">Find something to eat</a></div>
  <?php else: ?>
    <div class="od-stats">
      <div><strong><?= count($orders) ?></strong>Total orders</div>
      <div><strong><?= $active ?></strong>Active now</div>
      <div><strong><?= money($spent) ?></strong>Spent on delivered orders</div>
    </div>
    <?php if ($active): ?><p>Order status refreshes every 30 seconds.</p><?php endif; ?>
    <input type="search" class="od-search" id="odSearch" placeholder="Search by order number, restaurant or dish" aria-label="Search orders">
    <div class="od-bar">
      <button type="button" class="od-chip" data-filter="" aria-pressed="true">All</button>
      <?php foreach ($statuses as $s): ?>
        <button type="button" class="od-chip" data-filter="<?= e($s) ?>" aria-pressed="false"><?= e(ucwords(str_replace('_', ' ', $s))) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="od-grid">
    <?php foreach ($orders as $o): $items->execute([$o['id']]); ?>
      <article class="od-card" data-status="<?= e($o['status']) ?>">
        <div class="od-head">
          <img src="<?= e(orderPhoto($o['restaurant_id'])) ?>" alt="" loading="lazy">
          <div>
            <h2>#<?= $o['id'] ?> · <?= e($o['restaurant']) ?></h2>
            <span class="od-badge"><?= e(ucwords(str_replace('_', ' ', $o['status']))) ?></span>
          </div>
        </div>
        <?php if ($o['status'] !== 'cancelled'): $now = array_search($o['status'], array_keys($steps)); $n = 0; ?>
          <ol class="od-track" aria-label="Order progress">
            <?php foreach ($steps as $key => [$icon, $label]): ?>
              <li class="<?= $n <= $now ? 'done' : '' ?>" <?= $n++ === $now ? 'aria-current="step"' : '' ?>><span aria-hidden="true"><?= $icon ?></span><?= $label ?></li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
        <div class="od-list">
          <?php foreach ($items as $i): ?><div><?= $i['qty'] ?> × <?= e($i['name']) ?></div><?php endforeach; ?>
        </div>
        <div class="od-total"><strong><?= money($o['total']) ?></strong><span><?= e($o['created_at']) ?></span></div>
        <details>
          <summary>Order details</summary>
          <p>Subtotal: <?= money($o['subtotal']) ?><br>Delivery: <?= money($o['delivery_fee']) ?><br>
          Payment: <?= $o['payment_method'] === 'card' ? 'Card on delivery' : 'Cash on delivery' ?><br>
          Address: <?= e($o['address']) ?><br>Phone: <?= e($o['phone']) ?>
          <?php if ($o['note']): ?><br>Note: <?= e($o['note']) ?><?php endif; ?></p>
        </details>
        <a class="od-again" href="restaurant.php?id=<?= (int)$o['restaurant_id'] ?>">Order from here again</a>
        <?php if ($o['status'] === 'pending'): ?>
          <form method="post" onsubmit="return confirm('Cancel this order?')">
            <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <button class="od-cancel">Cancel order</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
  </div>
</div>

<script>
(() => {
  const chips = document.querySelectorAll('.od-chip');
  const search = document.getElementById('odSearch');
  let wanted = '';
  function filter() {
    const term = search.value.trim().toLowerCase();
    document.querySelectorAll('.od-card').forEach(card => {
      const text = (card.querySelector('h2').textContent + card.querySelector('.od-list').textContent).toLowerCase();
      card.hidden = (wanted !== '' && card.dataset.status !== wanted) || !text.includes(term);
    });
  }
  chips.forEach(chip => chip.addEventListener('click', () => {
    wanted = chip.dataset.filter;
    chips.forEach(c => c.setAttribute('aria-pressed', c === chip));
    filter();
  }));
  if (search) search.addEventListener('input', filter);
  <?php if ($active): ?>
  /* Refresh only while the customer isn't filtering or reading details */
  setInterval(() => {
    if (!document.hidden && !wanted && !search.value && !document.querySelector('.od details[open]')) location.replace('orders.php');
  }, 30000);
  <?php endif; ?>
})();
</script>
<?php include 'footer.php';