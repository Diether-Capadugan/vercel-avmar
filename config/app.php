<?php
// config/app.php — App-wide constants.

// Vercel serves this project at the domain root, so BASE_URL defaults to ''.
// Set APP_BASE_URL only if the application is hosted inside a subfolder.
$baseUrl = getenv('APP_BASE_URL');
define('BASE_URL', $baseUrl !== false ? rtrim($baseUrl, '/') : '');
