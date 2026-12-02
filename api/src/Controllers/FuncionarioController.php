<?php
/**
 * GREEN CONECTA - Funcionario autenticado
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Response;

final class FuncionarioController extends Controller
{
    /**
     * GET /funcionario/perfil
     */
    public function perfil(): void
    {
        $f = Auth::requireFuncionario();
        $full = $this->carregarFuncionario((int) $f['id']);

        $curtidas = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('likes') . '` WHERE funcionario_id = ?',
            [(int) $f['id']]
        );
        $comentarios = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('comentarios') . "` WHERE funcionario_id = ? AND status = 'ativo'",
            [(int) $f['id']]
        );
        $notificacoesNaoLidas = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('notificacoes') . '` WHERE funcionario_id = ? AND lida = 0',
            [(int) $f['id']]
        );

        Response::ok([
            'funcionario' => $this->formatFuncionario($full ?? $f),
            'estatisticas' => [
                'curtidas'             => $curtidas,
                'comentarios'          => $comentarios,
                'notificacoes_nao_lidas' => $notificacoesNaoLidas,
            ],
        ]);
    }
}
