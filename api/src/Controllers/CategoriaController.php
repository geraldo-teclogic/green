<?php
/**
 * GREEN CONECTA - Categorias
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Response;

final class CategoriaController extends Controller
{
    /**
     * GET /categorias
     */
    public function index(): void
    {
        Auth::requireFuncionario();

        $tCat = Config::table('categorias');
        $tNot = Config::table('noticias');

        $rows = Database::all(
            "SELECT c.id, c.nome, c.slug, c.descricao, c.icone, c.cor, c.ordem,
                    (SELECT COUNT(*) FROM `$tNot` n
                      WHERE n.categoria_id = c.id
                        AND n.status = 'publicado'
                        AND (n.data_publicacao IS NULL OR n.data_publicacao <= NOW())
                        AND (n.data_expiracao IS NULL OR n.data_expiracao >= NOW())) AS total
             FROM `$tCat` c
             WHERE c.status = 1
             ORDER BY c.ordem ASC, c.nome ASC"
        );

        $out = array_map(static fn (array $r): array => [
            'id'        => (int) $r['id'],
            'nome'      => $r['nome'],
            'slug'      => $r['slug'],
            'descricao' => $r['descricao'],
            'icone'     => $r['icone'],
            'cor'       => $r['cor'],
            'total'     => (int) $r['total'],
        ], $rows);

        Response::ok($out);
    }
}
