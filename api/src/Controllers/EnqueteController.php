<?php
/**
 * GREEN CONECTA - Enquetes (app mobile)
 * ----------------------------------------------------------------
 * Lista as enquetes ativas (respeitando o periodo de postagem),
 * permite o voto (uma unica vez por funcionario) e devolve os
 * resultados parciais quando permitido.
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Request;
use Green\Api\Support\Response;

final class EnqueteController extends Controller
{
    private string $tEnq;
    private string $tOp;
    private string $tVoto;

    public function __construct()
    {
        $this->tEnq  = Config::table('enquetes');
        $this->tOp   = Config::table('enquetes_opcoes');
        $this->tVoto = Config::table('enquetes_votos');
    }

    /**
     * GET /enquetes
     * Filtro opcional: status = ativa (padrao) | agendada | encerrada | todas
     */
    public function index(): void
    {
        $f = Auth::requireFuncionario();
        $fid = (int) $f['id'];

        $status = (string) Request::input('status', 'ativa');
        $now = date('Y-m-d H:i:s');

        $where = [];
        $params = [];
        if ($status === 'ativa') {
            $where[] = "e.status <> 'encerrada'";
            $where[] = 'e.data_inicio <= :ini';
            $where[] = 'e.data_fim >= :fim';
            $params['ini'] = $now;
            $params['fim'] = $now;
        } elseif ($status === 'encerrada') {
            $where[] = "(e.status = 'encerrada' OR e.data_fim < :fim)";
            $params['fim'] = $now;
        } elseif ($status === 'agendada') {
            $where[] = "e.status = 'agendada' AND e.data_inicio > :ini";
            $params['ini'] = $now;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $rows = Database::all(
            "SELECT e.*
               FROM `{$this->tEnq}` e
               $whereSql
              ORDER BY e.data_fim ASC, e.id DESC",
            $params
        );

        $data = array_map(fn(array $r): array => $this->formatEnquete($r, $fid), $rows);
        Response::ok($data, 'Enquetes carregadas.');
    }

    /**
     * GET /enquetes/{id}
     */
    public function show(array $params): void
    {
        $f = Auth::requireFuncionario();
        $id = (int) ($params['id'] ?? 0);

        $enquete = Database::one("SELECT * FROM `{$this->tEnq}` WHERE id = ? LIMIT 1", [$id]);
        if (!$enquete) {
            Response::fail('Enquete nao encontrada.', 404);
        }

        Response::ok($this->formatEnquete($enquete, (int) $f['id']), 'Enquete carregada.');
    }

    /**
     * POST /enquetes/{id}/votar
     * Corpo: { opcoes: [id, ...] }  (ou opcao_id para escolha unica)
     */
    public function votar(array $params): void
    {
        $f = Auth::requireFuncionario();
        $fid = (int) $f['id'];
        $id = (int) ($params['id'] ?? 0);

        $enquete = Database::one("SELECT * FROM `{$this->tEnq}` WHERE id = ? LIMIT 1", [$id]);
        if (!$enquete) {
            Response::fail('Enquete nao encontrada.', 404);
        }
        if ($this->statusEfetivo($enquete) !== 'ativa') {
            Response::fail('Esta enquete nao esta aberta para votacao.', 422);
        }

        // Normaliza as opcoes enviadas
        $opcoes = Request::input('opcoes');
        if (!is_array($opcoes) || $opcoes === []) {
            $unica = Request::input('opcao_id');
            $opcoes = $unica !== null && $unica !== '' ? [$unica] : [];
        }
        $opcoes = array_values(array_unique(array_filter(
            array_map('intval', $opcoes),
            static fn(int $v): bool => $v > 0
        )));

        if ($opcoes === []) {
            Response::fail('Selecione uma opcao para votar.', 422);
        }
        if ((string) $enquete['tipo'] === 'unica' && count($opcoes) > 1) {
            Response::fail('Esta enquete permite apenas uma opcao de resposta.', 422);
        }

        // As opcoes devem pertencer a esta enquete
        $validas = array_map(
            'intval',
            array_column(Database::all("SELECT id FROM `{$this->tOp}` WHERE enquete_id = ?", [$id]), 'id')
        );
        foreach ($opcoes as $opcao) {
            if (!in_array($opcao, $validas, true)) {
                Response::fail('Opcao invalida para esta enquete.', 422);
            }
        }

        // Bloqueio de voto duplicado
        $jaVotou = (int) Database::scalar(
            "SELECT COUNT(*) FROM `{$this->tVoto}` WHERE enquete_id = ? AND funcionario_id = ?",
            [$id, $fid]
        );
        if ($jaVotou > 0) {
            Response::fail('Voce ja votou nesta enquete.', 409);
        }

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                "INSERT INTO `{$this->tVoto}` (enquete_id, opcao_id, funcionario_id, created_at)
                 VALUES (?, ?, ?, NOW())"
            );
            foreach ($opcoes as $opcao) {
                $st->execute([$id, $opcao, $fid]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // 23000 = violacao de chave unica (voto concorrente)
            if ((string) $e->getCode() === '23000') {
                Response::fail('Voce ja votou nesta enquete.', 409);
            }
            Response::fail('Nao foi possivel registrar o voto.', 500);
        }

        $enquete = Database::one("SELECT * FROM `{$this->tEnq}` WHERE id = ? LIMIT 1", [$id]);
        Response::ok($this->formatEnquete($enquete, $fid), 'Voto registrado com sucesso!');
    }

    /**
     * Status efetivo considerando o periodo de postagem.
     */
    private function statusEfetivo(array $enquete): string
    {
        if ((string) $enquete['status'] === 'encerrada') {
            return 'encerrada';
        }
        $agora = time();
        $inicio = strtotime((string) $enquete['data_inicio']);
        $fim = strtotime((string) $enquete['data_fim']);

        if ($inicio !== false && $agora < $inicio) {
            return 'agendada';
        }
        if ($fim !== false && $agora > $fim) {
            return 'encerrada';
        }
        return 'ativa';
    }

    /**
     * Serializa uma enquete para o app, incluindo opcoes e resultados.
     */
    private function formatEnquete(array $enquete, int $funcionarioId): array
    {
        $id = (int) $enquete['id'];
        $status = $this->statusEfetivo($enquete);
        $mostrar = (int) $enquete['mostrar_resultados'] === 1;

        $opcoes = Database::all(
            "SELECT o.id, o.texto, o.ordem,
                    (SELECT COUNT(*) FROM `{$this->tVoto}` v WHERE v.opcao_id = o.id) AS votos
               FROM `{$this->tOp}` o
              WHERE o.enquete_id = ?
              ORDER BY o.ordem, o.id",
            [$id]
        );

        $minhas = array_map(
            'intval',
            array_column(
                Database::all(
                    "SELECT opcao_id FROM `{$this->tVoto}` WHERE enquete_id = ? AND funcionario_id = ?",
                    [$id, $funcionarioId]
                ),
                'opcao_id'
            )
        );

        $total = 0;
        foreach ($opcoes as $o) {
            $total += (int) $o['votos'];
        }

        $votou = $minhas !== [];
        $exibir = $mostrar && ($votou || $status === 'encerrada');

        $opcoesOut = [];
        foreach ($opcoes as $o) {
            $votos = (int) $o['votos'];
            $opcoesOut[] = [
                'id'         => (int) $o['id'],
                'texto'      => $o['texto'],
                'ordem'      => (int) $o['ordem'],
                'votos'      => $exibir ? $votos : null,
                'percentual' => $exibir ? ($total > 0 ? round($votos * 100 / $total, 1) : 0.0) : null,
            ];
        }

        return [
            'id'                     => $id,
            'titulo'                 => $enquete['titulo'],
            'descricao'              => $enquete['descricao'],
            'tipo'                   => (string) $enquete['tipo'],
            'status'                 => $status,
            'data_inicio'            => $enquete['data_inicio'],
            'data_fim'               => $enquete['data_fim'],
            'total_votos'            => $total,
            'votou'                  => $votou,
            'minhas_opcoes'          => $minhas,
            'mostrar_resultados'     => $mostrar,
            'resultados_disponiveis' => $exibir,
            'opcoes'                 => $opcoesOut,
        ];
    }
}
