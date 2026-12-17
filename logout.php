<?php
require 'config.php';
/* New: remember these for the goodbye message before the session is cleared */
$name = user()['name'] ?? '';
$items = cart_count();

$_SESSION = [];
session_destroy();

/* New: also remove the session cookie, and don't cache this page */
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
header('Cache-Control: no-store');

$title = 'Logged out'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .lo){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.lo{width:100vw;margin-left:calc(50% - 50vw);min-height:90vh;display:grid;place-items:center;padding:32px 16px;text-align:center;
    background:#3b1452 url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&q=70&w=1600') center/cover}
.lo *{box-sizing:border-box}
.lo-box{width:100%;max-width:460px;padding:36px 28px;border-radius:28px;background:#fff;color:#3b1452;box-shadow:0 24px 60px rgba(0,0,0,.4)}
.lo-wave{display:inline-block;font-size:4rem;animation:loWave 1.2s ease-in-out 3}
@keyframes loWave{50%{transform:rotate(25deg)}}
@media (prefers-reduced-motion:reduce){.lo-wave{animation:none}}
.lo-box h1{margin:8px 0;color:#3b1452}
.lo-box progress{width:100%;height:10px;accent-color:#e8344e}
.lo-actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:18px}
.lo .lo-btn{margin:0;padding:12px 22px;border:2px solid #3b1452;border-radius:99px;background:none;color:#3b1452;font:inherit;font-weight:800;text-decoration:none;cursor:pointer}
.lo .lo-main{background:#3b1452;color:#fff}
.lo .lo-btn[hidden]{display:none}
.lo :focus-visible{outline:3px solid #ffb627;outline-offset:2px}
</style>

<div class="lo">
  <div class="lo-box">
    <span class="lo-wave" aria-hidden="true">👋</span>
    <h1>Goodbye<?= $name !== '' ? ', ' . e($name) : '' ?>!</h1>
    <p>You’ve logged out safely. <span id="loGreet">See you soon.</span></p>
    <?php if ($items): ?><p>🛒 Your cart had <?= (int)$items ?> item<?= $items > 1 ? 's' : '' ?> and has been cleared.</p><?php endif; ?>
    <progress id="loBar" max="10" value="10" aria-label="Time before going to the home page"></progress>
    <p id="loText">Going to the home page in <strong id="loCount">10</strong> seconds.</p>
    <div class="lo-actions">
      <a class="lo-btn lo-main" href="login.php">Log in again</a>
      <a class="lo-btn" href="index.php">Home now</a>
      <button type="button" class="lo-btn" id="loStay">Stay here</button>
    </div>
    <noscript><p><a href="index.php">Continue to the home page</a></p></noscript>
  </div>
</div>

<script>
(() => {
  const hour = new Date().getHours();
  document.getElementById('loGreet').textContent = hour < 12 ? 'Have a great morning!' : hour < 17 ? 'Enjoy your afternoon!' : hour < 21 ? 'Enjoy your evening!' : 'Good night!';

  let left = 10;
  const stay = document.getElementById('loStay');
  const timer = setInterval(() => {
    left--;
    document.getElementById('loCount').textContent = left;
    document.getElementById('loBar').value = left;
    if (left <= 0) { clearInterval(timer); location.replace('index.php'); }
  }, 1000);
  stay.addEventListener('click', () => {
    clearInterval(timer);
    stay.hidden = true;
    document.getElementById('loBar').hidden = true;
    document.getElementById('loText').textContent = 'Automatic redirect stopped.';
  });
})();
</script>
<?php include 'footer.php';