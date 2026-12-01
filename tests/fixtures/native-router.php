<?php
// Test-only PHP development-server router. Never deploy publicly.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = realpath($_SERVER['DOCUMENT_ROOT']);
$file = is_string($path) ? realpath($root . $path) : false;
if (is_string($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}
require $root . '/index.php';
