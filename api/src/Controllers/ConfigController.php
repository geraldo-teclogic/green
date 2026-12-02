<?php
/**
 * GREEN CONECTA - Configuracoes publicas do app
 */
declare(strict_types=1);

namespace Green\Api\Controllers;

use Green\Api\Support\Config;
use Green\Api\Support\Database;
use Green\Api\Support\Response;

final class ConfigController extends Controller
{
    /**
     * GET /app/config
     * Retorna cores, textos e parametros publicos (nao exige autenticacao).
     */
    public function index(): void
    {
        $rows = Database::all('SELECT chave, valor FROM `' . Config::table('configuracoes') . '`');
        $cfg = [];
        foreach ($rows as $r) {
            $cfg[$r['chave']] = $r['valor'];
        }

        Response::ok([
            'app_nome'         => $cfg['app_nome'] ?? 'Green Conecta',
            'cores'            => [
                'primaria'   => $cfg['cor_primaria'] ?? '#5d7e62',
                'secundaria' => $cfg['cor_secundaria'] ?? '#b3c67f',
                'fundo'      => $cfg['cor_fundo'] ?? '#f8f8d6',
                'texto'      => $cfg['cor_texto'] ?? '#50595c',
                'alerta'     => $cfg['cor_alerta'] ?? '#fa3e3e',
            ],
            'mensagem_boas_vindas' => $cfg['mensagem_boas_vindas'] ?? '',
            'permitir_cadastro'    => (bool) ((int) ($cfg['permitir_cadastro'] ?? 0)),
        ]);
    }

    /**
     * GET /ping
     */
    public function ping(): void
    {
        Response::ok([
            'status' => 'online',
            'hora'   => date('c'),
        ], 'API Green Conecta ativa.');
    }
}
