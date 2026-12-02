<?php
/**
 * GREEN CONECTA - Acesso a configuracao (notacao por ponto)
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Config
{
    private static array $items = [];

    public static function load(array $items): void
    {
        self::$items = $items;
    }

    /**
     * Retorna um valor por caminho de ponto, ex: Config::get('db.host').
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $current = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($current) || !array_key_exists($part, $current)) {
                return $default;
            }
            $current = $current[$part];
        }
        return $current;
    }

    /**
     * Retorna o nome fisico de uma tabela, ex: Config::table('noticias').
     */
    public static function table(string $key): string
    {
        return (string) self::get("tables.$key", $key);
    }
}
