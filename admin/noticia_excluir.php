<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Exclui uma publicacao e seus arquivos de midia.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_err('Método não permitido.', 405);
}
require_csrf();

$tNoticias = table('noticias');
$tMidias   = table('midias');

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    respond_err('Registro inválido.');
}

$noticia = Database::one("SELECT id, imagem_capa FROM `$tNoticias` WHERE id = ? LIMIT 1", [$id]);
if (!$noticia) {
    respond_err('Publicação não encontrada.', 404);
}

try {
    // Remove arquivos da galeria
    foreach (Database::all("SELECT url FROM `$tMidias` WHERE noticia_id = ?", [$id]) as $m) {
        delete_upload((string) $m['url']);
    }
    // Remove capa
    delete_upload($noticia['imagem_capa'] === null ? null : (string) $noticia['imagem_capa']);

    // Exclui a linha (midias/likes/comentarios caem por ON DELETE CASCADE)
    Database::run("DELETE FROM `$tNoticias` WHERE id = ?", [$id]);
} catch (Throwable $e) {
    respond_err('Erro ao excluir a publicação.');
}

respond_ok('Publicação excluída com sucesso.');
