<?php
require __DIR__ . '/_layout.php';
$shops = $pdo->query('SELECT id,name FROM restaurants ORDER BY name')->fetchAll();
$rid = (int)($_GET['r'] ?? ($shops[0]['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM menu_items WHERE id=? AND restaurant_id=?')->execute([$id, $rid]);
        done('Dish deleted.', "menu.php?r=$rid");
    }
    $data = [trim($_POST['name']), trim($_POST['description']), max(0, (float)$_POST['price']), isset($_POST['is_available']) ? 1 : 0, $rid];
    if ($id) $pdo->prepare('UPDATE menu_items SET name=?,description=?,price=?,is_available=? WHERE restaurant_id=? AND id=?')->execute([...$data, $id]);
    else { $pdo->prepare('INSERT INTO menu_items (name,description,price,is_available,restaurant_id) VALUES (?,?,?,?,?)')->execute($data); $id = (int)$pdo->lastInsertId(); }
    done('Dish saved.' . save_image("menu/$id"), "menu.php?r=$rid");
}

$findDishPhoto = function (int $id): ?string {
    if ($id <= 0) return null;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel = "images/menu/$id.$ext";
        if (is_file(__DIR__ . '/../' . $rel)) return $rel;
    }
    return null;
};

$st = $pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id=? ORDER BY name'); $st->execute([$rid]);
$rows = $st->fetchAll();

$dishCount = count($rows);
$availCount = count(array_filter($rows, fn($m) => !empty($m['is_available'])));
$soldOutCount = $dishCount - $availCount;
$avgPrice = $dishCount ? array_sum(array_map(fn($m) => (float)$m['price'], $rows)) / $dishCount : 0;

array_unshift($rows, ['id' => 0, 'name' => '', 'description' => '', 'price' => '', 'is_available' => 1]);
top('Menu');
if (!$shops) { echo '<p>Add a restaurant first.</p>'; $rows = []; } ?>
<style>
.am-pills{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.am-pill{padding:5px 12px;border-radius:99px;background:#f3e6fa;color:#3b1452;font-size:.85rem;font-weight:700}
.am-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 14px}
.am-bar input,.am-bar select{padding:9px 14px;border:1.5px solid #d5c2e0;border-radius:10px;font:inherit;background:#fff}
.am-bar input{flex:1 1 220px}
.am-btn{padding:8px 14px;border:1.5px solid #3b1452;border-radius:10px;background:#fff;color:#3b1452;font:inherit;font-weight:700;cursor:pointer}
.am-btn:hover{background:#3b1452;color:#fff}
.am-thumb{display:block;width:100px;height:72px;object-fit:cover;border-radius:8px;margin:6px 0 10px;border:1px solid #eadcf0}
.am-box[hidden]{display:none}
</style>

<?php if ($shops): ?>
<form method="get" class="ad-box"><label>Restaurant</label>
  <select name="r" onchange="this.form.submit()"><?php foreach ($shops as $s): ?><option value="<?= $s['id'] ?>" <?= $s['id'] == $rid ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
</form>

<div class="am-pills">
  <span class="am-pill">Dishes: <?= $dishCount ?></span>
  <span class="am-pill">Available: <?= $availCount ?></span>
  <span class="am-pill">Sold out: <?= $soldOutCount ?></span>
  <span class="am-pill">Avg. price: <?= e(money($avgPrice)) ?></span>
</div>

<div class="am-bar">
  <input type="search" id="amSearch" placeholder="Search dish name or description" aria-label="Search dishes">
  <select id="amAvail" aria-label="Filter by availability">
    <option value="">All items</option>
    <option value="1">Available only</option>
    <option value="0">Sold out only</option>
  </select>
  <button type="button" class="am-btn" id="amExpand">Expand all</button>
  <button type="button" class="am-btn" id="amCollapse">Collapse all</button>
  <button type="button" class="am-btn" id="amCsv">⬇ Export CSV</button>
</div>
<?php endif; ?>

<?php foreach ($rows as $m):
  $isNew = !(int)$m['id'];
  $photoPath = $isNew ? null : $findDishPhoto((int)$m['id']);
  $availFlag = !empty($m['is_available']) ? '1' : '0'; ?>
<details class="ad-box am-box" data-new="<?= $isNew ? '1' : '0' ?>" data-id="<?= (int)$m['id'] ?>" data-name="<?= e($m['name']) ?>" data-price="<?= e($m['price']) ?>" data-avail="<?= $availFlag ?>" data-desc="<?= e($m['description']) ?>" <?= $isNew ? 'open' : '' ?>>
  <summary><?= $m['id'] ? e($m['name']) . ' · ' . money($m['price']) . ($m['is_available'] ? '' : ' (sold out)') : '+ Add a dish' ?></summary>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>">
    <label>Name</label><input name="name" required value="<?= e($m['name']) ?>">
    <label>Description</label><textarea name="description"><?= e($m['description']) ?></textarea>
    <label>Price</label><input name="price" type="number" step="0.01" min="0" required value="<?= e($m['price']) ?>">
    <?php if ($photoPath): ?>
      <img class="am-thumb" src="<?= e(base_url() . $photoPath) ?>" alt="<?= e($m['name']) ?>">
    <?php endif; ?>
    <label>Photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <label><input type="checkbox" name="is_available" <?= $m['is_available'] ? 'checked' : '' ?>> Available</label>
    <button>Save</button>
    <?php if ($m['id']): ?><button class="danger" name="delete" formnovalidate onclick="return confirm('Delete this dish?')">Delete</button><?php endif; ?>
  </form>
</details>
<?php endforeach; ?>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const boxes = [...document.querySelectorAll('.am-box')];

  function filterMenu() {
    const q = ($('amSearch')?.value || '').trim().toLowerCase();
    const av = $('amAvail')?.value || '';
    boxes.forEach(box => {
      if (box.dataset.new === '1') { box.hidden = false; return; }
      const matchAvail = !av || box.dataset.avail === av;
      const matchText = !q || box.textContent.toLowerCase().includes(q);
      box.hidden = !(matchAvail && matchText);
    });
  }

  $('amSearch')?.addEventListener('input', filterMenu);
  $('amAvail')?.addEventListener('change', filterMenu);
  $('amExpand')?.addEventListener('click', () => boxes.forEach(b => { if (!b.hidden) b.open = true; }));
  $('amCollapse')?.addEventListener('click', () => boxes.forEach(b => { if (b.dataset.new !== '1') b.open = false; }));

  $('amCsv')?.addEventListener('click', () => {
    const visible = boxes.filter(b => !b.hidden && b.dataset.new !== '1');
    const lines = [['ID', 'Restaurant ID', 'Dish Name', 'Price', 'Available', 'Description']];
    visible.forEach(b => {
      lines.push([
        b.dataset.id || '',
        '<?= (int)$rid ?>',
        b.dataset.name || '',
        b.dataset.price || '0',
        b.dataset.avail === '1' ? 'Yes' : 'No',
        b.dataset.desc || ''
      ]);
    });
    const csv = lines.map(row => row.map(cell => '"' + String(cell).replace(/"/g, '""') + '"').join(',')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = 'menu-restaurant-<?= (int)$rid ?>.csv';
    a.click();
  });
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>