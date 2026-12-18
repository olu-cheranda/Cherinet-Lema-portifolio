<?php
require_once __DIR__ . '/inc/init.php';
$self = url('admin/settings.php');

$textKeys = ['site_name','tagline','subtitle','intro','email','phone','whatsapp',
             'instagram','behance','linkedin','telegram','tiktok','location',
             'about_profile','about_background','about_education','about_philosophy','about_interests',
             'availability','testimonial_quote','testimonial_author','recognition_text','analytics_id'];

$s = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$errors = [];

$contactLinks = json_decode($s['contact_links'] ?? '[]', true);
$socialLinks = json_decode($s['social_links'] ?? '[]', true);
if (!is_array($contactLinks)) $contactLinks = [];
if (!is_array($socialLinks)) $socialLinks = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . $self); exit; }

    $in = [];
    foreach ($textKeys as $k) $in[$k] = trim($_POST[$k] ?? '');
    $in['whatsapp'] = preg_replace('/\D/', '', $in['whatsapp']);   // digits only

    if ($in['site_name'] === '')                                           $errors[] = 'Site name is required.';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL))                  $errors[] = 'Enter a valid email address.';
    if ($in['whatsapp'] === '' || strlen($in['whatsapp']) < 8)             $errors[] = 'WhatsApp number: digits with country code, for example 251912345678.';
    foreach (['instagram','behance','linkedin','tiktok'] as $k) {
        if ($in[$k] !== '' && !preg_match('#^https?://#i', $in[$k]))       $errors[] = ucfirst($k) . ' link must start with https://';
    }
    $contactLinks = [];
    foreach ($_POST['contact_links'] ?? [] as $row) {
        if (!is_array($row)) continue;
        $label = trim($row['label'] ?? '');
        $url = trim($row['url'] ?? '');
        if ($label === '' && $url === '') continue;
        if ($label === '' || $url === '') {
            $errors[] = 'Each additional contact needs a label and link.';
        } elseif (!preg_match('#^(https?:|mailto:|tel:|sms:)#i', $url)) {
            $errors[] = 'Additional contact links must start with https://, mailto:, tel:, or sms:.';
        } else {
            $contactLinks[] = ['label' => $label, 'url' => $url];
        }
    }

    $socialLinks = [];
    foreach ($_POST['social_links'] ?? [] as $row) {
        if (!is_array($row)) continue;
        $name = trim($row['name'] ?? '');
        $url = trim($row['url'] ?? '');
        if ($name === '' && $url === '') continue;
        if ($name === '' || $url === '') {
            $errors[] = 'Each social media link needs a name and URL.';
        } elseif (!preg_match('#^https?://#i', $url)) {
            $errors[] = 'Social media URLs must start with https://.';
        } else {
            $socialLinks[] = ['name' => $name, 'url' => $url];
        }
    }

    $in['contact_links'] = json_encode($contactLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $in['social_links'] = json_encode($socialLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($in['analytics_id'] !== '' && !preg_match('/^G-[A-Z0-9]+$/i', $in['analytics_id'])) {
        $errors[] = 'Analytics ID must look like G-XXXXXXXXXX.';
    }

    if (!$errors) {
        $up = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($in as $k => $v) $up->execute([$k, $v]);

        // Files: each one is optional
        $fileErrors = [];
        $images = ['hero_image' => ['hero', 2400], 'about_photo' => ['photo', 1600]];
        foreach ($images as $key => [$field, $maxW]) {
            $f = $_FILES[$field] ?? null;
            if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
                try {
                    $path = save_image($f, 'site', $maxW);
                    $up->execute([$key, $path]);
                    delete_file($s[$key] ?? '');     // removes the old upload (never the default asset)
                } catch (Exception $ex) { $fileErrors[] = ucfirst($field) . ': ' . $ex->getMessage(); }
            }
        }
        $f = $_FILES['pdf'] ?? null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            try { $up->execute(['portfolio_pdf', save_pdf($f)]); }
            catch (Exception $ex) { $fileErrors[] = 'PDF: ' . $ex->getMessage(); }
        }

        flash('Settings saved.');
        if ($fileErrors) flash('Saved, but: ' . implode(' | ', $fileErrors), 'error');
        header('Location: ' . $self);
        exit;
    }
    $s = array_merge($s, $in);   // keep what was typed
}

$adminTitle = 'Settings';
include __DIR__ . '/inc/header.php';

$hasPdf = !empty($s['portfolio_pdf']) && is_file(__DIR__ . '/../' . $s['portfolio_pdf']);
$v = fn($k) => e($s[$k] ?? '');
?>

<div class="admin-head"><h1>Settings</h1></div>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="admin-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <div class="panel admin-form">
    <h2 style="margin-top:0">Homepage</h2>
    <div class="row2">
      <label>Site name <input type="text" name="site_name" value="<?= $v('site_name') ?>" required></label>
      <label>Tagline <input type="text" name="tagline" value="<?= $v('tagline') ?>"></label>
    </div>
    <label>Subtitle <input type="text" name="subtitle" value="<?= $v('subtitle') ?>"></label>
    <label>Introduction <textarea name="intro" rows="3"><?= $v('intro') ?></textarea></label>
    <label>Hero image <small>(wide image, replaces the current one)</small>
      <input type="file" name="hero" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if (!empty($s['hero_image']) && is_file(__DIR__ . '/../' . $s['hero_image'])): ?>
      <img class="cover-preview" src="<?= e(url($s['hero_image'])) ?>" alt="Current hero">
    <?php endif; ?>
  </div>

  <div class="panel admin-form">
    <h2 style="margin-top:0">Contact &amp; social</h2>
    <div class="row2">
      <label>Email <input type="email" name="email" value="<?= $v('email') ?>" required></label>
      <label>Phone <input type="text" name="phone" value="<?= $v('phone') ?>"></label>
    </div>
    <label>WhatsApp number <small>(digits only, with country code, e.g. 251912345678)</small>
      <input type="text" name="whatsapp" value="<?= $v('whatsapp') ?>" required>
    </label>
    <label>Telegram username <small>(without @)</small>
      <input type="text" name="telegram" value="<?= $v('telegram') ?>" placeholder="cheranda_Olu">
    </label>
    <label>Location
      <input type="text" name="location" value="<?= $v('location') ?>" placeholder="South Ethiopian">
    </label>
    <label>Instagram link <input type="text" name="instagram" value="<?= $v('instagram') ?>" placeholder="https://instagram.com/..."></label>
    <label>TikTok link <input type="text" name="tiktok" value="<?= $v('tiktok') ?>" placeholder="https://www.tiktok.com/@..."></label>
    <label>Behance link <input type="text" name="behance" value="<?= $v('behance') ?>" placeholder="https://behance.net/..."></label>
    <label>LinkedIn link <input type="text" name="linkedin" value="<?= $v('linkedin') ?>" placeholder="https://linkedin.com/in/..."></label>

    <div class="dynamic-link-section">
      <div class="dynamic-link-head">
        <div>
          <h3>Additional contact information</h3>
          <p>Add another phone, email, address, booking page or other contact method.</p>
        </div>
        <button class="btn btn-dark" type="button" data-add-row="contact">+ Add contact</button>
      </div>
      <div class="dynamic-link-rows" data-link-rows="contact">
        <?php foreach ($contactLinks as $i => $link): ?>
          <div class="dynamic-link-row">
            <label>Label <input type="text" name="contact_links[<?= $i ?>][label]" value="<?= e($link['label'] ?? '') ?>" placeholder="Booking / Office"></label>
            <label>Link or address <input type="text" name="contact_links[<?= $i ?>][url]" value="<?= e($link['url'] ?? '') ?>" placeholder="https://..., mailto:..., tel:..."></label>
            <button class="remove-link" type="button" aria-label="Remove contact">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="dynamic-link-section">
      <div class="dynamic-link-head">
        <div>
          <h3>Additional social media</h3>
          <p>Add a new platform whenever your portfolio uses a different social network.</p>
        </div>
        <button class="btn btn-dark" type="button" data-add-row="social">+ Add social media</button>
      </div>
      <div class="dynamic-link-rows" data-link-rows="social">
        <?php foreach ($socialLinks as $i => $link): ?>
          <div class="dynamic-link-row">
            <label>Platform <input type="text" name="social_links[<?= $i ?>][name]" value="<?= e($link['name'] ?? '') ?>" placeholder="Pinterest"></label>
            <label>Profile URL <input type="url" name="social_links[<?= $i ?>][url]" value="<?= e($link['url'] ?? '') ?>" placeholder="https://..."></label>
            <button class="remove-link" type="button" aria-label="Remove social media link">Remove</button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="panel admin-form">
    <h2 style="margin-top:0">International portfolio</h2>
    <label>Availability <textarea name="availability" rows="3" placeholder="Available for international architecture, art and visual design projects."><?= $v('availability') ?></textarea></label>
    <label>Client testimonial <textarea name="testimonial_quote" rows="4"><?= $v('testimonial_quote') ?></textarea></label>
    <label>Testimonial author <input type="text" name="testimonial_author" value="<?= $v('testimonial_author') ?>"></label>
    <label>Recognition / awards <textarea name="recognition_text" rows="4"><?= $v('recognition_text') ?></textarea></label>
    <label>Google Analytics 4 ID <small>(optional, format G-XXXXXXXXXX)</small>
      <input type="text" name="analytics_id" value="<?= $v('analytics_id') ?>" placeholder="G-XXXXXXXXXX">
    </label>
  </div>

  <div class="panel admin-form">
    <h2 style="margin-top:0">About page</h2>
    <label>Profile <textarea name="about_profile" rows="5"><?= $v('about_profile') ?></textarea></label>
    <label>Professional background <textarea name="about_background" rows="5"><?= $v('about_background') ?></textarea></label>
    <label>Education <textarea name="about_education" rows="4"><?= $v('about_education') ?></textarea></label>
    <label>Creative philosophy <textarea name="about_philosophy" rows="4"><?= $v('about_philosophy') ?></textarea></label>
    <label>Design interests <small>(separate with commas)</small>
      <input type="text" name="about_interests" value="<?= $v('about_interests') ?>">
    </label>
    <label>Professional photo <small>(replaces the current one)</small>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if (!empty($s['about_photo']) && is_file(__DIR__ . '/../' . $s['about_photo'])): ?>
      <img class="cover-preview" src="<?= e(url($s['about_photo'])) ?>" alt="Current photo">
    <?php endif; ?>
  </div>

  <div class="panel admin-form">
    <h2 style="margin-top:0">PDF portfolio</h2>
    <p class="muted"><?= $hasPdf
        ? 'A PDF is online. <a href="' . e(url($s['portfolio_pdf'])) . '" target="_blank" style="text-decoration:underline">Open current PDF</a>'
        : 'No PDF uploaded yet. The Download button stays hidden on the About page until you upload one.' ?></p>
    <label>Upload new PDF <small>(maximum 30 MB, replaces the current one)</small>
      <input type="file" name="pdf" accept="application/pdf">
    </label>
  </div>

  <button class="btn btn-dark" type="submit">Save all settings</button>
</form>

<template id="contact-row-template">
  <div class="dynamic-link-row">
    <label>Label <input type="text" name="contact_links[__INDEX__][label]" placeholder="Booking / Office"></label>
    <label>Link or address <input type="text" name="contact_links[__INDEX__][url]" placeholder="https://..., mailto:..., tel:..."></label>
    <button class="remove-link" type="button" aria-label="Remove contact">Remove</button>
  </div>
</template>
<template id="social-row-template">
  <div class="dynamic-link-row">
    <label>Platform <input type="text" name="social_links[__INDEX__][name]" placeholder="Pinterest"></label>
    <label>Profile URL <input type="url" name="social_links[__INDEX__][url]" placeholder="https://..."></label>
    <button class="remove-link" type="button" aria-label="Remove social media link">Remove</button>
  </div>
</template>

<script>
document.querySelectorAll('[data-add-row]').forEach(button => {
  button.addEventListener('click', () => {
    const kind = button.dataset.addRow;
    const rows = document.querySelector(`[data-link-rows="${kind}"]`);
    const template = document.getElementById(`${kind}-row-template`);
    const index = rows.children.length;
    rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
    rows.lastElementChild.querySelector('input').focus();
  });
});

document.addEventListener('click', event => {
  if (event.target.matches('.remove-link')) {
    const row = event.target.closest('.dynamic-link-row');
    const rows = row.closest('[data-link-rows]');
    row.remove();
    rows.querySelectorAll('.dynamic-link-row').forEach((item, index) => {
      item.querySelectorAll('input[name]').forEach(input => {
        input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
      });
    });
  }
});
</script>

<?php include __DIR__ . '/inc/footer.php'; ?>