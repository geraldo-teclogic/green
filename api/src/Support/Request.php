<?php
/**
 * GREEN CONECTA - Camada de acesso a requisicao HTTP
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Request
{
    private static ?array $jsonCache = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Caminho da requisicao relativo a raiz da API (ex: /noticias/12).
     */
    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH) ?: '/';

        $base = self::basePath();

        if ($base !== '' && $base !== '/' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }

        $uri = '/' . ltrim($uri, '/');
        $uri = rtrim($uri, '/');

        return $uri === '' ? '/' : $uri;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Corpo JSON da requisicao (decodificado).
     */
    public static function json(): array
    {
        if (self::$jsonCache !== null) {
            return self::$jsonCache;
        }
        $raw = file_get_contents('php://input');
        $data = $raw ? json_decode($raw, true) : null;
        self::$jsonCache = is_array($data) ? $data : [];
        return self::$jsonCache;
    }

    /**
     * Valor unificado de entrada (query + corpo JSON + POST).
     */
    public static function input(?string $key = null, mixed $default = null): mixed
    {
        $all = array_merge($_GET, self::json(), $_POST);
        if ($key === null) {
            return $all;
        }
        $value = $all[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public static function bearer(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        if (preg_match('/Bearer\s+(.+)$/i', (string) $header, $m)) {
            return trim($m[1]);
        }
        // Fallback via query string (util para testes/stream)
        $token = $_GET['access_token'] ?? null;
        return $token ? (string) $token : null;
    }

    public static function ip(): ?string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
    }

    public static function userAgent(): ?string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? null;
    }

    /**
     * URL base publica da API (ex: https://host/green/api).
     */
    public static function baseUrl(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . self::basePath();
    }

    private static function basePath(): string
    {
        // SCRIPT_NAME é um caminho de URL; dirname() usaria o separador do Windows na raiz.
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $slash = strrpos($script, '/');
        return $slash === false ? '' : substr($script, 0, $slash);
    }
}
