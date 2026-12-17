<?php
require 'config.php';
// Creates the feedback table the first time it is needed
$pdo->exec('CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  restaurant_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment VARCHAR(500) NOT NULL,
  reply VARCHAR(500) NOT NULL DEFAULT \'\',
  approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_review (user_id, restaurant_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
)');
$shops = $pdo->query('SELECT id, name FROM restaurants ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    check_csrf();
    $shop = (int)($_POST['restaurant_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = mb_substr(trim($_POST['comment'] ?? ''), 0, 500);
    if (!in_array($shop, array_map('intval', array_column($shops, 'id')), true) || $rating < 1 || $rating > 5 || $comment === '') {
        $_SESSION['flash'] = 'Choose a restaurant, a star rating and write a comment.';
    } else {
        // One review per customer per restaurant. An edited review is checked again.
        $pdo->prepare("INSERT INTO feedback (user_id,restaurant_id,rating,comment) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment), approved=0, reply=''")
            ->execute([user()['id'], $shop, $rating, $comment]);
        $_SESSION['flash'] = 'Thank you! Your review will appear after approval.';
    }
    redirect('feedback.php');
}

$rows = $pdo->query("SELECT f.*, u.name AS customer, r.name AS restaurant,
    EXISTS(SELECT 1 FROM orders o WHERE o.user_id=f.user_id AND o.restaurant_id=f.restaurant_id AND o.status='delivered') AS verified
    FROM feedback f JOIN users u ON u.id=f.user_id JOIN restaurants r ON r.id=f.restaurant_id
    WHERE f.approved=1 ORDER BY f.created_at DESC")->fetchAll();
$total = count($rows);
$average = $total ? array_sum(array_column($rows, 'rating')) / $total : 0;
$counts = array_count_values(array_column($rows, 'rating'));
/* New: rating per restaurant, and the customer's own earlier reviews */
$perShop = [];
foreach ($rows as $f) $perShop[$f['restaurant']][] = $f['rating'];
$perShop = array_map(fn($x) => [array_sum($x) / count($x), count($x)], $perShop);
uasort($perShop, fn($a, $b) => $b <=> $a);
$mine = [];
if (user()) {
    $st = $pdo->prepare('SELECT restaurant_id, rating, comment FROM feedback WHERE user_id=?');
    $st->execute([user()['id']]);
    foreach ($st as $m) $mine[$m['restaurant_id']] = $m;
}

/* New: verified count & common highlight tallies */
$verifiedCount = count(array_filter($rows, fn($r) => !empty($r['verified'])));
$highlights = [
    'Tasty food'    => 0,
    'Fast delivery' => 0,
    'Good value'    => 0,
    'Food was cold' => 0,
    'Late delivery' => 0,
];
foreach ($rows as $r) {
    $cLower = mb_strtolower($r['comment']);
    foreach ($highlights as $kw => $_) {
        if (mb_strpos($cLower, mb_strtolower($kw)) !== false) $highlights[$kw]++;
    }
}
$highlights = array_filter($highlights);

/* ===== NEW: data for the advanced features ===== */
$positivePct = $total ? round(100 * count(array_filter($rows, fn($r) => $r['rating'] >= 4)) / $total) : 0;
$repliedPct  = $total ? round(100 * count(array_filter($rows, fn($r) => $r['reply'] !== '')) / $total) : 0;
$verifiedPct = $total ? round(100 * $verifiedCount / $total) : 0;

/* Average rating for each of the last 6 months, drawn as a small line chart */
$trend = [];
for ($i = 5; $i >= 0; $i--) $trend[date('Y-m', mktime(0, 0, 0, (int)date('n') - $i, 1))] = [];
foreach ($rows as $r) { $k = date('Y-m', strtotime($r['created_at'])); if (isset($trend[$k])) $trend[$k][] = (int)$r['rating']; }
$pts = []; $dots = ''; $labels = ''; $i = 0;
foreach ($trend as $k => $list) {
    $x = 20 + $i++ * 44; $labels .= '<text x="' . $x . '" y="76" text-anchor="middle">' . date('M', strtotime($k . '-01')) . '</text>';
    if ($list) {
        $avg = array_sum($list) / count($list); $y = round(60 - ($avg - 1) / 4 * 50, 1); $pts[] = $x . ',' . $y;
        $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="4"><title>' . date('M Y', strtotime($k . '-01')) . ': ' . number_format($avg, 1) . ' stars (' . count($list) . ')</title></circle>';
    }
}
$spark = '<svg class="fb-spark" viewBox="0 0 260 80" role="img" aria-label="Average rating per month for the last 6 months">'
    . ($pts ? '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="#e8344e" stroke-width="3"/>' : '') . $dots . $labels . '</svg>';

/* The customer's own reviews (including the ones still waiting for approval) and restaurants still to review */
$myReviews = []; $waiting = [];
if (user()) {
    $st = $pdo->prepare('SELECT f.id, f.restaurant_id, f.rating, f.comment, f.reply, f.approved, r.name AS restaurant
        FROM feedback f JOIN restaurants r ON r.id=f.restaurant_id WHERE f.user_id=? ORDER BY f.created_at DESC');
    $st->execute([user()['id']]); $myReviews = $st->fetchAll();
    $st = $pdo->prepare("SELECT DISTINCT r.id, r.name FROM orders o JOIN restaurants r ON r.id=o.restaurant_id
        WHERE o.user_id=? AND o.status='delivered' ORDER BY r.name");
    $st->execute([user()['id']]);
    $waiting = array_values(array_filter($st->fetchAll(), fn($w) => !isset($mine[$w['id']])));
}
$pendingMine = count(array_filter($myReviews, fn($m) => !$m['approved']));

$title = 'Customer feedback'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .fb){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.fb{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;background:#fff8ee;color:var(--plum)}
.fb *{box-sizing:border-box}
.fb-hero{text-align:center;padding:48px 20px;background:var(--plum);color:#fff}
.fb-hero h1{margin:0;color:#fff}
.fb-big{font-size:3.6rem;font-weight:800;color:var(--mango)}
.fb-wrap{display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start;max-width:1100px;margin:auto;padding:28px 5vw}
.fb-side{flex:1 1 300px}.fb-list{flex:2 1 340px;min-width:0}
.fb-box{background:#fff;border-radius:18px;padding:20px;margin-bottom:16px}
.fb-bar{display:flex;gap:10px;align-items:center}.fb-bar progress{flex:1;accent-color:var(--mango)}
.fb-stars{display:flex;flex-direction:row-reverse;justify-content:flex-end}
.fb-stars input{position:absolute;opacity:0;width:1px}
.fb-stars label{margin:0;font-size:2.4rem;color:#ddd0e2;cursor:pointer}
.fb-stars input:checked~label,.fb-stars label:hover,.fb-stars label:hover~label{color:var(--mango)}
.fb-stars input:focus-visible+label{outline:3px solid var(--chili)}
.fb-filter{width:auto;margin-bottom:16px}
.fb-card{border-left:6px solid var(--mango)}
.fb-card[hidden]{display:none}
.fb-gold{color:#c98200;font-size:1.3rem}
.fb-badge{padding:3px 10px;border-radius:99px;background:var(--leaf);color:#fff;font-size:.8rem;font-weight:700}
.fb-reply{background:#f3eaf6;border-radius:12px;padding:12px}
.fb-tools{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}
.fb-tools>*{flex:1 1 140px;width:auto;margin:0}
.fb-tags{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}
.fb .fb-tag{margin:0;padding:6px 12px;border:2px solid var(--plum);border-radius:99px;background:none;color:var(--plum);font-size:.9rem}
.fb-mood{min-height:1.5em;margin:0;font-weight:700}
.fb-note{color:#8a5200;font-weight:700}
.fb-top{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #eee}
.fb-more{display:block;margin:0 auto}
.fb .fb-more[hidden]{display:none}

/* ===== Advanced additions ===== */
.fb-meta-pills{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:12px}
.fb-pill{background:rgba(255,255,255,.14);color:#fff;padding:4px 12px;border-radius:99px;font-size:.85rem;font-weight:700}
.fb-sub-tools{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px}
.fb .fb-check-pill,.fb .fb-reset-btn{margin:0;padding:6px 14px;border-radius:99px;border:2px solid var(--plum);background:#fff;color:var(--plum);font-size:.88rem;font-weight:700;cursor:pointer}
.fb .fb-check-pill.on{background:var(--leaf);border-color:var(--leaf);color:#fff}
.fb .fb-reset-btn{border-color:transparent;background:none;text-decoration:underline;font-weight:700}
.fb-card-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-top:10px}
.fb .fb-helpful{margin:0;padding:4px 12px;border-radius:99px;border:1.5px solid rgba(59,20,82,.25);background:#fff8ee;color:var(--plum);font-size:.85rem;font-weight:700;cursor:pointer}
.fb .fb-helpful.voted{background:var(--plum);border-color:var(--plum);color:#fff}
.fb-count-warn{color:var(--chili);font-weight:700}
.fb-dish-row{margin-top:8px}
.fb-dish-row input{width:100%;padding:8px 12px;border:1.5px solid rgba(59,20,82,.25);border-radius:10px;font:inherit;background:#fff8ee;color:var(--plum)}
.fb-all-shops{margin-top:8px;font-size:.9rem}
.fb-all-shops summary{cursor:pointer;font-weight:700;padding:6px 0}
</style>
<style>
/* ===== NEW: advanced features ===== */
.fb-starrow{margin-top:4px;font-size:1.7rem;letter-spacing:4px;background:linear-gradient(90deg,var(--mango) var(--p),rgba(255,255,255,.3) var(--p));-webkit-background-clip:text;background-clip:text;color:transparent}
.fb-ins-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:12px 0;text-align:center}
.fb-ins-grid b{display:block;font-size:1.5rem;color:var(--chili)}
.fb-ins-grid span{font-size:.8rem;color:#6d5a78}
.fb-spark{display:block;width:100%;height:auto}
.fb-spark circle{fill:var(--mango);stroke:var(--plum);stroke-width:2}
.fb-spark text{fill:#6d5a78;font-size:10px}
.fb .fb-chip2,.fb .fb-edit-btn,.fb .fb-link-btn,.fb .fb-share{margin:0;padding:6px 14px;border:2px solid var(--plum);border-radius:99px;background:none;color:var(--plum);font:inherit;font-size:.88rem;font-weight:700;cursor:pointer}
.fb .fb-chip2:hover,.fb .fb-edit-btn:hover,.fb .fb-link-btn:hover,.fb .fb-share:hover{background:var(--plum);color:#fff}
.fb-state{display:inline-block;padding:2px 10px;border-radius:99px;font-size:.78rem;font-weight:800}
.fb-state.ok{background:#d9f7ec;color:#075c43}.fb-state.wait{background:#fff4d1;color:#8a5200}
.fb-mine-row{padding:12px 0;border-bottom:1px solid #eee}.fb-mine-row:last-child{border-bottom:0}
.fb-mine-row p{margin:6px 0}
.fb-card.fb-flash{animation:fbflash 2.4s ease}
@keyframes fbflash{0%,60%{box-shadow:0 0 0 4px var(--chili)}100%{box-shadow:0 0 0 0 transparent}}
.fb-fab{position:fixed;right:18px;bottom:18px;z-index:40;padding:13px 22px;border-radius:99px;background:var(--chili);color:#fff;font-weight:800;text-decoration:none;box-shadow:0 8px 24px rgba(0,0,0,.25)}
.fb-fab[hidden]{display:none}
.fb-fab:focus-visible{outline:3px solid var(--mango);outline-offset:2px}
.fb-toast{position:fixed;left:50%;bottom:84px;z-index:60;transform:translateX(-50%) translateY(20px);padding:10px 20px;border-radius:99px;background:var(--plum);color:#fff;font-weight:700;opacity:0;pointer-events:none;transition:.25s}
.fb-toast.show{opacity:1;transform:translateX(-50%)}
@media (prefers-reduced-motion:reduce){.fb-toast{transition:none}.fb-card.fb-flash{animation:none}}
</style>

<div class="fb">
  <header class="fb-hero">
    <h1>Customer feedback</h1>
    <div class="fb-big"><?= $total ? number_format($average, 1) . ' ★' : '☆' ?></div>
    <div><?= $total ?> review<?= $total === 1 ? '' : 's' ?></div>
    <?php if ($total): ?><div class="fb-starrow" style="--p:<?= (int)round($average / 5 * 100) ?>%" aria-hidden="true">★★★★★</div><?php endif; ?>
    <?php if ($total): ?>
      <div class="fb-meta-pills">
        <span class="fb-pill">✓ <?= $verifiedCount ?> verified order<?= $verifiedCount === 1 ? '' : 's' ?></span>
        <?php foreach (array_slice($highlights, 0, 3, true) as $kw => $cnt): ?>
          <span class="fb-pill">#<?= e($kw) ?> (<?= $cnt ?>)</span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if (is_admin()): ?><div class="fb-meta-pills"><a class="fb-pill" href="admin/feedback.php">⚙ Moderate reviews</a></div><?php endif; ?>
  </header>

  <div class="fb-wrap">
    <div class="fb-side">
      <div class="fb-box">
        <?php for ($s = 5; $s >= 1; $s--): ?>
          <div class="fb-bar"><span><?= $s ?>★</span><progress max="<?= max(1, $total) ?>" value="<?= $counts[$s] ?? 0 ?>"></progress><span><?= $counts[$s] ?? 0 ?></span></div>
        <?php endfor; ?>
      </div>
      <?php if ($total): ?>
        <div class="fb-box">
          <strong>📊 Insights</strong>
          <div class="fb-ins-grid">
            <div><b><?= $positivePct ?>%</b><span>positive (4–5 stars)</span></div>
            <div><b><?= $repliedPct ?>%</b><span>got a reply</span></div>
            <div><b><?= $verifiedPct ?>%</b><span>verified orders</span></div>
          </div>
          <?= $spark ?>
          <small>Average rating, last 6 months</small>
        </div>
      <?php endif; ?>
      <?php if ($perShop): ?>
        <div class="fb-box">
          <strong>🏆 Top rated</strong>
          <?php foreach (array_slice($perShop, 0, 3, true) as $name => [$avg, $n]): ?>
            <div class="fb-top"><span><?= e($name) ?></span><span><?= number_format($avg, 1) ?> ★ (<?= $n ?>)</span></div>
          <?php endforeach; ?>
          <?php if (count($perShop) > 3): ?>
            <details class="fb-all-shops">
              <summary>All rated restaurants (<?= count($perShop) ?>)</summary>
              <?php foreach (array_slice($perShop, 3, null, true) as $name => [$avg, $n]): ?>
                <div class="fb-top"><span><?= e($name) ?></span><span><?= number_format($avg, 1) ?> ★ (<?= $n ?>)</span></div>
              <?php endforeach; ?>
            </details>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if ($waiting): ?>
        <div class="fb-box">
          <strong>⭐ How was your order?</strong>
          <p>You received food from these restaurants but have not reviewed them yet:</p>
          <div class="fb-tags"><?php foreach ($waiting as $w): ?><button type="button" class="fb-chip2 fb-pick" data-shop="<?= (int)$w['id'] ?>"><?= e($w['name']) ?></button><?php endforeach; ?></div>
        </div>
      <?php endif; ?>
      <?php if ($myReviews): ?>
        <div class="fb-box">
          <strong>📝 My reviews</strong>
          <?php if ($pendingMine): ?><span class="fb-state wait"><?= $pendingMine ?> waiting for approval</span><?php endif; ?>
          <?php foreach ($myReviews as $m): ?>
            <div class="fb-mine-row">
              <div><b><?= e($m['restaurant']) ?></b> <span class="fb-gold" aria-label="<?= (int)$m['rating'] ?> out of 5"><?= str_repeat('★', $m['rating']) . str_repeat('☆', 5 - $m['rating']) ?></span></div>
              <span class="fb-state <?= $m['approved'] ? 'ok' : 'wait' ?>"><?= $m['approved'] ? 'Published' : 'Waiting for approval' ?></span>
              <p><?= e(mb_strimwidth($m['comment'], 0, 120, '…')) ?></p>
              <?php if ($m['reply'] !== ''): ?><p class="fb-reply"><strong>Reply:</strong> <?= e($m['reply']) ?></p><?php endif; ?>
              <button type="button" class="fb-edit-btn" data-shop="<?= (int)$m['restaurant_id'] ?>">Edit this review</button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="fb-box">
      <?php if (user()): ?>
        <form method="post">
          <?= csrf_field() ?>
          <label for="fbShop">Restaurant</label>
          <select id="fbShop" name="restaurant_id" required><option value="">Choose one</option><?php foreach ($shops as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
          <p class="fb-note" id="fbEdit" hidden>You already reviewed this restaurant. Sending again replaces it and needs approval.</p>
          <label>Your rating</label>
          <div class="fb-stars">
            <?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>" required><label for="star<?= $s ?>" title="<?= $s ?> stars" aria-label="<?= $s ?> stars">★</label><?php endfor; ?>
          </div>
          <p class="fb-mood" id="fbMood" aria-live="polite"></p>
          <label for="fbText">Comment</label>
          <div class="fb-tags">
            <?php foreach (['Tasty food', 'Fast delivery', 'Good value', 'Food was cold', 'Late delivery'] as $tag): ?><button type="button" class="fb-tag">+ <?= e($tag) ?></button><?php endforeach; ?>
          </div>
          <div class="fb-dish-row">
            <input type="text" id="fbDish" placeholder="Optional: dish ordered (e.g. Kottu, Pizza)" aria-label="Dish ordered">
          </div>
          <textarea id="fbText" name="comment" rows="4" maxlength="500" required></textarea>
          <small><span id="fbCount">0</span>/500</small>
          <p><button>Send feedback</button></p>
        </form>
      <?php else: ?>
        <p><a class="btn" href="login.php">Log in to leave feedback</a></p>
      <?php endif; ?>
      </div>
    </div>

    <div class="fb-list">
      <div class="fb-tools">
        <select id="fbFilter" aria-label="Filter by restaurant"><option value="">All restaurants</option><?php foreach ($shops as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
        <select id="fbStarFilter" aria-label="Filter by stars"><option value="">All stars</option><?php for ($s = 5; $s >= 1; $s--): ?><option value="<?= $s ?>"><?= $s ?> stars</option><?php endfor; ?></select>
        <select id="fbSort" aria-label="Sort reviews"><option value="">Newest</option><option value="high">Highest rated</option><option value="low">Lowest rated</option></select>
        <input type="search" id="fbSearch" placeholder="Search reviews" aria-label="Search reviews">
      </div>
      <div class="fb-sub-tools">
        <button type="button" class="fb-check-pill" id="fbVerifiedOnly" aria-pressed="false">✓ Verified orders only</button>
        <button type="button" class="fb-reset-btn" id="fbResetFilters">Reset filters</button>
      </div>
      <?php foreach ($rows as $f): ?>
        <article class="fb-box fb-card" data-id="<?= (int)$f['id'] ?>" data-shop="<?= (int)$f['restaurant_id'] ?>" data-rating="<?= (int)$f['rating'] ?>" data-verified="<?= $f['verified'] ? '1' : '0' ?>">
          <div class="fb-gold" aria-label="<?= (int)$f['rating'] ?> out of 5"><?= str_repeat('★', $f['rating']) . str_repeat('☆', 5 - $f['rating']) ?></div>
          <strong><?= e($f['customer']) ?></strong> on <?= e($f['restaurant']) ?>
          <?php if ($f['verified']): ?><span class="fb-badge">Verified order</span><?php endif; ?>
          <p><?= nl2br(e($f['comment'])) ?></p>
          <?php if ($f['reply'] !== ''): ?><p class="fb-reply"><strong>Reply:</strong> <?= nl2br(e($f['reply'])) ?></p><?php endif; ?>
          <div class="fb-card-foot">
            <small><?= e(date('d M Y', strtotime($f['created_at']))) ?></small>
            <button type="button" class="fb-helpful" data-review-id="<?= (int)$f['id'] ?>">👍 Helpful (<span class="fb-h-count">0</span>)</button>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="fb-box">No reviews yet. Be the first!</div><?php endif; ?>
      <p class="fb-box" id="fbNone" hidden>No reviews match these filters.</p>
      <button type="button" class="fb-more" id="fbMore" hidden>Show more reviews</button>
    </div>
  </div>
</div>

<a class="fb-fab" id="fbFab" href="<?= user() ? '#' : 'login.php' ?>">✍ Write a review</a>
<div class="fb-toast" id="fbToast" role="status" aria-live="polite"></div>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const cards = [...document.querySelectorAll('.fb-card')];
  let limit = 5;
  let verifiedOnly = false;

  function show() {
    const shop = $('fbFilter').value, stars = $('fbStarFilter').value, term = $('fbSearch').value.trim().toLowerCase();
    const sort = $('fbSort').value;
    const list = [...cards];
    if (sort) list.sort((a, b) => sort === 'high' ? b.dataset.rating - a.dataset.rating : a.dataset.rating - b.dataset.rating);
    let found = 0;
    list.forEach(card => {
      const match = (!shop || card.dataset.shop === shop) &&
                    (!stars || card.dataset.rating === stars) &&
                    (!verifiedOnly || card.dataset.verified === '1') &&
                    card.textContent.toLowerCase().includes(term);
      if (match) found++;
      card.hidden = !match || found > limit;
      $('fbNone').before(card);
    });
    $('fbNone').hidden = found > 0 || !cards.length;
    $('fbMore').hidden = found <= limit;
  }
  ['fbFilter', 'fbStarFilter', 'fbSort', 'fbSearch'].forEach(id => $(id).addEventListener('input', () => { limit = 5; show(); }));
  $('fbMore').addEventListener('click', () => { limit += 5; show(); });

  const verBtn = $('fbVerifiedOnly');
  if (verBtn) {
    verBtn.addEventListener('click', () => {
      verifiedOnly = !verifiedOnly;
      verBtn.classList.toggle('on', verifiedOnly);
      verBtn.setAttribute('aria-pressed', String(verifiedOnly));
      limit = 5;
      show();
    });
  }
  const resetBtn = $('fbResetFilters');
  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      $('fbFilter').value = '';
      $('fbStarFilter').value = '';
      $('fbSort').value = '';
      $('fbSearch').value = '';
      verifiedOnly = false;
      if (verBtn) { verBtn.classList.remove('on'); verBtn.setAttribute('aria-pressed', 'false'); }
      limit = 5;
      show();
    });
  }

  // Helpful votes stored locally per browser
  const storageKey = 'fb_helpful_votes_v1';
  let votes = {};
  try { votes = JSON.parse(localStorage.getItem(storageKey) || '{}'); } catch (_) {}
  document.querySelectorAll('.fb-helpful').forEach(btn => {
    const id = btn.dataset.reviewId;
    const span = btn.querySelector('.fb-h-count');
    const applyState = () => {
      const active = !!votes[id];
      btn.classList.toggle('voted', active);
      span.textContent = active ? '1' : '0';
    };
    applyState();
    btn.addEventListener('click', () => {
      votes[id] = !votes[id];
      try { localStorage.setItem(storageKey, JSON.stringify(votes)); } catch (_) {}
      applyState();
    });
  });

  show();

  const text = $('fbText');
  if (!text) return;
  const mine = <?= json_encode((object)$mine, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const moods = ['', '😞 Very bad', '🙁 Not good', '😐 Okay', '🙂 Good', '🤩 Excellent'];
  const count = () => {
    const len = text.value.length;
    $('fbCount').textContent = len;
    $('fbCount').parentElement.classList.toggle('fb-count-warn', len >= 450);
  };
  const mood = () => {
    const picked = document.querySelector('.fb-stars input:checked');
    $('fbMood').textContent = picked ? moods[picked.value] : '';
  };
  text.addEventListener('input', count);
  document.querySelectorAll('.fb-stars input').forEach(star => star.addEventListener('change', mood));
  document.querySelectorAll('.fb-tag').forEach(tag => tag.addEventListener('click', () => {
    text.value = (text.value.trim() + ' ' + tag.textContent.replace('+ ', '') + '.').trim().slice(0, 500);
    count();
  }));
  const dishInput = $('fbDish');
  if (dishInput) {
    dishInput.addEventListener('change', () => {
      const dish = dishInput.value.trim();
      if (!dish) return;
      const prefix = `[${dish}] `;
      if (!text.value.startsWith(prefix)) {
        text.value = (prefix + text.value).slice(0, 500);
        count();
      }
    });
  }
  $('fbShop').addEventListener('change', event => {
    const old = mine[event.target.value];
    $('fbEdit').hidden = !old;
    document.querySelectorAll('.fb-stars input').forEach(star => star.checked = !!old && star.value == old.rating);
    text.value = old ? old.comment : '';
    count();
    mood();
  });
})();
</script>
<script>
/* ===== NEW: advanced features ===== */
(() => {
  const $ = id => document.getElementById(id);
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const toast = $('fbToast'); let timer;
  const say = t => { toast.textContent = t; toast.classList.add('show'); clearTimeout(timer); timer = setTimeout(() => toast.classList.remove('show'), 2000); };
  const copy = async text => {
    try { await navigator.clipboard.writeText(text); }
    catch (e) { const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (x) {} t.remove(); }
    say('Link copied');
  };

  /* Percentages beside the star bars */
  document.querySelectorAll('.fb-bar').forEach(bar => {
    const p = bar.querySelector('progress'), last = bar.lastElementChild;
    last.textContent += ' · ' + (p.max ? Math.round(100 * p.value / p.max) : 0) + '%';
  });

  /* Jump to the review form, preselecting a restaurant (the page's own handler loads an earlier review for editing) */
  const shop = $('fbShop'), formBox = shop ? shop.closest('.fb-box') : null;
  const goForm = () => { if (formBox) { formBox.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' }); shop.focus({ preventScroll: true }); } };
  document.querySelectorAll('.fb-pick, .fb-edit-btn').forEach(b => b.addEventListener('click', () => {
    if (!shop) return;
    shop.value = b.dataset.shop; shop.dispatchEvent(new Event('change', { bubbles: true })); goForm();
  }));

  /* Floating "Write a review" button: hidden while the form is on screen */
  const fab = $('fbFab');
  if (shop && formBox) {
    fab.addEventListener('click', e => { e.preventDefault(); goForm(); });
    new IntersectionObserver(([en]) => { fab.hidden = en.isIntersecting; }).observe(formBox);
  }

  /* A link to each review */
  const more = $('fbMore');
  document.querySelectorAll('.fb-card').forEach(card => {
    card.id = 'review-' + card.dataset.id;
    const b = document.createElement('button'); b.type = 'button'; b.className = 'fb-link-btn'; b.textContent = '🔗 Copy link';
    b.addEventListener('click', () => copy(location.origin + location.pathname + '#' + card.id));
    card.querySelector('.fb-card-foot').append(b);
  });
  const openHash = () => {
    const m = location.hash.match(/^#review-(\d+)$/), card = m && $('review-' + m[1]);
    if (!card) return;
    const reveal = () => { let n = 0; while (card.hidden && !more.hidden && n++ < 50) more.click(); };
    reveal();
    if (card.hidden) { $('fbResetFilters').click(); reveal(); }
    if (card.hidden) return;
    card.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
    card.classList.remove('fb-flash'); void card.offsetWidth; card.classList.add('fb-flash');
  };

  /* Filters kept in the address bar, so a filtered list can be shared */
  const map = { fbFilter: 'shop', fbStarFilter: 'stars', fbSort: 'sort', fbSearch: 'q' }, ver = $('fbVerifiedOnly');
  const sync = () => {
    const p = new URLSearchParams();
    Object.entries(map).forEach(([id, k]) => { const v = $(id).value.trim(); if (v) p.set(k, v); });
    if (ver.classList.contains('on')) p.set('verified', '1');
    const q = p.toString(); history.replaceState(null, '', location.pathname + (q ? '?' + q : '') + location.hash);
  };
  const qs = new URLSearchParams(location.search);
  Object.entries(map).forEach(([id, k]) => { if (qs.has(k)) $(id).value = qs.get(k); });
  if ([...qs.keys()].length) $('fbFilter').dispatchEvent(new Event('input', { bubbles: true }));
  if (qs.get('verified') === '1') ver.click();
  Object.keys(map).forEach(id => $(id).addEventListener('input', sync));
  ver.addEventListener('click', () => setTimeout(sync));
  $('fbResetFilters').addEventListener('click', () => setTimeout(sync));
  const share = document.createElement('button'); share.type = 'button'; share.className = 'fb-share'; share.textContent = '🔗 Share these filters';
  share.addEventListener('click', () => copy(location.href));
  document.querySelector('.fb-sub-tools').append(share);
  openHash(); addEventListener('hashchange', openHash);

  /* "/" jumps to the search box */
  addEventListener('keydown', e => {
    if (e.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) { e.preventDefault(); $('fbSearch').focus(); }
  });

  /* The review draft is kept if the page is closed by accident */
  const text = $('fbText');
  if (text) {
    const key = 'fb_draft_v1', picked = () => document.querySelector('.fb-stars input:checked');
    const save = () => { try { sessionStorage.setItem(key, JSON.stringify({ shop: shop.value, rating: picked() ? picked().value : '', comment: text.value })); } catch (e) {} };
    try {
      const d = JSON.parse(sessionStorage.getItem(key) || 'null');
      if (d && (d.comment || d.rating) && !text.value && !picked()) {
        shop.value = d.shop || '';
        const r = d.rating && $('star' + d.rating); if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
        text.value = d.comment || ''; text.dispatchEvent(new Event('input', { bubbles: true }));
        say('Your draft was restored');
      }
    } catch (e) {}
    text.addEventListener('input', save);
    text.form.addEventListener('change', save);
    text.form.addEventListener('submit', () => { try { sessionStorage.removeItem(key); } catch (e) {} });
  }
})();
</script>
<?php include 'footer.php';