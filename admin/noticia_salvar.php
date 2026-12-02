<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Processa o cadastro/edicao de publicacoes.
 * Responde com JSON quando chamado via fetch, ou redireciona (flash) no POST comum.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_err('Método não permitido.', 405);
}
if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
    && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
    respond_err('Não foi possível receber os anexos. Reduza o envio (limite total do servidor: ' . ini_get('post_max_size') . ').', 413);
}
require_csrf();

$tNoticias = table('noticias');
$tMidias   = table('midias');
$tNotific  = table('notificacoes');
$tFunc     = table('funcionarios');

function dt_db(?string $v): ?string
{
    $v = trim((string) $v);
    if ($v === '') {
        return null;
    }
    $v = str_replace('T', ' ', $v);
    $ts = strtotime($v);
    return $ts === false ? null : date('Y-m-d H:i:s', $ts);
}

$id       = (int) ($_POST['id'] ?? 0);
$titulo   = trim((string) ($_POST['titulo'] ?? ''));
$resumo   = trim((string) ($_POST['resumo'] ?? ''));
$conteudo = (string) ($_POST['conteudo'] ?? '');
$catId    = (int) ($_POST['categoria_id'] ?? 0);
$setor    = trim((string) ($_POST['setor'] ?? ''));
$status   = (string) ($_POST['status'] ?? 'rascunho');
$destaque = isset($_POST['destaque']) ? 1 : 0;
$permitirLike = isset($_POST['permitir_like']) ? 1 : 0;
$permitirCom  = isset($_POST['permitir_comentarios']) ? 1 : 0;
$notificar = isset($_POST['notificar']);

$dataPublicacao  = dt_db($_POST['data_publicacao'] ?? null);
$dataAgendamento = dt_db($_POST['data_agendamento'] ?? null);
$dataExpiracao   = dt_db($_POST['data_expiracao'] ?? null);

if ($titulo === '') {
    respond_err('O título é obrigatório.');
}
if (!in_array($status, ['rascunho', 'agendado', 'publicado', 'arquivado'], true)) {
    $status = 'rascunho';
}
if ($status === 'publicado' && $dataPublicacao === null) {
    $dataPublicacao = date('Y-m-d H:i:s');
}

$categoriaId = $catId > 0 ? $catId : null;

$novosArquivos = [];
$arquivosAntigos = [];
try {
    $pdo = db();
    $pdo->beginTransaction();
    if ($id > 0) {
        $atual = Database::one("SELECT id, imagem_capa FROM `$tNoticias` WHERE id = ? LIMIT 1", [$id]);
        if (!$atual) {
            respond_err('Publicação não encontrada.', 404);
        }

        $capa = $atual['imagem_capa'];
        // Remocao explicita da capa
        if (!empty($_POST['remover_capa']) && empty($_FILES['capa']['name'])) {
            $arquivosAntigos[] = $capa;
            $capa = null;
        }
        // Nova capa
        if (!empty($_FILES['capa']['name'])) {
            $nova = upload_midia($_FILES['capa'], 'capa');
            $novosArquivos[] = $nova;
            $arquivosAntigos[] = $capa;
            $capa = $nova;
        }

        Database::run(
            "UPDATE `$tNoticias` SET
                titulo = ?, resumo = ?, conteudo = ?, imagem_capa = ?, categoria_id = ?, setor = ?,
                status = ?, destaque = ?, permitir_like = ?, permitir_comentarios = ?,
                data_publicacao = ?, data_agendamento = ?, data_expiracao = ?
             WHERE id = ?",
            [
                $titulo, $resumo, $conteudo, $capa, $categoriaId, $setor,
                $status, $destaque, $permitirLike, $permitirCom,
                $dataPublicacao, $dataAgendamento, $dataExpiracao, $id,
            ]
        );
        $noticiaId = $id;
    } else {
        $capa = null;
        if (!empty($_FILES['capa']['name'])) {
            $capa = upload_midia($_FILES['capa'], 'capa');
            $novosArquivos[] = $capa;
        }

        $noticiaId = Database::insert(
            "INSERT INTO `$tNoticias`
                (titulo, resumo, conteudo, imagem_capa, categoria_id, autor_id, setor, status,
                 destaque, permitir_like, permitir_comentarios, data_publicacao, data_agendamento, data_expiracao)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $titulo, $resumo, $conteudo, $capa, $categoriaId, admin_id(), $setor, $status,
                $destaque, $permitirLike, $permitirCom, $dataPublicacao, $dataAgendamento, $dataExpiracao,
            ]
        );
    }

    // ----- Galeria de midias: remover selecionadas -----
    if (!empty($_POST['midias_remover']) && is_array($_POST['midias_remover'])) {
        foreach ($_POST['midias_remover'] as $mid) {
            $mid = (int) $mid;
            if ($mid <= 0) {
                continue;
            }
            $row = Database::one("SELECT id, url FROM `$tMidias` WHERE id = ? AND noticia_id = ? LIMIT 1", [$mid, $noticiaId]);
            if ($row) {
                $arquivosAntigos[] = (string) $row['url'];
                Database::run("DELETE FROM `$tMidias` WHERE id = ?", [$mid]);
            }
        }
    }

    // ----- Galeria de midias: novos uploads -----
    if (!empty($_FILES['galeria']['name']) && is_array($_FILES['galeria']['name'])) {
        $ordem = (int) Database::scalar("SELECT COALESCE(MAX(ordem), 0) FROM `$tMidias` WHERE noticia_id = ?", [$noticiaId]);
        $total = count($_FILES['galeria']['name']);
        for ($i = 0; $i < $total; $i++) {
            if (($_FILES['galeria']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $arquivo = [
                'name'     => $_FILES['galeria']['name'][$i],
                'type'     => $_FILES['galeria']['type'][$i],
                'tmp_name' => $_FILES['galeria']['tmp_name'][$i],
                'error'    => $_FILES['galeria']['error'][$i],
                'size'     => $_FILES['galeria']['size'][$i],
            ];
            $nome = upload_midia($arquivo, 'galeria');
            $novosArquivos[] = $nome;
            $ordem++;
            Database::run(
                "INSERT INTO `$tMidias` (noticia_id, tipo, url, ordem, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$noticiaId, midia_video($nome) ? 'video' : 'imagem', $nome, $ordem]
            );
        }
    }

    // ----- Notificacoes ao publicar -----
    if ($status === 'publicado' && $notificar) {
        Database::run(
            "INSERT INTO `$tNotific` (funcionario_id, noticia_id, titulo, mensagem, tipo, lida, created_at)
             SELECT f.id, ?, ?, ?, 'noticia', 0, NOW()
             FROM `$tFunc` f
             WHERE NOT EXISTS (
                 SELECT 1 FROM `$tNotific` g WHERE g.noticia_id = ? AND g.funcionario_id = f.id
             )",
            [$noticiaId, mb_substr($titulo, 0, 160), mb_substr('Nova publicação: ' . $titulo, 0, 300), $noticiaId]
        );
    }
    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($novosArquivos as $nome) {
        delete_upload($nome);
    }
    respond_err($e instanceof RuntimeException && !($e instanceof PDOException)
        ? $e->getMessage() : 'Erro ao salvar a publicação.');
}
foreach ($arquivosAntigos as $nome) {
    delete_upload($nome);
}

respond_ok('Publicação salva com sucesso.', ['id' => $noticiaId]);
