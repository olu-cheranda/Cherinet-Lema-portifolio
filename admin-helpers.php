<?php
function is_admin() {
    return !empty($_SESSION['admin_id']);
}

function require_admin() {
    $timeout = 2 * 60 * 60;
    if (is_admin() && (time() - ($_SESSION['last_active'] ?? 0)) > $timeout) {
        $_SESSION = [];
        session_destroy();
        session_start();
    }
    if (!is_admin()) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
    $_SESSION['last_active'] = time();
}

function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
function slugify($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'project';
}

function unique_slug($pdo, $title, $ignoreId = 0) {
    $base = slugify($title);
    $slug = $base;
    $i = 2;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?");
    while (true) {
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetchColumn()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

// One-time messages shown after a redirect
function flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['m' => $msg, 't' => $type];
}
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . e($f['t']) . '">' . e($f['m']) . '</div>';
    }
}

function normalize_files($f) {
    if (!isset($f['name'])) return [];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
                  'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function upload_error_text($code) {
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large.',
        UPLOAD_ERR_PARTIAL   => 'Upload was interrupted. Try again.',
        UPLOAD_ERR_NO_FILE   => 'No file was chosen.',
        default              => 'Upload failed (code ' . $code . ').',
    };
}

// Validates and saves an image. Returns the path like uploads/projects/abc.jpg
function save_image(array $file, string $subdir = 'projects', int $maxW = 2000): string {
    if ($file['error'] !== UPLOAD_ERR_OK) throw new Exception(upload_error_text($file['error']));
    if ($file['size'] > 8 * 1024 * 1024)  throw new Exception('An image is larger than 8 MB.');

    $info = @getimagesize($file['tmp_name']);
    if (!$info) throw new Exception('The file is not a valid image.');

    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!isset($map[$info[2]])) throw new Exception('Only JPG, PNG or WEBP images are allowed.');
    $ext = $map[$info[2]];

    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $name = bin2hex(random_bytes(10)) . '.' . $ext;   // random name, never the original
    $dest = $dir . '/' . $name;

    if (function_exists('imagecreatetruecolor')) {
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
            IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$src) throw new Exception('The image could not be read.');

        // Fix phone photos that are rotated
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif  = @exif_read_data($file['tmp_name']);
            $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($angle) $src = imagerotate($src, $angle, 0);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > $maxW) {
            $nh  = (int) round($h * $maxW / $w);
            $dst = imagecreatetruecolor($maxW, $nh);
            if ($info[2] !== IMAGETYPE_JPEG) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $nh, $w, $h);
            $src = $dst;
        }

        $ok = match ($info[2]) {
            IMAGETYPE_JPEG => imagejpeg($src, $dest, 85),
            IMAGETYPE_PNG  => imagepng($src, $dest, 6),
            IMAGETYPE_WEBP => imagewebp($src, $dest, 85),
        };
        if (!$ok) throw new Exception('The image could not be saved.');
    } else {
        if (!move_uploaded_file($file['tmp_name'], $dest)) throw new Exception('The image could not be saved.');
    }

    return 'uploads/' . $subdir . '/' . $name;
}

// Deletes a file, but only inside the uploads folder
function delete_file($rel) {
    if (!$rel || strpos($rel, '..') !== false || strpos($rel, 'uploads/') !== 0) return;
    $path = __DIR__ . '/../' . $rel;
    if (is_file($path)) @unlink($path);
}
// Validates and saves a PDF to a fixed path (replaces the old one)
function save_pdf(array $file, string $dest = 'uploads/pdf/portfolio.pdf'): string {
    if ($file['error'] !== UPLOAD_ERR_OK) throw new Exception(upload_error_text($file['error']));
    if ($file['size'] > 30 * 1024 * 1024) throw new Exception('The PDF is larger than 30 MB.');

    $fh = fopen($file['tmp_name'], 'rb');
    $head = $fh ? fread($fh, 5) : '';
    if ($fh) fclose($fh);
    if ($head !== '%PDF-') throw new Exception('The file is not a valid PDF.');

    $full = __DIR__ . '/../' . $dest;
    if (!is_dir(dirname($full))) mkdir(dirname($full), 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $full)) throw new Exception('The PDF could not be saved.');
    return $dest;
}