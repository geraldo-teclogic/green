<?php
/**
 * GREEN CONECTA - Controller base (helpers compartilhados)
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Media;
use Green\Api\Support\Request;

abstract class Controller
{
    /**
     * Formata um registro de gestor_funcionarios para resposta da API.
     */
    protected function formatFuncionario(array $row, bool $withAvatar = true): array
    {
        return [
            'id'              => (int) $row['id'],
            'nome'            => $row['nome'] ?? null,
            'matricula'       => $row['matricula'] ?? null,
            'data_nascimento' => $row['datanasc'] ?? null,
            'avatar'          => $withAvatar ? Media::avatarFromBlob($row['foto'] ?? null) : null,
        ];
    }

    /**
     * Carrega o funcionario completo (incluindo foto) pelo id.
     */
    protected function carregarFuncionario(int $id): ?array
    {
        $t = Config::table('funcionarios');
        return Database::one(
            "SELECT id, nome, matricula, datanasc, foto FROM `$t` WHERE id = ? LIMIT 1",
            [$id]
        );
    }

    /**
     * Diretorio de uploads exposto como URL publica.
     */
    protected function uploadsUrl(): string
    {
        return Request::baseUrl() . '/uploads';
    }

    /**
     * Le parametros de paginacao normalizados.
     *
     * @return array{page:int, per:int, offset:int}
     */
    protected function paginacao(int $defaultPer = 10, int $maxPer = 50): array
    {
        $page = max(1, (int) Request::input('page', 1));
        $per = (int) Request::input('per_page', $defaultPer);
        $per = min($maxPer, max(1, $per));
        return ['page' => $page, 'per' => $per, 'offset' => ($page - 1) * $per];
    }

    /**
     * Registra tentativa de login para auditoria.
     */
    protected function logLogin(string $origem, string $identificador, bool $sucesso): void
    {
        try {
            Database::run(
                'INSERT INTO `' . Config::table('login_log') . '` (origem, identificador, ip, sucesso, created_at)
                 VALUES (?, ?, ?, ?, NOW())',
                [$origem, $identificador, Request::ip(), $sucesso ? 1 : 0]
            );
        } catch (\Throwable) {
            // auditoria nao deve interromper o fluxo
        }
    }
}
