<?php
/**
 * GREEN CONECTA - Respostas JSON padronizadas
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Response
{
    /**
     * Emite os cabecalhos de CORS.
     */
    public static function cors(): void
    {
        $origins = Config::get('app.cors_origins', ['*']);
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array('*', $origins, true)) {
            header('Access-Control-Allow-Origin: *');
        } elseif ($origin !== '' && in_array($origin, $origins, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
    }

    public static function json(mixed $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Resposta de sucesso.
     */
    public static function ok(mixed $data = null, string $message = 'OK', ?array $meta = null): never
    {
        $out = ['success' => true, 'message' => $message, 'data' => $data];
        if ($meta !== null) {
            $out['meta'] = $meta;
        }
        self::json($out);
    }

    /**
     * Resposta de erro.
     */
    public static function fail(string $message, int $status = 400, mixed $errors = null): never
    {
        $out = ['success' => false, 'message' => $message];
        if ($errors !== null) {
            $out['errors'] = $errors;
        }
        self::json($out, $status);
    }
}
