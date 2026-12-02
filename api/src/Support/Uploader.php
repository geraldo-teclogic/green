<?php
/**
 * GREEN CONECTA - Upload de imagens
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Uploader
{
    /**
     * Valida e salva uma imagem enviada por multipart/form-data.
     * Retorna o nome do arquivo salvo.
     */
    public static function saveImage(array $file, string $prefix = 'img'): string
    {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            Response::fail('Arquivo de imagem invalido.', 422);
        }

        $maxSize = (int) Config::get('uploads.max_size');
        if (($file['size'] ?? 0) > $maxSize) {
            Response::fail('A imagem excede o tamanho maximo de ' . round($maxSize / 1048576, 1) . ' MB.', 422);
        }

        $allowed = Config::get('uploads.mimes', []);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';

        if (!isset($allowed[$mime])) {
            Response::fail('Formato de imagem nao permitido. Envie JPG, PNG, WEBP ou GIF.', 422);
        }

        $dir = (string) Config::get('uploads.dir');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            Response::fail('Nao foi possivel criar o diretorio de uploads.', 500);
        }

        $name = sprintf('%s_%s.%s', $prefix, bin2hex(random_bytes(8)), $allowed[$mime]);
        $dest = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Response::fail('Falha ao salvar a imagem enviada.', 500);
        }

        return $name;
    }

    public static function delete(?string $filename): void
    {
        if (!$filename) {
            return;
        }
        $path = rtrim((string) Config::get('uploads.dir'), '/\\') . DIRECTORY_SEPARATOR . basename($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
