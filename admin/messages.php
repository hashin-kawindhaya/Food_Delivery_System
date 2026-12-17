<?php
require __DIR__ . '/_layout.php';
$pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '', category VARCHAR(30) NOT NULL, order_id INT NULL, subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', status ENUM('new','read','done') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (ip, created_at), INDEX (user_id))");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) { $pdo->prepare('DELETE FROM contact_messages WHERE id=?')->execute([$id]); done('Message deleted.', 'messages.php'); }
    if (in_array($_POST['status'] ?? '', ['new', 'read', 'done'], true)) $pdo->prepare('UPDATE contact_messages SET status=? WHERE id=?')->execute([$_POST['status'], $id]);
    done('Message updated.', 'messages.php?show=' . urlencode($_GET['show'] ?? 'all'));
}
$show = in_array($_GET['show'] ?? '', ['new', 'read', 'done'], true) ? $_GET['show'] : 'all';
$counts = array_column($pdo->query('SELECT status, COUNT(*) n FROM contact_messages GROUP BY status')->fetchAll(), 'n', 'status');
$st = $pdo->prepare('SELECT * FROM contact_messages' . ($show === 'all' ? '' : ' WHERE status=?') . ' ORDER BY id DESC LIMIT 200');
$st->execute($show === 'all' ? [] : [$show]);
$rows = $st->fetchAll();
top('Messages'); ?>
<div class="ad-nav">
  <?php foreach (['all' => 'All', 'new' => 'New (' . ($counts['new'] ?? 0) . ')', 'read' => 'Being handled', 'done' => 'Answered'] as $k => $label): ?>
    <a href="messages.php?show=<?= $k ?>" <?= $k === $show ? 'style="background:#e8344e"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<?php foreach ($rows as $m): $wa = preg_replace(['/\D/', '/^0/'], ['', '94'], $m['phone']); ?>
<div class="ad-box">
  <strong>#<?= (int)$m['id'] ?> · <?= e($m['subject']) ?></strong> <small>(<?= e($m['category']) ?><?= $m['order_id'] ? ' · order #' . (int)$m['order_id'] : '' ?>)</small>
  <div><?= e($m['name']) ?> · <?= e($m['email']) ?><?= $m['phone'] ? ' · ' . e($m['phone']) : '' ?> · <?= e($m['created_at']) ?></div>
  <p><?= nl2br(e($m['message'])) ?></p>
  <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
    <select name="status" aria-label="Status" style="width:auto"><?php foreach (['new' => 'New', 'read' => 'Being handled', 'done' => 'Answered'] as $k => $l): ?><option value="<?= $k ?>" <?= $k === $m['status'] ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button>Save</button>
    <a class="btn" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject'] . ' (#' . $m['id'] . ')') ?>">✉️ Reply by email</a>
    <?php if ($wa): ?><a class="btn" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">💬 WhatsApp</a><?php endif; ?>
    <button class="danger" name="delete" onclick="return confirm('Delete this message?')">Delete</button>
  </form>
</div>
<?php endforeach; if (!$rows) echo '<p>No messages here.</p>'; ?>
<?php include __DIR__ . '/../footer.php';
