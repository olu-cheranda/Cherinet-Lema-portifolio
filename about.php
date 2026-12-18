<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/functions.php';

$pageTitle = 'About';
$pageDesc  = 'About Cherinet Lema: architect, artist and visual designer.';

$photo      = setting($pdo, 'about_photo');
$hasPhoto   = $photo && file_exists(__DIR__ . '/' . $photo);
$profile    = setting($pdo, 'about_profile');
$background = setting($pdo, 'about_background');
$education  = setting($pdo, 'about_education');
$philosophy = setting($pdo, 'about_philosophy');
$interests  = array_filter(array_map('trim', explode(',', setting($pdo, 'about_interests'))));
$availability = setting($pdo, 'availability') ?: 'Available for international architecture, art and visual design projects, with remote collaboration and worldwide project delivery.';
$testimonialQuote = setting($pdo, 'testimonial_quote');
$testimonialAuthor = setting($pdo, 'testimonial_author');
$recognition = setting($pdo, 'recognition_text');

$pdf       = setting($pdo, 'portfolio_pdf');
$hasPdf    = $pdf && file_exists(__DIR__ . '/' . $pdf);
$pageImage = $photo;

include __DIR__ . '/includes/header.php';
?>

<section class="page-head about-page-head">
  <p class="eyebrow">The Atelier</p>
  <h1>Design with purpose.<br>Create with meaning.</h1>
</section>

<section class="section container about-profile reveal">
  <div class="about-photo">
    <?php if ($hasPhoto): ?>
      <img src="<?= e(url($photo)) ?>" alt="Cherinet Lema">
    <?php else: ?>
      <div class="placeholder">Professional portrait</div>
    <?php endif; ?>
  </div>

  <div class="about-intro">
    <p class="eyebrow dark">About Cherinet Lema</p>
    <h2>Architect, artist &amp; visual designer.</h2>
    <p class="about-lead"><?= e($profile ?: 'Cherinet Lema is a multidisciplinary creative professional shaping thoughtful architecture, expressive art and purposeful visual design.') ?></p>
    <p><?= nl2br(e($background ?: 'The atelier brings architectural thinking, artistic exploration and visual communication together in work defined by clarity, craft and careful attention to detail.')) ?></p>
    <div class="about-actions">
      <a href="<?= url('contact.php') ?>" class="btn btn-dark">Start a project</a>
      <?php if ($hasPdf): ?>
        <a href="<?= e(url($pdf)) ?>" class="btn btn-outline-dark" download>Download portfolio</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="about-disciplines">
  <div class="container">
    <div class="about-section-heading reveal">
      <p class="eyebrow dark">Creative practice</p>
      <h2>One vision, across disciplines.</h2>
    </div>
    <div class="discipline-grid">
      <article class="discipline-card reveal">
        <span>01</span>
        <h3>Architecture</h3>
        <p>Concept-led design that balances human experience, place, function and lasting visual clarity.</p>
      </article>
      <article class="discipline-card reveal">
        <span>02</span>
        <h3>Art</h3>
        <p>Expressive pencil work and painting that capture character, atmosphere and imaginative detail.</p>
      </article>
      <article class="discipline-card reveal">
        <span>03</span>
        <h3>Visual Design</h3>
        <p>Purposeful graphics and presentations that communicate ideas with a distinctive professional identity.</p>
      </article>
    </div>
  </div>
</section>

<section class="section container about-approach reveal">
  <div class="approach-heading">
    <p class="eyebrow dark">How we work</p>
    <h2>From first idea to finished expression.</h2>
  </div>
  <div class="approach-list">
    <article><span>01</span><h3>Listen</h3><p>Understand the brief, context, ambition and people behind each project.</p></article>
    <article><span>02</span><h3>Develop</h3><p>Explore options with clarity, research and disciplined creative thinking.</p></article>
    <article><span>03</span><h3>Refine</h3><p>Shape the strongest direction through careful detail and thoughtful iteration.</p></article>
  </div>
</section>

<?php if ($availability || $recognition || $testimonialQuote): ?>
<section class="section international-proof">
  <div class="container international-proof-grid">
    <?php if ($availability): ?>
      <article class="international-card reveal">
        <p class="eyebrow dark">International collaboration</p>
        <h2>Available worldwide.</h2>
        <p><?= nl2br(e($availability)) ?></p>
      </article>
    <?php endif; ?>

    <?php if ($recognition): ?>
      <article class="international-card reveal">
        <p class="eyebrow dark">Recognition</p>
        <h2>Professional recognition.</h2>
        <p><?= nl2br(e($recognition)) ?></p>
      </article>
    <?php endif; ?>

    <?php if ($testimonialQuote): ?>
      <blockquote class="testimonial-card reveal">
        <p>“<?= e($testimonialQuote) ?>”</p>
        <?php if ($testimonialAuthor): ?><cite><?= e($testimonialAuthor) ?></cite><?php endif; ?>
      </blockquote>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="about-philosophy">
  <div class="container narrow center reveal">
    <p class="eyebrow dark">Creative philosophy</p>
    <blockquote><?= e($philosophy ?: 'Good design is where clear thinking, honest craft and human experience meet.') ?></blockquote>
  </div>
</section>

<?php if ($interests): ?>
  <section class="section container about-interests reveal">
    <p class="eyebrow dark">Areas of interest</p>
    <ul class="tags">
      <?php foreach ($interests as $i): ?><li><?= e($i) ?></li><?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>