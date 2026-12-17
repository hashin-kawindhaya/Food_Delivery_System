<?php
require_once __DIR__ . '/config.php';

$u = user();
$errors = [];

$name = trim((string)($u['name'] ?? ''));
$email = trim((string)($u['email'] ?? ''));
$phone = trim((string)($u['phone'] ?? ''));
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your name (up to 100 characters).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($phone) > 30) {
        $errors[] = 'Phone number is too long.';
    }
    if ($subject === '' || mb_strlen($subject) > 150) {
        $errors[] = 'Please enter a subject (up to 150 characters).';
    }
    if ($message === '' || mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
        $errors[] = 'Please enter a message between 10 and 3,000 characters.';
    }

    if (!$errors) {
        $savedToDb = false;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                phone VARCHAR(30) NULL,
                subject VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $st = $pdo->prepare(
                'INSERT INTO contact_messages (user_id, name, email, phone, subject, message)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $u['id'] ?? null,
                $name,
                $email,
                $phone !== '' ? $phone : null,
                $subject,
                $message,
            ]);
            $savedToDb = true;
        } catch (PDOException $ex) {
            $savedToDb = false;
        }

        if ($savedToDb) {
            $_SESSION['flash'] = 'Thanks for reaching out! Your message has been received.';
            redirect(base_url() . 'contact.php');
        } else {
            $errors[] = 'Could not send your message right now. Please try again later.';
        }
    }
}

$title = 'Contact Us — ' . setting('site_name', 'TastyHub');

$phonePrimary = setting('phone', setting('contact_phone', '+94 11 234 5678'));
$phoneSecond  = setting('second_phone', setting('phone_secondary', ''));
$whatsappRaw  = setting('whatsapp', setting('whatsapp_number', $phonePrimary));
$contactEmail = setting('contact_email', setting('email', 'support@tastyhub.local'));
$address      = setting('address', setting('contact_address', 'Colombo, Sri Lanka'));
$hours        = setting('support_hours', 'Daily, 8:00 AM – 11:00 PM');

$telPrimary = preg_replace('/[^\d+]/', '', (string)$phonePrimary);
$telSecond  = preg_replace('/[^\d+]/', '', (string)$phoneSecond);
$waDigits   = preg_replace('/[^\d]/', '', (string)$whatsappRaw);
if (str_starts_with($waDigits, '0')) {
    $waDigits = '94' . substr($waDigits, 1);
}

$mapSearchUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode((string)$address);
$mapEmbedUrl  = 'https://www.google.com/maps?q=' . urlencode((string)$address) . '&output=embed';

require_once __DIR__ . '/header.php';
?>
<style>
.ct {
  max-width: 1120px;
  margin: 0 auto;
  padding: 28px 0 60px;
  color: #2a1a33;
}
.ct-hero {
  padding: 32px 28px;
  border-radius: 22px;
  background: linear-gradient(120deg, #3b1452, #8a1c5e 58%, #e8344e);
  color: #fff;
  margin-bottom: 24px;
}
.ct-hero h1 {
  margin: 0 0 8px;
  font-size: clamp(1.8rem, 4vw, 2.5rem);
  font-weight: 800;
}
.ct-hero p {
  margin: 0;
  opacity: .95;
}
.ct-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
  gap: 20px;
  align-items: start;
}
.ct-card {
  background: #fff;
  border: 1px solid #eadcf0;
  border-radius: 20px;
  padding: 22px;
  box-shadow: 0 6px 20px rgba(59, 20, 82, .07);
}
.ct-card h2 {
  margin: 0 0 14px;
  font-size: 1.35rem;
  color: #3b1452;
}
.ct-field {
  margin-bottom: 14px;
}
.ct-field label {
  display: block;
  margin-bottom: 6px;
  font-weight: 700;
  color: #3b1452;
}
.ct-field input,
.ct-field textarea {
  width: 100%;
  padding: 11px 14px;
  border: 2px solid #eadcf0;
  border-radius: 12px;
  font-size: 1rem;
  background: #fff;
  color: #2a1a33;
}
.ct-field input:focus,
.ct-field textarea:focus {
  outline: none;
  border-color: #8a1c5e;
}
.ct-btn {
  padding: 12px 22px;
  border: 0;
  border-radius: 99px;
  background: #3b1452;
  color: #fff;
  font-weight: 800;
  font-size: 1rem;
  cursor: pointer;
}
.ct-btn:hover {
  background: #8a1c5e;
}
.ct-info-list {
  list-style: none;
  margin: 0;
  padding: 0;
}
.ct-info-list li {
  padding: 12px 0;
  border-bottom: 1px solid #f0e6f4;
}
.ct-info-list li:last-child {
  border-bottom: 0;
}
.ct-info-list strong {
  display: block;
  color: #3b1452;
  margin-bottom: 3px;
}
.ct-info-list a {
  color: #8a1c5e;
  font-weight: 700;
  text-decoration: none;
}
.ct-info-list a:hover {
  text-decoration: underline;
}
.ct-map-wrap {
  margin-top: 16px;
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid #eadcf0;
}
.ct-map-wrap iframe {
  display: block;
  width: 100%;
  height: 240px;
  border: 0;
}
.ct-map-link {
  display: inline-block;
  margin-top: 10px;
  font-weight: 700;
  color: #3b1452;
  text-decoration: none;
}
.ct-map-link:hover {
  color: #e8344e;
}
</style>

<section class="ct">
  <header class="ct-hero">
    <h1>Contact Us</h1>
    <p>Questions about an order, restaurant partnership, or delivery support? Send us a note below.</p>
  </header>

  <?php foreach ($errors as $err): ?>
    <div class="error" role="alert"><?= e($err) ?></div>
  <?php endforeach; ?>

  <div class="ct-grid">
    <form method="post" class="ct-card" novalidate>
      <h2>Send a message</h2>
      <?= csrf_field() ?>

      <div class="ct-field">
        <label for="ct_name">Your name</label>
        <input id="ct_name" name="name" type="text" maxlength="100" required value="<?= e($name) ?>">
      </div>

      <div class="ct-field">
        <label for="ct_email">Email address</label>
        <input id="ct_email" name="email" type="email" maxlength="150" required value="<?= e($email) ?>">
      </div>

      <div class="ct-field">
        <label for="ct_phone">Phone number (optional)</label>
        <input id="ct_phone" name="phone" type="tel" maxlength="30" value="<?= e($phone) ?>">
      </div>

      <div class="ct-field">
        <label for="ct_subject">Subject</label>
        <input id="ct_subject" name="subject" type="text" maxlength="150" required value="<?= e($subject) ?>" placeholder="Order issue, feedback, partnership...">
      </div>

      <div class="ct-field">
        <label for="ct_message">Message</label>
        <textarea id="ct_message" name="message" rows="5" maxlength="3000" required placeholder="How can we help?"><?= e($message) ?></textarea>
      </div>

      <button type="submit" class="ct-btn">Send Message</button>
    </form>

    <aside class="ct-card">
      <h2>Contact Details</h2>
      <ul class="ct-info-list">
        <?php if ($phonePrimary !== ''): ?>
          <li>
            <strong>Phone number</strong>
            <a href="tel:<?= e($telPrimary) ?>"><?= e($phonePrimary) ?></a>
          </li>
        <?php endif; ?>

        <?php if ($phoneSecond !== ''): ?>
          <li>
            <strong>Second phone number</strong>
            <a href="tel:<?= e($telSecond) ?>"><?= e($phoneSecond) ?></a>
          </li>
        <?php endif; ?>

        <?php if ($whatsappRaw !== '' && $waDigits !== ''): ?>
          <li>
            <strong>WhatsApp number</strong>
            <a href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener"><?= e($whatsappRaw) ?></a>
          </li>
        <?php endif; ?>

        <?php if ($contactEmail !== ''): ?>
          <li>
            <strong>Contact email</strong>
            <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>
          </li>
        <?php endif; ?>

        <?php if ($address !== ''): ?>
          <li>
            <strong>Address</strong>
            <span><?= e($address) ?></span>
            <div class="ct-map-wrap">
              <iframe
                src="<?= e($mapEmbedUrl) ?>"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="Map showing <?= e($address) ?>"></iframe>
            </div>
            <a class="ct-map-link" href="<?= e($mapSearchUrl) ?>" target="_blank" rel="noopener">📍 Open in Google Maps</a>
          </li>
        <?php endif; ?>

        <?php if ($hours !== ''): ?>
          <li>
            <strong>Support hours</strong>
            <span><?= e($hours) ?></span>
          </li>
        <?php endif; ?>
      </ul>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>