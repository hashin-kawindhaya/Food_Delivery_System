<?php
require_once __DIR__ . '/../config.php';
require_admin();
require_login();
$uid = user()['id'];
$errors = [];

/* NEW: lock the password boxes for 5 minutes after 5 wrong "current password" tries */
$pwFails = array_values(array_filter($_SESSION['pw_fails'] ?? [], fn($t) => $t > time() - 900));
$pwLocked = count($pwFails) >= 5 && end($pwFails) > time() - 300;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['password', 'email'], true) && $pwLocked) {
    check_csrf();
    $errors[] = 'Too many wrong passwords. Please wait 5 minutes and try again.';
    $lockedFrom = $_POST['action'];
    $_POST['action'] = 'locked';
}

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
/* NEW: remove the profile photo */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'avatar_remove') {
    array_map('unlink', $avatarFiles());
    $_SESSION['flash'] = 'Photo removed.';
    redirect('profile.php');
}

/* NEW: change the login email (needs the current password) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'email') {
    $newEmail = strtolower(trim($_POST['new_email'] ?? ''));
    $st = $pdo->prepare('SELECT email, password_hash FROM users WHERE id=?'); $st->execute([$uid]);
    $row = $st->fetch();
    if (!password_verify($_POST['email_password'] ?? '', (string)($row['password_hash'] ?? ''))) $errors[] = 'Current password is incorrect.';
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || strlen($newEmail) > 150) $errors[] = 'Enter a valid email address.';
    elseif ($newEmail === strtolower((string)($row['email'] ?? ''))) $errors[] = 'That is already your email.';
    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?'); $st->execute([$newEmail, $uid]);
        if ($st->fetch()) $errors[] = 'That email already belongs to another account.';
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET email=? WHERE id=?')->execute([$newEmail, $uid]);
        $_SESSION['user']['email'] = $newEmail;
        $_SESSION['flash'] = 'Login email changed. Use ' . $newEmail . ' next time you log in.';
        redirect('profile.php');
    }
}

/* NEW: count wrong "current password" tries (both password forms) */
if ($errors && in_array('Current password is incorrect.', $errors, true)) {
    $pwFails[] = time();
    $_SESSION['pw_fails'] = $pwFails;
}

$avatar = ($found = $avatarFiles()) ? 'images/avatars/' . basename($found[0]) : null;

$st = $pdo->prepare('SELECT * FROM users WHERE id=?'); $st->execute([$uid]);
$me = $st->fetch() or redirect('logout.php');
$st = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(status='delivered'),0) AS done, COALESCE(SUM(IF(status='delivered',total,0)),0) AS spent FROM orders WHERE user_id=?");
$st->execute([$uid]);
$stats = $st->fetch();
$st = $pdo->prepare('SELECT o.id, o.total, o.status, r.name AS restaurant FROM orders o JOIN restaurants r ON r.id=o.restaurant_id WHERE o.user_id=? ORDER BY o.id DESC LIMIT 3');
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

/* NEW: what needs the admin's attention, and this login session */
$ov = ['pending' => null, 'today' => null, 'sales' => null, 'feedback' => null, 'messages' => null, 'users' => null, 'restaurants' => null];
$count = function (string $sql) use ($pdo) { try { return (int)$pdo->query($sql)->fetchColumn(); } catch (Throwable $e) { return null; } };
$ov['pending']     = $count("SELECT COUNT(*) FROM orders WHERE status='pending'");
$ov['today']       = $count("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()");
$ov['sales']       = $count("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='delivered' AND DATE(created_at)=CURDATE()");
$ov['feedback']    = $count("SELECT COUNT(*) FROM feedback WHERE approved=0");
$ov['messages']    = $count("SELECT COUNT(*) FROM contact_messages WHERE status='new'");
$ov['users']       = $count("SELECT COUNT(*) FROM users");
$ov['restaurants'] = $count("SELECT COUNT(*) FROM restaurants");
$_SESSION['admin_seen'] = $_SESSION['admin_seen'] ?? time();
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$browser = preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/OPR\//', $ua) ? 'Opera' : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'Unknown browser'))));
$system  = preg_match('/Windows/', $ua) ? 'Windows' : (preg_match('/Android/', $ua) ? 'Android' : (preg_match('/iPhone|iPad/', $ua) ? 'iOS' : (preg_match('/Mac OS/', $ua) ? 'macOS' : (preg_match('/Linux/', $ua) ? 'Linux' : ''))));

$title = 'Admin Profile';
require_once __DIR__ . '/../header.php'; // or header.php depending on your filename
?>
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
.pf-h{margin:6px 0 12px;color:var(--plum)}
.pf-ov{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:22px}
.pf-ovc{display:flex;flex-direction:column;gap:2px;padding:16px;border-radius:18px;background:#fff;color:var(--plum);text-decoration:none;font-weight:700;border-bottom:5px solid var(--mango)}
.pf-ovc span{font-size:1.5rem}.pf-ovc strong{font-size:1.6rem;color:var(--chili)}
.pf-ovc.alert{border-color:var(--chili);background:#fff1f3}
.pf-ovc:hover{transform:translateY(-2px)}
.pf-remove{margin:8px 0 0 8px;padding:6px 14px;border:2px solid #fff;border-radius:99px;background:none;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.pf-tips{margin:6px 0 12px;padding-left:20px;color:#6d5a78}
.pf-out{display:inline-block;padding:9px 18px;border:2px solid var(--chili);border-radius:99px;color:var(--chili);font-weight:800;text-decoration:none}
.pf-box h3{margin:16px 0 6px;color:var(--plum)}
.pf :focus-visible{outline:3px solid var(--chili);outline-offset:2px}
.pf button:disabled{opacity:.6;cursor:wait}
@media (prefers-reduced-motion:reduce){.pf-ovc:hover{transform:none}}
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
      <?php if ($avatar): ?>
        <form method="post" onsubmit="return confirm('Remove your profile photo?')" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="avatar_remove">
          <button class="pf-remove">Remove photo</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <div class="pf-wrap">
    <?php foreach ($errors as $er): ?><div class="error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
   
    <?php
    $ovCards = [
        ['⏳', 'Pending orders', $ov['pending'], 'index.php', $ov['pending'] > 0],
        ['🧾', 'Orders today', $ov['today'], 'index.php', false],
        ['💰', 'Delivered sales today', $ov['sales'] === null ? null : money($ov['sales']), 'index.php', false],
        ['⭐', 'Reviews waiting', $ov['feedback'], 'feedback.php', $ov['feedback'] > 0],
        ['✉️', 'New messages', $ov['messages'], 'messages.php', $ov['messages'] > 0],
        ['👥', 'Users', $ov['users'], 'users.php', false],
        ['🍽️', 'Restaurants', $ov['restaurants'], 'restaurants.php', false],
    ]; ?>
    <h2 class="pf-h">Admin overview</h2>
    <div class="pf-ov">
      <?php foreach ($ovCards as [$icon, $label, $val, $link, $alert]): if ($val === null) continue; ?>
        <a class="pf-ovc<?= $alert ? ' alert' : '' ?>" href="<?= e($link) ?>"><span aria-hidden="true"><?= $icon ?></span><strong><?= e($val) ?></strong><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>

  
    <div class="pf-tabs">
      <button type="button" data-tab="0" aria-pressed="true">👤 Details</button>
      <button type="button" data-tab="1" aria-pressed="false">🔒 Password</button>
      <!-- <button type="button" data-tab="2" aria-pressed="false">🧾 Recent orders</button> -->
      <button type="button" data-tab="3" aria-pressed="false">✉️ Login email</button>
      <button type="button" data-tab="4" aria-pressed="false">🛡️ Security</button>
    </div>
    <div class="pf-grid">
      <form method="post" class="pf-box">
        <h2>My details</h2>
        <label for="pfDone">Profile <?= $filled ?>% complete</label><progress id="pfDone" max="100" value="<?= $filled ?>"></progress>
        <?= csrf_field() ?><input type="hidden" name="action" value="details">
        <label for="name">Name</label><input id="name" name="name" maxlength="100" required value="<?= e($me['name']) ?>">
        <label for="phone">Phone</label><input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($me['phone']) ?>">
        <label for="address">Delivery address</label><textarea id="address" name="address" rows="3"><?= e($me['address']) ?></textarea>
        <p><button>Save changes</button></p>
      </form>

      <form method="post" class="pf-box">
        <h2>Change password</h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        <label for="new_password">New password</label><input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
        <p class="pf-strength" id="pfStrength" aria-live="polite"></p>
        <label for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm" autocomplete="new-password" required>
        <label><input type="checkbox" style="width:auto" onchange="this.form.querySelectorAll('input[autocomplete]').forEach(i => i.type = this.checked ? 'text' : 'password')"> Show passwords</label>
        <p><button>Change password</button></p>
      </form>

      <div class="pf-box">
        <h2>Recent orders</h2>
        <?php foreach ($recent as $o): ?>
          <div class="pf-row"><span>#<?= (int)$o['id'] ?> · <?= e($o['restaurant']) ?><br><small><?= e(ucwords(str_replace('_', ' ', $o['status']))) ?></small></span><strong><?= money($o['total']) ?></strong></div>
        <?php endforeach; ?>
        <?php if (!$recent): ?><p>No orders yet.</p><?php endif; ?>
        <p><a href="../orders.php">View all orders</a></p>
      </div>

      <form method="post" class="pf-box" id="pfEmailForm">
        <h2>Change login email</h2>
        <p>Current email: <strong><?= e($me['email']) ?></strong></p>
        <?= csrf_field() ?><input type="hidden" name="action" value="email">
        <label for="new_email">New email</label><input type="email" id="new_email" name="new_email" maxlength="150" autocomplete="email" required value="<?= e(($_POST['action'] ?? '') === 'email' ? ($_POST['new_email'] ?? '') : '') ?>">
        <label for="email_password">Your current password</label><input type="password" id="email_password" name="email_password" autocomplete="current-password" required>
        <p><small>You will use the new email the next time you log in.</small></p>
        <p><button>Change email</button></p>
      </form>

      <div class="pf-box" id="pfSecurity">
        <h2>Security</h2>
        <div class="pf-row"><span>Signed in as</span><strong><?= e($me['email']) ?> (admin)</strong></div>
        <div class="pf-row"><span>This session started</span><strong><?= e(date('d M Y, H:i', (int)$_SESSION['admin_seen'])) ?></strong></div>
        <div class="pf-row"><span>Device</span><strong><?= e(trim($browser . ($system ? ' on ' . $system : ''))) ?></strong></div>
        <div class="pf-row"><span>IP address</span><strong><?= e($_SERVER['REMOTE_ADDR'] ?? '—') ?></strong></div>
        <h3>Keep the admin account safe</h3>
        <ul class="pf-tips">
          <li>Use a long, unique password and change it every few months.</li>
          <li>Never share the admin login. Create a separate admin user for each person under Create Users.</li>
          <li>Log out on shared computers.</li>
        </ul>
        <p><a class="pf-out" href="../logout.php">Log out of this session</a></p>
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
  password.addEventListener('input', () => {
    const v = password.value;
    const score = [v.length >= 12, /[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    document.getElementById('pfStrength').textContent = !v ? '' : v.length < 8 ? 'Use at least 8 characters.' : 'Strength: ' + (score < 2 ? 'Weak' : score < 3 ? 'Good' : 'Strong');
  });

  /* Warn before leaving with unsaved details */
  const details = panels[0];
  let changed = false;
  details.addEventListener('input', () => changed = true);
  details.addEventListener('submit', () => changed = false);
  window.addEventListener('beforeunload', event => { if (changed) event.preventDefault(); });
})();
</script>
<script>
(() => {
  /* Open the tab that has a message after a failed try */
  const tabs = document.querySelectorAll('.pf-tabs button');
  <?php if (($_POST['action'] ?? '') === 'email' || ($lockedFrom ?? '') === 'email'): ?>tabs[2] && tabs[2].click();<?php elseif (($lockedFrom ?? '') === 'password'): ?>tabs[1] && tabs[1].click();<?php endif; ?>

  /* Stop double clicks on every form, and let the password boxes show what is typed */
  document.querySelectorAll('.pf form').forEach(form => form.addEventListener('submit', () => {
    setTimeout(() => form.querySelectorAll('button:not([type="button"])').forEach(b => b.disabled = true), 0);
  }));
  const emailForm = document.getElementById('pfEmailForm');
  if (emailForm) emailForm.insertAdjacentHTML('beforeend', '<label style="display:block;margin-top:6px"><input type="checkbox" style="width:auto" id="pfShowEmailPw"> Show password</label>');
  const showPw = document.getElementById('pfShowEmailPw');
  if (showPw) showPw.addEventListener('change', () => document.getElementById('email_password').type = showPw.checked ? 'text' : 'password');
})();
</script>
<?php
require_once __DIR__ . '/../footer.php'; // if you have a footer