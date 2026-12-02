<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Funcoes utilitarias do painel
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ---------------------------------------------------------------------
// Resposta / redirecionamento
// ---------------------------------------------------------------------
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function is_ajax(): bool
{
    if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
        return true;
    }
    return stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function respond_ok(string $message, array $extra = []): void
{
    if (is_ajax()) {
        json_out(array_merge(['ok' => true, 'message' => $message], $extra));
    }
    flash($message, 'success');
    redirect($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/dashboard.php'));
}

function respond_err(string $message, int $code = 400): void
{
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $message], $code);
    }
    flash($message, 'danger');
    redirect($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/dashboard.php'));
}

// ---------------------------------------------------------------------
// Configuracoes do banco (green_configuracoes) com cache
// ---------------------------------------------------------------------
function config_get(string $chave, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (Database::all("SELECT chave, valor FROM `" . table('configuracoes') . "`") as $row) {
                $cache[(string) $row['chave']] = $row['valor'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return array_key_exists($chave, $cache) ? $cache[$chave] : $default;
}

function config_set(string $chave, ?string $valor): void
{
    Database::run(
        "INSERT INTO `" . table('configuracoes') . "` (chave, valor) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE valor = VALUES(valor)",
        [$chave, $valor]
    );
}

function itens_por_pagina(): int
{
    $n = (int) config_get('itens_por_pagina', ITENS_POR_PAGINA);
    return $n > 0 ? $n : ITENS_POR_PAGINA;
}

// ---------------------------------------------------------------------
// Datas
// ---------------------------------------------------------------------
function format_data(?string $data, bool $comHora = false): string
{
    if ($data === null || $data === '' || strncmp($data, '0000-00-00', 10) === 0) {
        return '—';
    }
    $ts = strtotime($data);
    if ($ts === false) {
        return '—';
    }
    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

// ---------------------------------------------------------------------
// Badges
// ---------------------------------------------------------------------
function status_badge(string $status): string
{
    $map = [
        'rascunho'  => ['Rascunho', 'secondary'],
        'agendado'  => ['Agendado', 'primary'],
        'publicado' => ['Publicado', 'success'],
        'arquivado' => ['Arquivado', 'warning'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge text-bg-' . $class . ' badge-status">' . h($label) . '</span>';
}

function comentario_badge(string $status): string
{
    $map = [
        'ativo'    => ['Ativo', 'success'],
        'oculto'   => ['Oculto', 'warning'],
        'excluido' => ['Excluído', 'danger'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge text-bg-' . $class . ' badge-status">' . h($label) . '</span>';
}

function nivel_badge(string $nivel): string
{
    $map = [
        'administrador' => ['Administrador', 'dark'],
        'editor'        => ['Editor', 'primary'],
        'moderador'     => ['Moderador', 'info'],
    ];
    [$label, $class] = $map[$nivel] ?? [ucfirst($nivel), 'secondary'];
    return '<span class="badge text-bg-' . $class . ' badge-status">' . h($label) . '</span>';
}

function ativo_badge(mixed $v): string
{
    return ((int) $v) === 1
        ? '<span class="badge text-bg-success badge-status">Ativo</span>'
        : '<span class="badge text-bg-secondary badge-status">Inativo</span>';
}

// ---------------------------------------------------------------------
// Avatar a partir do BLOB (gestor_funcionarios.foto)
// ---------------------------------------------------------------------
function avatar_data_uri(mixed $blob): ?string
{
    if ($blob === null || $blob === '') {
        return null;
    }
    $bin = is_resource($blob) ? stream_get_contents($blob) : $blob;
    if ($bin === false || $bin === '') {
        return null;
    }
    $mime = 'image/jpeg';
    if (strncmp($bin, "\xFF\xD8\xFF", 3) === 0) {
        $mime = 'image/jpeg';
    } elseif (strncmp($bin, "\x89PNG", 4) === 0) {
        $mime = 'image/png';
    } elseif (strncmp($bin, 'GIF8', 4) === 0) {
        $mime = 'image/gif';
    } elseif (strncmp($bin, 'RIFF', 4) === 0 && strncmp((string) substr($bin, 8), 'WEBP', 4) === 0) {
        $mime = 'image/webp';
    }
    return 'data:' . $mime . ';base64,' . base64_encode($bin);
}

function avatar_iniciais(string $nome): string
{
    $parts = preg_split('/\s+/', trim($nome)) ?: [];
    $ini = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
        }
        if (mb_strlen($ini, 'UTF-8') >= 2) {
            break;
        }
    }
    return $ini !== '' ? $ini : '?';
}

// ---------------------------------------------------------------------
// Upload de imagens
// ---------------------------------------------------------------------
function allowed_mimes(): array
{
    $m = cfg('uploads.mimes', []);
    return is_array($m) && $m !== []
        ? $m
        : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
}

/**
 * Valida o MIME real da mídia da notícia antes de escolher a extensão.
 * Retorna o nome do arquivo salvo.
 *
 * @throws RuntimeException
 */
function upload_midia(array $file, string $prefix): string
{
    if (!isset($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Nenhum arquivo enviado.');
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        if ((int) $file['error'] === UPLOAD_ERR_INI_SIZE) {
            throw new RuntimeException('O arquivo ultrapassou o limite de upload do servidor (' . ini_get('upload_max_filesize') . ').');
        }
        throw new RuntimeException('Falha no upload (codigo ' . (int) $file['error'] . ').');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Arquivo de mídia inválido.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $allowed = allowed_mimes() + ['video/mp4' => 'mp4'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Formato não permitido. Envie JPG, PNG, WEBP, GIF ou vídeo MP4.');
    }
    $limite = $mime === 'video/mp4' ? MAX_VIDEO_UPLOAD_SIZE : MAX_UPLOAD_SIZE;
    if ($file['size'] > $limite) {
        throw new RuntimeException('O limite por ' . ($mime === 'video/mp4' ? 'vídeo' : 'imagem') . ' é de ' . round($limite / 1048576, 1) . ' MB.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Não foi possível criar o diretório de uploads.');
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_]/', '', $prefix) ?: 'img';
    $name = sprintf('%s_%s.%s', $safePrefix, bin2hex(random_bytes(8)), $allowed[$mime]);
    $dest = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Falha ao salvar a mídia enviada.');
    }

    return $name;
}

function midia_video(string $nome): bool
{
    return strtolower(pathinfo((string) parse_url($nome, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'mp4';
}

function delete_upload(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }
    if (preg_match('#^https?://#i', $filename)) {
        return;
    }
    $path = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

function upload_url(?string $filename): string
{
    if ($filename === null || $filename === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $filename)) {
        return $filename;
    }
    return UPLOAD_URL . rawurlencode(basename($filename));
}

// ---------------------------------------------------------------------
// Paginacao
// ---------------------------------------------------------------------
function paginate(int $total, int $page, int $perPage): array
{
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
        'perPage' => $perPage,
        'offset'  => ($page - 1) * $perPage,
        'from'    => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
        'to'      => min($total, $page * $perPage),
    ];
}

function render_pagination(array $p, string $baseUrl): string
{
    if (($p['pages'] ?? 1) <= 1) {
        return '';
    }
    $sep = strpos($baseUrl, '?') === false ? '?' : '&';
    $html = '<nav><ul class="pagination pagination-sm mb-0">';
    $prevPage = max(1, (int) $p['page'] - 1);
    $html .= '<li class="page-item' . ((int) $p['page'] <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . h($baseUrl . $sep . 'p=' . $prevPage) . '">&laquo;</a></li>';

    $start = max(1, (int) $p['page'] - 2);
    $end = min((int) $p['pages'], (int) $p['page'] + 2);
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . h($baseUrl . $sep . 'p=1') . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === (int) $p['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . h($baseUrl . $sep . 'p=' . $i) . '">' . $i . '</a></li>';
    }
    if ($end < (int) $p['pages']) {
        if ($end < (int) $p['pages'] - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . h($baseUrl . $sep . 'p=' . (int) $p['pages']) . '">' . (int) $p['pages'] . '</a></li>';
    }
    $nextPage = min((int) $p['pages'], (int) $p['page'] + 1);
    $html .= '<li class="page-item' . ((int) $p['page'] >= (int) $p['pages'] ? ' disabled' : '') . '"><a class="page-link" href="' . h($baseUrl . $sep . 'p=' . $nextPage) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}
