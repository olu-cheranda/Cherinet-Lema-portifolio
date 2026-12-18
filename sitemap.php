<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$pages = ['', 'about.php', 'projects.php', 'services.php', 'contact.php'];
$slugs = $pdo->query("SELECT slug FROM projects ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $p) {
    echo '  <url><loc>' . e(url($p)) . '</loc></url>' . "\n";
}
foreach ($slugs as $s) {
    echo '  <url><loc>' . e(url('project-details.php?slug=' . urlencode($s))) . '</loc></url>' . "\n";
}
echo '</urlset>';