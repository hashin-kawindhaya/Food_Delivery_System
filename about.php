<?php
require 'config.php';
$title = 'About us'; include 'header.php'; ?>

<style>
body{overflow-x:clip}
main:has(> .ab){padding-top:0;padding-bottom:0;margin-top:0;margin-bottom:0}
.ab{--plum:#3b1452;--chili:#e8344e;--mango:#ffb627;--leaf:#0f9d74;
    width:100vw;margin-left:calc(50% - 50vw);background:#fff8ee;color:var(--plum)}
.ab *{box-sizing:border-box}
.ab-hero{min-height:60vh;display:grid;place-items:center;text-align:center;padding:40px 20px;color:#fff;
    background:#3b1452 url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&q=70&w=1600') center/cover}
.ab-hero div{background:#3b1452;border-radius:24px;padding:28px 36px;max-width:640px}
.ab-hero h1{margin:0 0 8px;font-size:clamp(2.2rem,6vw,3.8rem);color:#fff}
.ab-wrap{max-width:1100px;margin:auto;padding:48px 5vw}
.ab h2{color:var(--plum);font-size:2rem;margin:0 0 20px}
.ab-story{display:flex;flex-wrap:wrap;gap:32px;align-items:center;margin-bottom:56px;font-size:1.15rem;line-height:1.6}
.ab-story>*{flex:1 1 300px}
.ab-story img{width:100%;height:320px;object-fit:cover;border-radius:24px}
.ab-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:48px}
.ab-card{padding:24px;border-radius:18px;color:#fff;background:var(--chili)}
.ab-card:nth-child(2){background:var(--leaf)}
.ab-card:nth-child(3){background:var(--mango);color:var(--plum)}
.ab-card h3{margin:0 0 8px;color:inherit;font-size:1.4rem}
.ab-end{text-align:center}
.ab-btn{display:inline-block;padding:14px 30px;border-radius:99px;background:var(--plum);color:#fff;font-weight:800;text-decoration:none}
.ab-btn:focus-visible{outline:3px solid var(--chili);outline-offset:3px}

/* ===== New features ===== */
.ab-nav{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;justify-content:center;gap:8px;padding:12px;background:var(--plum)}
.ab-nav a{color:#fff;text-decoration:none;font-weight:700;padding:6px 14px;border-radius:99px}
.ab-nav a:hover,.ab-nav a.on{background:var(--mango);color:var(--plum)}
.ab-anchor{display:block;scroll-margin-top:80px}
.ab-status{display:inline-block;margin:8px 0 0;padding:6px 16px;border-radius:99px;font-weight:800;background:var(--leaf);color:#fff}
.ab-status.closed{background:var(--chili)}
.ab-block{margin-top:56px}
.ab-stats{display:flex;flex-wrap:wrap;justify-content:space-around;gap:24px;text-align:center}
.ab-stats b{display:block;font-size:3rem;color:var(--chili)}
.ab-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
.ab-gallery button{border:0;padding:0;background:none;cursor:zoom-in;border-radius:16px;overflow:hidden}
.ab-gallery img{display:block;width:100%;height:200px;object-fit:cover;transition:transform .3s}
.ab-gallery button:hover img{transform:scale(1.06)}
.ab-box{border:0;padding:0;background:none;max-width:92vw;color:#fff;text-align:center}
.ab-box::backdrop{background:rgba(20,5,30,.9)}
.ab-box img{display:block;max-width:92vw;max-height:75vh;border-radius:16px;margin:0 auto}
.ab-box-cap{margin:10px 0 0;font-weight:700}
.ab-box-ctrl{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:12px}
.ab-box-ctrl button{margin:0;padding:10px 20px;border:0;border-radius:99px;background:var(--mango);color:var(--plum);font:inherit;font-weight:800;cursor:pointer}
.ab-search{width:100%;padding:12px 18px;margin-bottom:14px;border:2px solid var(--plum);border-radius:99px;font:inherit}
.ab-faq{background:#fff;color:var(--plum);border-radius:14px;padding:14px 20px;margin-bottom:10px}
.ab-faq summary{cursor:pointer;font-weight:800}
.ab-top{position:fixed;right:20px;bottom:20px;z-index:6;border:0;cursor:pointer}
.ab-top[hidden]{display:none}
.ab-reveal{opacity:0;transform:translateY(24px);transition:opacity .6s,transform .6s}
.ab-reveal.show{opacity:1;transform:none}

/* ===== Advanced additions ===== */
.ab-promises{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:28px}
.ab-promise{background:#fff;border:1px solid #eadcf0;border-radius:16px;padding:18px;box-shadow:0 6px 18px rgba(59,20,82,.06)}
.ab-promise strong{display:block;font-size:1.05rem;margin-bottom:4px;color:var(--plum)}
.ab-promise span{font-size:.92rem;color:#52425c}
.ab-faq-bar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px}
.ab-faq-cats{display:flex;flex-wrap:wrap;gap:6px}
.ab .ab-chip{margin:0;padding:6px 14px;border-radius:99px;border:2px solid var(--plum);background:#fff;color:var(--plum);font:inherit;font-size:.86rem;font-weight:700;cursor:pointer}
.ab .ab-chip.on{background:var(--plum);color:#fff}
.ab-faq-actions{display:flex;gap:8px}
.ab-end-links{display:flex;flex-wrap:wrap;justify-content:center;gap:12px}
.ab-btn-alt{background:#fff;color:var(--plum);border:2px solid var(--plum)}
@media (prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
@media (prefers-reduced-motion:reduce){.ab-reveal{opacity:1;transform:none;transition:none}.ab-gallery img{transition:none}}
</style>

<?php
/* Optional settings: a section stays hidden if its value is empty */
$open  = setting('open_time', '');   // e.g. 09:00
$close = setting('close_time', '');  // e.g. 22:00
$isOpen = null;
if ($open && $close) {
    $tz = timezone_open(setting('timezone', 'Asia/Colombo')) ?: null;
    $now = (new DateTime('now', $tz))->format('H:i');
    $isOpen = $open <= $close ? ($now >= $open && $now < $close) : ($now >= $open || $now < $close);
}
$stats = array_filter([
    'Restaurants'      => (int) setting('stat_restaurants', 0),
    'Dishes'           => (int) setting('stat_dishes', 0),
    'Orders delivered' => (int) setting('stat_orders', 0),
]);
$contact = array_filter([
    'Phone'   => setting('contact_phone', ''),
    'Email'   => setting('contact_email', ''),
    'Address' => setting('contact_address', ''),
]);
$gallery = [
    '1565299624946-b28f40a0ae38' => 'Pizza',
    '1512621776951-a57141f2eefd' => 'Fresh salad bowl',
    '1567620905732-2d1ec7ab7445' => 'Stack of pancakes',
    '1555939594-58d7cb561ad1'    => 'Grilled skewers',
];
$faqs = [
    'How do I order?'        => ['cat' => 'ordering', 'a' => 'Choose a restaurant, add dishes to your cart, then enter your address and phone number.'],
    'How can I pay?'         => ['cat' => 'payments', 'a' => 'You can pay by cash or card on delivery.'],
    'Can I cancel my order?' => ['cat' => 'tracking', 'a' => 'Yes, while the order is still pending.'],
    'Where can I track it?'  => ['cat' => 'tracking', 'a' => 'Check the order status under My orders.'],
    'How do I find a dish?'  => ['cat' => 'ordering', 'a' => 'Search by restaurant name or cuisine, then browse the menu.'],
];
$siteName = setting('site_name', 'DishRun');
?>

<div class="ab">
  <header class="ab-hero">
    <div>
      <h1>About <?= e($siteName) ?></h1>
      <p>Good food from local kitchens, brought to your door.</p>
      <?php if ($isOpen !== null): ?>
        <span class="ab-status<?= $isOpen ? '' : ' closed' ?>"><?= $isOpen ? 'Open now until ' . e($close) : 'Closed now. Opens at ' . e($open) ?></span>
      <?php endif; ?>
    </div>
  </header>

  <nav class="ab-nav" aria-label="On this page">
    <a href="#story">Story</a>
    <a href="#how">How it works</a>
    <a href="#gallery">Gallery</a>
    <a href="#faq">FAQ</a>
    <?php if ($contact): ?><a href="#contact">Contact</a><?php endif; ?>
  </nav>

  <div class="ab-wrap">
    <span class="ab-anchor" id="story"></span>
    <section class="ab-story">
      <div>
        <h2>Who we are</h2>
        <p><?= nl2br(e(setting('about_text', $siteName . ' is an online food delivery service. Browse the menus, pick your favorite dishes and place your order in a few steps.'))) ?></p>
        <div class="ab-promises">
          <div class="ab-promise"><strong>🍽️ Local Kitchens</strong><span>Partnering with neighborhood spots you already love.</span></div>
          <div class="ab-promise"><strong>🛵 Dedicated Riders</strong><span>Live status updates from kitchen prep to doorstep.</span></div>
        </div>
      </div>
      <img src="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&q=70&w=900" alt="Grilled meat and vegetables" loading="lazy">
    </section>

    <span class="ab-anchor" id="how"></span>
    <h2>How it works</h2>
    <div class="ab-grid">
      <div class="ab-card"><h3>1. Choose</h3><p>Search by restaurant name or cuisine and add dishes to your cart.</p></div>
      <div class="ab-card"><h3>2. Order</h3><p>Enter your address and phone number. Pay by cash or card on delivery.</p></div>
      <div class="ab-card"><h3>3. Track</h3><p>Check your order status under My orders. You can cancel while it’s pending.</p></div>
    </div>

    <div class="ab-end ab-end-links">
      <a class="ab-btn" href="index.php">Browse restaurants</a>
      <a class="ab-btn ab-btn-alt" href="contact.php">Contact us</a>
    </div>

    <?php if ($stats): ?>
    <section class="ab-block ab-stats">
      <?php foreach ($stats as $label => $n): ?>
        <div><b data-count="<?= $n ?>"><?= number_format($n) ?></b><?= e($label) ?></div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="ab-block" id="gallery" style="scroll-margin-top:80px">
      <h2>From our kitchens</h2>
      <div class="ab-gallery">
        <?php foreach ($gallery as $id => $alt): ?>
          <button type="button" data-full="https://images.unsplash.com/photo-<?= $id ?>?auto=format&fit=crop&q=75&w=1400">
            <img src="https://images.unsplash.com/photo-<?= $id ?>?auto=format&fit=crop&q=70&w=500" alt="<?= e($alt) ?>" loading="lazy">
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="ab-block" id="faq" style="scroll-margin-top:80px">
      <h2>Questions and answers</h2>
      <input type="search" class="ab-search" placeholder="Search questions, e.g. pay" aria-label="Search questions">
      <div class="ab-faq-bar">
        <div class="ab-faq-cats" role="group" aria-label="FAQ categories">
          <button type="button" class="ab-chip on" data-cat="">All</button>
          <button type="button" class="ab-chip" data-cat="ordering">Ordering</button>
          <button type="button" class="ab-chip" data-cat="payments">Payments</button>
          <button type="button" class="ab-chip" data-cat="tracking">Tracking</button>
        </div>
        <div class="ab-faq-actions">
          <button type="button" class="ab-chip" id="abExpandAll">Expand all</button>
          <button type="button" class="ab-chip" id="abCollapseAll">Collapse all</button>
        </div>
      </div>
      <?php foreach ($faqs as $q => $item): ?>
        <details class="ab-faq" data-cat="<?= e($item['cat']) ?>"><summary><?= e($q) ?></summary><p><?= e($item['a']) ?></p></details>
      <?php endforeach; ?>
      <p class="ab-none" hidden>No matching question. Try another word.</p>
    </section>

    <?php if ($contact): ?>
    <section class="ab-block" id="contact" style="scroll-margin-top:80px">
      <h2>Contact us</h2>
      <?php foreach ($contact as $label => $value): ?>
        <p><strong><?= $label ?>:</strong> <?= e($value) ?></p>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>

  <dialog class="ab-box" aria-label="Photo viewer">
    <img src="data:," alt="">
    <p class="ab-box-cap" id="abCap"></p>
    <div class="ab-box-ctrl">
      <button type="button" id="abPrev">← Prev</button>
      <button type="button" id="abNext">Next →</button>
      <button type="button" id="abClose">Close</button>
    </div>
  </dialog>
  <button type="button" class="ab-btn ab-top" hidden>Back to top</button>
</div>

<script>
(() => {
  const root = document.querySelector('.ab');
  const all = s => root.querySelectorAll(s);
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Photo viewer with prev/next & keyboard navigation
  const box = root.querySelector('.ab-box'), big = box.querySelector('img'), cap = document.getElementById('abCap');
  const galleryBtns = [...all('.ab-gallery button')];
  let idx = 0;
  const openPhoto = i => {
    if (!galleryBtns.length) return;
    idx = (i + galleryBtns.length) % galleryBtns.length;
    const b = galleryBtns[idx];
    const img = b.querySelector('img');
    big.src = b.dataset.full;
    big.alt = img ? img.alt : '';
    if (cap) cap.textContent = (img ? img.alt : '') + ' (' + (idx + 1) + ' / ' + galleryBtns.length + ')';
    if (!box.open) box.showModal();
  };
  galleryBtns.forEach((b, i) => b.onclick = () => openPhoto(i));
  document.getElementById('abPrev').onclick = () => openPhoto(idx - 1);
  document.getElementById('abNext').onclick = () => openPhoto(idx + 1);
  document.getElementById('abClose').onclick = () => box.close();
  box.onclick = e => { if (e.target === box) box.close(); };
  box.addEventListener('keydown', e => {
    if (e.key === 'ArrowLeft') { e.preventDefault(); openPhoto(idx - 1); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); openPhoto(idx + 1); }
  });

  // FAQ search + category filter + expand/collapse all
  let activeCat = '';
  const searchInput = root.querySelector('.ab-search');
  const filterFaq = () => {
    const word = searchInput.value.trim().toLowerCase();
    let found = 0;
    all('.ab-faq').forEach(d => {
      const catOk = !activeCat || d.dataset.cat === activeCat;
      const textOk = !word || d.textContent.toLowerCase().includes(word);
      d.hidden = !(catOk && textOk);
      if (!d.hidden) found++;
    });
    root.querySelector('.ab-none').hidden = found > 0;
  };
  searchInput.oninput = filterFaq;
  root.querySelectorAll('.ab-faq-cats .ab-chip').forEach(chip => {
    chip.onclick = () => {
      activeCat = chip.dataset.cat || '';
      root.querySelectorAll('.ab-faq-cats .ab-chip').forEach(c => c.classList.toggle('on', c === chip));
      filterFaq();
    };
  });
  document.getElementById('abExpandAll').onclick = () => all('.ab-faq:not([hidden])').forEach(d => d.open = true);
  document.getElementById('abCollapseAll').onclick = () => all('.ab-faq').forEach(d => d.open = false);

  // Back to top + highlight current section
  const top = root.querySelector('.ab-top');
  top.onclick = () => scrollTo({ top: 0, behavior: still ? 'auto' : 'smooth' });
  const onScroll = () => {
    top.hidden = scrollY < 500;
    let current = '';
    all('.ab-nav a').forEach(a => {
      const target = root.querySelector(a.hash);
      if (target && target.getBoundingClientRect().top < 140) current = a.hash;
    });
    all('.ab-nav a').forEach(a => a.classList.toggle('on', a.hash === current));
  };
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Reveal on scroll + count up numbers
  if (still || !('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver(items => items.forEach(({ isIntersecting, target }) => {
    if (!isIntersecting) return;
    io.unobserve(target);
    target.classList.add('show');
    target.querySelectorAll('[data-count]').forEach(el => {
      const end = +el.dataset.count, start = performance.now();
      const tick = t => {
        const p = Math.min((t - start) / 1200, 1);
        el.textContent = Math.round(end * p).toLocaleString();
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    });
  }), { threshold: 0.15 });
  all('.ab-story, .ab-grid, .ab-block').forEach(el => { el.classList.add('ab-reveal'); io.observe(el); });
})();
</script>
<?php include 'footer.php'; ?>