<?php
declare(strict_types=1);

// Read authenticated NetLink ID from CAS (or optional ?name= fallback)
$loggedInUser = $_SERVER['REMOTE_USER'] ?? $_GET['name'] ?? 'UVic';
$name = htmlspecialchars((string) $loggedInUser, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$serverTime = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>UVic Protected Portal</title>
</head>
<body style="font-family: sans-serif; margin: 2rem;">
  <h1>Hello, <?= $name ?>!</h1>
  <p>You are signed in with a verified UVic NetLink ID.</p>
  <p><strong>Server Time:</strong> <?= $serverTime ?></p>
</body>
</html>
