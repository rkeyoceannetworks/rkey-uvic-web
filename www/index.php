<?php
$user = $_SERVER['REMOTE_USER'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>rkey — UVic Workspace</title>
<style>
body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; color: #1f2328; line-height: 1.6; }
.top-bar { display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; color: #656d76; padding-bottom: 0.75rem; margin-bottom: 1.5rem; border-bottom: 1px solid #d0d7de; }
.top-bar a { color: #0969da; text-decoration: none; font-weight: 500; }
.top-bar a:hover { text-decoration: underline; }
h1 { margin-top: 0; }
ul { list-style: none; padding: 0; }
li { margin: 0.75rem 0; padding: 0.9rem 1rem; border: 1px solid #d0d7de; border-radius: 6px; }
li > a { color: #0969da; font-weight: 600; text-decoration: none; }
li > a:hover { text-decoration: underline; }
.desc { color: #656d76; font-size: 0.9rem; margin-top: 0.25rem; }
</style>
</head>
<body>
<div class="top-bar">
<span>Signed in as <strong><?= htmlspecialchars($user) ?></strong></span>
<a href="https://www.uvic.ca/cas/logout">Log out</a>
</div>

<h1>Workspace</h1>

<ul>
<li>
<a href="cloudloop/">Satellite Fleet Dashboard</a>
<div class="desc">Live telemetry and decoded payloads from Ground Control Cloudloop.</div>
</li>
<li>
<a href="md.php">Documentation &amp; Notes</a>
<div class="desc">Browse and read Markdown files stored in <code>data/docs/</code>.</div>
</li>
<li>
<a href="hello.php">PHP Test Page</a>
<div class="desc">Basic server and PHP environment check.</div>
</li>
</ul>
</body>
</html>
