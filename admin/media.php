<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('blog_management');

$pdo = db();
$error = '';
$rootDir = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
$uploadDir = realpath($rootDir . '/uploads/blogs') ?: ($rootDir . '/uploads/blogs');
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
    $uploadDir = realpath($uploadDir) ?: $uploadDir;
}
$assetsImgDir = realpath($rootDir . '/assets/images');

// Load saved media alt texts from existing admin_settings table
$altMap = [];
try {
    $rawAlt = $pdo->query("SELECT setting_value FROM admin_settings WHERE setting_key = 'media_alt_texts'")->fetchColumn();
    if ($rawAlt) {
        $decoded = json_decode((string)$rawAlt, true);
        if (is_array($decoded)) {
            foreach ($decoded as $savedRel => $savedAlt) {
                if (!is_string($savedAlt)) {
                    continue;
                }
                $normalizedRel = ltrim(str_replace('\\', '/', (string)$savedRel), '/');
                if (str_starts_with($normalizedRel, 'website/')) {
                    $normalizedRel = substr($normalizedRel, 8);
                }
                $altMap[$normalizedRel] = $savedAlt;
            }
        }
    }
} catch (Throwable $ignored) {}

// Scan website pages to map where each image is used
$pageFiles = [
    'index.html' => 'Homepage',
    'about.html' => 'About Page',
    'services.html' => 'Services Overview',
    'services/on-page-seo.html' => 'Service: On-Page SEO',
    'services/technical-seo.html' => 'Service: Technical SEO',
    'services/off-page-seo.html' => 'Service: Off-Page SEO',
    'services/local-seo.html' => 'Service: Local SEO',
    'services/ecommerce-seo.html' => 'Service: E-commerce SEO',
    'services/geo-services.html' => 'Service: GEO Services',
    'blog.html' => 'Blog Page',
    'blog.php' => 'Blog Page (PHP)',
    'contact.html' => 'Contact Page',
    'blog/keyword-research-strategy.html' => 'Blog Article: Keyword Research',
    'blog/local-seo-visibility-tips.html' => 'Blog Article: Local SEO Tips',
    'blog/on-page-seo-best-practices.html' => 'Blog Article: On-Page SEO',
    'blog/technical-seo-audit-guide.html' => 'Blog Article: Technical SEO Audit',
];

$usagePagesByRel = [];
$detectedAltByRel = [];
foreach ($pageFiles as $relFile => $pageLabel) {
    $fullFile = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFile);
    if (!is_file($fullFile)) {
        continue;
    }
    $html = (string)@file_get_contents($fullFile);
    if ($html === '') {
        continue;
    }
    if (preg_match_all('/(?:assets\/images|uploads\/blogs)\/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp)/i', $html, $matches)) {
        foreach (array_unique($matches[0]) as $imgRel) {
            $imgKey = ltrim(str_replace('\\', '/', $imgRel), '/');
            $usagePagesByRel[$imgKey][$pageLabel] = $pageLabel;
        }
    }
    if (preg_match_all('/<img\b[^>]*>/is', $html, $imgTags)) {
        foreach ($imgTags[0] as $tag) {
            if (preg_match('/src=["\'](?:\.\.\/|\/website\/)?((?:assets\/images|uploads\/blogs)\/[^"\']+)["\']/i', $tag, $sm)) {
                $k = ltrim(str_replace('\\', '/', $sm[1]), '/');
                if (!isset($detectedAltByRel[$k]) && preg_match('/\balt=["\']([^"\']*)["\']/i', $tag, $am)) {
                    $altVal = trim(html_entity_decode($am[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($altVal !== '') {
                        $detectedAltByRel[$k] = $altVal;
                    }
                }
            }
        }
    }
}

$usageBlogsByRel = [];
foreach ($pdo->query("SELECT title, status, featured_image FROM blogs WHERE featured_image IS NOT NULL AND featured_image != '' ORDER BY id DESC") as $bRow) {
    $bRel = ltrim(str_replace('\\', '/', (string)$bRow['featured_image']), '/');
    $usageBlogsByRel[$bRel][] = $bRow['title'] . ' (' . ucfirst((string)$bRow['status']) . ')';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'delete';

    if ($action === 'upload') {
        if (!isset($_FILES['media_image']) || $_FILES['media_image']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Please choose an image file to upload.';
        } else {
            $file = $_FILES['media_image'];
            $mime = is_uploaded_file($file['tmp_name']) ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
                $error = 'Choose a valid JPG, JPEG, PNG or WebP image smaller than 5 MB.';
            } else {
                $base = pathinfo((string)$file['name'], PATHINFO_FILENAME);
                $cleanBase = strtolower(trim((string)preg_replace('/[^a-z0-9-]+/i', '-', $base), '-'));
                if ($cleanBase === '') {
                    $cleanBase = 'image';
                }
                $cleanBase = substr($cleanBase, 0, 50);
                $fileName = $cleanBase . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                $dest = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $error = 'Image upload failed. Please check folder permissions.';
                } else {
                    $altInput = trim((string)($_POST['alt_text'] ?? ''));
                    if ($altInput !== '') {
                        $altMap['uploads/blogs/' . $fileName] = $altInput;
                        $pdo->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES ('media_alt_texts', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                            ->execute([json_encode($altMap, JSON_UNESCAPED_UNICODE)]);
                    }
                    header('Location: media.php?uploaded=1');
                    exit;
                }
            }
        }
    } elseif ($action === 'replace_image') {
        $rel = ltrim(str_replace('\\', '/', trim((string)($_POST['rel'] ?? ''))), '/');
        $baseDir = null;
        if (str_starts_with($rel, 'uploads/blogs/')) {
            $baseDir = $uploadDir;
        } elseif (str_starts_with($rel, 'assets/images/')) {
            $baseDir = $assetsImgDir;
        }
        $name = basename($rel);
        $path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $name) : false;
        $baseReal = $baseDir ? realpath($baseDir) : false;
        $file = $_FILES['replacement_image'] ?? null;
        $allowed = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
        $mime = $file && is_uploaded_file($file['tmp_name']) ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $validTarget = $baseReal && $path && is_file($path) && str_starts_with($path, $baseReal . DIRECTORY_SEPARATOR) && preg_match('/^[a-z0-9_.-]+\\.(jpg|jpeg|png|webp)$/i', $name);
        $validUpload = $file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 5 * 1024 * 1024 && isset($allowed[$mime]) && in_array($extension, $allowed[$mime], true) && @getimagesize($file['tmp_name']) !== false;
        if (!$validTarget) {
            $error = 'Invalid image selected for replacement.';
        } elseif (!$validUpload) {
            $error = 'Choose a valid JPG, JPEG, PNG or WebP image smaller than 5 MB, using the same format as the existing image.';
        } elseif (!move_uploaded_file($file['tmp_name'], $path)) {
            $error = 'Image replacement failed. Please check folder permissions.';
        } else {
            header('Location: media.php?photo_updated=1');
            exit;
        }
    } elseif ($action === 'save_alt') {
        $rel = ltrim(str_replace('\\', '/', trim((string)($_POST['rel'] ?? ''))), '/');
        $altText = trim((string)($_POST['alt_text'] ?? ''));
        if ((str_starts_with($rel, 'uploads/blogs/') || str_starts_with($rel, 'assets/images/')) && !str_contains($rel, '..') && is_file($rootDir . '/' . $rel)) {
            if ($altText === '') {
                unset($altMap[$rel]);
            } else {
                $altMap[$rel] = mb_substr($altText, 0, 250);
            }
            $pdo->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES ('media_alt_texts', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute([json_encode($altMap, JSON_UNESCAPED_UNICODE)]);
            header('Location: media.php?alt_saved=1');
            exit;
        }
        $error = 'Invalid image selected for alt text update.';
    } elseif ($action === 'delete') {
        $name = basename((string)($_POST['name'] ?? ''));
        if (!preg_match('/^[a-z0-9_.-]+\.(jpg|jpeg|png|webp)$/i', $name)) {
            $error = 'Invalid media item.';
        } else {
            $relative = 'uploads/blogs/' . $name;
            if (!empty($usageBlogsByRel[$relative]) || !empty($usagePagesByRel[$relative])) {
                $error = 'This image is currently in use and cannot be deleted.';
            } else {
                $path = realpath($uploadDir . DIRECTORY_SEPARATOR . $name);
                if ($path && $uploadDir && str_starts_with($path, $uploadDir . DIRECTORY_SEPARATOR) && is_file($path)) {
                    unlink($path);
                    if (isset($altMap[$relative])) {
                        unset($altMap[$relative]);
                        $pdo->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES ('media_alt_texts', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                            ->execute([json_encode($altMap, JSON_UNESCAPED_UNICODE)]);
                    }
                    header('Location: media.php?deleted=1');
                    exit;
                }
                $error = 'Media file not found.';
            }
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$files = [];
$seenReal = [];
$seenRel = [];
$seenHash = [];
$seenDhash = [];

$computeImageDhash = static function (string $path): ?string {
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagecopyresampled')) {
        return null;
    }
    $info = @getimagesize($path);
    if (!$info) {
        return null;
    }
    $img = match ($info[2]) {
        IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : null,
        IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : null,
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
        default => null,
    };
    if (!$img) {
        return null;
    }
    $small = imagecreatetruecolor(9, 8);
    imagecopyresampled($small, $img, 0, 0, 0, 0, 9, 8, imagesx($img), imagesy($img));
    $bits = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $c1 = imagecolorat($small, $x, $y);
            $c2 = imagecolorat($small, $x + 1, $y);
            $g1 = (($c1 >> 16) & 0xFF) * 299 + (($c1 >> 8) & 0xFF) * 587 + ($c1 & 0xFF) * 114;
            $g2 = (($c2 >> 16) & 0xFF) * 299 + (($c2 >> 8) & 0xFF) * 587 + ($c2 & 0xFF) * 114;
            $bits .= ($g1 > $g2) ? '1' : '0';
        }
    }
    imagedestroy($small);
    imagedestroy($img);
    return $bits;
};

$dhashDistance = static function (string $a, string $b): int {
    $dist = 0;
    for ($i = 0; $i < 64; $i++) {
        if ($a[$i] !== $b[$i]) {
            $dist++;
        }
    }
    return $dist;
};

$mergeIntoExisting = static function (int $idx, array $allUsages, string $alt) use (&$files): void {
    $files[$idx]['usages'] = array_values(array_unique(array_merge($files[$idx]['usages'], $allUsages)));
    if ($files[$idx]['alt'] === '' && $alt !== '') {
        $files[$idx]['alt'] = $alt;
    }
    $files[$idx]['deletable'] = $files[$idx]['deletable'] && empty($files[$idx]['usages']);
};

$addMediaItem = static function (string $path, string $rel, bool $isUploadDir) use (&$files, &$seenReal, &$seenRel, &$seenHash, &$seenDhash, $usagePagesByRel, $usageBlogsByRel, $altMap, $detectedAltByRel, $computeImageDhash, $dhashDistance, $mergeIntoExisting): void {
    $real = realpath($path);
    if (!$real || !is_file($real)) {
        return;
    }
    $realKey = strtolower($real);
    $relNorm = strtolower(ltrim(str_replace('\\', '/', $rel), '/'));
    if (isset($seenReal[$realKey]) || isset($seenRel[$relNorm])) {
        return;
    }
    $seenReal[$realKey] = true;
    $seenRel[$relNorm] = true;

    $usedPages = array_values($usagePagesByRel[$rel] ?? []);
    $usedBlogs = $usageBlogsByRel[$rel] ?? [];
    $allUsages = array_values(array_unique(array_merge($usedPages, $usedBlogs)));
    $alt = $altMap[$rel] ?? ($detectedAltByRel[$rel] ?? '');

    $sha256 = @hash_file('sha256', $real) ?: '';
    if ($sha256 !== '' && isset($seenHash[$sha256])) {
        $mergeIntoExisting($seenHash[$sha256], $allUsages, $alt);
        return;
    }

    $dhash = $computeImageDhash($real);
    if ($dhash !== null) {
        foreach ($seenDhash as $existingDhash => $existingIdx) {
            if ($dhashDistance($dhash, (string)$existingDhash) <= 6) {
                $mergeIntoExisting($existingIdx, $allUsages, $alt);
                return;
            }
        }
    }

    $name = basename($real);
    $ext = strtoupper(pathinfo($name, PATHINFO_EXTENSION));
    $mtime = @filemtime($real) ?: time();
    $itemIdx = count($files);
    if ($sha256 !== '') {
        $seenHash[$sha256] = $itemIdx;
    }
    if ($dhash !== null) {
        $seenDhash[$dhash] = $itemIdx;
    }
    $files[] = [
        'name' => $name,
        'rel' => $rel,
        'url' => '../' . $rel,
        'ext' => $ext === 'JPG' ? 'JPEG' : $ext,
        'bytes' => (int)@filesize($real),
        'date' => date('M j, Y', $mtime),
        'mtime' => $mtime,
        'alt' => $alt,
        'usages' => $allUsages,
        'deletable' => $isUploadDir && empty($allUsages),
    ];
};

$scanImageDir = static function (string $dir, string $prefix, bool $isUploadDir) use ($addMediaItem): void {
    $candidates = glob($dir . '/*.{webp,WEBP,jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE) ?: [];
    usort($candidates, static function (string $a, string $b): int {
        $ea = strtolower(pathinfo($a, PATHINFO_EXTENSION)) === 'webp' ? 0 : 1;
        $eb = strtolower(pathinfo($b, PATHINFO_EXTENSION)) === 'webp' ? 0 : 1;
        return $ea <=> $eb ?: strcasecmp($a, $b);
    });
    foreach ($candidates as $path) {
        $addMediaItem($path, $prefix . basename($path), $isUploadDir);
    }
};

$scanImageDir($uploadDir, 'uploads/blogs/', true);

if ($assetsImgDir) {
    $scanImageDir($assetsImgDir, 'assets/images/', false);
}

usort($files, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

if ($search !== '') {
    $files = array_values(array_filter($files, static fn(array $f): bool => stripos($f['name'], $search) !== false));
}

$title = 'Media Library';
require __DIR__ . '/_header.php';
?>
<div class="page-heading">
  <div>
    <h1>Media library</h1>
    <p>Upload, preview, copy URLs, edit alt text, and track image usage across the website.</p>
  </div>
  <button type="button" class="btn" id="toggleUploadCardBtn">
    <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Upload Image
  </button>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= e($error) ?></div>
<?php elseif (isset($_GET['uploaded'])): ?>
  <div class="alert">Image uploaded to Media Library.</div>
<?php elseif (isset($_GET['alt_saved'])): ?>
  <div class="alert">Image alt text updated.</div>
<?php elseif (isset($_GET['photo_updated'])): ?>
  <div class="alert">Image updated successfully.</div>
<?php elseif (isset($_GET['deleted'])): ?>
  <div class="alert">Unused image deleted.</div>
<?php endif; ?>

<section class="card" id="mediaUploadCard" <?= $error ? '' : 'hidden' ?>>
  <div class="card-heading">
    <h2>Upload new image</h2>
    <button type="button" class="btn btn-light btn-small" id="closeUploadCardBtn">Cancel</button>
  </div>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
    <input type="hidden" name="action" value="upload" />
    <div class="form-grid">
      <label>Choose image (JPG, JPEG, PNG or WebP, max 5 MB)
        <input type="file" name="media_image" accept="image/jpeg,image/png,image/webp" required />
      </label>
      <label>Alt text (optional)
        <input type="text" name="alt_text" maxlength="250" placeholder="Describe this image" />
      </label>
    </div>
    <button type="submit" class="btn">
      <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
      Upload Image
    </button>
  </form>
</section>

<section class="card">
  <form method="get" class="toolbar" id="mediaSearchForm">
    <label>Search images
      <input type="search" name="q" id="mediaSearchInput" value="<?= e($search) ?>" placeholder="Search by filename..." />
    </label>
    <button class="btn btn-light" type="submit">
      <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
      Search
    </button>
    <a class="btn btn-light" href="media.php">
      <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8M3 3v5h5"/></svg>
      Reset
    </a>
  </form>

  <div class="card-heading">
    <h2>All images <span class="notice" id="mediaCountLabel">(<?= count($files) ?>)</span></h2>
  </div>

  <?php if (!$files): ?>
    <div class="empty-state">No images found in the Media Library.</div>
  <?php else: ?>
    <style>
      #mediaGrid{align-items:stretch}
      #mediaGrid .media-item{display:flex;flex-direction:column;height:100%;min-width:0}
      #mediaGrid .media-meta{display:flex;flex-direction:column;flex:1 1 auto;padding:12px;min-width:0}
      #mediaGrid .media-controls{margin-top:auto;padding-top:10px}
      #mediaGrid .media-alt-form{display:flex;align-items:center;gap:8px;flex-wrap:nowrap;width:100%;margin:0}
      #mediaGrid .media-alt-form input[type="text"]{min-width:0;flex:1 1 auto;min-height:34px;height:34px;padding:5px 8px;margin:0;font-size:12px}
      #mediaGrid .media-alt-form .btn,#mediaGrid .media-actions .btn{min-height:34px!important;height:34px;padding:0 12px!important;font-size:12.5px;line-height:1;white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box}
      #mediaGrid .media-alt-form .btn{flex:0 0 auto}
      #mediaGrid .media-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:8px;width:100%}
      #mediaGrid .media-actions .media-copy-btn,#mediaGrid .media-actions .media-replace-form{flex:1 1 0;min-width:0;margin:0;display:inline-flex}
      #mediaGrid .media-actions .media-replace-form .btn{width:100%}
      #mediaGrid .media-actions form:not(.media-replace-form){display:inline-flex;margin:0;flex:1 1 100%}
      #mediaGrid .media-actions form:not(.media-replace-form) .btn{width:100%}
    </style>
    <div class="media-grid" id="mediaGrid" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr));">
      <?php foreach ($files as $file): ?>
        <article class="media-item" data-filename="<?= e(strtolower($file['name'])) ?>">
          <button type="button" class="media-preview-trigger" data-preview-src="<?= e($file['url']) ?>" data-preview-name="<?= e($file['name']) ?>" data-preview-meta="<?= e($file['ext'] . ' · ' . number_format($file['bytes'] / 1024, 1) . ' KB · ' . $file['date']) ?>" data-preview-usage="<?= e(!empty($file['usages']) ? implode(', ', $file['usages']) : 'Not Used') ?>" style="display:block;width:100%;padding:0;border:0;background:none;cursor:pointer;">
            <img src="<?= e($file['url']) ?>" alt="<?= e($file['alt'] ?: $file['name']) ?>" loading="lazy" />
          </button>
          <div class="media-meta">
            <strong><?= e($file['name']) ?></strong>
            <div class="table-sub"><?= e($file['ext']) ?> &middot; <?= number_format($file['bytes'] / 1024, 1) ?> KB &middot; <?= e($file['date']) ?></div>
            <div class="table-sub" style="margin-top:6px;">
              <strong>Usage:</strong>
              <?php if (!empty($file['usages'])): ?>
                <span style="color:#22734f;font-weight:600;"><?= e(implode(', ', array_slice($file['usages'], 0, 3))) ?><?= count($file['usages']) > 3 ? ' (+' . (count($file['usages']) - 3) . ' more)' : '' ?></span>
              <?php else: ?>
                <span>Not Used</span>
              <?php endif; ?>
            </div>
            <div class="media-controls">
              <form method="post" class="media-alt-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                <input type="hidden" name="action" value="save_alt" />
                <input type="hidden" name="rel" value="<?= e($file['rel']) ?>" />
                <input type="text" name="alt_text" value="<?= e($file['alt']) ?>" maxlength="250" placeholder="Alt text..." />
                <button type="submit" class="btn btn-light btn-small">Save</button>
              </form>
              <div class="media-actions">
                <button type="button" class="btn btn-light btn-small media-copy-btn" data-copy-path="<?= e($file['url']) ?>">Copy URL</button>
                <form method="post" enctype="multipart/form-data" class="media-replace-form">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                  <input type="hidden" name="action" value="replace_image" />
                  <input type="hidden" name="rel" value="<?= e($file['rel']) ?>" />
                  <input type="file" name="replacement_image" class="media-replacement-input" accept="image/jpeg,image/png,image/webp" hidden required />
                  <button type="button" class="btn btn-light btn-small media-update-photo-btn">Update Photo</button>
                </form>
                <?php if ($file['deletable']): ?>
                  <form method="post" data-confirm="Delete this unused image permanently?">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="name" value="<?= e($file['name']) ?>" />
                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="empty-state" id="mediaEmptySearch" hidden>No images match that filename.</div>
  <?php endif; ?>
</section>

<div id="mediaLightbox" hidden style="position:fixed;inset:0;z-index:2000;background:rgba(30,24,28,.75);display:none;align-items:center;justify-content:center;padding:24px;">
  <div style="background:#fff;border-radius:14px;max-width:860px;width:100%;max-height:90vh;overflow:auto;padding:18px 20px;box-shadow:0 24px 60px rgba(0,0,0,.3);">
    <div class="card-heading" style="margin-bottom:12px;">
      <div>
        <h2 id="mediaLightboxTitle" style="margin:0;">Preview</h2>
        <span class="notice" id="mediaLightboxMeta"></span>
        <div class="table-sub" id="mediaLightboxUsage"></div>
      </div>
      <button type="button" class="btn btn-light btn-small" id="mediaLightboxClose">Close</button>
    </div>
    <img id="mediaLightboxImg" src="" alt="Preview" style="display:block;width:100%;max-height:66vh;object-fit:contain;border-radius:10px;background:#fbf8f4;" />
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const uploadCard = document.getElementById('mediaUploadCard');
  const toggleBtn = document.getElementById('toggleUploadCardBtn');
  const closeBtn = document.getElementById('closeUploadCardBtn');
  if (toggleBtn && uploadCard) {
    toggleBtn.addEventListener('click', () => { uploadCard.hidden = !uploadCard.hidden; });
  }
  if (closeBtn && uploadCard) {
    closeBtn.addEventListener('click', () => { uploadCard.hidden = true; });
  }


  document.querySelectorAll('.media-replace-form').forEach((form) => {
    const input = form.querySelector('.media-replacement-input');
    const button = form.querySelector('.media-update-photo-btn');
    if (!input || !button) return;
    button.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
      if (!input.files || !input.files.length) return;
      if (window.confirm('Replace this image with the selected photo?')) {
        form.requestSubmit();
      } else {
        input.value = '';
      }
    });
  });

  const searchInput = document.getElementById('mediaSearchInput');
  const mediaGrid = document.getElementById('mediaGrid');
  const emptySearch = document.getElementById('mediaEmptySearch');
  const countLabel = document.getElementById('mediaCountLabel');
  if (searchInput && mediaGrid) {
    const items = Array.from(mediaGrid.querySelectorAll('.media-item'));
    searchInput.addEventListener('input', () => {
      const term = searchInput.value.trim().toLowerCase();
      let visible = 0;
      items.forEach((item) => {
        const name = item.getAttribute('data-filename') || '';
        const match = !term || name.includes(term);
        item.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      if (countLabel) countLabel.textContent = `(${visible})`;
      if (emptySearch) emptySearch.hidden = visible > 0;
    });
  }

  const lightbox = document.getElementById('mediaLightbox');
  const lbImg = document.getElementById('mediaLightboxImg');
  const lbTitle = document.getElementById('mediaLightboxTitle');
  const lbMeta = document.getElementById('mediaLightboxMeta');
  const lbUsage = document.getElementById('mediaLightboxUsage');
  const lbClose = document.getElementById('mediaLightboxClose');
  const closeLb = () => {
    if (!lightbox) return;
    lightbox.hidden = true;
    lightbox.style.display = 'none';
  };
  document.querySelectorAll('.media-preview-trigger').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      if (!lightbox || !lbImg) return;
      lbImg.src = trigger.getAttribute('data-preview-src') || '';
      if (lbTitle) lbTitle.textContent = trigger.getAttribute('data-preview-name') || 'Preview';
      if (lbMeta) lbMeta.textContent = trigger.getAttribute('data-preview-meta') || '';
      if (lbUsage) lbUsage.textContent = 'Used in: ' + (trigger.getAttribute('data-preview-usage') || 'Not Used');
      lightbox.hidden = false;
      lightbox.style.display = 'flex';
    });
  });
  if (lbClose) lbClose.addEventListener('click', closeLb);
  if (lightbox) {
    lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLb(); });
  }
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeLb(); });
});
</script>
<?php require __DIR__ . '/_footer.php';
