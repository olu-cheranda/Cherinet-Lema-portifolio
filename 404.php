<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/functions.php';

http_response_code(404);
$pageTitle = 'Page not found';
$noindex   = true;
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
  <p class="eyebrow">Error 404</p>
  <h1>Page not found</h1>
</section>

<section class="section container center">
  <p class="muted" style="margin-bottom:2rem">The page you are looking for does not exist or has moved.</p>
  <div class="btn-row center">
    <a class="btn btn-dark" href="<?= url('index.php') ?>">Home</a>
    <a class="btn btn-outline-dark" href="<?= url('projects.php') ?>">Projects</a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>