<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Painel Administrativo
 * ----------------------------------------------------------------
 * Carrega a configuracao unica da API, define constantes do painel
 * e helpers basicos (escape, slug, flash).
 */

if (!defined('GREEN_ADMIN')) {
    define('GREEN_ADMIN', true);
}

// ---------------------------------------------------------------------
// Configuracao unica da API (fonte unica de verdade)
// ---------------------------------------------------------------------
$GREEN_CONFIG_FILE = realpath(__DIR__ . '/../../api/config/config.php');
if ($GREEN_CONFIG_FILE === false) {
    http_response_code(500);
    exit('Configuracao da API nao encontrada.');
}

/** @var array $GREEN */
$GREEN = require $GREEN_CONFIG_FILE;

// ---------------------------------------------------------------------
// Erros / fuso horario
// ---------------------------------------------------------------------
$__green_debug = !empty($GREEN['app']['debug']);
error_reporting(E_ALL);
ini_set('display_errors', $__green_debug ? '1' : '0');
date_default_timezone_set($GREEN['app']['timezone'] ?? 'America/Sao_Paulo');

// ---------------------------------------------------------------------
// Sessao (cookies httponly)
// ---------------------------------------------------------------------
function green_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // O servidor local do Windows pode nao ter acesso ao tmp compartilhado do XAMPP.
    if (PHP_SAPI === 'cli-server' && PHP_OS_FAMILY === 'Windows' && ini_get('session.save_handler') === 'files') {
        $dir = dirname(__DIR__, 2) . '/.local-sessions';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Não foi possível criar a pasta de sessões do gestor local.');
        }
        session_save_path($dir);
    }
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/', '', $secure, true);
    }
    session_name('GREENADMSESS');
    if (!session_start()) {
        http_response_code(503);
        exit('Não foi possível iniciar a sessão do gestor. Contate o administrador.');
    }
}
green_session_start();

// ---------------------------------------------------------------------
// URL base do painel
// ---------------------------------------------------------------------
if (!defined('APP_URL')) {
    $__scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    $__host   = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8099';
    $__base   = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    if ($__base === '/' || $__base === '.' || $__base === '\\') {
        $__base = '';
    }
    define('APP_URL', rtrim($__scheme . '://' . $__host . $__base, '/'));
}

define('APP_NAME', (string) ($GREEN['app']['name'] ?? 'Green Conecta'));

// Diretorio fisico de uploads (compartilhado com a API)
$__upload_dir = realpath(__DIR__ . '/../../api/uploads');
define('UPLOAD_DIR', $__upload_dir !== false ? $__upload_dir : (__DIR__ . '/../../api/uploads'));

// URL publica usada para exibir arquivos ja enviados (servidos por media.php)
define('UPLOAD_URL', APP_URL . '/media.php?f=');

define('MAX_UPLOAD_SIZE', (int) ($GREEN['uploads']['max_size'] ?? 8388608));
define('MAX_VIDEO_UPLOAD_SIZE', (int) ($GREEN['uploads']['max_video_size'] ?? 32 * 1048576));
define('ITENS_POR_PAGINA', 10);

// ---------------------------------------------------------------------
// Acesso a configuracao (notacao por ponto)
// ---------------------------------------------------------------------
function cfg(string $path, mixed $default = null): mixed
{
    global $GREEN;
    $current = $GREEN;
    foreach (explode('.', $path) as $part) {
        if (!is_array($current) || !array_key_exists($part, $current)) {
            return $default;
        }
        $current = $current[$part];
    }
    return $current;
}

function table(string $key): string
{
    return (string) cfg('tables.' . $key, $key);
}

// ---------------------------------------------------------------------
// Helpers basicos
// ---------------------------------------------------------------------
function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function e(mixed $value): string
{
    return h($value);
}

function slugify(string $text): string
{
    $map = [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a', 'å' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ý' => 'y',
        'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a', 'Å' => 'a',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'Ç' => 'c', 'Ñ' => 'n', 'Ý' => 'y',
    ];
    $text = strtr(trim($text), $map);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($f) ? $f : [];
}
