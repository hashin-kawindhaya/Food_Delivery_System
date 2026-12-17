<?php
/* Shared parts of the rider pages: login check, menu bar, full-screen layout, delivery buttons. */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/_boot.php';
require_rider();
$pdo = db();
$rid = (int) user()['id'];

const RIDER_PAGES = [
    'dashboard' => ['index.php', '📊 Dashboard'],
    'available' => ['available.php', '📦 Available Deliveries'],
    'mine'      => ['deliveries.php', '🛵 My Deliveries'],
    'tracking'  => ['tracking.php', '📍 Order Tracking'],
    'history'   => ['history.php', '🕘 Delivery History'],
    'earnings'  => ['earnings.php', '💰 Earnings'],
];

function rider_count(string $sql, array $args = []): int {
    global $pdo; $st = $pdo->prepare($sql); $st->execute($args); return (int)$st->fetchColumn();
}

/* The same atomic updates as rider/index.php, then back to the page the rider came from */
function rider_actions(string $back): void {
    global $pdo, $rid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    check_csrf();
    $oid = (int)($_POST['order_id'] ?? 0);
    $sql = [
        'accept'    => ["UPDATE orders SET rider_id=? WHERE id=? AND rider_id IS NULL AND status IN ('ready','on_the_way')", [$rid, $oid], 'Order #%d accepted. Find it under My Deliveries.'],
        'picked_up' => ["UPDATE orders SET status='picked_up', picked_at=NOW() WHERE id=? AND rider_id=? AND status IN ('ready','on_the_way')", [$oid, $rid], 'Order #%d marked as picked up.'],
        'delivered' => ["UPDATE orders SET status='delivered', delivered_at=NOW() WHERE id=? AND rider_id=? AND status='picked_up'", [$oid, $rid], 'Order #%d delivered. Great job!'],
    ][$_POST['action'] ?? ''] ?? null;
    if ($sql) {
        $st = $pdo->prepare($sql[0]); $st->execute($sql[1]);
        $_SESSION['flash'] = $st->rowCount() ? sprintf($sql[2], $oid) : 'That order has changed. Please check again.';
    }
    header('Location: ' . $back); exit;
}

function rider_nav(string $key): string {
    $badge = ['available' => rider_count("SELECT COUNT(*) FROM orders WHERE status IN ('ready','on_the_way') AND rider_id IS NULL"),
              'mine' => rider_count("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status IN ('ready','on_the_way','picked_up')", [$GLOBALS['rid']])];
    $html = '<nav class="rx-nav" aria-label="Rider pages">';
    foreach (RIDER_PAGES as $k => [$file, $label]) {
        $html .= '<a href="' . $file . '"' . ($k === $key ? ' aria-current="page"' : '') . '>' . $label
              . (!empty($badge[$k]) ? '<i>' . $badge[$k] . '</i>' : '') . '</a>';
    }
    return $html . '</nav>';
}

function rider_css(): string { return <<<'CSS'
<style>
body{overflow-x:clip}
main:has(> .rd){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0;max-width:none}
.rd{width:100vw;max-width:none;min-height:100vh;margin:0 0 0 calc(50% - 50vw);padding:0 0 60px;background:#fff8ee;color:#2a1a33;font-family:'Bricolage Grotesque',system-ui,sans-serif}
.rd *{box-sizing:border-box}
.rd-inner{max-width:1200px;margin:0 auto;padding:24px 4vw}
.rd-hero{padding:30px 4vw;background:#3b1452;color:#fff}
.rd-hero h1{margin:0;color:#fff;font-size:clamp(1.8rem,5vw,2.6rem)}
.rd-hero p{margin:6px 0 0}
.rx-nav{display:flex;gap:8px;overflow-x:auto;padding:14px 4vw;background:#fff;border-bottom:1px solid #eadcf0;position:sticky;top:0;z-index:30}
.rx-nav a{flex:none;padding:9px 16px;border:2px solid #3b1452;border-radius:99px;color:#3b1452;font-weight:800;text-decoration:none;white-space:nowrap}
.rx-nav a[aria-current="page"]{background:#3b1452;color:#fff}
.rx-nav i{margin-left:6px;padding:1px 8px;border-radius:99px;background:#e8344e;color:#fff;font-size:.8rem;font-style:normal}
.rd-flash{margin:0 0 18px;padding:12px 16px;border-radius:14px;background:#f3e6fa;border:1px solid #d5b6e6;color:#3b1452;font-weight:700}
.rd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;align-items:start}
.rd-card{padding:18px;border-radius:18px;background:#fff;border:1px solid #eadcf0;box-shadow:0 6px 18px rgba(59,20,82,.08)}
.rd-card[hidden]{display:none}
.rd-card p{margin:6px 0;font-size:.95rem}
.rd-card a{color:#8a1c5e;font-weight:600}
.rd-top{display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:6px}
.rd-badge{padding:3px 12px;border-radius:99px;font-size:.78rem;font-weight:700;text-transform:capitalize;background:#fff1d1;color:#8a5a00}
.rd-picked_up{background:#e0ecff;color:#1a4aa0}
.rd-btn{margin-top:10px;width:100%;padding:11px;border:0;border-radius:12px;background:#3b1452;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.rd-btn:hover{background:#8a1c5e}
.rd-ok{background:#0f9d74}
.rd-empty{padding:26px;border-radius:16px;background:#f7f0fa;color:#6b5a75;text-align:center}
.rd table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden}
.rd th,.rd td{padding:11px 14px;text-align:left;border-bottom:1px solid #f0e6f4}
.rd th{background:#f7f0fa}
.rd-scroll{overflow-x:auto}
.rx-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.rx-actions a,.rx-actions button,.rx-link{margin:0;padding:6px 12px;border:2px solid #eadcf0;border-radius:99px;background:#fff;color:#3b1452;font:inherit;font-size:.85rem;font-weight:700;cursor:pointer;text-decoration:none}
.rx-link{border-color:#3b1452;padding:9px 16px}
.rx-wait{display:inline-block;padding:2px 10px;border-radius:99px;background:#d9f7ec;color:#075c43;font-size:.8rem;font-weight:800}
.rx-wait.late{background:#ffe3e8;color:#a3122a}
.rx-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 18px}
.rx-bar input,.rx-bar select{flex:1 1 200px;padding:11px 16px;border:2px solid #eadcf0;border-radius:99px;font:inherit;background:#fff}
.rx-bar button{margin:0;padding:9px 16px;border:2px solid #3b1452;border-radius:99px;background:none;color:#3b1452;font:inherit;font-weight:700;cursor:pointer}
.rx-bar button[aria-pressed="true"]{background:#3b1452;color:#fff}
.rx-banner{display:none;justify-content:space-between;gap:10px;margin:0 0 16px;padding:12px 18px;border-radius:14px;background:#e8344e;color:#fff;font-weight:800}
.rx-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px}
.rx-stats div{padding:16px 18px;border-radius:16px;background:#fff;border-left:6px solid #ffb627}
.rx-stats b{display:block;font-size:1.6rem;color:#e8344e}
.rx-track{display:flex;list-style:none;margin:14px 0;padding:0;text-align:center;font-size:.85rem}
.rx-track li{flex:1;padding-top:8px;border-top:6px solid #eadcf0;color:#8a7a94}
.rx-track li.done{border-color:#0f9d74;color:#3b1452;font-weight:800}
.rx-track li.now{border-color:#ffb627}
.rx-track small{display:block;font-weight:400}
.rx-chart{display:flex;align-items:flex-end;gap:8px;height:130px}
.rx-chart div{flex:1;text-align:center;font-size:.75rem}
.rx-chart span{display:block;border-radius:6px 6px 0 0;background:linear-gradient(#ffb627,#e8344e);min-height:3px}
.rx-panel{padding:18px;border-radius:18px;background:#fff;border:1px solid #eadcf0}
.rx-panels{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
.rx-panel progress{width:100%;height:14px;accent-color:#0f9d74}
</style>
CSS;
}

function rider_top(string $title, string $key, string $sub = ''): void {
    require __DIR__ . '/../header.php';
    echo rider_css(), '<section class="rd">', rider_nav($key),
         '<header class="rd-hero"><h1>', e($title), '</h1>', $sub ? '<p>' . e($sub) . '</p>' : '', '</header><div class="rd-inner">';
    if ($m = $GLOBALS['flash_now'] ?? null) echo '<div class="rd-flash" role="status">', e($m), '</div>';
}
function rider_bottom(): void { echo '</div></section>'; }

/* One order card. $mode: available | mine */
function order_card(array $o, string $mode): void { ?>
  <article class="rd-card" data-id="<?= (int)$o['id'] ?>" data-t="<?= strtotime($o['created_at']) * 1000 ?>">
    <div class="rd-top"><strong>#<?= (int)$o['id'] ?> · <?= e($o['restaurant'] ?? 'Restaurant') ?></strong>
      <span class="rd-badge rd-<?= e($o['status']) ?>"><?= e(str_replace('_', ' ', $o['status'])) ?></span></div>
    <span class="rx-wait"></span>
    <p><b>Customer:</b> <?= e($o['customer'] ?? '—') ?><?= $mode === 'mine' ? ' · ' . e($o['phone']) : '' ?></p>
    <p><b>Deliver to:</b> <?= e($o['address'] ?? '—') ?> · <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($o['address']) ?>">Open map</a></p>
    <?php if ($mode === 'mine' && $o['note']): ?><p><b>Note:</b> <?= e($o['note']) ?></p><?php endif; ?>
    <p><b>Total:</b> <?= e(money($o['total'])) ?> · <?= $o['payment_method'] === 'cash' ? 'collect cash' : 'card on delivery' ?></p>
    <?php if ($mode === 'mine'): $phone = preg_replace('/[^\d+]/', '', $o['phone']); $wa = preg_replace(['/^\+/', '/^0/'], ['', '94'], $phone); ?>
      <div class="rx-actions"><a href="tel:<?= e($phone) ?>">📞 Call</a><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">💬 WhatsApp</a>
        <button type="button" data-copy="<?= e($o['address']) ?>">📋 Copy address</button></div>
    <?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
      <?php if ($mode === 'available'): ?><button name="action" value="accept" class="rd-btn">Accept order</button>
      <?php elseif ($o['status'] === 'picked_up'): ?><button name="action" value="delivered" class="rd-btn rd-ok" onclick="return confirm('Confirm delivery of order #<?= (int)$o['id'] ?>?')">Mark delivered</button>
      <?php else: ?><button name="action" value="picked_up" class="rd-btn">Mark picked up</button><?php endif; ?>
    </form>
  </article>
<?php }

/* Small script shared by the pages: waiting time, copy address, auto refresh, new-order alerts */
function rider_js(bool $alerts = false, int $refresh = 0, int $known = 0): void { ?>
<script>
(() => {
  document.querySelectorAll('.rd-card[data-t]').forEach(card => {
    const wait = card.querySelector('.rx-wait'); if (!wait) return;
    const tick = () => { const m = Math.max(0, Math.round((Date.now() - Number(card.dataset.t)) / 60000));
      wait.textContent = '⏱ Ordered ' + (m < 60 ? m + ' min' : Math.floor(m / 60) + ' h ' + (m % 60) + ' min') + ' ago'; wait.classList.toggle('late', m >= 30); };
    tick(); setInterval(tick, 60000);
  });
  document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Copied ✓'; } catch (e) { prompt('Address:', b.dataset.copy); }
    setTimeout(() => b.textContent = '📋 Copy address', 2000);
  }));
  const search = document.getElementById('rxSearch');
  if (search) search.addEventListener('input', () => { const t = search.value.trim().toLowerCase();
    document.querySelectorAll('.rd-card').forEach(c => c.hidden = !c.textContent.toLowerCase().includes(t)); });
  <?php if ($refresh): ?>setInterval(() => { if (!document.hidden && !document.querySelector('input:focus')) location.reload(); }, <?= $refresh * 1000 ?>);<?php endif; ?>
  <?php if ($alerts): ?>
  let sound = true, last = <?= $known ?>;
  const snd = document.getElementById('rxSound'), nt = document.getElementById('rxNotify');
  if (snd) snd.addEventListener('click', () => { sound = !sound; snd.setAttribute('aria-pressed', sound); snd.textContent = sound ? '🔊 Sound on' : '🔇 Sound off'; });
  if (nt) nt.addEventListener('click', () => { if (!('Notification' in window)) return alert('This browser does not support alerts.');
    Notification.requestPermission().then(r => nt.textContent = r === 'granted' ? '🔔 Alerts on' : '🔕 Alerts blocked'); });
  const beep = () => { try { const c = new (window.AudioContext || window.webkitAudioContext)(), o = c.createOscillator(); o.connect(c.destination); o.frequency.value = 880; o.start(); o.stop(c.currentTime + .25); } catch (e) {} };
  setInterval(async () => {
    try { const d = await (await fetch('?poll=1', { credentials: 'same-origin' })).json();
      if (d.n > last) { const text = (d.n - last) + ' new order' + (d.n - last > 1 ? 's' : '') + ' ready for delivery!';
        const b = document.getElementById('rxBanner'); if (b) { b.firstElementChild.textContent = '🔔 ' + text; b.style.display = 'flex'; }
        if (sound) beep(); if ('Notification' in window && Notification.permission === 'granted' && document.hidden) new Notification('New delivery', { body: text });
        setTimeout(() => location.reload(), 2500); }
      last = d.n; } catch (e) {}
  }, 15000);
  <?php endif; ?>
})();
</script>
<?php }
