<?php
$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';

// Featured projects (latest 6 marked as featured)
$featured = $pdo->query("
    SELECT p.*, c.name AS category
    FROM projects p JOIN categories c ON c.id = p.category_id
    WHERE p.is_featured = 1
    ORDER BY p.created_at DESC, p.id DESC LIMIT 6
")->fetchAll();

// Keep the homepage populated when no projects are marked as featured yet.
if (!$featured) {
    $featured = $pdo->query("
        SELECT p.*, c.name AS category
        FROM projects p JOIN categories c ON c.id = p.category_id
        ORDER BY p.created_at DESC, p.id DESC LIMIT 6
    ")->fetchAll();
}

// Services grouped by group name
$services = $pdo->query("SELECT * FROM services ORDER BY sort_order")->fetchAll();
$groups = [];
foreach ($services as $s) { $groups[$s['group_name']][] = $s['title']; }
$projectCount = (int) $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$serviceCount = count($services);
$categoryStats = $pdo->query("
    SELECT c.name, c.slug, c.sort_order, COUNT(p.id) AS project_count
    FROM categories c
    LEFT JOIN projects p ON p.category_id = c.id
    GROUP BY c.id, c.name, c.slug, c.sort_order
    ORDER BY c.sort_order
")->fetchAll();

$hero = setting($pdo, 'hero_image');
$pdf  = setting($pdo, 'portfolio_pdf');
$portrait = setting($pdo, 'about_photo');
$portraitUrl = $portrait && is_file(__DIR__ . '/' . $portrait) ? url($portrait) : '';
$pdfUrl = $pdf && is_file(__DIR__ . '/' . $pdf) ? url($pdf) : '';
$availabilityText = setting($pdo, 'availability')
    ?: 'Available for international projects and remote collaboration worldwide.';

$heroSlides = [];
$addHeroSlide = function ($path) use (&$heroSlides) {
  if (!$path || !is_file(__DIR__ . '/' . $path)) return;
  $slideUrl = url($path);
  if (!in_array($slideUrl, $heroSlides, true)) $heroSlides[] = $slideUrl;
};

// Supplied homepage backgrounds, shown in this order every five seconds.
foreach ([
  'uploads/home-slider/hero-01.webp',
  'uploads/home-slider/hero-02.webp',
  'uploads/home-slider/hero-03.webp',
  'uploads/home-slider/hero-04.webp',
  'uploads/home-slider/hero-05.webp',
] as $slide) {
  $addHeroSlide($slide);
}

// Keep the configured hero and project images as fallbacks.
if (!$heroSlides) {
  $addHeroSlide($hero);
  $addHeroSlide($portrait);
  foreach ($featured as $project) $addHeroSlide($project['cover_image'] ?? '');
}

$workCards = [];
foreach ($featured as $project) {
    if (!$project['cover_image'] || !is_file(__DIR__ . '/' . $project['cover_image'])) continue;
    $workCards[] = [
        'image' => $project['cover_image'],
        'title' => $project['title'],
        'category' => $project['category'],
        'year' => $project['year'],
        'url' => url('project-details.php?slug=' . urlencode($project['slug'])),
        'alt' => $project['title'],
    ];
}

if (!$workCards) {
    $workCards = [
        [
            'image' => 'uploads/projects/selected-work-landmark.webp',
            'title' => 'Architectural Landmark',
            'category' => 'Architecture',
            'year' => '2026',
            'url' => url('projects.php?cat=architecture'),
            'alt' => 'Modern architectural landmark with flowing curves',
            'width' => 1405,
            'height' => 717,
        ],
        [
            'image' => 'uploads/home-slider/hero-02.webp',
            'title' => 'Interior Art & Atmosphere',
            'category' => 'Art',
            'year' => '2026',
            'url' => url('projects.php?cat=art'),
            'alt' => 'Colorful interior mural and artistic coffee environment',
            'width' => 768,
            'height' => 1024,
        ],
        [
            'image' => 'uploads/home-slider/hero-03.webp',
            'title' => 'Visual Storytelling',
            'category' => 'Visual Design',
            'year' => '2026',
            'url' => url('projects.php?cat=visual-design'),
            'alt' => 'Large-scale visual storytelling artwork',
            'width' => 768,
            'height' => 1024,
        ],
        [
            'image' => 'uploads/home-slider/hero-04.webp',
            'title' => 'Cultural Portrait',
            'category' => 'Art',
            'year' => '2026',
            'url' => url('projects.php?cat=art'),
            'alt' => 'Detailed cultural portrait artwork',
            'width' => 640,
            'height' => 640,
        ],
        [
            'image' => 'uploads/home-slider/hero-05.webp',
            'title' => 'Creative Studio',
            'category' => 'Visual Design',
            'year' => '2026',
            'url' => url('projects.php?cat=visual-design'),
            'alt' => 'Creative studio collage of architecture and visual design',
            'width' => 768,
            'height' => 1152,
        ],
    ];
}
?>

<!-- HERO -->
<section class="hero" id="heroSlider" data-slide-duration="5000">
  <div class="hero-slides" aria-hidden="true">
    <?php foreach ($heroSlides as $i => $slideUrl): ?>
      <div class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>"
           style="background-image:url('<?= e($slideUrl) ?>')"></div>
    <?php endforeach; ?>
  </div>
  <div class="hero-inner">
    <div class="hero-content">
      <p class="eyebrow"><?= e(setting($pdo,'subtitle')) ?></p>
      <h1>Ideas shaped.<br><em>Places imagined.</em></h1>
      <p class="hero-tagline"><?= e(setting($pdo,'tagline')) ?></p>
      <div class="btn-row">
        <a href="<?= url('projects.php') ?>" class="btn btn-light">Explore projects</a>
        <a href="<?= url('about.php') ?>" class="btn btn-outline">About the atelier</a>
      </div>
    </div>
    <div class="hero-side-note" aria-hidden="true">
      <span>Architecture</span>
      <span>Art</span>
      <span>Visual design</span>
    </div>
    <?php if ($portraitUrl): ?>
      <div class="hero-portrait" aria-hidden="true">
        <img src="<?= e($portraitUrl) ?>" alt="">
      </div>
    <?php endif; ?>
  </div>
  <a href="#intro" class="scroll-hint">Discover <span></span></a>
  <?php if (count($heroSlides) > 1): ?>
    <div class="hero-slide-counter" aria-hidden="true">
      <strong class="hero-slide-current">01</strong>
      <span>/ <?= str_pad(count($heroSlides), 2, '0', STR_PAD_LEFT) ?></span>
    </div>
    <div class="hero-slider-dots" aria-label="Choose hero background">
      <?php foreach ($heroSlides as $i => $slideUrl): ?>
        <button type="button"
                data-slide="<?= $i ?>"
                aria-label="Show background <?= $i + 1 ?>"
                <?= $i === 0 ? 'aria-current="true"' : '' ?>></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- STUDIO OVERVIEW -->
<section class="home-proof reveal" aria-label="Studio overview">
  <div class="container home-proof-grid">
    <div>
      <strong data-count="<?= $projectCount ?>" data-count-suffix="+"><?= $projectCount ?>+</strong>
      <span>Projects created</span>
    </div>
    <div>
      <strong data-count="<?= $serviceCount ?>" data-count-suffix="+"><?= $serviceCount ?>+</strong>
      <span>Creative services</span>
    </div>
    <div>
      <strong data-count="3" data-count-pad="2">03</strong>
      <span>Core disciplines</span>
    </div>
    <p>
      Built with clarity, craft and a deep respect for the idea behind every project.
      <span class="availability-inline"><?= e($availabilityText) ?></span>
    </p>
  </div>
</section>

<!-- DISCIPLINES -->
<?php if ($categoryStats): ?>
<section class="section category-index reveal" aria-labelledby="discipline-title">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow dark">Explore the portfolio</p>
        <h2 id="discipline-title">Designed across disciplines.</h2>
      </div>
      <p class="process-intro">Architecture, art and visual design connected by one clear creative approach.</p>
    </div>
    <div class="category-grid">
      <?php foreach ($categoryStats as $i => $category): ?>
        <a class="category-card"
           href="<?= url('projects.php?cat=' . urlencode($category['slug'])) ?>">
          <span class="category-number"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($category['name']) ?></h3>
          <p><?= (int) $category['project_count'] ?> <?= (int) $category['project_count'] === 1 ? 'project' : 'projects' ?></p>
          <span class="category-link">View work →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- INTRO -->
<section class="section container home-intro reveal" id="intro">
  <div>
    <p class="eyebrow dark typewriter"
       data-typewriter="The Atelier"
       aria-label="The Atelier">The Atelier</p>
  </div>
  <div>
    <p class="lead typewriter"
       data-typewriter="A multidisciplinary creative studio shaping architecture, art and visual design with clarity, craft and meaning."
       aria-label="A multidisciplinary creative studio shaping architecture, art and visual design with clarity, craft and meaning.">A multidisciplinary creative studio shaping architecture, art and visual design with clarity, craft and meaning.</p>
  </div>
  <div class="intro-signature">
    <span>Architecture</span>
    <span>Art</span>
    <span>Visual design</span>
  </div>
</section>

<!-- STUDIO PROCESS -->
<section class="section studio-process reveal">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow dark">How ideas become reality</p>
        <h2>One studio. One clear process.</h2>
      </div>
      <p class="process-intro">Every project moves from curiosity to a considered outcome through close collaboration and purposeful design.</p>
    </div>
    <div class="process-grid">
      <article>
        <span>01</span>
        <h3>Discover</h3>
        <p>We listen, research and uncover the purpose, audience and opportunity behind your idea.</p>
      </article>
      <article>
        <span>02</span>
        <h3>Shape</h3>
        <p>We explore concepts, refine direction and turn complexity into a clear creative system.</p>
      </article>
      <article>
        <span>03</span>
        <h3>Deliver</h3>
        <p>We craft the final experience with precision, consistency and attention to every detail.</p>
      </article>
    </div>
  </div>
</section>

<!-- FEATURED PROJECTS -->
<section class="section home-work reveal">
  <div class="container">
  <div class="section-head">
    <h2>Selected Work</h2>
    <a href="<?= url('projects.php') ?>" class="link-arrow">View all projects →</a>
  </div>

  <div class="grid">
    <?php foreach ($workCards as $i => $work): ?>
      <a class="card<?= $i === 0 ? ' selected-work-feature' : '' ?>" href="<?= e($work['url']) ?>">
        <div class="card-img">
          <img src="<?= e(url($work['image'])) ?>"
               alt="<?= e($work['alt'] ?? $work['title']) ?>"
               <?php if (!empty($work['width'])): ?>width="<?= (int) $work['width'] ?>"<?php endif; ?>
               <?php if (!empty($work['height'])): ?>height="<?= (int) $work['height'] ?>"<?php endif; ?>
               loading="lazy">
        </div>
        <div class="card-info">
          <span><?= e($work['category']) ?><?= !empty($work['year']) ? ' · ' . e($work['year']) : '' ?></span>
          <h3><?= e($work['title']) ?></h3>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  </div>
</section>

<!-- SERVICES OVERVIEW -->
<section class="section services-band reveal">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow dark">What we do</p>
        <h2>Creative Services</h2>
      </div>
      <a href="<?= url('services.php') ?>" class="link-arrow">All services →</a>
    </div>
    <div class="service-cols">
      <?php foreach ($groups as $name => $items): ?>
        <div>
          <h3><?= e($name) ?></h3>
          <ul>
            <?php foreach ($items as $i): ?><li><?= e($i) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CALL TO ACTION -->
<section class="home-cta reveal">
  <div class="container home-cta-inner">
    <p class="eyebrow">Begin a project</p>
    <h2>Have an idea worth bringing to life?</h2>
    <div class="btn-row">
      <a href="<?= url('contact.php') ?>" class="btn btn-light">Talk to the atelier</a>
      <?php if ($pdfUrl): ?>
        <a href="<?= e($pdfUrl) ?>" class="btn btn-outline" download>Download portfolio</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>