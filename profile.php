<?php
require 'config.php';
require_login();
$uid = user()['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'details') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (up to 100 characters).';
        if (mb_strlen($phone) > 20) $errors[] = 'Phone number is too long.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name=?, phone=?, address=? WHERE id=?')->execute([$name, $phone, $address, $uid]);
            $_SESSION['user']['name'] = $name;
            $_SESSION['flash'] = 'Profile updated.';
            redirect('profile.php');
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $st->execute([$uid]);
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', (string)$st->fetchColumn())) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
        if ($new !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords don’t match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Password changed.';
            redirect('profile.php');
        }
    } elseif (($_POST['action'] ?? '') === 'cancel_order') {
        $oid = (int)($_POST['order_id'] ?? 0);
        if ($oid > 0) {
            $st = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=? AND status IN ('pending','accepted','preparing')");
            $st->execute([$oid, $uid]);
            $_SESSION['flash'] = $st->rowCount()
                ? 'Order #' . $oid . ' has been cancelled.'
                : 'Order #' . $oid . ' could not be cancelled at its current stage.';
        }
        redirect('profile.php');
    }
}

/* New: profile photo upload (the random part keeps the file name hard to guess) */
$avatarFiles = fn() => glob(__DIR__ . "/images/avatars/{$uid}_*.{jpg,png,webp}", GLOB_BRACE) ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'avatar') {
    $f = $_FILES['avatar'] ?? null;
    $ok = $f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2 * 1024 * 1024;
    $info = $ok ? getimagesize($f['tmp_name']) : false;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    $dir = __DIR__ . '/images/avatars';
    if ($ext && (is_dir($dir) || mkdir($dir, 0755, true))) {
        $old = $avatarFiles();
        if (move_uploaded_file($f['tmp_name'], "$dir/{$uid}_" . bin2hex(random_bytes(8)) . ".$ext")) {
            array_map('unlink', $old);
            $_SESSION['flash'] = 'Photo updated.';
            redirect('profile.php');
        }
    }
    $errors[] = 'Photo not saved. Use a JPG, PNG or WEBP under 2 MB.';
}
$avatar = ($found = $avatarFiles()) ? 'images/avatars/' . basename($found[0]) : null;

$st = $pdo->prepare('SELECT * FROM users WHERE id=?'); $st->execute([$uid]);
$me = $st->fetch() or redirect('logout.php');
$st = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(status='delivered'),0) AS done, COALESCE(SUM(IF(status='delivered',total,0)),0) AS spent FROM orders WHERE user_id=?");
$st->execute([$uid]);
$stats = $st->fetch();
$st = $pdo->prepare('SELECT o.id, o.total, o.status, r.name AS restaurant FROM orders o JOIN restaurants r ON r.id=o.restaurant_id WHERE o.user_id=? ORDER BY o.id DESC LIMIT 5');
$st->execute([$uid]);
$recent = $st->fetchAll();
$filled = count(array_filter([$me['name'], $me['email'], $me['phone'], $me['address']])) * 25;
/* New: favourite restaurant and member level */
$st = $pdo->prepare("SELECT r.id, r.name, COUNT(*) AS n FROM orders o JOIN restaurants r ON r.id=o.restaurant_id
    WHERE o.user_id=? AND o.status<>'cancelled' GROUP BY r.id, r.name ORDER BY n DESC LIMIT 1");
$st->execute([$uid]);
$favourite = $st->fetch();
$done = (int)$stats['done'];
[$level, $goal] = $done >= 20 ? ['🥇 Gold', null] : ($done >= 5 ? ['🥈 Silver', 20] : ['🥉 Bronze', 5]);
$tierPct = $goal ? min(100, (int)round(($done / $goal) * 100)) : 100;

$title = 'My profile'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .pf){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.pf{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;background:#fff8ee;color:var(--plum)}
.pf *{box-sizing:border-box}
.pf-hero{display:flex;flex-wrap:wrap;gap:20px;align-items:center;padding:40px 5vw;background:linear-gradient(120deg,var(--plum),var(--chili));color:#fff}
.pf-avatar{display:grid;place-items:center;width:96px;height:96px;border-radius:50%;background:var(--mango);color:var(--plum);font-size:2.8rem;font-weight:800}
.pf-hero h1{margin:0;color:#fff}
.pf-wrap{max-width:1100px;margin:auto;padding:24px 5vw}
.pf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;align-items:start}
.pf-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px}
.pf-stats div,.pf-box{background:#fff;border-radius:18px;padding:18px}
.pf-stats div{border-left:6px solid var(--mango);font-weight:700}
.pf-stats strong{display:block;font-size:1.7rem;color:var(--chili)}
.pf-box{margin-bottom:20px}
.pf-box h2{margin:0 0 8px;color:var(--plum)}
.pf-box progress{width:100%;accent-color:var(--leaf)}
.pf-row{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;padding:10px 0;border-bottom:1px solid #eee}
.pf-avatar{overflow:hidden}
.pf-avatar img{width:100%;height:100%;object-fit:cover}
.pf-hero form{margin:8px 0 0}
.pf .pf-upload{display:inline-block;margin:0;padding:6px 14px;border:2px solid #fff;border-radius:99px;cursor:pointer;font-weight:700}
.pf-upload input{position:absolute;opacity:0;width:1px}
.pf-upload:focus-within{outline:3px solid var(--mango)}
.pf-level{display:inline-block;margin-left:8px;padding:4px 12px;border-radius:99px;background:#fff;color:var(--plum);font-size:.9rem;font-weight:800;vertical-align:middle}
.pf-tabs{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px}
.pf .pf-tabs button{margin:0;border:2px solid var(--plum);border-radius:99px;padding:9px 20px;background:none;color:var(--plum);font-weight:800}
.pf .pf-tabs button[aria-pressed="true"]{background:var(--plum);color:#fff}
.pf-box[hidden]{display:none}
.pf-strength{min-height:1.4em;margin:6px 0 0;font-weight:700}

/* ===== Advanced additions ===== */
.pf-tier-box{margin-bottom:20px}
.pf-tier-head{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;margin-bottom:6px;font-weight:700}
.pf-checklist{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.pf-chip{padding:4px 10px;border-radius:99px;font-size:.82rem;font-weight:700;background:#f3eaf6;color:var(--plum)}
.pf-chip.done{background:#d9f7ec;color:#075c43}
.pf-inline-tools{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.pf .pf-mini-btn{margin:0;padding:5px 12px;border-radius:99px;border:1.5px solid rgba(59,20,82,.25);background:#fff8ee;color:var(--plum);font-size:.82rem;font-weight:700;cursor:pointer}
.pf .pf-mini-btn:hover{background:var(--plum);color:#fff;border-color:var(--plum)}
.pf-status-pill{display:inline-block;padding:2px 9px;border-radius:99px;font-size:.78rem;font-weight:700;background:#f3eaf6;color:var(--plum)}
.pf-status-pill.delivered{background:#d9f7ec;color:#075c43}
.pf-status-pill.cancelled{background:#ffe3e8;color:#a3122a}
.pf .pf-cancel-btn{margin:4px 0 0;padding:3px 10px;border-radius:99px;border:1px solid var(--chili);background:#fff;color:var(--chili);font-size:.78rem;font-weight:700;cursor:pointer}
.pf .pf-cancel-btn:hover{background:var(--chili);color:#fff}
.pf-quick-links{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;font-size:.92rem;font-weight:700}
</style>

<div class="pf">
  <header class="pf-hero">
    <div class="pf-avatar"><?php if ($avatar): ?><img src="<?= e($avatar) ?>" alt="Your photo"><?php else: ?><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?><?php endif; ?></div>
    <div>
      <h1><?= e($me['name']) ?> <span class="pf-level"><?= $level ?></span></h1>
      <div><?= e($me['email']) ?> · Member since <?= e(date('M Y', strtotime($me['created_at']))) ?></div>
      <div><?= $goal ? ($goal - $done) . ' more delivered order' . ($goal - $done > 1 ? 's' : '') . ' to reach the next level' : 'You’re at the top level!' ?></div>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
        <label class="pf-upload">📷 Change photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()"></label>
      </form>
    </div>
  </header>

  <div class="pf-wrap">
    <?php foreach ($errors as $er): ?><div class="error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
    <div class="pf-stats">
      <div><strong><?= (int)$stats['n'] ?></strong>Total orders</div>
      <div><strong><?= (int)$stats['done'] ?></strong>Delivered</div>
      <div><strong><?= money($stats['spent']) ?></strong>Total spent</div>
    </div>

    <div class="pf-box pf-tier-box">
      <div class="pf-tier-head">
        <span>Membership Tier: <?= $level ?></span>
        <span><?= $goal ? ($done . ' / ' . $goal . ' delivered (' . $tierPct . '%)') : 'Max Tier Reached' ?></span>
      </div>
      <progress max="100" value="<?= $tierPct ?>"></progress>
      <div class="pf-checklist">
        <span class="pf-chip <?= trim((string)$me['name']) !== '' ? 'done' : '' ?>"><?= trim((string)$me['name']) !== '' ? '✓' : '○' ?> Name</span>
        <span class="pf-chip <?= trim((string)$me['email']) !== '' ? 'done' : '' ?>"><?= trim((string)$me['email']) !== '' ? '✓' : '○' ?> Email</span>
        <span class="pf-chip <?= trim((string)$me['phone']) !== '' ? 'done' : '' ?>"><?= trim((string)$me['phone']) !== '' ? '✓' : '○' ?> Phone</span>
        <span class="pf-chip <?= trim((string)$me['address']) !== '' ? 'done' : '' ?>"><?= trim((string)$me['address']) !== '' ? '✓' : '○' ?> Address</span>
      </div>
    </div>

    <?php if ($favourite): ?>
      <div class="pf-box pf-row">
        <span>❤️ Your favourite: <strong><?= e($favourite['name']) ?></strong> (<?= (int)$favourite['n'] ?> order<?= $favourite['n'] > 1 ? 's' : '' ?>)</span>
        <a href="restaurant.php?id=<?= (int)$favourite['id'] ?>">Order again</a>
      </div>
    <?php endif; ?>
    <div class="pf-tabs">
      <button type="button" data-tab="0" aria-pressed="true">👤 Details</button>
      <button type="button" data-tab="1" aria-pressed="false">🔒 Password</button>
      <button type="button" data-tab="2" aria-pressed="false">🧾 Recent orders</button>
    </div>
    <div class="pf-grid">
      <form method="post" class="pf-box">
        <h2>My details</h2>
        <label for="pfDone">Profile <?= $filled ?>% complete</label><progress id="pfDone" max="100" value="<?= $filled ?>"></progress>
        <?= csrf_field() ?><input type="hidden" name="action" value="details">
        <label for="name">Name</label><input id="name" name="name" maxlength="100" required value="<?= e($me['name']) ?>">
        <label for="phone">Phone</label><input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($me['phone']) ?>">
        <label for="address">Delivery address</label><textarea id="address" name="address" rows="3"><?= e($me['address']) ?></textarea>
        <div class="pf-inline-tools">
          <button type="button" class="pf-mini-btn" id="pfCopyAddr">📋 Copy address</button>
          <button type="button" class="pf-mini-btn" id="pfCopyPhone">📞 Copy phone</button>
        </div>
        <p><button>Save changes</button></p>
      </form>

      <form method="post" class="pf-box">
        <h2>Change password</h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        <label for="new_password">New password</label><input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
        <div class="pf-inline-tools">
          <button type="button" class="pf-mini-btn" id="pfGenPass">🎲 Generate strong password</button>
        </div>
        <p class="pf-strength" id="pfStrength" aria-live="polite"></p>
        <label for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm" autocomplete="new-password" required>
        <label><input type="checkbox" style="width:auto" onchange="this.form.querySelectorAll('input[autocomplete]').forEach(i => i.type = this.checked ? 'text' : 'password')"> Show passwords</label>
        <p><button>Change password</button></p>
      </form>

      <div class="pf-box">
        <h2>Recent orders</h2>
        <?php foreach ($recent as $o):
          $stClass = in_array($o['status'], ['delivered', 'cancelled'], true) ? $o['status'] : '';
          $canCancel = in_array($o['status'], ['pending', 'accepted', 'preparing'], true); ?>
          <div class="pf-row">
            <span>
              #<?= (int)$o['id'] ?> · <?= e($o['restaurant']) ?><br>
              <span class="pf-status-pill <?= e($stClass) ?>"><?= e(ucwords(str_replace('_', ' ', $o['status']))) ?></span>
            </span>
            <div style="text-align:right">
              <strong><?= money($o['total']) ?></strong>
              <?php if ($canCancel): ?>
                <form method="post" style="margin:0" onsubmit="return confirm('Cancel order #<?= (int)$o['id'] ?>?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="cancel_order">
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <button type="submit" class="pf-cancel-btn">Cancel</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$recent): ?><p>No orders yet.</p><?php endif; ?>
        <div class="pf-quick-links">
          <a href="orders.php">View all orders</a>
          <a href="cart.php">Cart (<?= cart_count() ?>)</a>
          <a href="feedback.php">Feedback</a>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(() => {
  const tabs = document.querySelectorAll('.pf-tabs button');
  const panels = document.querySelectorAll('.pf-grid > .pf-box');
  function show(n) {
    panels.forEach((panel, i) => panel.hidden = i !== n);
    tabs.forEach((tab, i) => tab.setAttribute('aria-pressed', i === n));
  }
  tabs.forEach(tab => tab.addEventListener('click', () => show(Number(tab.dataset.tab))));
  show(<?= ($_POST['action'] ?? '') === 'password' ? 1 : 0 ?>);

  const password = document.getElementById('new_password');
  const confirmInput = document.getElementById('confirm');
  const strengthEl = document.getElementById('pfStrength');
  const updateStrength = () => {
    const v = password.value;
    const score = [v.length >= 12, /[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    strengthEl.textContent = !v ? '' : v.length < 8 ? 'Use at least 8 characters.' : 'Strength: ' + (score < 2 ? 'Weak' : score < 3 ? 'Good' : 'Strong');
  };
  password.addEventListener('input', updateStrength);

  const genBtn = document.getElementById('pfGenPass');
  if (genBtn) {
    genBtn.addEventListener('click', async () => {
      const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
      const arr = new Uint32Array(14);
      crypto.getRandomValues(arr);
      const generated = Array.from(arr, n => chars[n % chars.length]).join('');
      password.value = generated;
      confirmInput.value = generated;
      updateStrength();
      try {
        await navigator.clipboard.writeText(generated);
        strengthEl.textContent += ' · Copied to clipboard';
      } catch (_) {}
    });
  }

  const copyText = async (val, btn) => {
    if (!val) return;
    const orig = btn.textContent;
    try {
      await navigator.clipboard.writeText(val);
      btn.textContent = 'Copied ✓';
    } catch (_) {
      prompt('Copy value:', val);
    }
    setTimeout(() => { btn.textContent = orig; }, 1600);
  };
  const copyAddr = document.getElementById('pfCopyAddr');
  const copyPhone = document.getElementById('pfCopyPhone');
  if (copyAddr) copyAddr.addEventListener('click', () => copyText(document.getElementById('address').value.trim(), copyAddr));
  if (copyPhone) copyPhone.addEventListener('click', () => copyText(document.getElementById('phone').value.trim(), copyPhone));

  /* Warn before leaving with unsaved details */
  const details = panels[0];
  let changed = false;
  details.addEventListener('input', () => changed = true);
  details.addEventListener('submit', () => changed = false);
  window.addEventListener('beforeunload', event => { if (changed) event.preventDefault(); });
})();
</script>
<?php include 'footer.php'; ?>