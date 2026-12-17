<?php
$b = base_url();

/* Website name saved from admin/settings.php (falls back to TastyHub) */
$siteName = trim((string) setting('site_name')) ?: 'TastyHub';

/* Logo: if the name has several words, the last word gets the yellow accent */
$parts = preg_split('/\s+/', $siteName);
$last  = count($parts) > 1 ? array_pop($parts) : '';
$first = implode(' ', $parts);

/* Display only: marks the link for the current page */
$here = function ($file) use ($b) {
    return ($_SERVER['SCRIPT_NAME'] ?? '') === parse_url($b . $file, PHP_URL_PATH) ? ' aria-current="page"' : '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(!empty($title) ? $title . ' · ' . $siteName : $siteName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $b ?>style.css">
<style>
body{margin:0;overflow-x:clip;font-family:'Bricolage Grotesque',system-ui,sans-serif}
header.top{position:sticky;top:0;z-index:50;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;
    width:100%;max-width:none;margin:0;box-sizing:border-box;padding:14px 4vw;
    background:linear-gradient(100deg,#3b1452,#8a1c5e 55%,#e8344e);border-bottom:0.1px solid #ffb627;box-shadow:0 6px 20px rgba(59,20,82,.25)}
header.top .logo{font-size:1.9rem;font-weight:800;color:#fff;text-decoration:none}
header.top .logo span{color:#ffb627}
header.top nav{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
header.top nav a{margin:0;padding:9px 16px;border-radius:99px;color:#fff;font-weight:600;text-decoration:none}
header.top nav a:hover{background:rgba(255,255,255,.18)}
header.top nav a[aria-current="page"]{background:#fff;color:#3b1452}
header.top nav a.cart-btn{background:#ffb627;color:#3b1452;font-weight:800}
header.top a:focus-visible,.menu-btn:focus-visible{outline:3px solid #ffb627;outline-offset:2px}
.menu-btn{display:none;border:2px solid #fff;border-radius:12px;padding:8px 14px;background:none;color:#fff;font:inherit;font-weight:800;cursor:pointer}
.flash{margin:14px auto;max-width:900px;padding:14px 20px;border-radius:14px;background:#d9f7ec;color:#075c43;border-left:6px solid #0f9d74;font-weight:600}
/* Remove the gap around the full-screen pages */
main:has(> .fd, > .rp, > .ct, > .lg, > .rg){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
@media (max-width:700px){
    .js .menu-btn{display:block}
    .js header.top nav{display:none;width:100%;flex-direction:column;align-items:stretch;text-align:center}
    .js header.top nav.open{display:flex}
}
</style>
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= $b ?>index.php"><?php if ($last !== ''): ?><?= e($first) ?> <span><?= e($last) ?></span><?php else: ?><?= e($siteName) ?><?php endif; ?></a>
  <button type="button" class="menu-btn" aria-expanded="false" aria-controls="mainNav"
    onclick="this.setAttribute('aria-expanded', document.getElementById('mainNav').classList.toggle('open'))">☰ Menu</button>
  <nav id="mainNav">
    <?php if (is_admin()): ?>
      <a href="<?= $b ?>admin/index.php"<?= $here('admin/index.php') ?>>Admin</a>
      <a href="<?= $b ?>admin/profile.php"<?= $here('admin/profile.php') ?>>Admin Profile</a>
      <a href="<?= $b ?>logout.php">Log out</a>

    <?php elseif (is_rider()): ?>
      <a href="<?= $b ?>rider/index.php"<?= $here('rider/index.php') ?>>Rider</a>
      <a href="<?= $b ?>rider/profile.php"<?= $here('rider/profile.php') ?>>Rider Profile</a>
      <a href="<?= $b ?>logout.php">Log out</a>

    <?php elseif (user()): ?>
      <a href="<?= $b ?>index.php"<?= $here('index.php') ?>>Restaurants</a>
      <a href="<?= $b ?>about.php"<?= $here('about.php') ?>>About us</a>
      <a href="<?= $b ?>feedback.php"<?= $here('feedback.php') ?>>Feedback</a>
      <a href="<?= $b ?>profile.php"<?= $here('profile.php') ?>>My profile</a>
      <a href="<?= $b ?>contact.php"<?= $here('contact.php') ?>>Contact</a>
      <a href="<?= $b ?>orders.php"<?= $here('orders.php') ?>>My orders</a>
      <a href="<?= $b ?>logout.php">Log out</a>
      <a class="cart-btn" href="<?= $b ?>cart.php"<?= $here('cart.php') ?>>Cart (<?= cart_count() ?>)</a>

    <?php else: ?>
      <a href="<?= $b ?>index.php"<?= $here('index.php') ?>>Restaurants</a>
      <a href="<?= $b ?>about.php"<?= $here('about.php') ?>>About us</a>
      <a href="<?= $b ?>feedback.php"<?= $here('feedback.php') ?>>Feedback</a>
      <a href="<?= $b ?>contact.php"<?= $here('contact.php') ?>>Contact</a>
      <a href="<?= $b ?>login.php"<?= $here('login.php') ?>>Log in</a>
      <a href="<?= $b ?>register.php"<?= $here('register.php') ?>>Sign up</a>
      <a class="cart-btn" href="<?= $b ?>cart.php"<?= $here('cart.php') ?>>Cart (<?= cart_count() ?>)</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($m = flash()): ?><div class="flash"><?= e($m) ?></div><?php endif; ?>