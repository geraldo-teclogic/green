<?php
declare(strict_types=1);

namespace Green\Api\Support;

final class VideoStream
{
    /** Envia MP4 com suporte a busca temporal nos players de navegador e mobile. */
    public static function send(string $path): void
    {
        $size = (int) filesize($path);
        $start = 0;
        $end = $size - 1;
        header('Content-Type: video/mp4');
        header('Accept-Ranges: bytes');
        $range = $_SERVER['HTTP_RANGE'] ?? '';
        if ($range !== '') {
            if (!preg_match('/^bytes=(\d*)-(\d*)$/D', $range, $m) || ($m[1] === '' && $m[2] === '')) {
                header("Content-Range: bytes */$size", true, 416);
                return;
            }
            $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
            if ($m[1] !== '' && $m[2] !== '') {
                $end = min($end, (int) $m[2]);
            }
            if ($start > $end) {
                header("Content-Range: bytes */$size", true, 416);
                return;
            }
            header("Content-Range: bytes $start-$end/$size", true, 206);
        }
        $remaining = $end - $start + 1;
        header("Content-Length: $remaining");
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            return;
        }
        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        while ($remaining > 0 && !connection_aborted()) {
            $chunk = fread($fp, min($remaining, 65536));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($fp);
    }
}
