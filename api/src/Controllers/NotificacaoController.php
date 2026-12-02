<?php
/**
 * GREEN CONECTA - Notificacoes do app
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Response;

final class NotificacaoController extends Controller
{
    /**
     * GET /notificacoes
     */
    public function index(): void
    {
        $f = Auth::requireFuncionario();
        $t = Config::table('notificacoes');

        $rows = Database::all(
            "SELECT id, noticia_id, titulo, mensagem, tipo, lida, created_at
             FROM `$t` WHERE funcionario_id = ? ORDER BY created_at DESC, id DESC LIMIT 100",
            [(int) $f['id']]
        );

        $out = array_map(static fn (array $r): array => [
            'id'         => (int) $r['id'],
            'noticia_id' => $r['noticia_id'] !== null ? (int) $r['noticia_id'] : null,
            'titulo'     => $r['titulo'],
            'mensagem'   => $r['mensagem'],
            'tipo'       => $r['tipo'],
            'lida'       => (bool) $r['lida'],
            'created_at' => $r['created_at'],
            'data_formatada' => $r['created_at'] ? date('d/m/Y H:i', strtotime((string) $r['created_at'])) : null,
        ], $rows);

        $naoLidas = count(array_filter($out, static fn (array $n): bool => !$n['lida']));

        Response::ok($out, 'OK', ['nao_lidas' => $naoLidas]);
    }

    /**
     * POST /notificacoes/{id}/lida
     */
    public function marcarLida(array $p): void
    {
        $f = Auth::requireFuncionario();
        Database::run(
            'UPDATE `' . Config::table('notificacoes') . '` SET lida = 1 WHERE id = ? AND funcionario_id = ?',
            [(int) $p['id'], (int) $f['id']]
        );
        Response::ok(null, 'Notificacao marcada como lida.');
    }

    /**
     * POST /notificacoes/marcar-todas
     */
    public function marcarTodas(): void
    {
        $f = Auth::requireFuncionario();
        Database::run(
            'UPDATE `' . Config::table('notificacoes') . '` SET lida = 1 WHERE funcionario_id = ?',
            [(int) $f['id']]
        );
        Response::ok(null, 'Todas as notificacoes foram marcadas como lidas.');
    }
}
