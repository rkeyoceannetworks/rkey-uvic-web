<?php
$user = $_SERVER['REMOTE_USER'] ?? '';
if ($user === '') {
    http_response_code(401);
    exit('Authentication required.');
}

$docsDir = realpath('/home/rkey/data/docs');
if ($docsDir === false || !is_dir($docsDir)) {
    http_response_code(500);
    exit('Docs directory not found.');
}

// Collect all .md files in data/docs/
$files = glob($docsDir . '/*.md') ?: [];
usort($files, fn($a, $b) => strcasecmp(basename($a), basename($b)));

$requested = $_GET['doc'] ?? '';
$viewingDoc = false;
$safeName = '';
$mdText = '';

if ($requested !== '') {
    $safeName = basename($requested);
    if (!preg_match('/^[A-Za-z0-9._-]+\.md$/', $safeName)) {
        http_response_code(400);
        exit('Invalid document name.');
    }

    $fullPath = realpath($docsDir . DIRECTORY_SEPARATOR . $safeName);
    if ($fullPath === false || strpos($fullPath, $docsDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullPath)) {
        http_response_code(404);
        exit('Document not found.');
    }

    $mdText = file_get_contents($fullPath);
    $viewingDoc = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= $viewingDoc ? htmlspecialchars($safeName) : 'Markdown Directory' ?></title>
<?php if ($viewingDoc): ?>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<?php endif; ?>
<style>
body { font-family: system-ui, sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; line-height: 1.6; color: #1f2328; }
nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid #d0d7de; }
a { color: #0969da; text-decoration: none; }
a:hover { text-decoration: underline; }
pre { background: #f6f8fa; padding: 1rem; overflow-x: auto; border-radius: 6px; }
code { font-family: ui-monospace, monospace; }
table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
th, td { border: 1px solid #d0d7de; padding: 0.6rem 0.8rem; text-align: left; }
th { background: #f6f8fa; }
.meta { color: #656d76; font-size: 0.9rem; }
</style>
</head>
<body>
<nav>
<div>
<?php if ($viewingDoc): ?>
<a href="md.php">&larr; Back to Directory</a>
<?php else: ?>
<strong>Markdown Directory</strong>
<?php endif; ?>
</div>
<div class="meta">Signed in as <strong><?= htmlspecialchars($user) ?></strong></div>
</nav>

<?php if (!$viewingDoc): ?>
<h1>Available Documents</h1>
<?php if (empty($files)): ?>
<p class="meta">No <code>.md</code> files found in <code>data/docs/</code>.</p>
<?php else: ?>
<table>
<thead>
<tr>
<th>Document</th>
<th>Last Modified</th>
<th>Size</th>
</tr>
</thead>
<tbody>
<?php foreach ($files as $f): $bn = basename($f); ?>
<tr>
<td><a href="?doc=<?= urlencode($bn) ?>"><?= htmlspecialchars($bn) ?></a></td>
<td class="meta"><?= date('Y-m-d H:i', filemtime($f)) ?></td>
<td class="meta"><?= number_format(filesize($f) / 1024, 1) ?> KB</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<?php else: ?>
<article id="viewer"></article>
<script id="md-source" type="text/plain"><?= htmlspecialchars($mdText, ENT_NOQUOTES) ?></script>
<script>
document.getElementById('viewer').innerHTML = marked.parse(document.getElementById('md-source').textContent);
</script>
<?php endif; ?>
</body>
</html>
