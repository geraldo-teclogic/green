<?php
/**
 * GREEN CONECTA - Autenticacao (login, logout, me)
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Request;
use Green\Api\Support\Response;
use Green\Api\Support\Validator;

final class AuthController extends Controller
{
    /**
     * POST /auth/login
     * Corpo: { matricula, dispositivo?, plataforma? }
     * A autenticacao e feita somente pela matricula do funcionario.
     */
    public function login(): void
    {
        $in = Request::input();
        Validator::required($in, ['matricula' => 'matricula']);

        $ident = (string) $in['matricula'];
        $tFunc = Config::table('funcionarios');

        // Busca por matricula; se nao encontrar e for numerico, tenta por id
        $func = Database::one(
            "SELECT id, nome, matricula, datanasc, foto FROM `$tFunc` WHERE matricula = ? LIMIT 1",
            [$ident]
        );
        if (!$func && ctype_digit($ident)) {
            $func = Database::one(
                "SELECT id, nome, matricula, datanasc, foto FROM `$tFunc` WHERE id = ? LIMIT 1",
                [(int) $ident]
            );
        }

        if (!$func) {
            $this->logLogin('app', $ident, false);
            Response::fail('Matricula nao encontrada.', 401);
        }

        // Sucesso
        $token = Auth::issueToken((int) $func['id'], [
            'dispositivo' => (string) Request::input('dispositivo', (string) Request::userAgent()),
            'plataforma'  => (string) Request::input('plataforma', ''),
        ]);

        $this->logLogin('app', $ident, true);

        Response::ok([
            'token'       => $token,
            'expira_em'   => date('c', time() + ((int) Config::get('auth.token_ttl_hours', 720) * 3600)),
            'funcionario' => $this->formatFuncionario($func),
        ], 'Login realizado com sucesso.');
    }

    /**
     * POST /auth/logout
     */
    public function logout(): void
    {
        Auth::revokeCurrent();
        Response::ok(null, 'Sessao encerrada.');
    }

    /**
     * GET /auth/me
     */
    public function me(): void
    {
        $f = Auth::requireFuncionario();
        $full = $this->carregarFuncionario((int) $f['id']);

        $tNoticias = Config::table('noticias');
        $curtidas = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('likes') . '` WHERE funcionario_id = ?',
            [(int) $f['id']]
        );
        $comentarios = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('comentarios') . "` WHERE funcionario_id = ? AND status = 'ativo'",
            [(int) $f['id']]
        );

        Response::ok([
            'funcionario' => $this->formatFuncionario($full ?? $f),
            'estatisticas' => [
                'curtidas'    => $curtidas,
                'comentarios' => $comentarios,
            ],
        ]);
    }
}
