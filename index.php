<?php
require 'config.php';
$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare('SELECT * FROM restaurants WHERE name LIKE ? OR cuisine LIKE ? ORDER BY is_open DESC, name');
$st->execute(["%$q%", "%$q%"]);
$restaurants = $st->fetchAll();

/* Display only: returns the image path if the file exists, otherwise null */
function photo($name) {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = "images/$name.$ext";
        if (is_file(__DIR__ . '/' . $path)) return $path;
    }
    return null;
}
$hero = photo('hero') ?? stock('1504674900247-0877df9cc836', 1600);
/* Real photos from Unsplash. Your own files in images/ are used first. */
function stock($code, $width = 800) {
    return "https://images.unsplash.com/photo-$code?auto=format&fit=crop&q=70&w=$width";
}
function stockFor($cuisine, $id) {
    $photos = [
        'pizza'                => '1565299624946-b28f40a0ae38',
        'italian|pasta'        => '1473093295043-cdd812d0e601',
        'salad|vegan|healthy'  => '1512621776951-a57141f2eefd',
        'bbq|grill|kebab'      => '1555939594-58d7cb561ad1',
        'seafood|fish'         => '1467003909585-2f8a72700288',
        'breakfast|cafe|café'  => '1504754524776-8f4f37790ca0',
        'sandwich|bakery|deli' => '1482049016688-2d3e1b311543',
    ];
    foreach ($photos as $words => $code) {
        if (preg_match("/($words)/iu", (string)$cuisine)) return stock($code);
    }
    $other = ['1504674900247-0877df9cc836', '1546069901-ba9599a7e63c', '1555939594-58d7cb561ad1'];
    return stock($other[$id % count($other)]);
}
$cuisines = array_unique(array_filter(array_column($restaurants, 'cuisine')));
sort($cuisines);

/* New: most ordered dishes from open restaurants */
$popular = $q === '' ? $pdo->query("SELECT m.id, m.name, m.price, m.restaurant_id, r.name AS restaurant
    FROM menu_items m JOIN restaurants r ON r.id=m.restaurant_id AND r.is_open=1
    LEFT JOIN order_items oi ON oi.menu_item_id=m.id
    LEFT JOIN orders o ON o.id=oi.order_id AND o.status<>'cancelled'
    WHERE m.is_available=1 GROUP BY m.id
    ORDER BY SUM(IF(o.id IS NULL,0,oi.qty)) DESC, m.id DESC LIMIT 4")->fetchAll() : [];

/* WhatsApp: type your number between the quotes, for example 0771234567 */
$whatsapp = preg_replace(['/\D/', '/^0/'], ['', '94'], '0771234567');

/* Data the chatbot answers from */
$botShops = $pdo->query('SELECT id, name, cuisine, delivery_fee, is_open FROM restaurants ORDER BY name')->fetchAll();

$botDishes = $pdo->query('SELECT m.name, m.price, m.restaurant_id, r.name AS shop FROM menu_items m
    JOIN restaurants r ON r.id=m.restaurant_id WHERE m.is_available=1 AND r.is_open=1 ORDER BY m.price')->fetchAll();

$title = 'Restaurants'; include 'header.php'; ?>

<style>
.fd{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;--paper:#fff8ee;
    background:var(--paper);color:var(--plum);border-radius:24px;padding:clamp(12px,3vw,28px);font-family:system-ui,sans-serif}
.fd *{box-sizing:border-box}
.fd-hero{border-radius:20px;padding:clamp(32px,7vw,72px) 24px;color:#fff;
    background:linear-gradient(135deg,var(--chili),var(--plum));background-size:cover;background-position:center}
.fd-hero h1{margin:0 0 20px;font-size:clamp(2.2rem,6vw,3.8rem);line-height:1.05;color:#fff;max-width:12ch}
.fd-search{display:flex;gap:8px;max-width:520px;margin:0;padding:6px;background:#fff;border-radius:99px}
.fd-search input{flex:1;min-width:0;margin:0;border:0;background:none;color:var(--plum);padding:10px 16px;font-size:1rem}
.fd-search button{margin:0;border:0;border-radius:99px;padding:10px 22px;background:var(--mango);color:var(--plum);font-weight:800;cursor:pointer}
.fd-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:20px 0}
.fd-chip{border:2px solid var(--plum);border-radius:99px;padding:7px 16px;background:none;color:var(--plum);font-weight:700;cursor:pointer}
.fd-chip[aria-pressed="true"]{background:var(--plum);color:#fff}
.fd-open{margin-left:auto;font-weight:700;cursor:pointer}
.fd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px}
.fd-card{display:flex;flex-direction:column;background:#fff;border-radius:18px;overflow:hidden;border-bottom:6px solid var(--mango);color:var(--plum);text-decoration:none;transition:transform .2s}
.fd-item:nth-child(3n+2) .fd-card{border-color:var(--chili)}
.fd-item:nth-child(3n) .fd-card{border-color:var(--leaf)}
.fd-card:hover{transform:translateY(-4px)}
.fd-card[hidden]{display:none}
.fd-img{width:100%;height:180px;object-fit:cover;display:grid;place-items:center;font-size:4rem;background:linear-gradient(135deg,#ffe29a,#ff9a8b)}
.fd-card.closed .fd-img{filter:grayscale(1)}
.fd-body{padding:16px}
.fd-body h3{margin:0 0 6px;font-size:1.3rem;color:var(--plum)}
.fd-body p{margin:8px 0;color:#6d5a78}
.fd-badge{display:inline-block;padding:4px 12px;border-radius:99px;background:var(--leaf);color:#fff;font-size:.85rem;font-weight:700}
.closed .fd-badge{background:var(--chili)}
.fd :focus-visible{outline:3px solid var(--chili);outline-offset:2px}
.fd-empty{text-align:center;padding:30px}
@media (prefers-reduced-motion:reduce){.fd-card{transition:none}.fd-card:hover{transform:none}}

/* Full-screen frame */
body{overflow-x:clip}
.fd{
    width:100vw;
    margin-left:calc(50% - 50vw);
    min-height:100vh;
    border-radius:0;
}
.fd-item{position:relative}
.fd-item[hidden]{display:none}
.fd-item .fd-card{height:100%}
.fd-fav{position:absolute;top:10px;right:10px;width:44px;height:44px;margin:0;padding:0;border:0;border-radius:50%;background:#fff;color:var(--chili);font-size:1.5rem;cursor:pointer}
.fd-sort{width:auto;margin:0;padding:8px 14px;border:2px solid var(--plum);border-radius:99px;background:#fff;color:var(--plum);font:inherit}
.fd-surprise{border:0;border-radius:99px;padding:10px 18px;background:var(--mango);color:var(--plum);font-weight:800;cursor:pointer}
.fd h2{color:var(--plum);margin:28px 0 14px}
.fd-popular{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.fd-dish{display:flex;gap:12px;align-items:center;padding:10px;border-radius:16px;background:var(--plum);color:#fff;text-decoration:none}
.fd-dish img{width:72px;height:72px;border-radius:12px;object-fit:cover}
.fd-dish b{display:block;color:var(--mango)}
.cb-btn{position:fixed;right:18px;z-index:60;display:flex;align-items:center;justify-content:center;width:58px;height:58px;margin:0;padding:0;border:0;border-radius:50%;color:#fff;font-size:1.7rem;text-decoration:none;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,.3)}
.cb-wa{bottom:18px;background:#25d366}
.cb-open{bottom:88px;background:#e8344e}
.cb-box{position:fixed;right:18px;bottom:158px;z-index:60;display:flex;flex-direction:column;width:min(340px,calc(100vw - 36px));height:min(440px,calc(100vh - 250px));min-height:300px;border-radius:20px;overflow:hidden;background:#fff;color:#3b1452;box-shadow:0 20px 50px rgba(59,20,82,.35)}
.cb-box[hidden]{display:none}
.cb-head{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:#3b1452;color:#fff;font-weight:800}
.cb-head button{margin:0;padding:0 6px;border:0;background:none;color:#fff;font-size:1.4rem;cursor:pointer}
.cb-log{flex:1;overflow-y:auto;padding:12px;background:#fff8ee}
.cb-msg{width:fit-content;max-width:85%;margin:0 0 8px;padding:9px 13px;border-radius:14px;background:#fff;white-space:pre-line}
.cb-msg.me{margin-left:auto;background:#3b1452;color:#fff}
.cb-msg a{color:#c4203a;font-weight:700}
.cb-quick{display:flex;flex-wrap:wrap;gap:6px;padding:8px}
.cb-quick button{margin:0;padding:5px 11px;border:2px solid #3b1452;border-radius:99px;background:none;color:#3b1452;font-size:.85rem;cursor:pointer}
.cb-form{display:flex;gap:6px;margin:0;padding:8px;border-top:1px solid #eee}
.cb-form input{flex:1;min-width:0;margin:0}
.cb-form button{margin:0}
.cb-open{background:linear-gradient(135deg,#ffb627,#e8344e);animation:cbBounce 2.4s infinite}
@keyframes cbBounce{0%,70%,100%{transform:translateY(0)}80%{transform:translateY(-10px)}90%{transform:translateY(0) rotate(-12deg)}}
@media (prefers-reduced-motion:reduce){.cb-open{animation:none}}
.cb-head{background:linear-gradient(100deg,#3b1452,#e8344e)}
.cb-msg.typing{color:#8a7a94}
</style>
<div class="fd">
  <header class="fd-hero" style="background-image:linear-gradient(rgba(59,20,82,.55),rgba(59,20,82,.8)),url('<?= e($hero) ?>')">
    <h1><?= e(setting('home_title', 'Hungry? Pick a kitchen.')) ?></h1>
    <form method="get" class="fd-search">
      <input name="q" placeholder="Search by name or cuisine" value="<?= e($q) ?>" aria-label="Search by name or cuisine">
      <button>Search</button>
    </form>
  </header>

  <div class="fd-bar">
    <button type="button" class="fd-chip" data-cuisine="" aria-pressed="true">All</button>
    <?php foreach ($cuisines as $c): ?>
      <button type="button" class="fd-chip" data-cuisine="<?= e($c) ?>" aria-pressed="false"><?= e($c) ?></button>
    <?php endforeach; ?>
    <label class="fd-open"><input type="checkbox" id="fdOpen"> Open now only</label>
    <label><input type="checkbox" id="fdSaved"> Favourites only</label>
    <select class="fd-sort" id="fdSort" aria-label="Sort restaurants">
      <option value="">Recommended</option><option value="name">Name A–Z</option><option value="fee">Lowest delivery fee</option>
    </select>
  </div>
  <?php if ($q !== ''): ?><p>Results for “<?= e($q) ?>”. <a href="index.php">Show all restaurants</a></p><?php endif; ?>

  <div class="fd-grid">
  <?php foreach ($restaurants as $r): $img = photo('restaurants/' . (int)$r['id']) ?? stockFor($r['cuisine'], (int)$r['id']); ?>
    <div class="fd-item" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>" data-fee="<?= (float)$r['delivery_fee'] ?>">
    <a class="fd-card <?= $r['is_open'] ? '' : 'closed' ?>" href="restaurant.php?id=<?= $r['id'] ?>" data-cuisine="<?= e($r['cuisine']) ?>">
      <img class="fd-img" src="<?= e($img) ?>" alt="" loading="lazy">
      <div class="fd-body">
        <h3><?= e($r['name']) ?></h3>
        <div><?= e($r['cuisine']) ?> · Delivery <?= money($r['delivery_fee']) ?></div>
        <p><?= e($r['description']) ?></p>
        <span class="fd-badge"><?= $r['is_open'] ? 'Open now' : 'Closed now' ?></span>
      </div>
    </a>
    <button type="button" class="fd-fav" aria-pressed="false" aria-label="Favourite <?= e($r['name']) ?>">♡</button>
    </div>
  <?php endforeach; ?>
  </div>

  <?php if (!$restaurants): ?>
    <p class="fd-empty">No restaurants match “<?= e($q) ?>”. Try another search.</p>
  <?php else: ?>
    <p class="fd-empty" id="fdEmpty" hidden>No restaurants match these filters. Choose “All” or show closed ones.</p>
  <?php endif; ?>
</div>

<script>
(() => {
  let cuisine = '', saved = [];
  try { saved = JSON.parse(localStorage.getItem('dishrunFavs')) || []; } catch (e) {}
  const $ = id => document.getElementById(id);
  const grid = document.querySelector('.fd-grid');
  const items = [...document.querySelectorAll('.fd-item')];
  const chips = document.querySelectorAll('.fd-chip');

  function filter() {
    items.forEach(item => {
      const card = item.querySelector('.fd-card');
      item.hidden = (cuisine !== '' && card.dataset.cuisine !== cuisine) ||
                    ($('fdOpen').checked && card.classList.contains('closed')) ||
                    ($('fdSaved').checked && !saved.includes(item.dataset.id));
    });
    const empty = $('fdEmpty');
    if (empty) empty.hidden = items.some(item => !item.hidden);
  }
  function heart(item) {
    const button = item.querySelector('.fd-fav'), on = saved.includes(item.dataset.id);
    button.textContent = on ? '♥' : '♡';
    button.setAttribute('aria-pressed', on);
  }
  items.forEach(item => {
    heart(item);
    item.querySelector('.fd-fav').addEventListener('click', () => {
      const id = item.dataset.id;
      saved = saved.includes(id) ? saved.filter(x => x !== id) : [...saved, id];
      try { localStorage.setItem('dishrunFavs', JSON.stringify(saved)); } catch (e) {}
      heart(item);
      filter();
    });
  });
  chips.forEach(chip => chip.addEventListener('click', () => {
    cuisine = chip.dataset.cuisine;
    chips.forEach(c => c.setAttribute('aria-pressed', c === chip));
    filter();
  }));
  $('fdOpen').addEventListener('change', filter);
  $('fdSaved').addEventListener('change', filter);
  $('fdSort').addEventListener('change', event => {
    const by = event.target.value;
    const list = [...items];
    if (by === 'name') list.sort((a, b) => a.dataset.name.localeCompare(b.dataset.name));
    if (by === 'fee') list.sort((a, b) => a.dataset.fee - b.dataset.fee);
    list.forEach(item => grid.appendChild(item));
  });
  $('fdSurprise')?.addEventListener('click', () => {
    const open = items.filter(item => !item.hidden && !item.querySelector('.fd-card.closed'));
    if (open.length) location.href = open[Math.floor(Math.random() * open.length)].querySelector('a').href;
  });
})();
</script>
<div class="cb-box" id="cbBox" role="dialog" aria-label="Chat assistant" hidden>
  <div class="cb-head"><span>🍔 Foodie Bot</span><button type="button" id="cbClose" aria-label="Close chat">×</button></div>
  <div class="cb-log" id="cbLog" aria-live="polite"></div>
  <div class="cb-quick">
    <?php foreach (['🍕 Pizza', '🍛 Rice', '🥗 Salad', '💰 Under 1000', '🏪 Open now', '🛵 Track order'] as $ask): ?><button type="button"><?= e($ask) ?></button><?php endforeach; ?>
  </div>
  <form class="cb-form" id="cbForm"><input id="cbInput" placeholder="Ask me something" aria-label="Your message" autocomplete="off"><button>Send</button></form>
</div>
<button type="button" class="cb-btn cb-open" id="cbOpen" aria-label="Open food chat">🍔</button>
<a class="cb-btn cb-wa" aria-label="Chat on WhatsApp"
  <?php if ($whatsapp): ?>href="https://wa.me/<?= e($whatsapp) ?>?text=<?= rawurlencode('Hello, I need help with my order.') ?>" target="_blank" rel="noopener"
  <?php else: ?>href="#" onclick="alert('Add your WhatsApp number in index.php'); return false"<?php endif; ?>>
  <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21l1.7-5A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 9c0 3 3 6 6 6l1-1.5-2.500-1-1 1c-1-.4-2-1.400-2.500-2.500l1-1-1-2.500z"/></svg>
</a>

<script>
(() => {
  const shops = <?= json_encode($botShops, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const currency = <?= json_encode(CURRENCY) ?>;
  const box = document.getElementById('cbBox'), log = document.getElementById('cbLog'), input = document.getElementById('cbInput');
  const open = shops.filter(s => Number(s.is_open));
  const dishes = <?= json_encode($botDishes, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const whatsapp = <?= json_encode($whatsapp) ?>;
  const dishLinks = list => list.slice(0, 5).map(d => [d.name + ' · ' + currency + ' ' + Number(d.price).toFixed(2) + ' · ' + d.shop, 'restaurant.php?id=' + d.restaurant_id]);
  const waLink = text => [['Continue on WhatsApp', 'https://wa.me/' + whatsapp + '?text=' + encodeURIComponent(text)]];

  function say(text, mine, links = []) {
    const msg = document.createElement('div');
    msg.className = mine ? 'cb-msg me' : 'cb-msg';
    msg.textContent = text;
    links.forEach(([label, url]) => {
      const a = document.createElement('a');
      a.href = url; a.textContent = label;
      msg.append(document.createElement('br'), a);
    });
    log.append(msg);
    log.scrollTop = log.scrollHeight;
  }
  const shopLinks = list => list.slice(0, 6).map(s => [s.name + ' (' + currency + ' ' + Number(s.delivery_fee).toFixed(2) + ' delivery)', 'restaurant.php?id=' + s.id]);

  function answer(question) {
    const q = question.toLowerCase().trim();
    if (/whatsapp|human|agent|call/.test(q)) return whatsapp ? say('Chat with our team:', false, waLink('Hello, I need help.')) : say('WhatsApp isn’t set up yet.');
    if (/surprise|recommend|suggest/.test(q)) return dishes.length ? say('How about this?', false, dishLinks([dishes[Math.floor(Math.random() * dishes.length)]])) : say('No dishes are available right now.');
    const budget = q.match(/(?:under|below|less than)\s*(?:rs\.?\s*)?(\d+)/);
    if (budget) {
      const fits = dishes.filter(d => Number(d.price) <= Number(budget[1]));
      return say(fits.length ? 'Dishes within your budget:' : 'Nothing is that cheap right now.', false, dishLinks(fits));
    }
    const words = q.match(/[a-z]{4,}/g) || [];
    const skip = ['open', 'order', 'food', 'menu', 'with', 'have', 'want', 'restaurant', 'delivery', 'track', 'show', 'what', 'your'];
    const matched = dishes.filter(d => words.some(w => !skip.includes(w) && d.name.toLowerCase().includes(w)));
    if (matched.length) return say('Tasty matches:', false, dishLinks(matched));
    const found = shops.filter(s => q.includes(s.name.toLowerCase()) || (s.cuisine && q.includes(s.cuisine.toLowerCase())));
    if (found.length) return say('Here is what I found:', false, shopLinks(found));
    if (/cancel/.test(q)) return say('You can cancel an order while it is pending.', false, [['My orders', 'orders.php']]);
    if (/track|status|where/.test(q)) return say('You can see your order status here:', false, [['My orders', 'orders.php']]);
    if (/pay|cash|card/.test(q)) return say('You can pay by cash or card on delivery.');
    if (/cheap|fee|delivery/.test(q)) return say('Lowest delivery fees among open restaurants:', false, shopLinks([...open].sort((a, b) => a.delivery_fee - b.delivery_fee)));
    if (/how|order/.test(q)) return say('1. Choose a restaurant.\n2. Add dishes to your cart.\n3. Log in, enter your address and place the order.', false, [['View cart', 'cart.php']]);
    if (/open|restaurant|food|menu|eat|hungry/.test(q)) return say(open.length ? 'Open right now:' : 'No restaurants are open right now.', false, shopLinks(open));
    if (/\b(hi|hello|hey)\b/.test(q)) return say('Hello! Ask me about restaurants, delivery, payment or your order.');
    say('Sorry, I don’t know that yet. Try a button below or a dish name.', false, whatsapp ? waLink(question) : []);
  }
  function ask(text) {
    say(text, true);
    const typing = document.createElement('div');
    typing.className = 'cb-msg typing';
    typing.textContent = 'Typing…';
    log.append(typing);
    log.scrollTop = log.scrollHeight;
    setTimeout(() => { typing.remove(); answer(text); }, 500);
  }
  function toggle(show) {
    box.hidden = !show;
    if (show && !log.children.length) {
      const hour = new Date().getHours();
      say((hour < 12 ? 'Good morning! 🍳' : hour < 17 ? 'Good afternoon! 🍛' : 'Good evening! 🍕') + ' Type a dish, or a budget such as “under 1000”.');
    }
    if (show) input.focus();
  }
  document.getElementById('cbOpen').addEventListener('click', () => toggle(box.hidden));
  document.getElementById('cbClose').addEventListener('click', () => toggle(false));
  document.querySelectorAll('.cb-quick button').forEach(b => b.addEventListener('click', () => ask(b.textContent)));
  document.getElementById('cbForm').addEventListener('submit', event => {
    event.preventDefault();
    const text = input.value.trim();
    if (text) ask(text);
    input.value = '';
  });
})();
</script>
<?php include 'footer.php';