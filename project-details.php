<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/functions.php';

$slug = $_GET['slug'] ?? '';

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category
    FROM projects p JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ?
");
$stmt->execute([$slug]);
$project = $stmt->fetch();

// Project not found
if (!$project) {
    http_response_code(404);
    $pageTitle = 'Project not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="page-head"><h1>Project not found</h1></section>';
    echo '<section class="section container center"><a class="btn btn-dark" href="'
         . url('projects.php') . '">Back to projects</a></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Images grouped by type
$imgStmt = $pdo->prepare("SELECT * FROM project_images WHERE project_id = ? ORDER BY sort_order, id");
$imgStmt->execute([$project['id']]);
$byType = [];
foreach ($imgStmt->fetchAll() as $img) { $byType[$img['type']][] = $img; }

// Section titles in the order they appear
$sections = [
    'concept'   => 'Concept Development',
    'site'      => 'Site Analysis',
    'plan'      => 'Floor Plans',
    'section'   => 'Sections',
    'elevation' => 'Elevations',
    'render'    => '3D Modeling & Rendering',
    'final'     => 'Final Design Presentation',
    'other'     => 'Gallery',
];

// Previous / next project
$all = $pdo->query("SELECT slug, title FROM projects ORDER BY id")->fetchAll();
$prev = $next = null;
foreach ($all as $i => $row) {
    if ($row['slug'] === $project['slug']) {
        $prev = $all[$i - 1] ?? null;
        $next = $all[$i + 1] ?? null;
        break;
    }
}

$pageTitle = $project['title'];
$pageDesc  = mb_substr(strip_tags($project['summary'] ?? ''), 0, 150);
$pageImage = $project['cover_image'] ?? '';
include __DIR__ . '/includes/header.php';
?>

<!-- Project header -->
<section class="page-head project-head"
  <?php if ($project['cover_image']): ?>
    style="background-image:linear-gradient(rgba(25,25,25,.55),rgba(25,25,25,.75)),url('<?= e(url($project['cover_image'])) ?>')"
  <?php endif; ?>>
  <p class="eyebrow"><?= e($project['category']) ?></p>
  <h1><?= e($project['title']) ?></h1>
</section>

<section class="section container">

  <!-- Facts -->
  <div class="facts">
    <?php if ($project['location']): ?>
      <div><span>Location</span><?= e($project['location']) ?></div>
    <?php endif; ?>
    <?php if ($project['year']): ?>
      <div><span>Year</span><?= e($project['year']) ?></div>
    <?php endif; ?>
    <?php if (!empty($project['role'])): ?>
      <div><span>Role</span><?= e($project['role']) ?></div>
    <?php endif; ?>
    <?php if (!empty($project['timeline'])): ?>
      <div><span>Timeline</span><?= e($project['timeline']) ?></div>
    <?php endif; ?>
    <div><span>Category</span><?= e($project['category']) ?></div>
  </div>

  <?php if (!empty($project['deliverables'])): ?>
    <div class="case-deliverables">
      <span>Deliverables</span>
      <p><?= e($project['deliverables']) ?></p>
    </div>
  <?php endif; ?>

  <?php if (!empty($project['challenge'])): ?>
    <div class="text-block case-study-block">
      <h2>The Challenge</h2>
      <p><?= nl2br(e($project['challenge'])) ?></p>
    </div>
  <?php endif; ?>

  <!-- Description -->
  <?php if ($project['summary']): ?>
    <div class="text-block">
      <h2>Overview</h2>
      <p><?= nl2br(e($project['summary'])) ?></p>
    </div>
  <?php endif; ?>

  <?php if ($project['concept']): ?>
    <div class="text-block">
      <h2>Design Concept</h2>
      <p><?= nl2br(e($project['concept'])) ?></p>
    </div>
  <?php endif; ?>

  <?php if ($project['site_analysis']): ?>
    <div class="text-block">
      <h2>Site Analysis</h2>
      <p><?= nl2br(e($project['site_analysis'])) ?></p>
    </div>
  <?php endif; ?>

  <?php if (!empty($project['result'])): ?>
    <div class="text-block case-study-block case-result">
      <h2>Result &amp; Impact</h2>
      <p><?= nl2br(e($project['result'])) ?></p>
    </div>
  <?php endif; ?>

  <!-- Image sections -->
  <?php foreach ($sections as $type => $title): ?>
    <?php if (!empty($byType[$type])): ?>
      <div class="img-section">
        <h2><?= e($title) ?></h2>
        <div class="img-grid">
          <?php foreach ($byType[$type] as $img): ?>
            <a href="<?= e(url($img['image'])) ?>" data-lightbox
               data-caption="<?= e($img['caption']) ?>">
              <img src="<?= e(url($img['image'])) ?>" alt="<?= e($img['caption'] ?: $project['title']) ?>" loading="lazy">
              <?php if ($img['caption']): ?><small><?= e($img['caption']) ?></small><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if (!$byType): ?>
    <p class="muted center">Images for this project will be added soon.</p>
  <?php endif; ?>

  <!-- Previous / Next -->
  <nav class="proj-nav">
    <?php if ($prev): ?>
      <a href="<?= url('project-details.php?slug=' . urlencode($prev['slug'])) ?>">
        <span>← Previous</span><?= e($prev['title']) ?>
      </a>
    <?php else: ?><span></span><?php endif; ?>

    <?php if ($next): ?>
      <a class="right" href="<?= url('project-details.php?slug=' . urlencode($next['slug'])) ?>">
        <span>Next →</span><?= e($next['title']) ?>
      </a>
    <?php endif; ?>
  </nav>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>