<?php
require 'config.php';
$cart = cart();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        foreach ($_POST['qty'] ?? [] as $id => $q) {
            $q = (int)$q;
            if ($q <= 0) unset($cart['items'][(int)$id]); else $cart['items'][(int)$id] = min(20, $q);
        }
        if (!$cart['items']) $cart = ['restaurant_id' => null, 'items' => []];
        $_SESSION['cart'] = $cart;
        redirect('cart.php');
    }
    if ($action === 'checkout') {
        require_login();
        $address = trim($_POST['address'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        $pay = $_POST['payment'] === 'card' ? 'card' : 'cash';
        if (!$cart['items'] || $address === '' || $phone === '') {
            $_SESSION['flash'] = 'Add an address and phone number to place your order.'; redirect('cart.php');
        }
        // Re-price from the database (never trust session prices)
        $ids = array_keys($cart['items']);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM menu_items WHERE id IN ($in) AND restaurant_id=? AND is_available=1");
        $st->execute([...$ids, $cart['restaurant_id']]);
        $rows = $st->fetchAll();
        $rest = $pdo->prepare('SELECT * FROM restaurants WHERE id=? AND is_open=1'); $rest->execute([$cart['restaurant_id']]);
        $r = $rest->fetch();
        if (!$r || !$rows) { $_SESSION['flash'] = 'This restaurant is not taking orders right now.'; redirect('cart.php'); }
        $subtotal = 0;
        foreach ($rows as $m) $subtotal += $m['price'] * $cart['items'][$m['id']];
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO orders (user_id,restaurant_id,address,phone,note,payment_method,subtotal,delivery_fee,total) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([user()['id'], $r['id'], $address, $phone, trim($_POST['note'] ?? ''), $pay, $subtotal, $r['delivery_fee'], $subtotal + $r['delivery_fee']]);
        $orderId = $pdo->lastInsertId();
        $oi = $pdo->prepare('INSERT INTO order_items (order_id,menu_item_id,name,price,qty) VALUES (?,?,?,?,?)');
        foreach ($rows as $m) $oi->execute([$orderId, $m['id'], $m['name'], $m['price'], $cart['items'][$m['id']]]);
        $pdo->commit();
        unset($_SESSION['cart']);
        $_SESSION['flash'] = "Order #$orderId placed. Track it below.";
        redirect('orders.php');
    }
}

$lines = []; $subtotal = 0; $r = null;
if ($cart['items']) {
    $ids = array_keys($cart['items']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM menu_items WHERE id IN ($in)"); $st->execute($ids);
    foreach ($st as $m) { $m['qty'] = $cart['items'][$m['id']]; $subtotal += $m['price'] * $m['qty']; $lines[] = $m; }
    $rs = $pdo->prepare('SELECT * FROM restaurants WHERE id=?'); $rs->execute([$cart['restaurant_id']]); $r = $rs->fetch();
}
$profile = null;
if (user()) { $p = $pdo->prepare('SELECT phone,address FROM users WHERE id=?'); $p->execute([user()['id']]); $profile = $p->fetch(); }

/* Display only: your own photo in images/menu/ first, otherwise an Unsplash photo */
function itemPhoto($name, $id) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = "images/menu/" . (int)$id . ".$ext";
        if (is_file(__DIR__ . '/' . $path)) return $path;
    }
    $photos = [
        'pizza'                   => '1565299624946-b28f40a0ae38',
        'italian|pasta|spaghetti' => '1473093295043-cdd812d0e601',
        'salad|vegan|healthy'     => '1512621776951-a57141f2eefd',
        'bbq|grill|kebab'         => '1555939594-58d7cb561ad1',
        'seafood|fish|salmon'     => '1467003909585-2f8a72700288',
        'breakfast|cafe|waffle'   => '1504754524776-8f4f37790ca0',
        'sandwich|bakery|toast'   => '1482049016688-2d3e1b311543',
    ];
    $other = ['1504674900247-0877df9cc836', '1546069901-ba9599a7e63c', '1555939594-58d7cb561ad1'];
    $code = $other[(int)$id % count($other)];
    foreach ($photos as $words => $match) {
        if (preg_match("/($words)/iu", (string)$name)) { $code = $match; break; }
    }
    return "https://images.unsplash.com/photo-$code?auto=format&fit=crop&q=70&w=300";
}
/* New: warnings and suggestions (display only) */
$gone = array_filter($lines, fn($l) => !$l['is_available']);
$closed = $lines && (!$r || !$r['is_open']);
$count = array_sum(array_column($lines, 'qty'));
$more = [];
if ($lines && !$closed) {
    $in = implode(',', array_fill(0, count($lines), '?'));
    $st = $pdo->prepare("SELECT id, name, price FROM menu_items WHERE restaurant_id=? AND is_available=1 AND id NOT IN ($in) ORDER BY price LIMIT 4");
    $st->execute([$cart['restaurant_id'], ...array_column($lines, 'id')]);
    $more = $st->fetchAll();
}
$title = 'Cart'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
.ct{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;
    width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;background:#fff8ee;color:var(--plum);font-family:system-ui,sans-serif}
.ct *{box-sizing:border-box}
.ct-hero{padding:clamp(32px,6vw,64px) 5vw;color:#fff;background:linear-gradient(120deg,var(--chili),var(--plum))}
.ct-hero h1{margin:0;font-size:clamp(2.2rem,6vw,3.6rem);color:#fff}
.ct-hero p{margin:8px 0 0}
.ct-wrap{display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start;max-width:1200px;margin:auto;padding:24px 5vw}
.ct-items{flex:2 1 320px;min-width:0}
.ct-side{flex:1 1 300px;min-width:0}
.ct-box,.ct-line{background:#fff;border-radius:18px;padding:16px;margin-bottom:16px}
.ct-line{display:flex;flex-wrap:wrap;gap:14px;align-items:center;border-left:6px solid var(--mango)}
.ct-line:nth-of-type(even){border-color:var(--leaf)}
.ct-line img{width:90px;height:90px;object-fit:cover;border-radius:12px}
.ct-name{flex:1;min-width:140px}
.ct-qty{display:flex;border:2px solid var(--plum);border-radius:99px;overflow:hidden}
.ct-qty button{width:36px;border:0;margin:0;background:none;color:var(--plum);font-size:1.2rem;cursor:pointer}
.ct-qty input{width:44px;border:0;margin:0;padding:6px 0;text-align:center;background:none;color:var(--plum)}
.ct-price{font-weight:800;font-size:1.2rem;color:var(--chili);min-width:90px;text-align:right}
.ct-remove{border:0;background:none;color:var(--chili);text-decoration:underline;cursor:pointer}
.ct-sum{display:flex;justify-content:space-between;padding:8px 0}
.ct-total{border-top:3px dashed var(--mango);font-size:1.4rem;font-weight:800}
.ct-box h2{margin:0 0 12px;color:var(--plum)}
.ct-box label{display:block;margin:10px 0 4px;font-weight:700}
.ct-box input,.ct-box textarea,.ct-box select{width:100%;padding:11px 14px;border:2px solid #e4d5ea;border-radius:12px;background:#fff;color:var(--plum);font:inherit}
.ct-btn{display:inline-block;border:0;border-radius:99px;padding:13px 26px;background:var(--leaf);color:#fff;font-weight:800;text-decoration:none;cursor:pointer}
.ct-full{width:100%;margin-top:16px}
.ct-btn:disabled{opacity:.45;cursor:not-allowed}
.ct-note{color:var(--chili);font-weight:700}
.ct :focus-visible{outline:3px solid var(--chili);outline-offset:2px}
.ct-empty{text-align:center;padding:60px 20px;font-size:1.2rem}
.ct-steps{display:flex;gap:8px;list-style:none;margin:20px 0 0;padding:0;flex-wrap:wrap}
.ct-steps li{padding:6px 14px;border-radius:99px;border:2px solid #fff;font-weight:700}
.ct-steps li[aria-current]{background:#fff;color:var(--plum)}
.ct-warn{max-width:1200px;margin:16px auto 0;padding:14px 20px;border-radius:14px;background:#ffe3e8;color:#a3122a;font-weight:700}
.ct-gone{opacity:.65;border-color:var(--chili)!important}
.ct-link{margin:0 0 0 10px;border:0;background:none;color:var(--chili);text-decoration:underline;cursor:pointer}
.ct-more{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-bottom:20px}
.ct-more form{margin:0;padding:10px;border-radius:16px;background:#fff;text-align:center}
.ct-more img{width:100%;height:100px;object-fit:cover;border-radius:10px}
.ct-more button{margin-top:8px;padding:8px 16px}
.ct-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.ct-chips button{margin:0;padding:5px 11px;border:2px solid var(--plum);border-radius:99px;background:none;color:var(--plum);font-size:.85rem;cursor:pointer}
.ct-bar{display:none;position:sticky;bottom:0;z-index:5;justify-content:space-between;align-items:center;gap:10px;padding:12px 5vw;background:var(--plum);color:#fff;font-weight:800}
@media (max-width:700px){.ct-bar{display:flex}}
.ct-cash[hidden]{display:none}
</style>

<div class="ct">
  <header class="ct-hero">
    <h1>Your cart</h1>
    <?php if ($lines): ?><p>From <strong><?= e($r['name'] ?? '') ?></strong> · <?= (int)$count ?> item<?= $count > 1 ? 's' : '' ?></p>
    <ol class="ct-steps"><li aria-current="step">1. Cart</li><li>2. Checkout</li><li>3. Track order</li></ol><?php endif; ?>
  </header>

<?php if (!$lines): ?>
  <div class="ct-empty">
    <p>Your cart is empty.</p>
    <a class="ct-btn" href="index.php">Browse restaurants</a>
  </div>
<?php else: ?>
  <?php if ($closed): ?><div class="ct-warn" role="alert">This restaurant is closed right now, so you can’t order.</div><?php endif; ?>
  <?php if ($gone): ?><div class="ct-warn" role="alert">Sold out: <?= e(implode(', ', array_column($gone, 'name'))) ?>. Remove it before ordering.</div><?php endif; ?>
  <div class="ct-wrap">
    <div class="ct-items">
      <form method="post" id="ctCart">
        <?= csrf_field() ?><input type="hidden" name="action" value="update">
        <?php foreach ($lines as $l): ?>
          <div class="ct-line<?= $l['is_available'] ? '' : ' ct-gone' ?>">
            <img src="<?= e(itemPhoto($l['name'], $l['id'])) ?>" alt="">
            <div class="ct-name"><strong><?= e($l['name']) ?></strong><br><?= money($l['price']) ?> each</div>
            <div class="ct-qty">
              <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
              <input type="number" name="qty[<?= $l['id'] ?>]" value="<?= $l['qty'] ?>" min="0" max="20" aria-label="Quantity">
              <button type="button" data-step="1" aria-label="Increase quantity">+</button>
            </div>
            <span class="ct-price"><?= money($l['price'] * $l['qty']) ?></span>
            <button type="button" class="ct-remove">Remove</button>
          </div>
        <?php endforeach; ?>
        <button class="ct-btn">Update cart</button>
        <button type="button" class="ct-link" id="ctClear">Clear cart</button>
        <p class="ct-note" id="ctNote" hidden>Press “Update cart” to save your changes before ordering.</p>
      </form>

      <?php if ($more): ?>
        <h2>Add something extra</h2>
        <div class="ct-more">
          <?php foreach ($more as $m): ?>
            <form method="post" action="restaurant.php?id=<?= (int)$cart['restaurant_id'] ?>">
              <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="qty" value="1">
              <img src="<?= e(itemPhoto($m['name'], $m['id'])) ?>" alt="">
              <div><strong><?= e($m['name']) ?></strong><br><?= money($m['price']) ?></div>
              <button class="ct-btn">+ Add</button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="ct-side" id="ctSide">
      <div class="ct-box">
        <div class="ct-sum"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
        <div class="ct-sum"><span>Delivery</span><span><?= money($r['delivery_fee']) ?></span></div>
        <div class="ct-sum ct-total"><span>Total</span><span><?= money($subtotal + $r['delivery_fee']) ?></span></div>
      </div>
      <?php if (user()): ?>
        <form method="post" class="ct-box">
          <h2>Checkout</h2>
          <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
          <label for="ctAddress">Delivery address</label><textarea id="ctAddress" name="address" rows="2" required><?= e($profile['address'] ?? '') ?></textarea>
          <label for="ctPhone">Phone</label><input id="ctPhone" name="phone" required value="<?= e($profile['phone'] ?? '') ?>">
          <label for="ctRider">Note for the rider (optional)</label><input id="ctRider" name="note" maxlength="255">
          <div class="ct-chips">
            <?php foreach (['Call when you arrive', 'Leave at the door', 'Less spicy', 'No cutlery'] as $tip): ?><button type="button"><?= e($tip) ?></button><?php endforeach; ?>
          </div>
          <label for="ctPay">Payment</label><select id="ctPay" name="payment"><option value="cash">Cash on delivery</option><option value="credit">Credit / Debit Card</option><option value="bank">Online Bank Transfer</option></select>
          <div class="ct-cash" id="ctCash" data-total="<?= (float)($subtotal + ($r['delivery_fee'] ?? 0)) ?>">
            <label for="ctGive">I’ll pay with (to check your change)</label><input id="ctGive" type="number" min="0" step="1" inputmode="numeric">
            <p id="ctChange" aria-live="polite"></p>
          </div>
          <button class="ct-btn ct-full" id="ctOrder" <?= $gone || $closed ? 'disabled' : '' ?>>Place order</button>
        </form>
      <?php else: ?>
        <a class="ct-btn ct-full" href="login.php">Log in to check out</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="ct-bar"><span>Total <?= money($subtotal + ($r['delivery_fee'] ?? 0)) ?></span><a class="ct-btn" href="#ctSide">Checkout</a></div>
<?php endif; ?>
</div>

<script>
(() => {
  const form = document.getElementById('ctCart');
  if (!form) return;
  function changed() {
    document.getElementById('ctNote').hidden = false;
    const order = document.getElementById('ctOrder');
    if (order) order.disabled = true;
  }
  form.addEventListener('input', changed);
  form.addEventListener('click', event => {
    const button = event.target.closest('button[type="button"]');
    if (!button) return;
    const input = button.closest('.ct-line').querySelector('input');
    if (button.classList.contains('ct-remove')) {
      input.value = 0;
      form.requestSubmit();
      return;
    }
    input.value = Math.max(0, Math.min(20, (+input.value || 0) + +button.dataset.step));
    changed();
  });

  document.getElementById('ctClear').addEventListener('click', () => {
    if (!confirm('Remove everything from your cart?')) return;
    form.querySelectorAll('input[type="number"]').forEach(input => input.value = 0);
    form.requestSubmit();
  });

  const note = document.getElementById('ctRider');
  if (!note) return;
  const checkout = note.form, address = document.getElementById('ctAddress');
  document.querySelectorAll('.ct-chips button').forEach(chip => chip.addEventListener('click', () => {
    if (!note.value.includes(chip.textContent)) note.value = (note.value ? note.value + ', ' : '') + chip.textContent;
    note.value = note.value.slice(0, 255);
    note.dispatchEvent(new Event('input', { bubbles: true }));
  }));

  /* Keep the note while the page reloads after a cart update */
  try {
    note.value = sessionStorage.getItem('ctNoteText') || '';
    checkout.addEventListener('input', () => sessionStorage.setItem('ctNoteText', note.value));
  } catch (e) {}

  const pay = document.getElementById('ctPay'), cash = document.getElementById('ctCash');
  pay.addEventListener('change', () => cash.hidden = pay.value !== 'cash');
  document.getElementById('ctGive').addEventListener('input', event => {
    const given = Number(event.target.value), total = Number(cash.dataset.total);
    document.getElementById('ctChange').textContent = !given ? '' :
      given >= total ? 'Your change: <?= e(CURRENCY) ?> ' + (given - total).toFixed(2) : 'You need <?= e(CURRENCY) ?> ' + (total - given).toFixed(2) + ' more.';
  });

  checkout.addEventListener('submit', event => {
    if (!confirm('Place this order to:\n' + address.value + '?')) return event.preventDefault();
    try { sessionStorage.removeItem('ctNoteText'); } catch (e) {}
    const button = document.getElementById('ctOrder');
    button.disabled = true;
    button.textContent = 'Placing order…';
  });
})();
</script>
<?php include 'footer.php';