<?php
/**
 * GREEN CONECTA - Autenticacao por token (funcionarios do app)
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Auth
{
    private static bool $resolved = false;
    private static ?array $funcionario = null;
    private static ?string $token = null;

    /**
     * Funcionario autenticado na requisicao atual (ou null).
     */
    public static function funcionario(): ?array
    {
        if (self::$resolved) {
            return self::$funcionario;
        }
        self::$resolved = true;

        $token = Request::bearer();
        if (!$token) {
            return null;
        }
        self::$token = $token;

        $hash = hash('sha256', $token);
        $tTokens = Config::table('tokens');
        $tFunc = Config::table('funcionarios');

        $row = Database::one(
            "SELECT f.id, f.nome, f.matricula, f.datanasc, t.expira_em, t.revogado
             FROM `$tTokens` t
             INNER JOIN `$tFunc` f ON f.id = t.funcionario_id
             WHERE t.token_hash = ? LIMIT 1",
            [$hash]
        );

        if (!$row || (int) $row['revogado'] === 1) {
            return null;
        }
        if (strtotime((string) $row['expira_em']) < time()) {
            return null;
        }

        self::$funcionario = $row;
        return self::$funcionario;
    }

    /**
     * Exige funcionario autenticado ou aborta com 401.
     */
    public static function requireFuncionario(): array
    {
        $f = self::funcionario();
        if ($f === null) {
            Response::fail('Sessao expirada ou nao autenticada.', 401);
        }
        return $f;
    }

    public static function token(): ?string
    {
        return self::$token;
    }

    /**
     * Gera e persiste um novo token para o funcionario. Retorna o token cru.
     */
    public static function issueToken(int $funcionarioId, array $meta = []): string
    {
        $ttl = (int) Config::get('auth.token_ttl_hours', 720);
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        Database::run(
            'INSERT INTO `' . Config::table('tokens') . '`
             (funcionario_id, token_hash, dispositivo, plataforma, expira_em, revogado, created_at)
             VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), 0, NOW())',
            [
                $funcionarioId,
                $hash,
                $meta['dispositivo'] ?? null,
                $meta['plataforma'] ?? null,
                $ttl,
            ]
        );

        return $token;
    }

    /**
     * Revoga o token da requisicao atual.
     */
    public static function revokeCurrent(): void
    {
        $token = Request::bearer();
        if (!$token) {
            return;
        }
        Database::run(
            'UPDATE `' . Config::table('tokens') . '` SET revogado = 1 WHERE token_hash = ?',
            [hash('sha256', $token)]
        );
    }
}
