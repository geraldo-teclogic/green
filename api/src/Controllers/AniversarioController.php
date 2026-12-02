<?php
/**
 * GREEN CONECTA - Aniversariantes
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Auth;
use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Media;
use Green\Api\Support\Request;
use Green\Api\Support\Response;

final class AniversarioController extends Controller
{
    /**
     * GET /aniversarios/verificar
     * Informa se o funcionario autenticado faz aniversario hoje
     * e se a tela de felicitacao ja foi exibida neste ano.
     */
    public function verificar(): void
    {
        $f = Auth::requireFuncionario();
        $funcionarioId = (int) $f['id'];
        $ano = (int) date('Y');

        $full = $this->carregarFuncionario($funcionarioId);
        $aniversariante = $this->ehAniversariante($full['datanasc'] ?? null);

        $jaExibido = ((int) Database::scalar(
            'SELECT COUNT(*) FROM `' . Config::table('aniversarios') . '` WHERE funcionario_id = ? AND ano = ?',
            [$funcionarioId, $ano]
        )) > 0;

        Response::ok([
            'aniversariante' => $aniversariante,
            'ja_exibido'     => $jaExibido,
            'ano'            => $ano,
            'data_hoje'      => date('d/m/Y'),
            'funcionario'    => $this->formatFuncionario($full ?? $f),
        ]);
    }

    /**
     * POST /aniversarios/registrar-exibicao
     * Registra (uma unica vez por ano) que a tela foi apresentada.
     */
    public function registrarExibicao(): void
    {
        $f = Auth::requireFuncionario();
        $funcionarioId = (int) $f['id'];
        $ano = (int) date('Y');

        Database::run(
            'INSERT IGNORE INTO `' . Config::table('aniversarios') . '` (funcionario_id, ano, data_exibicao)
             VALUES (?, ?, NOW())',
            [$funcionarioId, $ano]
        );

        Response::ok(['registrado' => true, 'ano' => $ano], 'Exibicao registrada.');
    }

    /**
     * GET /aniversarios/hoje
     * Todos os aniversariantes do dia (visao da empresa).
     */
    public function hoje(): void
    {
        Auth::requireFuncionario();
        Response::ok($this->listarPor('dia'));
    }

    /**
     * GET /aniversarios/mes
     * Aniversariantes do mes corrente.
     */
    public function mes(): void
    {
        Auth::requireFuncionario();
        Response::ok($this->listarPor('mes'));
    }

    /**
     * Lista aniversariantes por periodo (dia ou mes).
     */
    private function listarPor(string $periodo): array
    {
        $tFunc = Config::table('funcionarios');

        if ($periodo === 'dia') {
            $sql = "SELECT id, nome, matricula, datanasc, foto FROM `$tFunc`
                    WHERE datanasc IS NOT NULL
                      AND MONTH(datanasc) = MONTH(CURDATE())
                      AND DAY(datanasc) = DAY(CURDATE())
                    ORDER BY nome ASC";
            $rows = Database::all($sql);
        } else {
            $sql = "SELECT id, nome, matricula, datanasc, foto FROM `$tFunc`
                    WHERE datanasc IS NOT NULL
                      AND MONTH(datanasc) = MONTH(CURDATE())
                    ORDER BY DAY(datanasc) ASC, nome ASC";
            $rows = Database::all($sql);
        }

        return array_map(function (array $r): array {
            $nasc = $r['datanasc'] ? strtotime((string) $r['datanasc']) : null;
            return [
                'id'             => (int) $r['id'],
                'nome'           => $r['nome'],
                'matricula'      => $r['matricula'],
                'data_nascimento' => $r['datanasc'],
                'dia'            => $nasc ? (int) date('d', $nasc) : null,
                'mes'            => $nasc ? (int) date('m', $nasc) : null,
                'idade'          => $nasc ? (int) date('Y') - (int) date('Y', $nasc) : null,
                'avatar'         => Media::avatarFromBlob($r['foto'] ?? null),
                'aniversariante_hoje' => $nasc
                    ? (date('m-d', $nasc) === date('m-d'))
                    : false,
            ];
        }, $rows);
    }

    private function ehAniversariante(?string $datanasc): bool
    {
        if (!$datanasc) {
            return false;
        }
        $ts = strtotime($datanasc);
        if ($ts === false) {
            return false;
        }
        return date('m-d', $ts) === date('m-d');
    }
}
