<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Entrega arquivos de upload (imagens) do diretorio da API.
 * Usado pelas telas do painel para exibir capas, galeria e midias.
 */
require_once __DIR__ . '/includes/config.php';

$f = (string) ($_GET['f'] ?? '');
$name = basename($f);

if ($name === '' || $name === '.' || $name === '..') {
    http_response_code(404);
    exit;
}

$path = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $name;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';
if (!in_array($mime, $allowed, true)) {
    http_response_code(403);
    exit;
}

header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
if ($mime === 'video/mp4') {
    require_once __DIR__ . '/../api/src/Support/VideoStream.php';
    \Green\Api\Support\VideoStream::send($path);
    exit;
}
header('Content-Length: ' . (string) filesize($path));
readfile($path);
