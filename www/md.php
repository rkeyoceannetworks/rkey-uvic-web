<?php
$user = $_SERVER['REMOTE_USER'] ?? '';
if ($user === '') {
    http_response_code(401);
    exit('Authentication required.');
}

$docsRoot = realpath('/home/rkey/data/docs');
if ($docsRoot === false || !is_dir($docsRoot)) {
    http_response_code(500);
    exit('Docs directory not found.');
}

/**
 * Resolve a relative path safely inside $docsRoot.
 * Returns [absolutePath, cleanRelativePath] or [false, ''] if invalid.
 */
function resolveSafePath(string $root, string $relPath): array {
    $relPath = trim(str_replace('\\', '/', $relPath), '/');
    if ($relPath === '') {
        return [$root, ''];
    }

    // Reject path traversal segments or hidden dot-files
    $parts = explode('/', $relPath);
    foreach ($parts as $part) {
        if ($part === '' || $part === '.' || $part === '..' || $part[0] === '.') {
            return [false, ''];
        }
    }

    $target = realpath($root . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $parts));
    if ($target === false) {
        return [false, ''];
    }

    if ($target !== $root && strpos($target, $root . DIRECTORY_SEPARATOR) !== 0) {
        return [false, ''];
    }

    $cleanRel = ltrim(substr($target, strlen($root)), DIRECTORY_SEPARATOR);
    $cleanRel = str_replace(DIRECTORY_SEPARATOR, '/', $cleanRel);
    return [$target, $cleanRel];
}

$requestedDoc = $_GET['doc'] ?? '';
$requestedDir = $_GET['dir'] ?? '';

$viewingDoc = false;
$docRelPath = '';
$parentRelDir = '';
$mdText = '';
$currentRelDir = '';
$dirs = [];
$files = [];

if ($requestedDoc !== '') {
    [$fullPath, $docRelPath] = resolveSafePath($docsRoot, $requestedDoc);
    if ($fullPath === false || !is_file($fullPath) || !str_ends_with(strtolower($fullPath), '.md')) {
        http_response_code(404);
        exit('Document not found.');
    }

    $mdText = file_get_contents($fullPath);
    $viewingDoc = true;
    $parentRelDir = dirname($docRelPath);
    if ($parentRelDir === '.' || $parentRelDir === '/') {
        $parentRelDir = '';
    }
} else {
    [$fullDir, $currentRelDir] = resolveSafePath($docsRoot, $requestedDir);
    if ($fullDir === false || !is_dir($fullDir)) {
        http_response_code(404);
        exit('Folder not found.');
    }

    $entries = scandir($fullDir) ?: [];
    foreach ($entries as $entry) {
        if ($entry[0] === '.') {
            continue; // Skip ., .., and hidden files
        }
        $entryFull = $fullDir . DIRECTORY_SEPARATOR . $entry;
        $entryRel = $currentRelDir === '' ? $entry : $currentRelDir . '/' . $entry;

        if (is_dir($entryFull)) {
            $dirs[] = ['name' => $entry, 'rel' => $entryRel, 'mtime' => filemtime($entryFull)];
        } elseif (is_file($entryFull) && str_ends_with(strtolower($entry), '.md')) {
            $files[] = [
                'name'  => $entry,
                'rel'   => $entryRel,
                'mtime' => filemtime($entryFull),
                'size'  => filesize($entryFull),
            ];
        }
    }

    usort($dirs, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    usort($files, fn($a, $b) => strcasecmp($a['name'], $b['name']));
}

// Build breadcrumb segments
$crumbPath = $viewingDoc ? $parentRelDir : $currentRelDir;
$crumbParts = $crumbPath === '' ? [] : explode('/', $crumbPath);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= $viewingDoc ? htmlspecialchars(basename($docRelPath)) : 'Markdown Directory' ?></title>
<?php if ($viewingDoc): ?>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<?php endif; ?>
<style>
body { font-family: system-ui, sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; line-height: 1.6; color: #1f2328; }
nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid #d0d7de; gap: 1rem; flex-wrap: wrap; }
a { color: #0969da; text-decoration: none; }
a:hover { text-decoration: underline; }
pre { background: #f6f8fa; padding: 1rem; overflow-x: auto; border-radius: 6px; }
code { font-family: ui-monospace, monospace; }
table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
th, td { border: 1px solid #d0d7de; padding: 0.6rem 0.8rem; text-align: left; }
th { background: #f6f8fa; }
.meta { color: #656d76; font-size: 0.9rem; }
.crumbs { font-size: 0.95rem; }
.crumbs span { color: #656d76; margin: 0 0.35rem; }
</style>
</head>
<body>
<nav>
<div class="crumbs">
<a href="md.php"><strong>docs</strong></a>
<?php
$accum = '';
foreach ($crumbParts as $part):
    $accum = $accum === '' ? $part : $accum . '/' . $part;
?>
<span>/</span><a href="?dir=<?= urlencode($accum) ?>"><?= htmlspecialchars($part) ?></a>
<?php endforeach; ?>
<?php if ($viewingDoc): ?>
<span>/</span><strong><?= htmlspecialchars(basename($docRelPath)) ?></strong>
<?php endif; ?>
</div>
<div class="meta">Signed in as <strong><?= htmlspecialchars($user) ?></strong></div>
</nav>

<?php if (!$viewingDoc): ?>
<h1><?= $currentRelDir === '' ? 'Available Documents' : htmlspecialchars(basename($currentRelDir)) ?></h1>

<?php if (empty($dirs) && empty($files)): ?>
<p class="meta">No folders or <code>.md</code> files found here.</p>
<?php else: ?>
<table>
<thead>
<tr>
<th>Name</th>
<th>Last Modified</th>
<th>Size</th>
</tr>
</thead>
<tbody>
<?php if ($currentRelDir !== ''):
$upDir = dirname($currentRelDir);
$upHref = ($upDir === '.' || $upDir === '/') ? 'md.php' : '?dir=' . urlencode($upDir);
?>
<tr>
<td colspan="3"><a href="<?= $upHref ?>">&#x21B0; .. (Parent Folder)</a></td>
</tr>
<?php endif; ?>

<?php foreach ($dirs as $d): ?>
<tr>
<td><a href="?dir=<?= urlencode($d['rel']) ?>">&#x1F4C1; <?= htmlspecialchars($d['name']) ?>/</a></td>
<td class="meta"><?= date('Y-m-d H:i', $d['mtime']) ?></td>
<td class="meta">&mdash;</td>
</tr>
<?php endforeach; ?>

<?php foreach ($files as $f): ?>
<tr>
<td><a href="?doc=<?= urlencode($f['rel']) ?>">&#x1F4C4; <?= htmlspecialchars($f['name']) ?></a></td>
<td class="meta"><?= date('Y-m-d H:i', $f['mtime']) ?></td>
<td class="meta"><?= number_format($f['size'] / 1024, 1) ?> KB</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<?php else: ?>
<p><a href="<?= $parentRelDir === '' ? 'md.php' : '?dir=' . urlencode($parentRelDir) ?>">&larr; Back to Folder</a></p>
<article id="viewer"></article>
<script id="md-source" type="text/plain"><?= htmlspecialchars($mdText, ENT_NOQUOTES) ?></script>
<script>
document.getElementById('viewer').innerHTML = marked.parse(document.getElementById('md-source').textContent);
</script>
<?php endif; ?>
</body>
</html>
