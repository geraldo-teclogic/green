<?php
/**
 * GREEN CONECTA - Roteador de rotas da API
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => '/' . trim($pattern, '/'),
            'handler' => $handler,
        ];
    }

    public function get(string $p, callable $h): void
    {
        $this->add('GET', $p, $h);
    }

    public function post(string $p, callable $h): void
    {
        $this->add('POST', $p, $h);
    }

    public function put(string $p, callable $h): void
    {
        $this->add('PUT', $p, $h);
    }

    public function delete(string $p, callable $h): void
    {
        $this->add('DELETE', $p, $h);
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();

        // Preflight CORS
        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = self::match($route['pattern'], $path);
            if ($params === null) {
                continue;
            }
            if ($route['method'] === $method) {
                call_user_func($route['handler'], $params);
                return;
            }
            $allowedMethods[] = $route['method'];
        }

        if ($allowedMethods !== []) {
            Response::fail('Metodo nao permitido para esta rota.', 405, ['allowed' => array_values(array_unique($allowedMethods))]);
        }

        Response::fail("Rota nao encontrada: {$method} {$path}", 404);
    }

    /**
     * Compara um padrao (ex: /noticias/{id}) com o caminho e extrai os parametros.
     *
     * @return array<string,string>|null
     */
    private static function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }
        return $params;
    }
}
