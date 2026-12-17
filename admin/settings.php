<?php
require __DIR__ . '/_layout.php';
$pdo->exec('CREATE TABLE IF NOT EXISTS settings (name VARCHAR(50) PRIMARY KEY, value TEXT NOT NULL)');
$fields = ['site_name' => 'Website name', 'home_title' => 'Home page heading', 'about_text' => 'About us text', 'contact' => 'Contact details', 'footer_text' => 'Footer text'];

/* ===== NEW: extra settings used by the contact page ===== */
$more = [
    'contact_phone' => 'Phone number', 'contact_phone2' => 'Second phone number', 'whatsapp' => 'WhatsApp number',
    'contact_email' => 'Contact email', 'contact_address' => 'Address (also drives the map)',
    'open_time' => 'Opening time', 'close_time' => 'Closing time', 'closed_days' => 'Closed days', 'timezone' => 'Time zone',
    'facebook' => 'Facebook link', 'instagram' => 'Instagram link', 'tiktok' => 'TikTok link',
];
$weekDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

/* NEW: download a backup of every setting (admin only, because _layout.php requires an admin) */
if (($_GET['export'] ?? '') === '1') {
    $rows = $pdo->query('SELECT name, value FROM settings ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="website-settings-' . date('Y-m-d') . '.json"');
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* NEW: reset every text back to the defaults (the banner photo is not touched) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    $pdo->exec('DELETE FROM settings');
    done('All website texts were reset to the defaults.', 'settings.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* NEW: closed days arrive as checkboxes; store them as "Mon,Sun" */
    $_POST['closed_days'] = implode(',', array_intersect($weekDays, (array)($_POST['closed_days'] ?? [])));
    $p = fn($k) => is_string($_POST[$k] ?? '') ? trim($_POST[$k] ?? '') : '';
    $isUrl = fn($u) => in_array(parse_url($u, PHP_URL_SCHEME), ['http', 'https'], true) && filter_var($u, FILTER_VALIDATE_URL);
    $isTime = fn($t) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);

    if (mb_strlen($p('site_name')) > 60) $errors[] = 'Website name: use 60 characters or fewer.';
    if (mb_strlen($p('home_title')) > 150) $errors[] = 'Home page heading: use 150 characters or fewer.';
    if (mb_strlen($p('about_text')) > 5000) $errors[] = 'About us text is too long (5000 characters at most).';
    foreach (['contact_phone', 'contact_phone2', 'whatsapp'] as $k)
        if ($p($k) !== '' && !preg_match('/^[0-9+()\-\s.]{5,30}$/', $p($k))) $errors[] = $more[$k] . ': use digits, spaces, + ( ) - only (5 to 30 characters).';
    if ($p('contact_email') !== '' && !filter_var($p('contact_email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'Contact email is not a valid email address.';
    if (mb_strlen($p('contact_address')) > 300) $errors[] = 'Address: use 300 characters or fewer.';
    if ($p('open_time') !== '' && !$isTime($p('open_time'))) $errors[] = 'Opening time is not a valid time.';
    if ($p('close_time') !== '' && !$isTime($p('close_time'))) $errors[] = 'Closing time is not a valid time.';
    if (($p('open_time') === '') !== ($p('close_time') === '')) $errors[] = 'Fill in both the opening and the closing time, or leave both empty.';
    if ($p('timezone') !== '' && !in_array($p('timezone'), DateTimeZone::listIdentifiers(), true)) $errors[] = 'Choose a time zone from the list.';
    foreach (['facebook', 'instagram', 'tiktok'] as $k)
        if ($p($k) !== '' && !$isUrl($p($k))) $errors[] = $more[$k] . ': enter a full link that starts with https://';

    if (!$errors) {
        $save = $pdo->prepare('REPLACE INTO settings (name,value) VALUES (?,?)');
        foreach ($fields as $key => $label) $save->execute([$key, trim($_POST[$key] ?? '')]);
        foreach ($more as $key => $label) $save->execute([$key, $p($key)]);   // NEW
        done('Website updated.' . save_image('hero'), 'settings.php');
    }
}

/* NEW: current value of a field (what was just typed if there was an error, otherwise what is saved) */
$cur = fn($k) => $_SERVER['REQUEST_METHOD'] === 'POST' ? (string)($_POST[$k] ?? '') : (string)setting($k);
$closed = array_filter(explode(',', $cur('closed_days')));
$tzNow = $cur('timezone') ?: 'Asia/Colombo';
$hero = glob(__DIR__ . '/../images/hero.*');
$heroUrl = $hero ? '../images/' . basename($hero[0]) . '?v=' . filemtime($hero[0]) : '';
$limits = ['site_name' => 60, 'home_title' => 150, 'about_text' => 5000];
top('Website'); ?>
<style>
.st-jump{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}
.st-jump a{padding:7px 16px;border-radius:99px;border:2px solid #3b1452;color:#3b1452;font-weight:700;text-decoration:none}
.st-jump a:hover{background:#3b1452;color:#fff}
.st-card{margin:0 0 20px;padding:18px;border-radius:16px;background:#fff8ee;border-left:6px solid #e8344e}
.st-card:nth-of-type(2n){border-color:#0f9d74}.st-card:nth-of-type(3n){border-color:#3b1452}
.st-card h2{margin:0 0 4px;color:#3b1452;font-size:1.3rem}
.st-card>p.st-hint{margin:0 0 10px;color:#6d5a78}
.st-card label{display:block;margin:14px 0 6px;font-weight:700}
.st-card input:not([type=checkbox]):not([type=file]),.st-card select,.st-card textarea{width:100%;box-sizing:border-box;padding:11px 13px;border:2px solid #e4d5ea;border-radius:12px;background:#fff;color:#3b1452;font:inherit}
.st-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0 16px}
.st-count{display:block;text-align:right;color:#6d5a78;font-size:.85rem}
.st-count.over{color:#a3122a;font-weight:800}
.st-days{display:flex;flex-wrap:wrap;gap:8px}
.st-days label{display:inline-flex;align-items:center;gap:6px;margin:0;padding:8px 14px;border:2px solid #3b1452;border-radius:99px;cursor:pointer}
.st-days label:has(input:checked){background:#e8344e;border-color:#e8344e;color:#fff}
.st-err{margin:0 0 16px;padding:12px 18px;border-radius:12px;background:#ffe3e8;color:#a3122a;font-weight:700}
.st-err ul{margin:6px 0 0;padding-left:20px}
.st-logo{display:inline-block;padding:12px 26px;border-radius:14px;background:linear-gradient(100deg,#3b1452,#8a1c5e 55%,#e8344e);color:#fff;font-size:1.7rem;font-weight:800}
.st-logo span{color:#ffb627}
.st-map{width:100%;height:240px;border:0;border-radius:14px;margin-top:12px;background:#eee}
.st-hero{display:block;max-width:100%;max-height:200px;margin-top:10px;border-radius:12px}
.st-sum{margin:12px 0 0;font-weight:700;color:#075c43}
.st-save{position:sticky;bottom:0;z-index:30;display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin:0 -18px -18px;padding:12px 18px;background:#fff;border-top:2px solid #e4d5ea;border-radius:0 0 16px 16px}
.st-save p{margin:0}
.st-dirty{color:#8a5200;font-weight:700}
.st-tools{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
.st-tools a,.st-tools button{padding:9px 18px;border-radius:99px;border:2px solid #3b1452;background:none;color:#3b1452;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.st-tools button.danger{border-color:#e8344e;color:#e8344e}
</style>

<nav class="st-jump" aria-label="Sections">
  <a href="#st-general">General</a><a href="#st-contact">Contact &amp; map</a><a href="#st-hours">Opening hours</a><a href="#st-social">Social links</a><a href="#st-banner">Banner photo</a>
  <a href="../contact.php" target="_blank" rel="noopener">View contact page ↗</a>
</nav>

<form method="post" enctype="multipart/form-data" class="ad-box" id="stForm">
  <?= csrf_field() ?>
  <?php if ($errors): ?><div class="st-err" role="alert">Nothing was saved. Please fix this:<ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <p>Leave a box empty to use the default text.</p>

  <section class="st-card" id="st-general">
    <h2>General</h2>
    <p class="st-hint">The name shows in the top bar and the browser tab.</p>
    <div class="st-logo" id="stLogo" aria-label="Preview of the logo">TastyHub</div>
    <?php foreach ($fields as $key => $label): ?>
      <label><?= $label ?></label><textarea name="<?= $key ?>" rows="<?= $key === 'about_text' ? 6 : 1 ?>"<?= isset($limits[$key]) ? ' data-max="' . $limits[$key] . '"' : '' ?>><?= e($_POST[$key] ?? setting($key)) ?></textarea>
    <?php endforeach; ?>
  </section>

  <section class="st-card" id="st-contact">
    <h2>Contact &amp; map</h2>
    <p class="st-hint">These appear as cards on the Contact page. Empty boxes are simply not shown.</p>
    <div class="st-grid">
      <div><label for="f_phone">Phone number</label><input id="f_phone" type="tel" name="contact_phone" maxlength="30" placeholder="+94 77 123 4567" value="<?= e($cur('contact_phone')) ?>"></div>
      <div><label for="f_phone2">Second phone number</label><input id="f_phone2" type="tel" name="contact_phone2" maxlength="30" value="<?= e($cur('contact_phone2')) ?>"></div>
      <div><label for="f_wa">WhatsApp number</label><input id="f_wa" type="tel" name="whatsapp" maxlength="30" placeholder="Empty = use the phone number" value="<?= e($cur('whatsapp')) ?>"></div>
      <div><label for="f_mail">Contact email</label><input id="f_mail" type="email" name="contact_email" maxlength="150" placeholder="hello@example.com" value="<?= e($cur('contact_email')) ?>"></div>
    </div>
    <label for="f_addr">Address (also drives the map)</label>
    <textarea id="f_addr" name="contact_address" rows="2" maxlength="300" data-max="300" placeholder="No. 12, Main Street, Galle"><?= e($cur('contact_address')) ?></textarea>
    <iframe class="st-map" id="stMap" title="Map preview" loading="lazy" referrerpolicy="no-referrer-when-downgrade" hidden></iframe>
  </section>

  <section class="st-card" id="st-hours">
    <h2>Opening hours</h2>
    <p class="st-hint">Used for the “We’re open” badge and the weekly table on the Contact page.</p>
    <div class="st-grid">
      <div><label for="f_open">Opening time</label><input id="f_open" type="time" name="open_time" value="<?= e($cur('open_time')) ?>"></div>
      <div><label for="f_close">Closing time</label><input id="f_close" type="time" name="close_time" value="<?= e($cur('close_time')) ?>"></div>
      <div><label for="f_tz">Time zone</label><select id="f_tz" name="timezone"><?php foreach (DateTimeZone::listIdentifiers() as $tz): ?><option<?= $tz === $tzNow ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?></select></div>
    </div>
    <label>Closed days</label>
    <div class="st-days"><?php foreach ($weekDays as $d): ?><label><input type="checkbox" name="closed_days[]" value="<?= $d ?>"<?= in_array($d, $closed, true) ? ' checked' : '' ?>> <?= $d ?></label><?php endforeach; ?></div>
    <p class="st-sum" id="stHoursSum" aria-live="polite"></p>
  </section>

  <section class="st-card" id="st-social">
    <h2>Social links</h2>
    <p class="st-hint">Paste the full link, starting with https://</p>
    <div class="st-grid">
      <div><label for="f_fb">Facebook</label><input id="f_fb" type="url" name="facebook" placeholder="https://facebook.com/yourpage" value="<?= e($cur('facebook')) ?>"></div>
      <div><label for="f_ig">Instagram</label><input id="f_ig" type="url" name="instagram" placeholder="https://instagram.com/yourpage" value="<?= e($cur('instagram')) ?>"></div>
      <div><label for="f_tt">TikTok</label><input id="f_tt" type="url" name="tiktok" placeholder="https://tiktok.com/@yourpage" value="<?= e($cur('tiktok')) ?>"></div>
    </div>
  </section>

  <section class="st-card" id="st-banner">
    <h2>Banner photo</h2>
    <p class="st-hint">JPG, PNG or WEBP, under 2 MB.</p>
    <label>Home page banner photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <img class="st-hero" id="stHero" alt="Banner preview"<?= $heroUrl ? ' src="' . e($heroUrl) . '"' : ' hidden' ?>>
  </section>

  <div class="st-save">
    <p><button>Save changes</button></p>
    <span class="st-dirty" id="stDirty" hidden>You have unsaved changes.</span>
  </div>
</form>

<div class="ad-box st-tools">
  <strong>Tools</strong>
  <a href="settings.php?export=1">⬇ Download a backup (JSON)</a>
  <form method="post" onsubmit="return confirm('Reset every website text to the defaults? The banner photo is kept.');">
    <?= csrf_field() ?><input type="hidden" name="action" value="reset"><button class="danger">Reset all texts to defaults</button>
  </form>
</div>

<script>
(() => {
  const form = document.getElementById('stForm'), $ = id => document.getElementById(id);
  let dirty = false;

  /* Live logo preview: with several words the last one is yellow, like the real header */
  const logo = $('stLogo'), nameBox = form.elements['site_name'];
  const drawLogo = () => {
    const parts = (nameBox.value.trim() || 'TastyHub').split(/\s+/), last = parts.length > 1 ? parts.pop() : '';
    logo.textContent = last ? parts.join(' ') + ' ' : parts[0];
    if (last) { const s = document.createElement('span'); s.textContent = last; logo.append(s); }
  };
  nameBox.addEventListener('input', drawLogo); drawLogo();

  /* Character counters for boxes that have a limit */
  form.querySelectorAll('[data-max]').forEach(box => {
    const out = document.createElement('small'); out.className = 'st-count'; box.after(out);
    const upd = () => { const n = box.value.length, m = +box.dataset.max; out.textContent = n + ' / ' + m; out.classList.toggle('over', n > m); };
    box.addEventListener('input', upd); upd();
  });

  /* Map preview follows the address */
  const addr = form.elements['contact_address'], map = $('stMap'); let timer;
  const drawMap = () => {
    const q = addr.value.trim();
    map.hidden = !q;
    if (q) { const src = 'https://www.google.com/maps?q=' + encodeURIComponent(q) + '&output=embed'; if (map.getAttribute('src') !== src) map.src = src; }
  };
  addr.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(drawMap, 700); }); drawMap();

  /* One-line summary of the opening hours */
  const o = form.elements['open_time'], c = form.elements['close_time'], sum = $('stHoursSum');
  const drawHours = () => {
    const off = [...form.querySelectorAll('[name="closed_days[]"]:checked')].map(i => i.value);
    sum.textContent = o.value && c.value ? 'Open ' + o.value + ' – ' + c.value + (off.length ? ' · Closed ' + off.join(', ') : ' · every day') : '';
  };
  form.querySelectorAll('#st-hours input').forEach(i => i.addEventListener('input', drawHours)); drawHours();

  /* Banner: size check and instant preview */
  const photo = form.elements['photo'], hero = $('stHero');
  photo.addEventListener('change', () => {
    const f = photo.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { alert('Please choose a photo under 2 MB.'); photo.value = ''; return; }
    hero.src = URL.createObjectURL(f); hero.hidden = false;
  });

  /* Warn before leaving with unsaved changes */
  form.addEventListener('input', () => { dirty = true; $('stDirty').hidden = false; });
  form.addEventListener('change', () => { dirty = true; $('stDirty').hidden = false; });
  form.addEventListener('submit', () => { dirty = false; });
  addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
<?php include __DIR__ . '/../footer.php';