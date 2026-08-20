<?php
/**
 * Breakdex — PHP Built-in Server Router
 *
 * Usage: php -S localhost:8080 -t public public/router.php
 *
 * Routes clean URLs to index.php front controller.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = __DIR__ . $uri;

// Serve existing files directly (CSS, JS, images, etc.)
if (file_exists($path) && is_file($path)) {
    return false;
}

// If the request is for index.php directly, use query string route
if (basename($uri) === 'index.php') {
    // Route is already in $_GET['route'] from the query string
    require __DIR__ . '/../index.php';
    return;
}

// Clean URL routing: /moves → moves, /review → review
$route = ltrim($uri, '/');
if ($route === '' || $route === '/') {
    $route = '';
}
$_GET['route'] = $route;
$_REQUEST['route'] = $route;
require __DIR__ . '/../index.php';
