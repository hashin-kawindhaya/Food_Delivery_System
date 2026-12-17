<?php
require 'config.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords don’t match.';
    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'That email already has an account.';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name,email,phone,address,password_hash) VALUES (?,?,?,?,?)')
            ->execute([$name, $email, $phone, $address, password_hash($pass, PASSWORD_DEFAULT)]);
        $_SESSION['flash'] = 'Account created. Log in to start ordering.';
        redirect('login.php');
    }
}
/* Display only: your own images/register.jpg first, otherwise an Unsplash photo */
$photo = is_file(__DIR__ . '/images/register.jpg')
    ? 'images/register.jpg'
    : 'https://images.unsplash.com/photo-1504754524776-8f4f37790ca0?auto=format&fit=crop&q=70&w=1400';
$title = 'Sign up'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .rg){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.rg{position:relative;isolation:isolate;overflow:hidden;width:100vw;margin-left:calc(50% - 50vw);min-height:100vh;display:grid;place-items:center;padding:40px 16px;background:#14091c;color:#fff}
.rg *{box-sizing:border-box}
.rg-bg{position:absolute;inset:0;z-index:-1;background-size:cover;background-position:center;filter:brightness(.45);opacity:0;animation:rgSlide 24s infinite}
.rg-bg:nth-child(2){animation-delay:8s}
.rg-bg:nth-child(3){animation-delay:16s}
@keyframes rgSlide{0%{opacity:0;transform:scale(1)}8%,33%{opacity:1}41%{opacity:0;transform:scale(1.14)}100%{opacity:0}}
.rg-box{width:100%;max-width:580px;padding:32px;background:none;border:1px solid rgba(255,255,255,.45);border-radius:28px;-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}
.rg-box h1{margin:0 0 8px;font-size:2.4rem;color:#fff}
.rg-box label{display:block;margin:18px 0 6px;font-weight:700;color:#fff}
.rg-field{position:relative}
.rg-box input:not([type=checkbox]),.rg-box textarea{width:100%;margin:0;padding:14px 52px 14px 16px;background:transparent;border:2px solid rgba(255,255,255,.6);border-radius:14px;color:#fff;font:inherit}
.rg-box input:focus{border-color:#ffb627}
.rg-box input:-webkit-autofill{-webkit-text-fill-color:#fff;transition:background-color 99999s}
.rg-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);display:flex;margin:0;padding:8px;border:0;background:none;color:#fff;cursor:pointer}
.rg-eye[aria-pressed="true"]{color:#ffb627}
.rg-eye[aria-pressed="false"] .rg-slash{display:none}
.rg-box .rg-remember{display:flex;gap:8px;cursor:pointer}
.rg-hint{margin:10px 0 0;font-weight:700;color:#ffd36b}
.rg-error{margin-top:12px;padding:12px 16px;border:2px solid #ff8a9b;border-radius:12px;color:#ffd0d7;font-weight:700}
.rg-btn{width:100%;margin-top:22px;padding:15px;border:0;border-radius:99px;background:#ffb627;color:#3b1452;font-size:1.05rem;font-weight:800;cursor:pointer}
.rg-btn:disabled{opacity:.55;cursor:not-allowed}
.rg-box a{color:#ffd36b;font-weight:700}
.rg :focus-visible{outline:3px solid #ffb627;outline-offset:2px}
@media (prefers-reduced-motion:reduce){.rg-bg{animation:none}.rg-bg:first-child{opacity:1}}
.rg-box textarea{display:block}
.rg-box input:focus,.rg-box textarea:focus{border-color:#ffb627}
.rg-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:0 16px}
.rg-wide{grid-column:1/-1}
.rg-box progress{width:100%;height:8px;accent-color:#ffb627}
.rg-status{min-height:1.4em;margin:6px 0 0;font-weight:700}
</style>

<div class="rg">
  <div class="rg-bg" style="background-image:url('<?= e($photo) ?>')"></div>
  <div class="rg-bg" style="background-image:url('https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&q=70&w=1400')"></div>
  <div class="rg-bg" style="background-image:url('https://images.unsplash.com/photo-1473093295043-cdd812d0e601?auto=format&fit=crop&q=70&w=1400')"></div>

  <form method="post" class="rg-box">
    <h1>Create your account</h1>
    <label for="rgDone" style="margin-top:8px">Form progress</label><progress id="rgDone" max="100" value="0"></progress>
    <?php foreach ($errors as $er): ?><div class="rg-error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <div class="rg-fields">
      <div><label for="name">Name</label><input id="name" name="name" autocomplete="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
      <div><label for="phone">Phone</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= e($_POST['phone'] ?? '') ?>"></div>
      <div class="rg-wide"><label for="email">Email</label><input id="email" type="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
      <div class="rg-wide"><label for="address">Delivery address</label><textarea id="address" name="address" rows="2"><?= e($_POST['address'] ?? '') ?></textarea></div>
      <div><label for="password">Password</label><div class="rg-field"><input id="password" type="password" name="password" autocomplete="new-password" required minlength="8">
          <button type="button" class="rg-eye" data-for="password" aria-pressed="false" aria-label="Show password"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="rg-slash" d="M4 4l16 16"/></svg></button></div></div>
      <div><label for="confirm">Confirm password</label><div class="rg-field"><input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
          <button type="button" class="rg-eye" data-for="confirm" aria-pressed="false" aria-label="Show confirm password"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="rg-slash" d="M4 4l16 16"/></svg></button></div></div>
    </div>
    <p class="rg-hint" id="rgCaps" hidden>⚠️ Caps Lock is on.</p>
    <p class="rg-status" id="rgStrength" aria-live="polite"></p>
    <p class="rg-status" id="rgMatch" aria-live="polite"></p>
    <button class="rg-btn">Create account</button>
    <p>Already have an account? <a href="login.php">Log in</a></p>
  </form>
</div>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const form = document.querySelector('.rg-box');
  const pass = $('password'), confirmBox = $('confirm');
  const fields = [...form.querySelectorAll('.rg-fields input, .rg-fields textarea')];

  form.querySelectorAll('.rg-eye').forEach(eye => eye.addEventListener('click', () => {
    const input = $(eye.dataset.for);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', show);
  }));

  function update() {
    $('rgDone').value = fields.filter(f => f.value.trim()).length / fields.length * 100;
    const v = pass.value;
    const score = [v.length >= 8, v.length >= 12, /[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    $('rgStrength').textContent = !v ? '' : v.length < 8 ? 'Use at least 8 characters.' : 'Password strength: ' + (score < 3 ? 'Weak' : score < 4 ? 'Good' : 'Strong');
    $('rgMatch').textContent = !confirmBox.value ? '' : v === confirmBox.value ? '✅ Passwords match.' : 'Passwords don’t match yet.';
  }
  form.addEventListener('input', update);
  [pass, confirmBox].forEach(input => ['keydown', 'keyup'].forEach(type => input.addEventListener(type, event => {
    if (event.getModifierState) $('rgCaps').hidden = !event.getModifierState('CapsLock');
  })));
  form.addEventListener('submit', () => {
    const button = form.querySelector('.rg-btn');
    button.disabled = true;
    button.textContent = 'Creating account…';
  });
  update();
})();
</script>
<?php include 'footer.php';