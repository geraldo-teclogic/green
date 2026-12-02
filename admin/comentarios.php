<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'moderador']);

$tCom        = table('comentarios');
$tNoticias   = table('noticias');
$tFunc       = table('funcionarios');

// ---------------------------------------------------------------------
// Acoes de moderacao
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    $com = Database::one("SELECT id, status FROM `$tCom` WHERE id = ? LIMIT 1", [$id]);
    if (!$com) {
        respond_err('Comentário não encontrado.', 404);
    }

    if ($acao === 'ocultar') {
        Database::run("UPDATE `$tCom` SET status = 'oculto' WHERE id = ?", [$id]);
        respond_ok('Comentário ocultado.');
    }
    if ($acao === 'reativar') {
        Database::run("UPDATE `$tCom` SET status = 'ativo' WHERE id = ?", [$id]);
        respond_ok('Comentário reativado.');
    }
    if ($acao === 'excluir') {
        Database::run("UPDATE `$tCom` SET status = 'excluido' WHERE id = ?", [$id]);
        respond_ok('Comentário marcado como excluído.');
    }
    respond_err('Ação inválida.');
}

// ---------------------------------------------------------------------
// Filtros / paginacao
// ---------------------------------------------------------------------
$status = (string) ($_GET['status'] ?? '');
$busca  = trim((string) ($_GET['busca'] ?? ''));
$pagina = max(1, (int) ($_GET['p'] ?? 1));

$where = [];
$params = [];
if (in_array($status, ['ativo', 'oculto', 'excluido'], true)) {
    $where[] = 'co.status = ?';
    $params[] = $status;
}
if ($busca !== '') {
    $where[] = '(co.comentario LIKE ? OR f.nome LIKE ?)';
    $params[] = '%' . $busca . '%';
    $params[] = '%' . $busca . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$total = (int) Database::scalar(
    "SELECT COUNT(*) FROM `$tCom` co LEFT JOIN `$tFunc` f ON f.id = co.funcionario_id $whereSql",
    $params
);
$pg = paginate($total, $pagina, itens_por_pagina());

$rows = Database::all(
    "SELECT co.id, co.comentario, co.status, co.created_at,
            f.nome AS autor_nome, f.matricula AS autor_matricula, f.foto AS autor_foto,
            n.id AS noticia_id, n.titulo AS noticia_titulo
     FROM `$tCom` co
     LEFT JOIN `$tFunc` f ON f.id = co.funcionario_id
     LEFT JOIN `$tNoticias` n ON n.id = co.noticia_id
     $whereSql
     ORDER BY co.created_at DESC
     LIMIT " . (int) $pg['perPage'] . " OFFSET " . (int) $pg['offset'],
    $params
);

$qs = $_GET;
unset($qs['p']);
$baseUrl = APP_URL . '/comentarios.php' . ($qs ? '?' . http_build_query($qs) : '');

$page_title = 'Comentários';
$active = 'comentarios';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green"><i class="bi bi-chat-dots me-1"></i> Moderação de comentários</div>
  <div class="card-body py-2">
    <form method="get" action="<?= h(APP_URL) ?>/comentarios.php" class="row g-2 align-items-end mb-2">
      <div class="col-6 col-md-4">
        <label class="form-label">Buscar</label>
        <input type="text" name="busca" class="form-control form-control-sm search-box" value="<?= h($busca) ?>" placeholder="comentário ou autor">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">Todos</option>
          <?php foreach (['ativo' => 'Ativo', 'oculto' => 'Oculto', 'excluido' => 'Excluído'] as $k => $lbl): ?>
            <option value="<?= h($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button class="btn btn-sm btn-success flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filtrar</button>
        <a class="btn btn-sm btn-outline-secondary" href="<?= h(APP_URL) ?>/comentarios.php">Limpar</a>
      </div>
    </form>

    <div class="table-toolbar mb-1">
      <span class="text-muted text-tiny">
        <span class="chip"><?= (int) $total ?> comentário(s)</span>
        <?php if ($total > 0): ?>exibindo <?= (int) $pg['from'] ?>–<?= (int) $pg['to'] ?><?php endif; ?>
      </span>
      <div><?= render_pagination($pg, $baseUrl) ?></div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th class="col-acoes">Ações</th>
            <th>Autor</th>
            <th>Comentário</th>
            <th>Publicação</th>
            <th>Data</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Nenhum comentário encontrado.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r):
            $uri = avatar_data_uri($r['autor_foto']);
            ?>
            <tr>
              <td class="col-acoes">
                <div class="btn-group btn-group-sm">
                  <?php if ($r['status'] !== 'oculto'): ?>
                    <button type="button" class="btn btn-outline-warning" data-acao="ocultar" data-id="<?= (int) $r['id'] ?>" title="Ocultar"><i class="bi bi-eye-slash"></i></button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline-success" data-acao="reativar" data-id="<?= (int) $r['id'] ?>" title="Reativar"><i class="bi bi-eye"></i></button>
                  <?php endif; ?>
                  <?php if ($r['status'] !== 'excluido'): ?>
                    <button type="button" class="btn btn-outline-danger" data-acao="excluir" data-id="<?= (int) $r['id'] ?>" title="Excluir"><i class="bi bi-trash"></i></button>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($uri): ?>
                    <img src="<?= h($uri) ?>" class="avatar" alt="">
                  <?php else: ?>
                    <span class="avatar"><?= h(avatar_iniciais((string) ($r['autor_nome'] ?: '?'))) ?></span>
                  <?php endif; ?>
                  <span>
                    <?= h((string) ($r['autor_nome'] ?: 'Funcionário')) ?><br>
                    <span class="text-muted text-tiny">mat. <?= h((string) ($r['autor_matricula'] ?: '—')) ?></span>
                  </span>
                </div>
              </td>
              <td style="max-width:380px;"><?= h(mb_strimwidth((string) $r['comentario'], 0, 220, '…', 'UTF-8')) ?></td>
              <td>
                <?php if (!empty($r['noticia_titulo'])): ?>
                  <?php if (pode_publicacoes()): ?>
                    <a class="text-decoration-none" href="<?= h(APP_URL) ?>/noticia_form.php?id=<?= (int) $r['noticia_id'] ?>"><?= h(mb_strimwidth((string) $r['noticia_titulo'], 0, 40, '…', 'UTF-8')) ?></a>
                  <?php else: ?>
                    <?= h(mb_strimwidth((string) $r['noticia_titulo'], 0, 40, '…', 'UTF-8')) ?>
                  <?php endif; ?>
                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
              </td>
              <td class="text-nowrap"><?= h(format_data((string) $r['created_at'], true)) ?></td>
              <td class="text-center"><?= comentario_badge((string) $r['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex justify-content-end mt-2"><?= render_pagination($pg, $baseUrl) ?></div>
  </div>
</div>
<?php
$page_scripts = <<<'HTML'
<script>
document.querySelectorAll('[data-acao]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var acao = this.dataset.acao, id = this.dataset.id;
    var exec = function () {
      var fd = new FormData();
      fd.append('acao', acao); fd.append('id', id);
      Green.post(Green.appUrl + '/comentarios.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function () { location.reload(); }, 500); }
      }).catch(function (e) { Green.toast(e.message, 'danger'); });
    };
    if (acao === 'excluir') {
      Green.confirm('Marcar este comentário como excluído?', exec);
    } else { exec(); }
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
