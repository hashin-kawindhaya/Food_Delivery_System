<?php
require __DIR__ . '/_layout.php';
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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM feedback WHERE id=?')->execute([$id]);
        done('Feedback deleted.', 'feedback.php');
    }
    $pdo->prepare('UPDATE feedback SET approved=?, reply=? WHERE id=?')
        ->execute([isset($_POST['approved']) ? 1 : 0, mb_substr(trim($_POST['reply'] ?? ''), 0, 500),$id]);
    done('Feedback saved.', 'feedback.php');
}
$rows =$pdo->query("SELECT f.*, u.name customer, r.name restaurant,
    EXISTS(SELECT 1 FROM orders o WHERE o.user_id=f.user_id AND o.restaurant_id=f.restaurant_id AND o.status='delivered') verified
    FROM feedback f JOIN users u ON u.id=f.user_id JOIN restaurants r ON r.id=f.restaurant_id
    ORDER BY f.approved, f.id DESC")->fetchAll();
$waiting = count(array_filter($rows, fn($f) => !$f['approved']));
$average =$rows ? array_sum(array_column($rows, 'rating')) / count($rows) : 0;
$restaurants = array_unique(array_column($rows, 'restaurant'));
sort($restaurants);
top('Feedback'); ?>

<style>
.ad-tools{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:16px 0}
.ad-tools select,.ad-tools input{width:auto;min-width:160px;margin:0}
.ad-ver{display:inline-block;padding:2px 8px;border-radius:99px;background:#0f9d74;color:#fff;font-size:.75rem;font-weight:700;vertical-align:middle}
.ad-presets{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 8px}
.ad-preset{margin:0;padding:4px 10px;font-size:.8rem;border-radius:99px;background:#f3eaf6;color:#3b1452;border:1px solid rgba(59,20,82,.25);cursor:pointer}
.ad-preset:hover{background:#ffb627}
.ad-meta-row{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:.82rem;opacity:.8;margin-top:4px}
.ad-dirty{color:#e8344e;font-weight:700}
</style>

<div class="ad-stats">
  <div><small>All reviews</small><?= count($rows) ?></div>
  <div><small>Waiting</small><?= $waiting ?></div>
  <div><small>Average rating</small><?= number_format($average, 1) ?> ★</div>
</div>

<?php if ($rows): ?>
<div class="ad-tools" aria-label="Filter feedback">
  <select id="adStatusFilter" aria-label="Filter by status">
    <option value="">All statuses</option>
    <option value="waiting">Waiting approval</option>
    <option value="approved">Approved</option>
    <option value="unreplied">Needs reply</option>
  </select>
  <select id="adShopFilter" aria-label="Filter by restaurant">
    <option value="">All restaurants</option>
    <?php foreach ($restaurants as$rName): ?>
      <option value="<?= e($rName) ?>"><?= e($rName) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="search" id="adSearch" placeholder="Search customer or comment..." aria-label="Search feedback">
</div>
<?php endif; ?>

<?php
$quickReplies = [
    'Thank you for your feedback! We are glad you enjoyed your order.',
    'Sorry for the delay on this order. We have shared this with the kitchen team.',
    'Thank you for letting us know—we are working to improve this right away.',
];
foreach ($rows as$f): ?>
<form method="post" class="ad-box"
      data-approved="<?= $f['approved'] ? '1' : '0' ?>"
      data-replied="<?= trim($f['reply']) !== '' ? '1' : '0' ?>"
      data-shop="<?= e($f['restaurant']) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <strong><?= str_repeat('★', (int)$f['rating']) ?> <?= e($f['customer']) ?> · <?= e($f['restaurant']) ?><?=$f['approved'] ? '' : ' (waiting)' ?></strong>
  <?php if (!empty($f['verified'])): ?><span class="ad-ver">Verified order</span><?php endif; ?>
  <p><?= nl2br(e($f['comment'])) ?></p>
  <label>Your reply</label>
  <div class="ad-presets">
    <?php foreach ($quickReplies as $idx =>$qr): ?>
      <button type="button" class="ad-preset" data-reply-preset="<?= e($qr) ?>">Template <?= $idx + 1 ?></button>
    <?php endforeach; ?>
  </div>
  <textarea name="reply" maxlength="500"><?= e($f['reply']) ?></textarea>
  <div class="ad-meta-row">
    <span class="ad-dirty" hidden>Unsaved changes</span>
    <span><span class="ad-rlen"><?= mb_strlen($f['reply']) ?></span>/500</span>
  </div>
  <label><input type="checkbox" name="approved" <?= $f['approved'] ? 'checked' : '' ?>> Show on website</label>
  <button>Save</button>
  <button class="danger" name="delete" onclick="return confirm('Delete this feedback?')">Delete</button>
</form>
<?php endforeach; if (!$rows) echo '<p>No feedback yet.</p>'; ?>
<p id="adEmptyFilter" hidden>No feedback matches your filter.</p>

<script>
(() => {
  const forms = [...document.querySelectorAll('form.ad-box')];
  const st = document.getElementById('adStatusFilter');
  const sh = document.getElementById('adShopFilter');
  const q = document.getElementById('adSearch');
  const emptyMsg = document.getElementById('adEmptyFilter');

  function applyFilter() {
    const statusVal = st ? st.value : '';
    const shopVal = sh ? sh.value : '';
    const term = q ? q.value.trim().toLowerCase() : '';
    let shown = 0;
    forms.forEach(f => {
      const okStatus = !statusVal ||
        (statusVal === 'waiting' && f.dataset.approved === '0') ||
        (statusVal === 'approved' && f.dataset.approved === '1') ||
        (statusVal === 'unreplied' && f.dataset.replied === '0');
      const okShop = !shopVal || f.dataset.shop === shopVal;
      const okText = !term || f.textContent.toLowerCase().includes(term);
      const match = okStatus && okShop && okText;
      f.hidden = !match;
      if (match) shown++;
    });
    if (emptyMsg) emptyMsg.hidden = !forms.length || shown > 0;
  }

  [st, sh, q].forEach(el => el && el.addEventListener('input', applyFilter));

  forms.forEach(f => {
    const ta = f.querySelector('textarea[name="reply"]');
    const chk = f.querySelector('input[name="approved"]');
    const lenEl = f.querySelector('.ad-rlen');
    const dirtyEl = f.querySelector('.ad-dirty');
    if (!ta) return;

    const initReply = ta.value;
    const initChk = chk ? chk.checked : false;

    const sync = () => {
      if (lenEl) lenEl.textContent = ta.value.length;
      if (dirtyEl) dirtyEl.hidden = (ta.value === initReply && (chk ? chk.checked === initChk : true));
    };

    ta.addEventListener('input', sync);
    if (chk) chk.addEventListener('change', sync);

    f.querySelectorAll('.ad-preset').forEach(btn => {
      btn.addEventListener('click', () => {
        ta.value = btn.dataset.replyPreset.slice(0, 500);
        sync();
        ta.focus();
      });
    });

    f.addEventListener('submit', () => {
      if (dirtyEl) dirtyEl.hidden = true;
    });
  });
})();
</script>

<?php include __DIR__ . '/../footer.php'; ?>