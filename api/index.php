<?php
/**
 * GREEN CONECTA - Front controller da API REST
 * ----------------------------------------------------------------
 * Todas as requisicoes passam por aqui (via .htaccess) e sao
 * encaminhadas para as rotas definidas abaixo.
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Green\Api\Controllers\AniversarioController;
use Green\Api\Controllers\AuthController;
use Green\Api\Controllers\CategoriaController;
use Green\Api\Controllers\ComentarioController;
use Green\Api\Controllers\ConfigController;
use Green\Api\Controllers\EnqueteController;
use Green\Api\Controllers\FuncionarioController;
use Green\Api\Controllers\NoticiaController;
use Green\Api\Controllers\NotificacaoController;
use Green\Api\Support\Request;
use Green\Api\Support\Response;
use Green\Api\Support\Router;

Response::cors();

// No servidor local, este arquivo também é o roteador dos pedidos de mídia.
if (PHP_SAPI === 'cli-server' && realpath($_SERVER['DOCUMENT_ROOT']) === __DIR__) {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

// ---------------------------------------------------------------------
// Entrega de arquivos de upload (util no servidor embutido do PHP;
// no Apache os arquivos reais sao servidos diretamente pelo servidor).
// ---------------------------------------------------------------------
$requestPath = Request::path();
if (str_starts_with($requestPath, '/uploads/')) {
    $file = __DIR__ . '/uploads/' . basename($requestPath);
    if (is_file($file)) {
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mp4') {
            \Green\Api\Support\VideoStream::send($file);
            exit;
        }
        header('Content-Type: ' . (mime_content_type($file) ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
    http_response_code(404);
    exit;
}

$router = new Router();

// ---------------------------------------------------------------- Sistema
$router->get('/', static function (): void {
    Response::ok([
        'api'     => 'Green Conecta',
        'versao'  => '1.0.0',
        'rotas'   => '/docs/API.md',
    ], 'API Green Conecta');
});
$router->get('/ping', [new ConfigController(), 'ping']);
$router->get('/app/config', [new ConfigController(), 'index']);

// ------------------------------------------------------------ Autenticacao
$auth = new AuthController();
$router->post('/auth/login', [$auth, 'login']);
$router->post('/auth/logout', [$auth, 'logout']);
$router->get('/auth/me', [$auth, 'me']);

// -------------------------------------------------------------- Categorias
$router->get('/categorias', [new CategoriaController(), 'index']);

// ----------------------------------------------------------------- Noticias
$noticias = new NoticiaController();
$router->get('/noticias', [$noticias, 'index']);
$router->get('/noticias/{id}', [$noticias, 'show']);
$router->post('/noticias/{id}/like', [$noticias, 'like']);
$router->delete('/noticias/{id}/like', [$noticias, 'unlike']);

// --------------------------------------------------------------- Comentarios
$comentarios = new ComentarioController();
$router->get('/noticias/{id}/comentarios', [$comentarios, 'index']);
$router->post('/noticias/{id}/comentarios', [$comentarios, 'store']);
$router->delete('/comentarios/{id}', [$comentarios, 'destroy']);

// --------------------------------------------------------------- Aniversarios
$aniversarios = new AniversarioController();
$router->get('/aniversarios/hoje', [$aniversarios, 'hoje']);
$router->get('/aniversarios/mes', [$aniversarios, 'mes']);
$router->get('/aniversarios/verificar', [$aniversarios, 'verificar']);
$router->post('/aniversarios/registrar-exibicao', [$aniversarios, 'registrarExibicao']);

// --------------------------------------------------------------- Funcionario
$funcionario = new FuncionarioController();
$router->get('/funcionario/perfil', [$funcionario, 'perfil']);

// --------------------------------------------------------------- Notificacoes
$notificacoes = new NotificacaoController();
$router->get('/notificacoes', [$notificacoes, 'index']);
$router->post('/notificacoes/marcar-todas', [$notificacoes, 'marcarTodas']);
$router->post('/notificacoes/{id}/lida', [$notificacoes, 'marcarLida']);

// ------------------------------------------------------------------ Enquetes
$enquetes = new EnqueteController();
$router->get('/enquetes', [$enquetes, 'index']);
$router->get('/enquetes/{id}', [$enquetes, 'show']);
$router->post('/enquetes/{id}/votar', [$enquetes, 'votar']);

$router->dispatch();
