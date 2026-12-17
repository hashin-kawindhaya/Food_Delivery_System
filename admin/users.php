<?php
require __DIR__ . '/_layout.php';
$allowedRoles = ['customer', 'rider', 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if (isset($_POST['delete'])) {
        $currentUserId = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
        if ($id > 0 && $id === $currentUserId) {
            done('You cannot delete your own active account.', 'users.php');
        }
        try {
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        } catch (PDOException $x) {
            done('This user has linked records (such as orders), so they cannot be deleted.', 'users.php');
        }
        done('User deleted.', 'users.php');
    }

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $pass = $_POST['password'] ?? '';

    if ($name === '') {
        done('Enter a name.', 'users.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        done('Enter a valid email address.', 'users.php');
    }
    if (!in_array($role, $allowedRoles, true)) {
        done('Select a valid role (customer, rider, or admin).', 'users.php');
    }
    if ($id === 0 && strlen($pass) < 8) {
        done('Password must be at least 8 characters for a new user.', 'users.php');
    }
    if ($pass !== '' && strlen($pass) < 8) {
        done('New password must be at least 8 characters.', 'users.php');
    }

    $st = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
    $st->execute([$email, $id]);
    if ($st->fetch()) {
        done('That email is already used by another account.', 'users.php');
    }

    if ($id) {
        if ($pass !== '') {
            $pdo->prepare('UPDATE users SET name=?,email=?,phone=?,address=?,password_hash=?,role=? WHERE id=?')
                ->execute([$name, $email, $phone, $address, password_hash($pass, PASSWORD_DEFAULT), $role, $id]);
        } else {
            $pdo->prepare('UPDATE users SET name=?,email=?,phone=?,address=?,role=? WHERE id=?')
                ->execute([$name, $email, $phone, $address, $role, $id]);
        }
        done('User updated.', 'users.php');
    } else {
        $pdo->prepare('INSERT INTO users (name,email,phone,address,password_hash,role) VALUES (?,?,?,?,?,?)')
            ->execute([$name, $email, $phone, $address, password_hash($pass, PASSWORD_DEFAULT), $role]);
        done('User created.', 'users.php');
    }
}

$rows = $pdo->query('SELECT id, name, email, phone, address, role FROM users ORDER BY name, id')->fetchAll();
$roleCounts = ['customer' => 0, 'rider' => 0, 'admin' => 0];
foreach ($rows as $r) {
    if (isset($roleCounts[$r['role']])) $roleCounts[$r['role']]++;
}
array_unshift($rows, ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'address' => '', 'role' => 'customer']);

top('Users');
?>
<style>
.au-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 14px}
.au-bar input,.au-bar select{padding:9px 14px;border:1.5px solid #d5c2e0;border-radius:10px;font:inherit;background:#fff}
.au-bar input{flex:1 1 220px}
.au-btn{padding:8px 14px;border:1.5px solid #3b1452;border-radius:10px;background:#fff;color:#3b1452;font:inherit;font-weight:700;cursor:pointer}
.au-btn:hover{background:#3b1452;color:#fff}
.au-pills{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.au-pill{padding:5px 12px;border-radius:99px;background:#f3e6fa;color:#3b1452;font-size:.85rem;font-weight:700}
.au-tools{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.au-mini{padding:5px 11px;border:1px solid #cbb2d8;border-radius:8px;background:#faf5fd;color:#3b1452;font:inherit;font-size:.82rem;font-weight:700;cursor:pointer}
.au-mini:hover{background:#3b1452;color:#fff}
.au-box[hidden]{display:none}
</style>

<div class="au-pills">
  <span class="au-pill">Total: <?= count($rows) - 1 ?></span>
  <span class="au-pill">Customers: <?= (int)$roleCounts['customer'] ?></span>
  <span class="au-pill">Riders: <?= (int)$roleCounts['rider'] ?></span>
  <span class="au-pill">Admins: <?= (int)$roleCounts['admin'] ?></span>
</div>

<div class="au-bar">
  <input type="search" id="auSearch" placeholder="Search by name, email, phone or address" aria-label="Search users">
  <select id="auRole" aria-label="Filter by role">
    <option value="">All roles</option>
    <?php foreach ($allowedRoles as $r): ?>
      <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="button" class="au-btn" id="auExpand">Expand all</button>
  <button type="button" class="au-btn" id="auCollapse">Collapse all</button>
  <button type="button" class="au-btn" id="auCsv">⬇ Export CSV</button>
</div>

<?php foreach ($rows as $u):
  $isNew = !(int)$u['id']; ?>
<details class="ad-box au-box" data-new="<?= $isNew ? '1' : '0' ?>" data-role="<?= e($u['role'] ?? 'customer') ?>" data-name="<?= e($u['name']) ?>" data-email="<?= e($u['email']) ?>" data-phone="<?= e($u['phone']) ?>" data-address="<?= e($u['address']) ?>" <?= $isNew ? 'open' : '' ?>>
  <summary><?= $u['id'] ? '#' . (int)$u['id'] . ' · ' . e($u['name']) . ' (' . e($u['role']) . ' — ' . e($u['email']) . ')' : '+ Add a user' ?></summary>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
    <label>Name</label><input name="name" required value="<?= e($u['name']) ?>">
    <label>Email</label><input name="email" type="email" required value="<?= e($u['email']) ?>">
    <label>Phone</label><input name="phone" type="tel" value="<?= e($u['phone']) ?>">
    <label>Role</label>
    <select name="role" required>
      <?php foreach ($allowedRoles as $r): ?>
        <option value="<?= e($r) ?>" <?= ($u['role'] ?? 'customer') === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Address</label><textarea name="address" rows="2"><?= e($u['address']) ?></textarea>
    <label>Password<?= $u['id'] ? ' (leave blank to keep current)' : '' ?></label>
    <input name="password" type="password" autocomplete="new-password" <?= $u['id'] ? '' : 'required' ?> minlength="8">
    <div class="au-tools">
      <button type="button" class="au-mini au-gen-pass">🎲 Generate password</button>
      <?php if ($u['id']): ?>
        <button type="button" class="au-mini au-copy-contact" data-copy="<?= e($u['email'] . ($u['phone'] ? ' | ' . $u['phone'] : '')) ?>">📋 Copy contact</button>
      <?php endif; ?>
    </div>
    <p>
      <button>Save</button>
      <?php if ($u['id']): ?>
        <button class="danger" name="delete" formnovalidate onclick="return confirm('Delete this user account?')">Delete</button>
      <?php endif; ?>
    </p>
  </form>
</details>
<?php endforeach; ?>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const boxes = [...document.querySelectorAll('.au-box')];

  function filterUsers() {
    const q = ($('auSearch')?.value || '').trim().toLowerCase();
    const role = $('auRole')?.value || '';
    boxes.forEach(box => {
      if (box.dataset.new === '1') { box.hidden = false; return; }
      const matchRole = !role || box.dataset.role === role;
      const matchText = !q || box.textContent.toLowerCase().includes(q);
      box.hidden = !(matchRole && matchText);
    });
  }

  $('auSearch')?.addEventListener('input', filterUsers);
  $('auRole')?.addEventListener('change', filterUsers);
  $('auExpand')?.addEventListener('click', () => boxes.forEach(b => { if (!b.hidden) b.open = true; }));
  $('auCollapse')?.addEventListener('click', () => boxes.forEach(b => { if (b.dataset.new !== '1') b.open = false; }));

  document.querySelectorAll('.au-gen-pass').forEach(btn => {
    btn.addEventListener('click', async () => {
      const form = btn.closest('form');
      const inp = form?.querySelector('input[name="password"]');
      if (!inp) return;
      const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
      const arr = new Uint32Array(14);
      crypto.getRandomValues(arr);
      const pass = Array.from(arr, n => chars[n % chars.length]).join('');
      inp.type = 'text';
      inp.value = pass;
      try { await navigator.clipboard.writeText(pass); } catch (_) {}
      const orig = btn.textContent;
      btn.textContent = 'Set & copied ✓';
      setTimeout(() => { btn.textContent = orig; }, 1600);
    });
  });

  document.querySelectorAll('.au-copy-contact').forEach(btn => {
    btn.addEventListener('click', async () => {
      const val = btn.dataset.copy || '';
      const orig = btn.textContent;
      try { await navigator.clipboard.writeText(val); btn.textContent = 'Copied ✓'; }
      catch (_) { prompt('Copy contact:', val); }
      setTimeout(() => { btn.textContent = orig; }, 1600);
    });
  });

  $('auCsv')?.addEventListener('click', () => {
    const visible = boxes.filter(b => !b.hidden && b.dataset.new !== '1');
    const lines = [['ID', 'Name', 'Email', 'Phone', 'Role', 'Address']];
    visible.forEach(b => {
      const idMatch = (b.querySelector('summary')?.textContent || '').match(/^#(\d+)/);
      lines.push([
        idMatch ? idMatch[1] : '',
        b.dataset.name || '',
        b.dataset.email || '',
        b.dataset.phone || '',
        b.dataset.role || '',
        b.dataset.address || ''
      ]);
    });
    const csv = lines.map(row => row.map(cell => '"' + String(cell).replace(/"/g, '""') + '"').join(',')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = 'users-export.csv';
    a.click();
  });
})();
</script>
<?php
include __DIR__ . '/../footer.php';