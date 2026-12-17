<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM restaurants WHERE id=?'); $st->execute([$id]);
$r = $st->fetch() or die('Restaurant not found.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $item = (int)$_POST['item_id']; $qty = max(1, min(20, (int)$_POST['qty']));
    $chk = $pdo->prepare('SELECT id FROM menu_items WHERE id=? AND restaurant_id=? AND is_available=1');
    $chk->execute([$item, $id]);
    if ($chk->fetch() && $r['is_open']) {
        $cart = cart();
        if ($cart['restaurant_id'] && $cart['restaurant_id'] != $id) {
            $cart = ['restaurant_id' => null, 'items' => []];
            $_SESSION['flash'] = 'Your cart had items from another restaurant, so it was cleared.';
        }
        $cart['restaurant_id'] = $id;
        $cart['items'][$item] = ($cart['items'][$item] ?? 0) + $qty;
        $_SESSION['cart'] = $cart;
        $_SESSION['flash'] = ($_SESSION['flash'] ?? '') . ' Added to cart.';
    }
    redirect("restaurant.php?id=$id");
}
$items = $pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id=? AND is_available=1 ORDER BY name');
$items->execute([$id]);

/* Display only: returns the image path if the file exists, otherwise null */
function photo($folder, $id) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = "images/$folder/" . (int)$id . ".$ext";
        if (is_file(__DIR__ . '/' . $path)) return $path;
    }
    return null;
}
/* Real photos from Unsplash. Your own files in images/ are used first. */
function stock($text, $id, $width = 800) {
    $photos = [
        'pizza'                  => '1565299624946-b28f40a0ae38',
        'italian|pasta|spaghetti'=> '1473093295043-cdd812d0e601',
        'salad|vegan|healthy'    => '1512621776951-a57141f2eefd',
        'bbq|grill|kebab'        => '1555939594-58d7cb561ad1',
        'seafood|fish|salmon'    => '1467003909585-2f8a72700288',
        'breakfast|cafe|waffle'  => '1504754524776-8f4f37790ca0',
        'sandwich|bakery|toast'  => '1482049016688-2d3e1b311543',
    ];
    $other = ['1504674900247-0877df9cc836', '1546069901-ba9599a7e63c', '1555939594-58d7cb561ad1'];
    $code = $other[$id % count($other)];
    foreach ($photos as $words => $match) {
        if (preg_match("/($words)/iu", (string)$text)) { $code = $match; break; }
    }
    return "https://images.unsplash.com/photo-$code?auto=format&fit=crop&q=70&w=$width";
}
$cover = photo('restaurants', $r['id']) ?? stock($r['cuisine'], (int)$r['id'], 1600);
$menu = $items->fetchAll();

$title = $r['name']; include 'header.php'; ?>

<style>
.rp{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;--paper:#fff8ee;
    background:var(--paper);color:var(--plum);border-radius:24px;padding:clamp(12px,3vw,28px);font-family:system-ui,sans-serif}
.rp *{box-sizing:border-box}
.rp-hero{min-height:280px;border-radius:20px;display:flex;align-items:flex-end;padding:24px;color:#fff;
    background:linear-gradient(135deg,var(--chili),var(--plum));background-size:cover;background-position:center}
.rp-hero h1{margin:0 0 10px;font-size:clamp(2rem,6vw,3.4rem);line-height:1.05;color:#fff}
.rp-tag{display:inline-block;margin:0 6px 6px 0;padding:6px 14px;border-radius:99px;background:var(--mango);color:var(--plum);font-weight:700}
.rp-tag.open{background:var(--leaf);color:#fff}
.rp-tag.closed{background:var(--chili);color:#fff}
.rp-search{width:100%;margin:20px 0;padding:14px 20px;font-size:1rem;border:3px solid var(--mango);border-radius:99px;background:#fff;color:var(--plum)}
.rp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px}
.rp-card{display:flex;flex-direction:column;background:#fff;border-radius:18px;overflow:hidden;border-bottom:6px solid var(--mango);transition:transform .2s}
.rp-card:nth-child(3n+2){border-color:var(--chili)}
.rp-card:nth-child(3n){border-color:var(--leaf)}
.rp-card:hover{transform:translateY(-4px)}
.rp-card[hidden]{display:none}
.rp-img{width:100%;height:170px;object-fit:cover;display:grid;place-items:center;font-size:4rem;background:linear-gradient(135deg,#ffe29a,#ff9a8b)}
.rp-body{padding:16px;display:flex;flex-direction:column;gap:8px;flex:1}
.rp-body h3{margin:0;font-size:1.2rem;color:var(--plum)}
.rp-body p{margin:0;flex:1;color:#6d5a78}
.rp-price{font-size:1.3rem;font-weight:800;color:var(--chili)}
.rp-card form{display:flex;gap:10px;margin:0}
.rp-qty{display:flex;border:2px solid var(--plum);border-radius:99px;overflow:hidden}
.rp-qty button{width:34px;border:0;background:none;color:var(--plum);font-size:1.2rem;cursor:pointer}
.rp-qty input{width:40px;border:0;text-align:center;background:none;color:var(--plum);-moz-appearance:textfield;appearance:textfield}
.rp-qty input::-webkit-inner-spin-button{-webkit-appearance:none}
.rp-add{flex:1;padding:11px;border:0;border-radius:99px;background:var(--leaf);color:#fff;font-weight:700;cursor:pointer}
.rp-add:hover{background:var(--plum)}
.rp button:disabled{opacity:.45;cursor:not-allowed}
.rp :focus-visible{outline:3px solid var(--chili);outline-offset:2px}
.rp-empty{text-align:center;padding:30px}
@media (prefers-reduced-motion:reduce){.rp-card{transition:none}.rp-card:hover{transform:none}}

/* Full-screen frame */
body{overflow-x:clip}
.rp{width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;border-radius:0}
.rp-hero{min-height:40vh}
</style>

<div class="rp">
  <header class="rp-hero" style="background-image:linear-gradient(transparent 20%,rgba(30,8,45,.85)),url('<?= e($cover) ?>')">
    <div>
      <h1><?= e($r['name']) ?></h1>
      <span class="rp-tag"><?= e($r['cuisine']) ?></span>
      <span class="rp-tag">Delivery <?= money($r['delivery_fee']) ?></span>
      <span class="rp-tag <?= $r['is_open'] ? 'open' : 'closed' ?>"><?= $r['is_open'] ? 'Open now' : 'Closed' ?></span>
    </div>
  </header>

  <?php if (!$r['is_open']): ?><div class="error">This restaurant is closed. You can browse the menu but can’t order.</div><?php endif; ?>

  <input type="search" class="rp-search" id="rpSearch" placeholder="Search the menu" aria-label="Search the menu">

  <div class="rp-grid">
  <?php foreach ($menu as $m): $img = photo('menu', $m['id']) ?? stock($m['name'], (int)$m['id']); ?>
    <article class="rp-card">
      <img class="rp-img" src="<?= e($img) ?>" alt="" loading="lazy">
      <div class="rp-body">
        <h3><?= e($m['name']) ?></h3>
        <p><?= e($m['description']) ?></p>
        <span class="rp-price"><?= money($m['price']) ?></span>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $m['id'] ?>">
          <div class="rp-qty">
            <button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
            <input type="number" name="qty" value="1" min="1" max="20" aria-label="Quantity">
            <button type="button" data-step="1" aria-label="Increase quantity">+</button>
          </div>
          <button class="rp-add" <?= $r['is_open'] ? '' : 'disabled' ?>>Add to cart</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
  </div>

  <p class="rp-empty" id="rpEmpty" <?= $menu ? 'hidden' : '' ?>>No dishes to show.</p>
</div>

<script>
document.querySelectorAll('.rp [data-step]').forEach(btn => btn.addEventListener('click', () => {
  const input = btn.parentElement.querySelector('input');
  input.value = Math.max(1, Math.min(20, (+input.value || 1) + +btn.dataset.step));
}));
document.getElementById('rpSearch').addEventListener('input', event => {
  const term = event.target.value.trim().toLowerCase();
  let shown = 0;
  document.querySelectorAll('.rp-card').forEach(card => {
    card.hidden = !card.querySelector('.rp-body').textContent.toLowerCase().includes(term);
    if (!card.hidden) shown++;
  });
  document.getElementById('rpEmpty').hidden = shown > 0;
});
</script>
<?php include 'footer.php';