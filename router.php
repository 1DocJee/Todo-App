<?php
// Sends /api/ requests to the API; everything else is a file in /public
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (strpos($path, '/api/') === 0) {
    require __DIR__ . '/api.php';
    return true;
}
return false;
