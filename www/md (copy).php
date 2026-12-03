<?php
$user = $_SERVER['REMOTE_USER'] ?? '';
if ($user === '') {
    http_response_code(401);
    exit('Authentication required.');
}

$docsDir = realpath('/home/rkey/data/docs');
$requested = $_GET['doc'] ?? 'reference.md';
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
$files = glob($docsDir . '/*.md') ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($safeName) ?> — Markdown Viewer</title>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<style>
body { font-family: system-ui, sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; line-height: 1.6; }
pre { background: #f4f4f6; padding: 1rem; overflow-x: auto; border-radius: 6px; }
code { font-family: ui-monospace, monospace; }
table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
th, td { border: 1px solid #d0d7de; padding: 0.5rem 0.75rem; text-align: left; }
nav { margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e5e7eb; }
</style>
</head>
<body>
<nav>
<strong>Signed in as:</strong> <?= htmlspecialchars($user) ?> |
<strong>Docs:</strong>
<?php foreach ($files as $f): $bn = basename($f); ?>
<a href="?doc=<?= urlencode($bn) ?>"><?= htmlspecialchars($bn) ?></a>
<?php endforeach; ?>
</nav>
<article id="viewer"></article>
<script id="md-source" type="text/plain"><?= htmlspecialchars($mdText, ENT_NOQUOTES) ?></script>
<script>
document.getElementById('viewer').innerHTML = marked.parse(document.getElementById('md-source').textContent);
</script>
</body>
</html>
