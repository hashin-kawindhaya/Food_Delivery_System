<?php
/* Dashboard add-ons: full-screen layout, menu bar to the separate pages, search, alerts and order shortcuts.
   Loaded at the end of rider/index.php. */
require_once __DIR__ . '/_shell.php';

$st = $pdo->prepare("SELECT id, created_at, phone, address FROM orders WHERE rider_id=? OR (status IN ('ready','on_the_way') AND rider_id IS NULL)");
$st->execute([$rid]);
$info = [];
foreach ($st as $o) $info[$o['id']] = ['t' => strtotime($o['created_at']) * 1000, 'phone' => $o['phone'], 'address' => $o['address']];
$left = $one("SELECT COUNT(*) FROM orders WHERE status IN ('ready','on_the_way') AND rider_id IS NULL");
?>
<?= rider_css() ?>
<style>
.rd{padding:0 0 60px}
.rd > :not(.rx-nav){margin-left:max(4vw, calc((100vw - 1200px) / 2));margin-right:max(4vw, calc((100vw - 1200px) / 2))}
.rd > h1{margin-top:26px}
.rd > .rd-grid,.rd > .rd-empty,.rd > .rd-scroll{margin-bottom:8px}
</style>
<div id="rxNavSource" hidden><?= rider_nav('dashboard') ?></div>

<script>
(() => {
  const info = <?= json_encode((object)$info, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const $ = id => document.getElementById(id);
  const make = (tag, attrs = {}, html = '') => Object.assign(document.createElement(tag), attrs, html ? { innerHTML: html } : {});
  const root = document.querySelector('.rd');

  /* Menu bar to the separate pages */
  root.prepend($('rxNavSource').firstElementChild);

  /* Search, alerts */
  const bar = make('div', { className: 'rx-bar' }, `
    <input type="search" id="rxSearch" placeholder="Search orders by restaurant, customer or address" aria-label="Search orders">
    <button type="button" id="rxSound" aria-pressed="true">🔊 Sound on</button>
    <button type="button" id="rxNotify">🔔 Turn on alerts</button>`);
  const banner = make('div', { className: 'rx-banner', id: 'rxBanner', role: 'status' }, '<span></span>');
  root.querySelector('.rd-stats').after(banner, bar);
  const cards = [...root.querySelectorAll('.rd-card')];
  $('rxSearch').addEventListener('input', event => {
    const term = event.target.value.trim().toLowerCase();
    cards.forEach(card => card.hidden = !card.textContent.toLowerCase().includes(term));
  });

  /* Per order: waiting time, call, WhatsApp, copy address */
  cards.forEach(card => {
    const id = (card.querySelector('strong').textContent.match(/#(\d+)/) || [])[1], o = info[id], form = card.querySelector('form');
    if (!o || !form) return;
    const wait = make('span', { className: 'rx-wait' });
    const tick = () => { const m = Math.max(0, Math.round((Date.now() - o.t) / 60000));
      wait.textContent = '⏱ Ordered ' + (m < 60 ? m + ' min' : Math.floor(m / 60) + ' h ' + (m % 60) + ' min') + ' ago'; wait.classList.toggle('late', m >= 30); };
    tick(); setInterval(tick, 60000);
    card.querySelector('.rd-top').after(wait);
    const phone = (o.phone || '').replace(/[^\d+]/g, ''), wa = phone.replace(/^\+/, '').replace(/^0/, '94');
    const actions = make('div', { className: 'rx-actions' });
    if (phone) actions.append(make('a', { href: 'tel:' + phone }, '📞 Call'), make('a', { href: 'https://wa.me/' + wa, target: '_blank', rel: 'noopener' }, '💬 WhatsApp'));
    const copy = make('button', { type: 'button' }, '📋 Copy address');
    copy.addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(o.address); copy.textContent = 'Copied ✓'; } catch (e) { prompt('Address:', o.address); }
      setTimeout(() => copy.textContent = '📋 Copy address', 2000);
    });
    actions.append(copy); form.before(actions);
  });

  /* New-order alerts: check every 15 seconds */
  let sound = true, last = <?= (int)$left ?>;
  $('rxSound').addEventListener('click', event => { sound = !sound; event.target.setAttribute('aria-pressed', sound); event.target.textContent = sound ? '🔊 Sound on' : '🔇 Sound off'; });
  $('rxNotify').addEventListener('click', () => {
    if (!('Notification' in window)) return alert('This browser does not support alerts.');
    Notification.requestPermission().then(r => $('rxNotify').textContent = r === 'granted' ? '🔔 Alerts on' : '🔕 Alerts blocked');
  });
  const beep = () => { try { const c = new (window.AudioContext || window.webkitAudioContext)(), o = c.createOscillator(); o.connect(c.destination); o.frequency.value = 880; o.start(); o.stop(c.currentTime + .25); } catch (e) {} };
  setInterval(async () => {
    try {
      const d = await (await fetch('index.php?poll=1', { credentials: 'same-origin' })).json();
      if (d.n > last) {
        const text = (d.n - last) + ' new order' + (d.n - last > 1 ? 's' : '') + ' ready for delivery!';
        banner.firstElementChild.textContent = '🔔 ' + text; banner.style.display = 'flex';
        if (sound) beep();
        if ('Notification' in window && Notification.permission === 'granted' && document.hidden) new Notification('New delivery', { body: text });
      }
      last = d.n;
    } catch (e) {}
  }, 15000);
})();
</script>
