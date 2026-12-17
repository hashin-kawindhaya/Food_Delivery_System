<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Simple brute-force throttle per session
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0);
    if ($_SESSION['tries'] >= 5 && time() - ($_SESSION['last_try'] ?? 0) < 300) {
        $error = 'Too many attempts. Wait 5 minutes and try again.';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email=?');
        $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['tries'] = 0;
            $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            // redirect($u['role'] === 'admin' ? 'admin/index.php' : 'index.php');
            redirect(
    $u['role'] === 'admin' ? 'admin/index.php' :
    ($u['role'] === 'rider' ? 'rider/index.php' : 'index.php')
);
            
        }
        $_SESSION['tries']++; $_SESSION['last_try'] = time();
        $error = 'Email or password is incorrect.';
    }
    
}
/* Display only: your own images/login.jpg first, otherwise an Unsplash photo */
$photo = is_file(__DIR__ . '/images/login.jpg')
    ? 'images/login.jpg'
    : 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&q=70&w=1400';
/* Display only: attempts left and lock countdown */
$tries = $_SESSION['tries'] ?? 0;
$wait = $tries >= 5 ? max(0, 300 - (time() - ($_SESSION['last_try'] ?? 0))) : 0;
$left = $tries > 0 && $tries < 5 ? 5 - $tries : 0;

$title = 'Log in'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .lg){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.lg{position:relative;isolation:isolate;overflow:hidden;width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;display:grid;place-items:center;padding:40px 16px;background:#14091c;color:#fff}
.lg *{box-sizing:border-box}
.lg-bg{position:absolute;inset:0;z-index:-1;background-size:cover;background-position:center;filter:brightness(.45);opacity:0;animation:lgSlide 24s infinite}
.lg-bg:nth-child(2){animation-delay:8s}
.lg-bg:nth-child(3){animation-delay:16s}
@keyframes lgSlide{0%{opacity:0;transform:scale(1)}8%,33%{opacity:1}41%{opacity:0;transform:scale(1.14)}100%{opacity:0}}
.lg-box{width:100%;max-width:440px;padding:32px;background:none;border:1px solid rgba(255,255,255,.45);border-radius:28px;-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}
.lg-box h1{margin:0 0 8px;font-size:2.4rem;color:#fff}
.lg-box label{display:block;margin:18px 0 6px;font-weight:700;color:#fff}
.lg-field{position:relative}
.lg-box input:not([type=checkbox]){width:100%;margin:0;padding:14px 52px 14px 16px;background:transparent;border:2px solid rgba(255,255,255,.6);border-radius:14px;color:#fff;font:inherit}
.lg-box input:focus{border-color:#ffb627}
.lg-box input:-webkit-autofill{-webkit-text-fill-color:#fff;transition:background-color 99999s}
.lg-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);display:flex;margin:0;padding:8px;border:0;background:none;color:#fff;cursor:pointer}
.lg-eye[aria-pressed="true"]{color:#ffb627}
.lg-eye[aria-pressed="false"] .lg-slash{display:none}
.lg-box .lg-remember{display:flex;gap:8px;cursor:pointer}
.lg-hint{margin:10px 0 0;font-weight:700;color:#ffd36b}
.lg-error{margin-top:12px;padding:12px 16px;border:2px solid #ff8a9b;border-radius:12px;color:#ffd0d7;font-weight:700}
.lg-btn{width:100%;margin-top:22px;padding:15px;border:0;border-radius:99px;background:#ffb627;color:#3b1452;font-size:1.05rem;font-weight:800;cursor:pointer}
.lg-btn:disabled{opacity:.55;cursor:not-allowed}
.lg-box a{color:#ffd36b;font-weight:700}
.lg :focus-visible{outline:3px solid #ffb627;outline-offset:2px}
@media (prefers-reduced-motion:reduce){.lg-bg{animation:none}.lg-bg:first-child{opacity:1}}
</style>

<div class="lg">
  <div class="lg-bg" style="background-image:url('<?= e($photo) ?>')"></div>
  <div class="lg-bg" style="background-image:url('https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&q=70&w=1400')"></div>
  <div class="lg-bg" style="background-image:url('https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&q=70&w=1400')"></div>

  <form method="post" class="lg-box">
    <p id="lgHello" style="margin:0;font-weight:700"></p>
    <h1>Log in</h1>
    <?php if ($error): ?><div class="lg-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($left): ?><p class="lg-hint"><?= $left ?> attempt<?= $left > 1 ? 's' : '' ?> left before a 5-minute wait.</p><?php endif; ?>
    <?php if ($wait): ?><p class="lg-hint">You can try again in <span id="lgWait" data-seconds="<?= $wait ?>"></span>.</p><?php endif; ?>
    <?= csrf_field() ?>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" required>
    <label for="password">Password</label>
    <div class="lg-field">
      <input type="password" id="password" name="password" autocomplete="current-password" required>
      <button type="button" class="lg-eye" id="lgShow" aria-pressed="false" aria-label="Show password">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="lg-slash" d="M4 4l16 16"/>
        </svg>
      </button>
    </div>
    <p class="lg-hint" id="lgCaps" hidden>⚠️ Caps Lock is on.</p>
    <label class="lg-remember"><input type="checkbox" id="lgRemember"> Remember my email</label>
    <button class="lg-btn">Log in</button>
    <p>New here? <a href="register.php">Create an account</a></p>
  </form>
</div>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const form = document.querySelector('.lg-box'), button = form.querySelector('.lg-btn');
  const email = $('email'), password = $('password'), remember = $('lgRemember'), eye = $('lgShow');

  eye.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', show);
  });

  const hour = new Date().getHours();
  $('lgHello').textContent = hour < 12 ? 'Good morning ☀️' : hour < 17 ? 'Good afternoon 🌤️' : 'Good evening 🌙';

  try {
    const saved = localStorage.getItem('dishrunEmail');
    if (saved) { remember.checked = true; if (!email.value) email.value = saved; }
  } catch (e) {}

  ['keydown', 'keyup'].forEach(type => password.addEventListener(type, event => {
    if (event.getModifierState) $('lgCaps').hidden = !event.getModifierState('CapsLock');
  }));

  form.addEventListener('submit', () => {
    try {
      if (remember.checked) localStorage.setItem('dishrunEmail', email.value);
      else localStorage.removeItem('dishrunEmail');
    } catch (e) {}
    button.disabled = true;
    button.textContent = 'Logging in…';
  });

  const wait = $('lgWait');
  if (wait) {
    const end = Date.now() + wait.dataset.seconds * 1000;
    button.disabled = true;
    const tick = () => {
      const s = Math.max(0, Math.ceil((end - Date.now()) / 1000));
      wait.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
      if (!s) { button.disabled = false; clearInterval(timer); }
    };
    const timer = setInterval(tick, 1000);
    tick();
  }
})();
</script>
<?php include 'footer.php';