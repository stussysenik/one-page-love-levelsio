<?php
/**
 * Valoric — Front Controller / Router
 * Routes requests to page templates and API endpoints.
 * Run with: php -S localhost:8000 index.php
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$method = $_SERVER['REQUEST_METHOD'];

// --- Static asset passthrough (css, js, images) ---
if (preg_match('#^/(css|js|assets|images)/(.*)$#', $uri, $m)) {
    $file = __DIR__ . '/public/' . $m[1] . '/' . $m[2];
    if (file_exists($file) && is_file($file)) {
        serve_static($file);
        exit;
    }
    http_response_code(404);
    exit('Not found');
}

// --- API routes ---
if (preg_match('#^/(api|auth)/(.*)$#', $uri)) {
    route_api($uri, $method);
    exit;
}

// --- Page routes ---
route_page($uri, $method);

// ============================================================
// Router
// ============================================================

function route_page(string $uri, string $method): void {
    $uri = rtrim($uri, '/') ?: '/';

    switch ($uri) {
        case '/':
            render('landing');
            exit;
        case '/login':
            render('login');
            exit;
        case '/register':
            render('register');
            exit;
        case '/forgot-password':
            render('forgot-password');
            exit;
        case '/tool':
            render('tool');
            exit;
        case '/dashboard':
            render('dashboard');
            exit;
        case '/settings':
            render('settings');
            exit;
        case '/privacy':
            render('legal', ['page' => 'privacy']);
            exit;
        case '/terms':
            render('legal', ['page' => 'terms']);
            exit;
        case '/logout':
            logout();
            redirect('/');
            exit;
        default:
            // Showcase route: /show/<slug>
            if (preg_match('#^/show/(.+)$#', $uri, $m)) {
                $_GET['slug'] = $m[1];
                require __DIR__ . '/api/showcase.php';
                exit;
            }
            http_response_code(404);
            render('404');
            exit;
    }
}

function route_api(string $uri, string $method): void {
    $uri = rtrim($uri, '/');

    // Map URI → handler file.
    $map = [
        'POST:/api/generate'   => 'api/generate.php',
        'POST:/api/llm-complete' => 'api/llm-complete.php',
        'POST:/api/deploy'     => 'api/deploy.php',
        'POST:/api/register'   => 'api/register.php',
        'POST:/api/login'      => 'api/login.php',
        'POST:/api/forgot-password' => 'api/forgot-password.php',
        'GET:/api/showcase'    => 'api/showcase.php',  // ?slug=
        'GET:/api/me'          => 'api/me.php',
        'GET:/api/usage'       => 'api/usage.php',
    ];

    $key = strtoupper($method) . ':' . $uri;
    if (isset($map[$key])) {
        require __DIR__ . '/' . $map[$key];
        exit;
    }

    // htmx partial endpoints.
    if (str_starts_with($uri, '/partial/')) {
        $partial = substr($uri, strlen('/partial/'));
        $file = __DIR__ . '/partials/' . preg_replace('/[^a-z0-9-]/', '', $partial) . '.php';
        if (file_exists($file)) {
            require $file;
            exit;
        }
    }

    json_response(['error' => 'Not found'], 404);
}

// ============================================================
// Rendering
// ============================================================

function render(string $template, array $vars = []): void {
    $templateFile = __DIR__ . '/templates/' . $template . '.php';
    if (!file_exists($templateFile)) {
        http_response_code(500);
        echo "Template not found: {$template}";
        return;
    }
    // Render the template into $content, then wrap with the layout shell.
    $render = function (string $__file, array $__vars): string {
        extract($__vars, EXTR_SKIP);
        ob_start();
        require $__file;
        return ob_get_clean();
    };
    $content = $render($templateFile, $vars);
    // Layout gets $content plus any top-level vars (pageTitle, bodyClasses, etc.).
    $layoutFile = __DIR__ . '/templates/layout.php';
    extract($vars, EXTR_SKIP);
    require $layoutFile;
}

function serve_static(string $file): void {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $types = [
        'css' => 'text/css; charset=utf-8',
        'js'  => 'application/javascript; charset=utf-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff2' => 'font/woff2',
    ];
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=3600');
    readfile($file);
}
