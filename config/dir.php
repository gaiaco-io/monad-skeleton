<?php

/**
 * Directory paths configuration
 * Resolves paths relative to project root if they start with /
 */
$project_root = dirname(__DIR__);

// Same helper as the other config/*.php files. config/bootstrap.php loads .env with
// Dotenv::createImmutable(), which fills $_ENV/$_SERVER but never calls putenv(), so a bare
// getenv() would ignore any *_DIR set in .env.
$env = static function (string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return is_string($value) ? trim($value) : $value;
};

$resolvePath = function ($path) use ($project_root) {
    if (empty($path)) {
        return null;
    }
    
    // If path starts with / but doesn't exist as absolute, treat as relative to project root
    if ($path[0] === '/' && !is_dir($path)) {
        return rtrim($project_root . $path, '/') . '/';
    }
    
    // If relative path, resolve from project root
    if ($path[0] !== '/') {
        return rtrim($project_root . '/' . $path, '/') . '/';
    }
    
    // Absolute path that exists
    return rtrim($path, '/') . '/';
};

$PATH = [
    'css' => $resolvePath($env('CSS_DIR', 'public/assets/css/')),
    'js' => $resolvePath($env('JS_DIR', 'public/assets/js/')),
    'img' => $resolvePath($env('IMG_DIR', 'public/assets/img/')),
    'view' => $resolvePath($env('VIEW_DIR', 'app/views/')),
    'cache' => $resolvePath($env('CACHE_DIR', 'storage/cache/')),
    'upload' => $resolvePath($env('UPLOAD_DIR', 'storage/userfiles/')),
    'error_log' => $resolvePath($env('ERROR_LOG_DIR', 'storage/logs/error/')),
    'event_log' => $resolvePath($env('EVENT_LOG_DIR', 'storage/logs/event/'))
];

if (!defined('PATH')) {
    define('PATH', $PATH);
}
