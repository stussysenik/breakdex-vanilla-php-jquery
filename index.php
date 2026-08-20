<?php
/**
 * Breakdex — Front Controller
 *
 * Single entry point for all requests. Dispatches to handlers based on
 * the `route` query parameter. No framework, no router library.
 *
 * @package Breakdex */

// Error handling — show errors in dev, log in production
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// CORS headers for API access
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if (inCLI()) {
    // Running in CLI — skip HTTP-specific logic
} elseif (getSERVER('REQUEST_METHOD') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Load database
require_once __DIR__ . '/lib/db.php';

/**
 * Check if running in CLI mode. */
function inCLI(): bool {
    return php_sapi_name() === 'cli';
}

/**
 * Safely get a $_SERVER value. */
function getSERVER(string $key, $default = null) {
    return $_SERVER[$key] ?? $default;
}

// Parse route
$route = $_GET['route'] ?? '';
$action = $_GET['action'] ?? '';
$method = getSERVER('REQUEST_METHOD', 'GET');

/**
 * Send JSON response and exit.
 *
 * @param bool  $ok    Success flag.
 * @param mixed $data  Response data.
 * @param array $error Error details (code, message).
 * @param int   $code  HTTP status code. */
function respond(bool $ok, $data = null, ?array $error = null, int $code = 200): void {
    http_response_code($code);
    echo json_encode([
        'ok'    => $ok,
        'data'  => $data,
        'error' => $error,
    ]);
    exit;
}

/**
 * Send an error response.
 *
 * @param string $code    Error code (e.g. "NOT_FOUND").
 * @param string $message Human-readable message.
 * @param int    $http    HTTP status code. */
function respond_error(string $code, string $message, int $http = 400): void {
    respond(false, null, ['code' => $code, 'message' => $message], $http);
}

/**
 * Get JSON body from POST/PUT requests.
 *
 * @return array Decoded body or $_POST fallback. */
function get_body(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

/**
 * Generate a UUID v4.
 *
 * @return string UUID. */
function uuid(): string {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        random_int(0, 0xffff), random_int(0, 0xffff),
        random_int(0, 0xffff),
        random_int(0, 0x0fff) | 0x4000,
        random_int(0, 0x3fff) | 0x8000,
        random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
    );
}

// Route dispatch — only in HTTP mode
if (inCLI()) {
    // In CLI mode, just load the libraries. Don't dispatch.
    // Tests and scripts can use db(), uuid(), etc.
} else {
    dispatch_route($route, $action, $method);
}

/**
 * Dispatch a route to its handler.
 *
 * @param string $route  Route name.
 * @param string $action Action name.
 * @param string $method HTTP method. */
function dispatch_route(string $route, string $action, string $method): void {
    switch ($route) {
        case 'moves':
            require_once __DIR__ . '/api/moves.php';
            handle_moves($action, $method);
            break;

        case 'combos':
            require_once __DIR__ . '/api/combos.php';
            handle_combos($action, $method);
            break;

        case 'sets':
            require_once __DIR__ . '/api/sets.php';
            handle_sets($action, $method);
            break;

        case 'categories':
            require_once __DIR__ . '/api/categories.php';
            handle_categories($action, $method);
            break;

        case 'review':
            require_once __DIR__ . '/api/review.php';
            handle_review($action, $method);
            break;

        case 'sync':
            require_once __DIR__ . '/api/sync.php';
            handle_sync($action, $method);
            break;

        case 'stats':
            require_once __DIR__ . '/api/stats.php';
            handle_stats($action, $method);
            break;

        case '':
            // Health check / info
            $db_ok = false;
            try {
                $db_ok = (int) db()->query('SELECT 1')->fetchColumn() === 1;
            } catch (Throwable $e) {
                $db_ok = false;
            }
            respond(true, [
                'name' => 'Breakdex API',
                'version' => '0.1.0',
                'db_ok' => $db_ok,
            ]);
            break;

        default:
            respond_error('NOT_FOUND', "No handler for route: {$route}", 404);
    }
}
