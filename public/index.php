<?php

/**
 * Inicia la sesión de la aplicación.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Genera el token CSRF de la sesión.
 */
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Detecta automáticamente la ruta base de la aplicación.
 *
 * Funciona tanto desde una subcarpeta de XAMPP como
 * cuando public/ es el directorio raíz del servidor.
 */
$scriptName = str_replace(
    '\\',
    '/',
    $_SERVER['SCRIPT_NAME'] ?? '/index.php'
);

$basePath = rtrim(dirname($scriptName), '/');

if ($basePath === '.' || $basePath === '/') {
    $basePath = '';
}

if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', $basePath);
}

/**
 * Obtiene la ruta solicitada sin parámetros de consulta.
 */
$requestPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

if (!is_string($requestPath) || $requestPath === '') {
    $requestPath = '/';
}

/**
 * Elimina la ruta base para que coincida con web.php.
 */
if ($basePath !== '') {
    if ($requestPath === $basePath) {
        $requestPath = '/';
    } elseif (str_starts_with($requestPath, $basePath . '/')) {
        $requestPath = substr(
            $requestPath,
            strlen($basePath)
        );
    }
}

/**
 * Normaliza la ruta principal.
 */
$requestPath = '/' . ltrim($requestPath, '/');

if ($requestPath === '') {
    $requestPath = '/';
}

/**
 * Inicializa el enrutador y registra las rutas.
 */
require_once __DIR__ . '/../core/router.php';

$router = new Router();

require_once __DIR__ . '/../routes/web.php';

/**
 * Despacha la solicitud al controlador correspondiente.
 */
$router->dispatch(
    strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    $requestPath
);