<?php
/**
 * GREEN CONECTA - Validacao simples de entrada
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Validator
{
    /**
     * Garante que os campos informados existem e nao estao vazios.
     * Aborta com 422 em caso de falha.
     */
    public static function required(array $data, array $fields): void
    {
        $errors = [];
        foreach ($fields as $field => $label) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $errors[$field] = "O campo {$label} e obrigatorio.";
            }
        }
        if ($errors !== []) {
            Response::fail('Dados invalidos.', 422, $errors);
        }
    }

    public static function maxLength(string $value, int $max, string $label): void
    {
        if (mb_strlen($value) > $max) {
            Response::fail("O campo {$label} deve ter no maximo {$max} caracteres.", 422);
        }
    }

    public static function email(string $value, string $label = 'e-mail'): void
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            Response::fail("Informe um {$label} valido.", 422);
        }
    }

    public static function inList(string $value, array $allowed, string $label): void
    {
        if (!in_array($value, $allowed, true)) {
            Response::fail("Valor invalido para {$label}.", 422, ['allowed' => $allowed]);
        }
    }
}
