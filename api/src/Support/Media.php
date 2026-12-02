<?php
/**
 * GREEN CONECTA - Utilitarios de midia (URLs e avatar)
 */
declare(strict_types=1);

namespace Green\Api\Support;

final class Media
{
    /**
     * URL publica do arquivo de imagem (ou a propria URL se ja for absoluta).
     */
    public static function url(?string $file): ?string
    {
        if ($file === null || $file === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $file)) {
            return $file;
        }
        return Request::baseUrl() . '/uploads/' . rawurlencode($file);
    }

    /**
     * Converte o BLOB de foto do funcionario em Data URI (base64).
     */
    public static function avatarFromBlob(mixed $blob): ?string
    {
        if ($blob === null || $blob === '') {
            return null;
        }
        $binary = is_resource($blob) ? stream_get_contents($blob) : $blob;
        if ($binary === false || $binary === '') {
            return null;
        }
        $mime = self::detectImageMime($binary);
        return 'data:' . $mime . ';base64,' . base64_encode($binary);
    }

    private static function detectImageMime(string $binary): string
    {
        if (strncmp($binary, "\xFF\xD8\xFF", 3) === 0) {
            return 'image/jpeg';
        }
        if (strncmp($binary, "\x89PNG", 4) === 0) {
            return 'image/png';
        }
        if (strncmp($binary, 'GIF8', 4) === 0) {
            return 'image/gif';
        }
        if (strncmp($binary, 'RIFF', 4) === 0 && strncmp(substr($binary, 8), 'WEBP', 4) === 0) {
            return 'image/webp';
        }
        return 'image/jpeg';
    }
}
