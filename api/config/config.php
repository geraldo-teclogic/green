<?php
/**
 * GREEN CONECTA - Configuracao unica (API + Painel)
 * ----------------------------------------------------------------
 * Fonte unica de verdade para credenciais e parametros.
 * Valores podem ser sobrescritos por variaveis de ambiente.
 */

return [
    'app' => [
        'name'     => 'Green Conecta',
        'env'      => getenv('APP_ENV') ?: 'production',
        'debug'    => (getenv('APP_DEBUG') === '1'),
        'timezone' => 'America/Sao_Paulo',
        // Origens permitidas para CORS ('*' libera todas)
        'cors_origins' => ['*'],
    ],

    'db' => [
        'host'    => getenv('DB_HOST') ?: '24.152.39.120',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'gestorli_green',
        'user'    => getenv('DB_USER') ?: 'gestorli_teclogic',
        'pass'    => getenv('DB_PASS') ?: '5xtr@s$x',
        'charset' => 'utf8mb4',
    ],

    // Nomes das tabelas (a tabela de funcionarios NAO e alterada)
    'tables' => [
        'funcionarios'  => 'gestor_funcionarios',
        'categorias'    => 'green_categorias',
        'admins'        => 'green_admins',
        'credenciais'   => 'green_usuario_credenciais',
        'tokens'        => 'green_tokens',
        'noticias'      => 'green_noticias',
        'midias'        => 'green_noticias_midias',
        'likes'         => 'green_noticias_likes',
        'comentarios'   => 'green_noticias_comentarios',
        'aniversarios'  => 'green_aniversarios_exibidos',
        'notificacoes'  => 'green_notificacoes',
        'configuracoes' => 'green_configuracoes',
        'login_log'     => 'green_login_log',
        'enquetes'        => 'green_enquetes',
        'enquetes_opcoes' => 'green_enquetes_opcoes',
        'enquetes_votos'  => 'green_enquetes_votos',
    ],

    'auth' => [
        'token_ttl_hours'  => 720,   // 30 dias
        'max_tentativas'   => 5,
        'bloqueio_minutos' => 15,
    ],

    'uploads' => [
        // Diretorio fisico (api/uploads)
        'dir'      => dirname(__DIR__) . '/uploads',
        'max_size' => 8 * 1024 * 1024, // 8 MB
        'max_video_size' => 32 * 1024 * 1024,
        'mimes'    => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ],
    ],
];
