<?php
/**
 * GREEN CONECTA - Bootstrap da API
 * Registra autoload, carrega configuracao e define o tratamento de erros.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Autoload PSR-4 simples: Green\Api\ -> src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'Green\\Api\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Green\Api\Support\Config;
use Green\Api\Support\Response;

Config::load(require __DIR__ . '/config/config.php');

date_default_timezone_set(Config::get('app.timezone', 'America/Sao_Paulo'));

// Converte erros PHP em excecoes para tratamento uniforme
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Tratamento global de excecoes -> JSON padronizado
set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[GreenConecta] %s em %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
    $debug = Config::get('app.debug', false);
    Response::fail(
        $debug ? $e->getMessage() : 'Erro interno do servidor.',
        500,
        $debug ? ['file' => $e->getFile(), 'line' => $e->getLine()] : null
    );
});
