<?php
require __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        try { $pdo->prepare('DELETE FROM restaurants WHERE id=?')->execute([$id]); }
        catch (PDOException $x) { done('This restaurant has orders, so it can’t be deleted. Untick “Open” instead.', 'restaurants.php'); }
        done('Restaurant deleted.', 'restaurants.php');
    }
    $data = [trim($_POST['name']), trim($_POST['cuisine']), trim($_POST['description']), max(0, (float)$_POST['delivery_fee']), isset($_POST['is_open']) ? 1 : 0];
    if ($id) $pdo->prepare('UPDATE restaurants SET name=?,cuisine=?,description=?,delivery_fee=?,is_open=? WHERE id=?')->execute([...$data, $id]);
    else { $pdo->prepare('INSERT INTO restaurants (name,cuisine,description,delivery_fee,is_open) VALUES (?,?,?,?,?)')->execute($data); $id = (int)$pdo->lastInsertId(); }
    done('Restaurant saved.' . save_image("restaurants/$id"), 'restaurants.php');
}

$findPhoto = function (int $id): ?string {
    if ($id <= 0) return null;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel = "images/restaurants/$id.$ext";
        if (is_file(__DIR__ . '/../' . $rel)) return $rel;
    }
    return null;
};

$rows = $pdo->query('SELECT * FROM restaurants ORDER BY name')->fetchAll();
$totalCount = count($rows);
$openCount = count(array_filter($rows, fn($r) => !empty($r['is_open'])));
$closedCount = $totalCount - $openCount;
$avgFee = $totalCount ? array_sum(array_map(fn($r) => (float)$r['delivery_fee'], $rows)) / $totalCount : 0;
$cuisines = array_unique(array_filter(array_map(fn($r) => trim((string)($r['cuisine'] ?? '')), $rows)));
sort($cuisines);

array_unshift($rows, ['id' => 0, 'name' => '', 'cuisine' => '', 'description' => '', 'delivery_fee' => 0, 'is_open' => 1]);
top('Restaurants');
?>
<style>
.ar-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 14px}
.ar-bar input,.ar-bar select{padding:9px 14px;border:1.5px solid #d5c2e0;border-radius:10px;font:inherit;background:#fff}
.ar-bar input{flex:1 1 220px}
.ar-btn{padding:8px 14px;border:1.5px solid #3b1452;border-radius:10px;background:#fff;color:#3b1452;font:inherit;font-weight:700;cursor:pointer}
.ar-btn:hover{background:#3b1452;color:#fff}
.ar-pills{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.ar-pill{padding:5px 12px;border-radius:99px;background:#f3e6fa;color:#3b1452;font-size:.85rem;font-weight:700}
.ar-thumb{display:block;width:110px;height:74px;object-fit:cover;border-radius:8px;margin:6px 0 10px;border:1px solid #eadcf0}
.ar-box[hidden]{display:none}
</style>

<div class="ar-pills">
  <span class="ar-pill">Total: <?= $totalCount ?></span>
  <span class="ar-pill">Open: <?= $openCount ?></span>
  <span class="ar-pill">Closed: <?= $closedCount ?></span>
  <span class="ar-pill">Avg. fee: <?= e(money($avgFee)) ?></span>
</div>

<div class="ar-bar">
  <input type="search" id="arSearch" placeholder="Search by name, cuisine or description" aria-label="Search restaurants">
  <select id="arCuisine" aria-label="Filter by cuisine">
    <option value="">All cuisines</option>
    <?php foreach ($cuisines as $c): ?>
      <option value="<?= e($c) ?>"><?= e($c) ?></option>
    <?php endforeach; ?>
  </select>
  <select id="arStatus" aria-label="Filter by status">
    <option value="">All statuses</option>
    <option value="1">Open only</option>
    <option value="0">Closed only</option>
  </select>
  <button type="button" class="ar-btn" id="arExpand">Expand all</button>
  <button type="button" class="ar-btn" id="arCollapse">Collapse all</button>
  <button type="button" class="ar-btn" id="arCsv">⬇ Export CSV</button>
</div>

<?php foreach ($rows as $r):
  $isNew = !(int)$r['id'];
  $photoPath = $isNew ? null : $findPhoto((int)$r['id']);
  $openFlag = !empty($r['is_open']) ? '1' : '0'; ?>
<details class="ad-box ar-box" data-new="<?= $isNew ? '1' : '0' ?>" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>" data-cuisine="<?= e($r['cuisine']) ?>" data-fee="<?= e((float)$r['delivery_fee']) ?>" data-open="<?= $openFlag ?>" data-desc="<?= e($r['description']) ?>" <?= $isNew ? 'open' : '' ?>>
  <summary><?= $r['id'] ? '#' . (int)$r['id'] . ' · ' . e($r['name']) . ($r['is_open'] ? ' · ' . e(money($r['delivery_fee'])) : ' (closed)') : '+ Add a restaurant' ?></summary>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <label>Name</label><input name="name" required value="<?= e($r['name']) ?>">
    <label>Cuisine</label><input name="cuisine" value="<?= e($r['cuisine']) ?>">
    <label>Description</label><textarea name="description"><?= e($r['description']) ?></textarea>
    <label>Delivery fee</label><input name="delivery_fee" type="number" step="0.01" min="0" value="<?= e($r['delivery_fee']) ?>">
    <?php if ($photoPath): ?>
      <img class="ar-thumb" src="<?= e(base_url() . $photoPath) ?>" alt="<?= e($r['name']) ?>">
    <?php endif; ?>
    <label>Photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <label><input type="checkbox" name="is_open" <?= $r['is_open'] ? 'checked' : '' ?>> Open</label>
    <button>Save</button>
    <?php if ($r['id']): ?><button class="danger" name="delete" formnovalidate onclick="return confirm('Delete this restaurant and its menu?')">Delete</button><?php endif; ?>
  </form>
</details>
<?php endforeach; ?>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const boxes = [...document.querySelectorAll('.ar-box')];

  function filterShops() {
    const q = ($('arSearch')?.value || '').trim().toLowerCase();
    const cuisine = ($('arCuisine')?.value || '').toLowerCase();
    const status = $('arStatus')?.value || '';
    boxes.forEach(box => {
      if (box.dataset.new === '1') { box.hidden = false; return; }
      const matchCuisine = !cuisine || (box.dataset.cuisine || '').toLowerCase() === cuisine;
      const matchStatus = !status || box.dataset.open === status;
      const matchText = !q || box.textContent.toLowerCase().includes(q);
      box.hidden = !(matchCuisine && matchStatus && matchText);
    });
  }

  $('arSearch')?.addEventListener('input', filterShops);
  $('arCuisine')?.addEventListener('change', filterShops);
  $('arStatus')?.addEventListener('change', filterShops);
  $('arExpand')?.addEventListener('click', () => boxes.forEach(b => { if (!b.hidden) b.open = true; }));
  $('arCollapse')?.addEventListener('click', () => boxes.forEach(b => { if (b.dataset.new !== '1') b.open = false; }));

  $('arCsv')?.addEventListener('click', () => {
    const visible = boxes.filter(b => !b.hidden && b.dataset.new !== '1');
    const lines = [['ID', 'Name', 'Cuisine', 'Delivery Fee', 'Open', 'Description']];
    visible.forEach(b => {
      lines.push([
        b.dataset.id || '',
        b.dataset.name || '',
        b.dataset.cuisine || '',
        b.dataset.fee || '0',
        b.dataset.open === '1' ? 'Yes' : 'No',
        b.dataset.desc || ''
      ]);
    });
    const csv = lines.map(row => row.map(cell => '"' + String(cell).replace(/"/g, '""') + '"').join(',')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = 'restaurants-export.csv';
    a.click();
  });
})();
</script>
<?php
include __DIR__ . '/../footer.php';