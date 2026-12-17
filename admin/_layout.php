<?php
require __DIR__ . '/../config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') check_csrf();

function top($title) {
    include __DIR__ . '/../header.php'; ?>
<style>
.ad-nav{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px}
.ad-nav a{padding:10px 20px;border-radius:99px;background:#3b1452;color:#fff;font-weight:700;text-decoration:none}
.ad-box{background:#fff;border-radius:16px;padding:18px;margin-bottom:16px;border-left:6px solid #ffb627}
.ad-box summary{cursor:pointer;font-weight:800;color:#3b1452}
.ad-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:24px}
.ad-stats div{padding:18px;border-radius:16px;color:#fff;background:#e8344e;font-size:1.6rem;font-weight:800}
.ad-stats div:nth-child(2){background:#0f9d74}.ad-stats div:nth-child(3){background:#3b1452}
.ad-stats small{display:block;font-size:.9rem}
.ad-box input[type=checkbox]{width:auto}
</style>
<h1><?= e($title) ?></h1>
<div class="ad-nav"><a href="index.php">Orders</a><a href="restaurants.php">Restaurants</a><a href="menu.php">Menu</a><a href="feedback.php">Feedback</a><a href="settings.php">Website</a><a href="users.php">Create Users</a><a href="messages.php">Messages</a></div>
<?php }

function done($message, $page) { $_SESSION['flash'] = $message; redirect($page); }

/* Saves an uploaded photo as images/<name>.<ext>. Returns an error text or ''. */
function save_image($name) {
    $f = $_FILES['photo'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) return ' Photo not saved: use a file under 2 MB.';
    $info = getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) return ' Photo not saved: use JPG, PNG or WEBP.';
    $base = __DIR__ . "/../images/$name";
    if (!is_dir(dirname($base))) mkdir(dirname($base), 0755, true);
    if (!move_uploaded_file($f['tmp_name'], "$base.new")) return ' Photo not saved: check folder permissions.';
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $old) if (is_file("$base.$old")) unlink("$base.$old");
    rename("$base.new", "$base.$ext");
    return '';
}
