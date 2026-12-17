<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/_boot.php';
require_rider();

$pdo = db();
$rid = (int) user()['id'];
$b = base_url();

$riderPages = [
    'index.php'      => '📊 Dashboard',
    'available.php'  => '📦 Available Deliveries',
    'deliveries.php' => '🛵 My Deliveries',
    'tracking.php'   => '📍 Order Tracking',
    'history.php'    => '🕘 Delivery History',
    'earnings.php'   => '💰 Earnings',
    'profile.php'    => '👤 Profile',
];

$riderBadges = [];
try {
    $stAvail = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('ready','on_the_way') AND rider_id IS NULL");
    $riderBadges['available.php'] = (int) $stAvail->fetchColumn();

    $stMine = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status IN ('ready','on_the_way','picked_up')");
    $stMine->execute([$rid]);
    $riderBadges['deliveries.php'] = (int) $stMine->fetchColumn();
} catch (Throwable $e) {
    // Keep navigation rendering even if count queries fail
}

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$flashMsg = $flash_now ?? flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Rider Portal') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e($b) ?>style.css">
<style>
body {
  margin: 0;
  overflow-x: clip;
  font-family: 'Bricolage Grotesque', system-ui, sans-serif;
  background: #fff8ee;
  color: #2a1a33;
}
header.rx-top {
  position: sticky;
  top: 0;
  z-index: 50;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 4vw;
  background: linear-gradient(100deg, #3b1452, #8a1c5e 55%, #e8344e);
  color: #fff;
  box-shadow: 0 6px 20px rgba(59, 20, 82, .22);
}
header.rx-top .rx-brand {
  color: #fff;
  font-size: 1.7rem;
  font-weight: 800;
  text-decoration: none;
}
header.rx-top .rx-brand span {
  color: #ffb627;
}
.rx-user {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}
.rx-user a {
  padding: 7px 14px;
  border-radius: 99px;
  background: rgba(255, 255, 255, .16);
  color: #fff;
  font-weight: 700;
  text-decoration: none;
}
.rx-user a:hover {
  background: rgba(255, 255, 255, .28);
}
.rx-subnav {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding: 12px 4vw;
  background: #fff;
  border-bottom: 1px solid #eadcf0;
}
.rx-subnav a {
  flex: none;
  padding: 8px 15px;
  border: 2px solid #3b1452;
  border-radius: 99px;
  color: #3b1452;
  font-weight: 800;
  text-decoration: none;
  white-space: nowrap;
}
.rx-subnav a[aria-current="page"] {
  background: #3b1452;
  color: #fff;
}
.rx-subnav i {
  margin-left: 6px;
  padding: 1px 8px;
  border-radius: 99px;
  background: #e8344e;
  color: #fff;
  font-size: .8rem;
  font-style: normal;
}
.rx-flash {
  margin: 16px 4vw 0;
  padding: 12px 16px;
  border-radius: 14px;
  background: #f3e6fa;
  border: 1px solid #d5b6e6;
  color: #3b1452;
  font-weight: 700;
}
main.rx-main {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 4vw 60px;
}
</style>
</head>
<body>
<header class="rx-top">
  <a class="rx-brand" href="<?= e($b) ?>rider/index.php">Tasty<span>Hub</span> Rider</a>
  <div class="rx-user">
    <span><?= e(user()['name'] ?? 'Rider') ?></span>
    <a href="<?= e($b) ?>index.php">Storefront</a>
    <a href="<?= e($b) ?>logout.php">Log out</a>
  </div>
</header>
<nav class="rx-subnav" aria-label="Rider pages">
  <?php foreach ($riderPages as $file => $label): ?>
    <?php $count = $riderBadges[$file] ?? 0; ?>
    <a href="<?= e($b) ?>rider/<?= e($file) ?>"<?= $currentScript === $file ? ' aria-current="page"' : '' ?>>
      <?= e($label) ?><?php if ($count > 0): ?><i><?= $count ?></i><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<?php if ($flashMsg): ?>
  <div class="rx-flash" role="status"><?= e($flashMsg) ?></div>
<?php endif; ?>
<main class="rx-main">