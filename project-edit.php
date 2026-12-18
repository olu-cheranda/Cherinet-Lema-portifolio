<?php
require_once __DIR__ . '/inc/init.php';

$id = (int) ($_GET['id'] ?? 0);

$imageTypes = [
    'concept' => 'Concept', 'site' => 'Site analysis', 'plan' => 'Floor plan',
    'section' => 'Section', 'elevation' => 'Elevation', 'render' => '3D / Render',
    'final' => 'Final presentation', 'other' => 'Other / Gallery',
];

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
$catIds = array_column($categories, 'id');

$project = ['category_id' => $categories[0]['id'] ?? '', 'title' => '', 'location' => '', 'year' => date('Y'),
            'summary' => '', 'challenge' => '', 'concept' => '', 'site_analysis' => '', 'result' => '',
            'role' => '', 'timeline' => '', 'deliverables' => '', 'cover_image' => '', 'is_featured' => 0];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash('Project not found.', 'error'); header('Location: ' . url('admin/projects.php')); exit; }
    $project = $found;
}

$errors = [];
$self = fn($pid) => url('admin/project-edit.php?id=' . (int) $pid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . ($id ? $self($id) : url('admin/projects.php'))); exit; }

    $action = $_POST['action'] ?? '';

    // ---------- Save project details ----------
    if ($action === 'save_project') {
        $data = [
            'category_id'   => (int) ($_POST['category_id'] ?? 0),
            'title'         => trim($_POST['title'] ?? ''),
            'location'      => trim($_POST['location'] ?? ''),
            'year'          => trim($_POST['year'] ?? ''),
            'summary'       => trim($_POST['summary'] ?? ''),
            'challenge'     => trim($_POST['challenge'] ?? ''),
            'concept'       => trim($_POST['concept'] ?? ''),
            'site_analysis' => trim($_POST['site_analysis'] ?? ''),
            'result'        => trim($_POST['result'] ?? ''),
            'role'          => trim($_POST['role'] ?? ''),
            'timeline'      => trim($_POST['timeline'] ?? ''),
            'deliverables'  => trim($_POST['deliverables'] ?? ''),
            'is_featured'   => isset($_POST['is_featured']) ? 1 : 0,
        ];

        if (!in_array($data['category_id'], array_map('intval', $catIds), true)) $errors[] = 'Choose a category.';
        if ($data['title'] === '' || mb_strlen($data['title']) > 150)            $errors[] = 'Title is required (maximum 150 characters).';
        if ($data['year'] !== '' && !preg_match('/^\d{4}$/', $data['year']))     $errors[] = 'Year must be 4 digits, for example 2026.';
        if (mb_strlen($data['location']) > 100)                                  $errors[] = 'Location is too long (maximum 100).';

        $newCover = null;
        $coverFile = $_FILES['cover'] ?? null;
        if (!$errors && $coverFile && $coverFile['error'] !== UPLOAD_ERR_NO_FILE) {
            try { $newCover = save_image($coverFile); }
            catch (Exception $ex) { $errors[] = 'Cover image: ' . $ex->getMessage(); }
        }

        if (!$errors) {
            if ($id) {
                $sql = "UPDATE projects SET category_id=?, title=?, location=?, year=?, summary=?, challenge=?, concept=?, site_analysis=?, result=?, role=?, timeline=?, deliverables=?, is_featured=?";
                $params = array_values($data);
                if ($newCover) { $sql .= ", cover_image=?"; $params[] = $newCover; }
                $sql .= " WHERE id=?"; $params[] = $id;
                $pdo->prepare($sql)->execute($params);

                // Delete the old cover only if no gallery image uses it
                if ($newCover && $project['cover_image']) {
                    $used = $pdo->prepare("SELECT COUNT(*) FROM project_images WHERE image = ?");
                    $used->execute([$project['cover_image']]);
                    if (!$used->fetchColumn()) delete_file($project['cover_image']);
                }
                flash('Project saved.');
            } else {
                $slug = unique_slug($pdo, $data['title']);
                $pdo->prepare("INSERT INTO projects (category_id, title, location, year, summary, challenge, concept, site_analysis, result, role, timeline, deliverables, is_featured, slug, cover_image)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([...array_values($data), $slug, $newCover]);
                $id = (int) $pdo->lastInsertId();
                flash('Project created. Now add its gallery images below.');
            }
            header('Location: ' . $self($id));
            exit;
        }
        // On error: keep what the user typed
        $project = array_merge($project, $data);
    }

    // ---------- Gallery actions (project must exist) ----------
    if ($id && $action === 'add_images') {
        $type    = $_POST['type'] ?? 'other';
        if (!isset($imageTypes[$type])) $type = 'other';
        $caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 200);

        $max = $pdo->prepare("SELECT COALESCE(MAX(sort_order),0) FROM project_images WHERE project_id = ?");
        $max->execute([$id]);
        $order = (int) $max->fetchColumn();

        $saved = 0; $fails = [];
        foreach (normalize_files($_FILES['images'] ?? []) as $f) {
            if ($f['error'] === UPLOAD_ERR_NO_FILE) continue;
            try {
                $path = save_image($f);
                $pdo->prepare("INSERT INTO project_images (project_id, image, type, caption, sort_order) VALUES (?,?,?,?,?)")
                    ->execute([$id, $path, $type, $caption, ++$order]);
                $saved++;
            } catch (Exception $ex) {
                $fails[] = $f['name'] . ': ' . $ex->getMessage();
            }
        }
        if ($saved) flash($saved . ' image(s) uploaded.');
        if ($fails) flash(implode(' | ', $fails), 'error');
        if (!$saved && !$fails) flash('Choose at least one image.', 'error');
        header('Location: ' . $self($id)); exit;
    }

    if ($id && $action === 'update_image') {
        $imgId = (int) ($_POST['image_id'] ?? 0);
        $type  = $_POST['type'] ?? 'other';
        if (!isset($imageTypes[$type])) $type = 'other';
        $pdo->prepare("UPDATE project_images SET type=?, caption=?, sort_order=? WHERE id=? AND project_id=?")
            ->execute([$type, mb_substr(trim($_POST['caption'] ?? ''), 0, 200), (int) ($_POST['sort_order'] ?? 0), $imgId, $id]);
        flash('Image updated.');
        header('Location: ' . $self($id)); exit;
    }

    if ($id && $action === 'delete_image') {
        $imgId = (int) ($_POST['image_id'] ?? 0);
        $q = $pdo->prepare("SELECT image FROM project_images WHERE id=? AND project_id=?");
        $q->execute([$imgId, $id]);
        if ($path = $q->fetchColumn()) {
            $pdo->prepare("DELETE FROM project_images WHERE id=?")->execute([$imgId]);
            if ($project['cover_image'] === $path) {
                $pdo->prepare("UPDATE projects SET cover_image = NULL WHERE id=?")->execute([$id]);
            }
            delete_file($path);
            flash('Image deleted.');
        }
        header('Location: ' . $self($id)); exit;
    }

    if ($id && $action === 'set_cover') {
        $imgId = (int) ($_POST['image_id'] ?? 0);
        $q = $pdo->prepare("SELECT image FROM project_images WHERE id=? AND project_id=?");
        $q->execute([$imgId, $id]);
        if ($path = $q->fetchColumn()) {
            $pdo->prepare("UPDATE projects SET cover_image=? WHERE id=?")->execute([$path, $id]);
            flash('Cover image changed.');
        }
        header('Location: ' . $self($id)); exit;
    }
}

// Gallery images for display
$gallery = [];
if ($id) {
    $g = $pdo->prepare("SELECT * FROM project_images WHERE project_id = ? ORDER BY sort_order, id");
    $g->execute([$id]);
    $gallery = $g->fetchAll();
}

$adminTitle = $id ? 'Edit project' : 'Add project';
include __DIR__ . '/inc/header.php';
?>

<div class="admin-head">
  <h1><?= $id ? 'Edit project' : 'Add project' ?></h1>
  <a class="link-arrow" href="<?= url('admin/projects.php') ?>">← All projects</a>
</div>

<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<!-- ===== Project details ===== -->
<form method="post" enctype="multipart/form-data" class="admin-form panel">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save_project">

  <div class="row2">
    <label>Title
      <input type="text" name="title" value="<?= e($project['title']) ?>" required maxlength="150">
    </label>
    <label>Category
      <select name="category_id">
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $project['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <div class="row2">
    <label>Location
      <input type="text" name="location" value="<?= e($project['location']) ?>" maxlength="100">
    </label>
    <label>Year
      <input type="text" name="year" value="<?= e($project['year']) ?>" maxlength="4" placeholder="2026">
    </label>
  </div>

  <label>Overview / description
    <textarea name="summary" rows="5"><?= e($project['summary']) ?></textarea>
  </label>
  <label>Challenge <small>(the problem, context or opportunity)</small>
    <textarea name="challenge" rows="4"><?= e($project['challenge'] ?? '') ?></textarea>
  </label>
  <label>Design concept
    <textarea name="concept" rows="5"><?= e($project['concept']) ?></textarea>
  </label>
  <label>Site analysis
    <textarea name="site_analysis" rows="5"><?= e($project['site_analysis']) ?></textarea>
  </label>
  <label>Result / impact <small>(outcome, value delivered or response)</small>
    <textarea name="result" rows="4"><?= e($project['result'] ?? '') ?></textarea>
  </label>

  <div class="row2">
    <label>Role <input type="text" name="role" value="<?= e($project['role'] ?? '') ?>" maxlength="150"></label>
    <label>Timeline <input type="text" name="timeline" value="<?= e($project['timeline'] ?? '') ?>" maxlength="100"></label>
  </div>
  <label>Deliverables <small>(comma-separated, for example concept, plans, 3D visuals)</small>
    <input type="text" name="deliverables" value="<?= e($project['deliverables'] ?? '') ?>" maxlength="255">
  </label>

  <label>Cover image <small>(JPG, PNG or WEBP, maximum 8 MB)</small>
    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
  </label>
  <?php if ($project['cover_image']): ?>
    <img class="cover-preview" src="<?= e(url($project['cover_image'])) ?>" alt="Current cover">
  <?php endif; ?>

  <label class="check">
    <input type="checkbox" name="is_featured" value="1" <?= $project['is_featured'] ? 'checked' : '' ?>>
    Show on the homepage (featured)
  </label>

  <button class="btn btn-dark" type="submit">Save project</button>
</form>

<?php if ($id): ?>
<!-- ===== Gallery ===== -->
<h2>Gallery images</h2>

<form method="post" enctype="multipart/form-data" class="admin-form panel">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="add_images">

  <div class="row2">
    <label>Images <small>(you can choose many at once)</small>
      <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required>
    </label>
    <label>Type (applies to all chosen images)
      <select name="type">
        <?php foreach ($imageTypes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
  </div>
  <label>Caption (optional)
    <input type="text" name="caption" maxlength="200">
  </label>
  <button class="btn btn-dark" type="submit">Upload images</button>
</form>

<?php if (!$gallery): ?>
  <p class="muted">No gallery images yet.</p>
<?php else: ?>
  <div class="admin-gallery">
    <?php foreach ($gallery as $img): ?>
      <div class="g-item">
        <img src="<?= e(url($img['image'])) ?>" alt="" loading="lazy">
        <?php if ($project['cover_image'] === $img['image']): ?><span class="badge">Cover</span><?php endif; ?>

        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
          <input type="hidden" name="action" value="update_image">
          <select name="type">
            <?php foreach ($imageTypes as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $img['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="caption" value="<?= e($img['caption']) ?>" placeholder="Caption" maxlength="200">
          <input type="number" name="sort_order" value="<?= (int) $img['sort_order'] ?>" title="Order (small number first)">
          <button class="mini" type="submit">Save</button>
        </form>

        <div class="g-actions">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
            <input type="hidden" name="action" value="set_cover">
            <button class="mini" type="submit">Use as cover</button>
          </form>
          <form method="post" onsubmit="return confirm('Delete this image?')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
            <input type="hidden" name="action" value="delete_image">
            <button class="mini danger" type="submit">Delete</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/inc/footer.php'; ?>