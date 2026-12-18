<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/functions.php';

$pageTitle = 'Contact';
$pageDesc = 'Contact Atelier Cherinet Lema for architecture, art and visual design projects.';

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors[] = 'Your session has expired. Please try again.';
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $projectType = trim($_POST['project_type'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $honeypot = trim($_POST['website'] ?? '');

    if ($honeypot !== '') {
        $errors[] = 'Unable to send your message.';
    }
    if (mb_strlen($name) < 2) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '') {
        $subject = $projectType !== '' ? $projectType . ' inquiry' : 'Website inquiry';
    }
    if (mb_strlen($message) < 10) {
        $errors[] = 'Please enter a message with at least 10 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO messages (name, email, subject, project_type, message, is_read)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([$name, $email, $subject, $projectType, $message]);
        $success = 'Thank you. Your message has been sent.';
        $_POST = [];
    }
}

$whatsapp = preg_replace('/\D/', '', setting($pdo, 'whatsapp'));
if (empty($whatsapp) || $whatsapp === '251900000000') {
    $whatsapp = '251964679187';
}
$selectedType = $_GET['type'] ?? ($_POST['project_type'] ?? '');
$selectedSubject = $_GET['subject'] ?? ($_POST['subject'] ?? '');
$phone = setting($pdo, 'phone');
$telegram = ltrim(setting($pdo, 'telegram'), '@');
$linkedin = setting($pdo, 'linkedin');
$instagram = setting($pdo, 'instagram');
$tiktok = setting($pdo, 'tiktok');
$location = setting($pdo, 'location');
$email = setting($pdo, 'email');
$availability = setting($pdo, 'availability') ?: 'Available for international projects with remote collaboration and worldwide delivery.';
$contactLinks = setting_links($pdo, 'contact_links');
$socialLinks = setting_links($pdo, 'social_links');

include __DIR__ . '/includes/header.php';
?>

<section class="page-head contact-page-head">
  <p class="eyebrow">Start a conversation</p>
  <h1>Let's work together</h1>
</section>

<section class="section container contact-wrap">
  <aside class="contact-panel reveal">
    <p class="eyebrow dark">Contact details</p>
    <h2>Have a project in mind?</h2>
    <p class="contact-intro">Tell us what you are planning and choose the most convenient way to reach the atelier.</p>

    <div class="contact-methods">
      <?php if ($email): ?>
        <a class="contact-method" href="mailto:<?= e($email) ?>">
          <span>Email</span>
          <strong><?= e($email) ?></strong>
        </a>
      <?php endif; ?>
      <?php if ($phone): ?>
        <a class="contact-method" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>">
          <span>Call</span>
          <strong><?= e($phone) ?></strong>
        </a>
      <?php endif; ?>
      <?php if ($whatsapp): ?>
        <a class="contact-method" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">
          <span>WhatsApp</span>
          <strong>Start a conversation</strong>
        </a>
      <?php endif; ?>
      <?php if ($location): ?>
        <a class="contact-method" href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($location)) ?>" target="_blank" rel="noopener">
          <span>Location</span>
          <strong><?= e($location) ?></strong>
        </a>
      <?php endif; ?>
      <?php foreach ($contactLinks as $link): ?>
        <a class="contact-method" href="<?= e($link['url']) ?>"<?= preg_match('#^https?://#i', $link['url']) ? ' target="_blank" rel="noopener"' : '' ?>>
          <span><?= e($link['label']) ?></span>
          <strong><?= e($link['url']) ?></strong>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($availability): ?>
      <p class="availability-note"><?= e($availability) ?></p>
    <?php endif; ?>

    <div class="social-links" aria-label="Social media">
      <?php if ($instagram): ?>
        <a href="<?= e($instagram) ?>" target="_blank" rel="noopener" aria-label="Instagram">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r=".8" class="social-fill"/></svg>
        </a>
      <?php endif; ?>
      <?php if ($tiktok): ?>
        <a href="<?= e($tiktok) ?>" target="_blank" rel="noopener" aria-label="TikTok">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3v11.2a4.2 4.2 0 1 1-3.5-4.14V13.4a1.7 1.7 0 1 0 1 1.55V3h2.5c.4 2.2 1.8 3.8 4 4.2V10c-1.7-.1-3-.7-4-1.7V3z"/></svg>
        </a>
      <?php endif; ?>
      <?php if ($telegram): ?>
        <a href="https://t.me/<?= e(rawurlencode($telegram)) ?>" target="_blank" rel="noopener" aria-label="Telegram">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.7 3.3 18.6 20c-.2 1.2-1 1.5-2 .9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L5.4 13.8.5 12.3c-1.1-.3-1.1-1.1.2-1.6L20.2 2.7c.9-.3 1.7.2 1.5.6z"/></svg>
        </a>
      <?php endif; ?>
      <?php if ($linkedin): ?>
        <a href="<?= e($linkedin) ?>" target="_blank" rel="noopener" aria-label="LinkedIn">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.2 8.5H2.5V21h2.7V8.5zM3.85 3A1.75 1.75 0 1 0 3.85 6.5 1.75 1.75 0 0 0 3.85 3zm17.65 10.7c0-3.75-2-5.5-4.67-5.5-2.15 0-3.11 1.18-3.65 2.02V8.5h-2.7V21h2.7v-6.18c0-1.63.31-3.2 2.33-3.2 1.99 0 2.02 1.86 2.02 3.31V21h2.7l.27-7.3z"/></svg>
        </a>
      <?php endif; ?>
      <?php foreach ($socialLinks as $link): ?>
        <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener"
           aria-label="<?= e($link['name']) ?>" title="<?= e($link['name']) ?>">
          <span class="social-text-icon"><?= e(mb_substr($link['name'], 0, 1)) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <div class="contact-form-panel reveal">
    <div class="form-heading">
      <p class="eyebrow dark">Project inquiry</p>
      <h2>Send a message</h2>
      <p>Share a few details about your project. You will receive a response as soon as possible.</p>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert error"><?= e($error) ?></div>
    <?php endforeach; ?>
    <?php if ($success): ?>
      <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <form class="contact-form" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="hp" aria-hidden="true">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="form-row">
        <label>Name
          <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>" placeholder="Your name" required>
        </label>
        <label>Email
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@example.com" required>
        </label>
      </div>
      <label>Service
        <select name="project_type">
          <option value="">Choose a service</option>
          <?php foreach (['Architecture', '3D Visualization', 'Art', 'Graphic Design', 'Other'] as $type): ?>
            <option value="<?= e($type) ?>" <?= $selectedType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Message
        <textarea name="message" rows="5" placeholder="Briefly describe your project, scope, location and preferred timeline." required><?= e($_POST['message'] ?? '') ?></textarea>
      </label>
      <button class="btn btn-dark" type="submit">Send message</button>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
