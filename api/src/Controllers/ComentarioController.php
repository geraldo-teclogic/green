<?php
/**
 * GREEN CONECTA - Comentarios das publicacoes
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Media;
use Green\Api\Support\Request;
use Green\Api\Support\Response;
use Green\Api\Support\Validator;

final class ComentarioController extends Controller
{
    /**
     * GET /noticias/{id}/comentarios
     */
    public function index(array $p): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) $p['id'];
        $this->existeNoticia($id);

        $tCom = Config::table('comentarios');
        $tFunc = Config::table('funcionarios');

        $rows = Database::all(
            "SELECT cm.id, cm.comentario, cm.created_at, cm.funcionario_id,
                    fu.nome, fu.foto
             FROM `$tCom` cm
             INNER JOIN `$tFunc` fu ON fu.id = cm.funcionario_id
             WHERE cm.noticia_id = ? AND cm.status = 'ativo'
             ORDER BY cm.created_at ASC, cm.id ASC",
            [$id]
        );

        $out = array_map(fn (array $r): array => [
            'id'         => (int) $r['id'],
            'comentario' => $r['comentario'],
            'created_at' => $r['created_at'],
            'data_formatada' => $r['created_at'] ? date('d/m/Y H:i', strtotime((string) $r['created_at'])) : null,
            'meu'        => ((int) $r['funcionario_id'] === (int) $f['id']),
            'funcionario' => [
                'id'     => (int) $r['funcionario_id'],
                'nome'   => $r['nome'],
                'avatar' => Media::avatarFromBlob($r['foto'] ?? null),
            ],
        ], $rows);

        Response::ok($out);
    }

    /**
     * POST /noticias/{id}/comentarios
     */
    public function store(array $p): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) $p['id'];

        $noticia = Database::one(
            "SELECT id, permitir_comentarios FROM `" . Config::table('noticias') . "`
             WHERE id = ? AND status = 'publicado' LIMIT 1",
            [$id]
        );
        if (!$noticia) {
            Response::fail('Publicacao nao encontrada.', 404);
        }
        if ((int) $noticia['permitir_comentarios'] !== 1) {
            Response::fail('Esta publicacao nao permite comentarios.', 403);
        }

        $in = Request::input();
        Validator::required($in, ['comentario' => 'comentario']);
        $texto = trim((string) $in['comentario']);
        Validator::maxLength($texto, 1000, 'comentario');

        $tCom = Config::table('comentarios');
        Database::run(
            "INSERT INTO `$tCom` (noticia_id, funcionario_id, comentario, status, created_at, updated_at)
             VALUES (?, ?, ?, 'ativo', NOW(), NOW())",
            [$id, (int) $f['id'], $texto]
        );
        $novoId = (int) Database::pdo()->lastInsertId();

        $row = Database::one(
            "SELECT cm.id, cm.comentario, cm.created_at, cm.funcionario_id, fu.nome, fu.foto
             FROM `$tCom` cm INNER JOIN `" . Config::table('funcionarios') . "` fu ON fu.id = cm.funcionario_id
             WHERE cm.id = ? LIMIT 1",
            [$novoId]
        );

        Response::ok([
            'id'         => (int) $row['id'],
            'comentario' => $row['comentario'],
            'created_at' => $row['created_at'],
            'data_formatada' => date('d/m/Y H:i', strtotime((string) $row['created_at'])),
            'meu'        => true,
            'funcionario' => [
                'id'     => (int) $row['funcionario_id'],
                'nome'   => $row['nome'],
                'avatar' => Media::avatarFromBlob($row['foto'] ?? null),
            ],
        ], 'Comentario publicado.');
    }

    /**
     * DELETE /comentarios/{id}
     * O funcionario pode excluir apenas o proprio comentario.
     */
    public function destroy(array $p): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) $p['id'];

        $com = Database::one(
            'SELECT id, funcionario_id FROM `' . Config::table('comentarios') . '` WHERE id = ? LIMIT 1',
            [$id]
        );
        if (!$com) {
            Response::fail('Comentario nao encontrado.', 404);
        }
        if ((int) $com['funcionario_id'] !== (int) $f['id']) {
            Response::fail('Voce so pode excluir seus proprios comentarios.', 403);
        }

        Database::run(
            "UPDATE `" . Config::table('comentarios') . "` SET status = 'excluido', updated_at = NOW() WHERE id = ?",
            [$id]
        );

        Response::ok(null, 'Comentario excluido.');
    }

    private function existeNoticia(int $id): void
    {
        $existe = Database::scalar(
            'SELECT id FROM `' . Config::table('noticias') . '` WHERE id = ? AND status = ? LIMIT 1',
            [$id, 'publicado']
        );
        if (!$existe) {
            Response::fail('Publicacao nao encontrada.', 404);
        }
    }
}
