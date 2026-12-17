<?php
require __DIR__ . '/_shell.php';
$st = $pdo->prepare("SELECT total, delivery_fee, payment_method, delivered_at FROM orders WHERE rider_id=? AND status='delivered' ORDER BY delivered_at DESC LIMIT 1000");
$st->execute([$rid]);
$s = ['today' => 0, 'week' => 0, 'month' => 0, 'all' => 0, 'cash' => 0, 'n' => 0, 'tToday' => 0, 'tWeek' => 0, 'tMonth' => 0, 'nToday' => 0];
$days = [];
foreach ($st as $h) {
    $ts = strtotime($h['delivered_at']); $fee = (float)$h['delivery_fee']; $d = date('Y-m-d', $ts);
    $s['all'] += $fee; $s['n']++;
    $days[$d]['n'] = ($days[$d]['n'] ?? 0) + 1; $days[$d]['fee'] = ($days[$d]['fee'] ?? 0) + $fee;
    if ($d === date('Y-m-d')) { $s['today'] += $fee; $s['tToday'] += $h['total']; $s['nToday']++; if ($h['payment_method'] === 'cash') $s['cash'] += $h['total']; }
    if ($ts >= strtotime('-6 days midnight')) { $s['week'] += $fee; $s['tWeek'] += $h['total']; }
    if (date('Y-m', $ts) === date('Y-m')) { $s['month'] += $fee; $s['tMonth'] += $h['total']; }
}
$week = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $week[] = ['day' => date('D', strtotime($d)), 'n' => (int)($days[$d]['n'] ?? 0)]; }
$flash_now = flash();
rider_top('Earnings', 'earnings', 'Your pay is the delivery fee of each order you deliver.');
?>
<div class="rx-stats">
  <div><b><?= e(money($s['today'])) ?></b>Fees today</div>
  <div><b><?= e(money($s['week'])) ?></b>Fees, last 7 days</div>
  <div><b><?= e(money($s['month'])) ?></b>Fees this month</div>
  <div><b><?= e(money($s['all'])) ?></b>Fees, all time</div>
  <div><b><?= e(money($s['cash'])) ?></b>Cash to hand in today</div>
  <div><b><?= (int)$s['n'] ?></b>Deliveries, all time</div>
</div>
<div class="rx-panels">
  <div class="rx-panel"><h3>Deliveries, last 7 days</h3><div class="rx-chart" id="chart"></div></div>
  <div class="rx-panel"><h3>Order totals you handled</h3>
    <p>Today: <b><?= e(money($s['tToday'])) ?></b><br>Last 7 days: <b><?= e(money($s['tWeek'])) ?></b><br>This month: <b><?= e(money($s['tMonth'])) ?></b></p>
    <small>These are the customers' payments, not your pay.</small></div>
  <div class="rx-panel"><h3>Today's goal</h3><progress id="goalBar" max="5" value="0"></progress>
    <p><span id="goalText"></span> <button type="button" class="rx-link" id="goalSet">Change goal</button></p></div>
</div>
<script>
(() => {
  const week = <?= json_encode($week) ?>, done = <?= (int)$s['nToday'] ?>, max = Math.max(1, ...week.map(d => d.n));
  document.getElementById('chart').innerHTML = week.map(d => `<div title="${d.n} deliveries"><small>${d.n}</small><span style="height:${d.n / max * 95}px"></span>${d.day}</div>`).join('');
  let goal = Number(localStorage.getItem('riderGoal')) || 5;
  const show = () => { goalBar.max = goal; goalBar.value = Math.min(goal, done); goalText.textContent = done + ' of ' + goal + ' deliveries' + (done >= goal ? ' 🎉 Goal reached!' : ''); };
  show();
  goalSet.addEventListener('click', () => { const g = parseInt(prompt('How many deliveries do you want to complete today?', goal), 10); if (g > 0) { goal = g; localStorage.setItem('riderGoal', g); show(); } });
})();
</script>
<?php rider_bottom(); require_once __DIR__ . '/../footer.php'; ?>
