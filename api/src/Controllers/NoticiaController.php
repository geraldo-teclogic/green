<?php
/**
 * GREEN CONECTA - Noticias / feed
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Media;
use Green\Api\Support\Request;
use Green\Api\Support\Response;

final class NoticiaController extends Controller
{
    /**
     * GET /noticias
     * Filtros: categoria_id | categoria (slug) | destaque | busca | page | per_page
     */
    public function index(): void
    {
        $f = Auth::requireFuncionario();
        $fid = (int) $f['id'];

        $tNot = Config::table('noticias');
        $tCat = Config::table('categorias');
        $tAdm = Config::table('admins');

        $where = [
            "n.status = 'publicado'",
            '(n.data_publicacao IS NULL OR n.data_publicacao <= NOW())',
            '(n.data_expiracao IS NULL OR n.data_expiracao >= NOW())',
        ];
        $params = ['fid' => $fid];

        if (($cid = Request::input('categoria_id')) !== null && $cid !== '') {
            $where[] = 'n.categoria_id = :cid';
            $params['cid'] = (int) $cid;
        } elseif (($slug = Request::input('categoria')) !== null && $slug !== '') {
            $where[] = 'c.slug = :slug';
            $params['slug'] = (string) $slug;
        }

        if ((string) Request::input('destaque', '') === '1') {
            $where[] = 'n.destaque = 1';
        }

        if (($q = Request::input('busca')) !== null && $q !== '') {
            $where[] = '(n.titulo LIKE :q1 OR n.resumo LIKE :q2 OR n.conteudo LIKE :q3)';
            $params['q1'] = "%{$q}%";
            $params['q2'] = "%{$q}%";
            $params['q3'] = "%{$q}%";
        }

        $whereSql = implode(' AND ', $where);
        ['page' => $page, 'per' => $per, 'offset' => $offset] = $this->paginacao();

        // A contagem nao usa o parametro :fid (exclusivo do EXISTS de curtida)
        $countParams = $params;
        unset($countParams['fid']);
        $total = (int) Database::scalar(
            "SELECT COUNT(*) FROM `$tNot` n LEFT JOIN `$tCat` c ON c.id = n.categoria_id WHERE $whereSql",
            $countParams
        );

        $sql = "SELECT n.id, n.titulo, n.resumo, n.conteudo, n.imagem_capa, n.destaque,
                       n.permitir_like, n.permitir_comentarios, n.data_publicacao, n.visualizacoes,
                       c.id AS categoria_id, c.nome AS categoria_nome, c.cor AS categoria_cor, c.icone AS categoria_icone,
                       COALESCE(NULLIF(n.setor, ''), a.setor) AS setor, a.nome AS autor_nome,
                       (SELECT COUNT(*) FROM `" . Config::table('likes') . "` l WHERE l.noticia_id = n.id) AS total_likes,
                       (SELECT COUNT(*) FROM `" . Config::table('comentarios') . "` cm
                         WHERE cm.noticia_id = n.id AND cm.status = 'ativo') AS total_comentarios,
                       EXISTS(SELECT 1 FROM `" . Config::table('likes') . "` l2
                              WHERE l2.noticia_id = n.id AND l2.funcionario_id = :fid) AS curtido
                FROM `$tNot` n
                LEFT JOIN `$tCat` c ON c.id = n.categoria_id
                LEFT JOIN `$tAdm` a ON a.id = n.autor_id
                WHERE $whereSql
                ORDER BY n.destaque DESC, n.data_publicacao DESC, n.id DESC
                LIMIT {$per} OFFSET {$offset}";

        $rows = Database::all($sql, $params);

        $out = array_map(fn (array $r): array => $this->formatNoticia($r), $rows);

        Response::ok($out, 'OK', [
            'page'        => $page,
            'per_page'    => $per,
            'total'       => $total,
            'total_pages' => (int) ceil($total / $per),
        ]);
    }

    /**
     * GET /noticias/{id}
     */
    public function show(array $p): void
    {
        $f = Auth::requireFuncionario();
        $fid = (int) $f['id'];
        $id = (int) $p['id'];

        $tNot = Config::table('noticias');
        $tCat = Config::table('categorias');
        $tAdm = Config::table('admins');

        $row = Database::one(
            "SELECT n.*, c.nome AS categoria_nome, c.cor AS categoria_cor, c.icone AS categoria_icone,
                    COALESCE(NULLIF(n.setor, ''), a.setor) AS setor, a.nome AS autor_nome,
                    (SELECT COUNT(*) FROM `" . Config::table('likes') . "` l WHERE l.noticia_id = n.id) AS total_likes,
                    (SELECT COUNT(*) FROM `" . Config::table('comentarios') . "` cm
                      WHERE cm.noticia_id = n.id AND cm.status = 'ativo') AS total_comentarios,
                    EXISTS(SELECT 1 FROM `" . Config::table('likes') . "` l2
                           WHERE l2.noticia_id = n.id AND l2.funcionario_id = ?) AS curtido
             FROM `$tNot` n
             LEFT JOIN `$tCat` c ON c.id = n.categoria_id
             LEFT JOIN `$tAdm` a ON a.id = n.autor_id
             WHERE n.id = ? AND n.status = 'publicado'
               AND (n.data_publicacao IS NULL OR n.data_publicacao <= NOW())
             LIMIT 1",
            [$fid, $id]
        );

        if (!$row) {
            Response::fail('Publicacao nao encontrada.', 404);
        }

        Database::run("UPDATE `$tNot` SET visualizacoes = visualizacoes + 1 WHERE id = ?", [$id]);

        $midias = Database::all(
            'SELECT tipo, url FROM `' . Config::table('midias') . '` WHERE noticia_id = ? ORDER BY ordem ASC, id ASC',
            [$id]
        );

        $noticia = $this->formatNoticia($row, true);
        $noticia['midias'] = array_map(static fn (array $m): array => [
            'tipo' => $m['tipo'],
            'url'  => Media::url($m['url']),
        ], $midias);

        Response::ok($noticia);
    }

    /**
     * POST /noticias/{id}/like
     */
    public function like(array $p): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) $p['id'];
        $this->garantirNoticiaPublicada($id, true);

        Database::run(
            'INSERT IGNORE INTO `' . Config::table('likes') . '` (noticia_id, funcionario_id, created_at)
             VALUES (?, ?, NOW())',
            [$id, (int) $f['id']]
        );

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('likes') . '` WHERE noticia_id = ?',
            [$id]
        );

        Response::ok(['curtido' => true, 'total_likes' => $total], 'Publicacao curtida.');
    }

    /**
     * DELETE /noticias/{id}/like
     */
    public function unlike(array $p): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) $p['id'];

        Database::run(
            'DELETE FROM `' . Config::table('likes') . '` WHERE noticia_id = ? AND funcionario_id = ?',
            [$id, (int) $f['id']]
        );

        $total = (int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('likes') . '` WHERE noticia_id = ?',
            [$id]
        );

        Response::ok(['curtido' => false, 'total_likes' => $total], 'Curtida removida.');
    }

    /**
     * Garante que a noticia existe, esta publicada e (opcionalmente) permite likes.
     */
    private function garantirNoticiaPublicada(int $id, bool $exigirLike = false): array
    {
        $row = Database::one(
            "SELECT id, permitir_like FROM `" . Config::table('noticias') . "`
             WHERE id = ? AND status = 'publicado' LIMIT 1",
            [$id]
        );
        if (!$row) {
            Response::fail('Publicacao nao encontrada.', 404);
        }
        if ($exigirLike && (int) $row['permitir_like'] !== 1) {
            Response::fail('Esta publicacao nao permite curtidas.', 403);
        }
        return $row;
    }

    /**
     * Normaliza uma linha de noticia para a resposta da API.
     */
    private function formatNoticia(array $r, bool $comConteudo = false): array
    {
        $capa = Media::url($r['imagem_capa'] ?? null);
        $video = strtolower(pathinfo((string) parse_url((string) $capa, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'mp4';
        $out = [
            'id'              => (int) $r['id'],
            'titulo'          => $r['titulo'],
            'resumo'          => $r['resumo'],
            'imagem_capa'     => $video ? null : $capa,
            'video_capa'      => $video ? $capa : null,
            'destaque'        => (bool) $r['destaque'],
            'permitir_like'   => (bool) $r['permitir_like'],
            'permitir_comentarios' => (bool) $r['permitir_comentarios'],
            'data_publicacao' => $r['data_publicacao'],
            'data_formatada'  => $r['data_publicacao'] ? date('d/m/Y H:i', strtotime((string) $r['data_publicacao'])) : null,
            'categoria'       => [
                'id'    => isset($r['categoria_id']) ? (int) $r['categoria_id'] : null,
                'nome'  => $r['categoria_nome'] ?? null,
                'cor'   => $r['categoria_cor'] ?? null,
                'icone' => $r['categoria_icone'] ?? null,
            ],
            'autor'           => [
                'nome'  => $r['autor_nome'] ?? null,
                'setor' => $r['setor'] ?? null,
            ],
            'total_likes'      => (int) ($r['total_likes'] ?? 0),
            'total_comentarios' => (int) ($r['total_comentarios'] ?? 0),
            'curtido'          => (bool) ($r['curtido'] ?? false),
            'visualizacoes'    => (int) ($r['visualizacoes'] ?? 0),
            'total_midias'     => 0,
        ];

        if ($comConteudo) {
            $out['conteudo'] = $r['conteudo'] ?? null;
        }

        return $out;
    }
}
