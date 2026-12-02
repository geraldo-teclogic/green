<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

$tNoticias   = table('noticias');
$tCategorias = table('categorias');
$tAdmins     = table('admins');
$tLikes      = table('likes');
$tComentarios = table('comentarios');

// ---------------------------------------------------------------------
// Acoes rapidas (publicar / despublicar / arquivar / destaque)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    require_csrf();
    $acao = (string) $_POST['acao'];
    $id = (int) ($_POST['id'] ?? 0);

    $podeAlterar = in_array($acao, ['publicar', 'despublicar', 'arquivar', 'destaque'], true);
    if (!$podeAlterar && $acao !== 'excluir') {
        respond_err('Ação inválida.');
    }

    $noticia = $id > 0 ? Database::one("SELECT id, status, destaque FROM `$tNoticias` WHERE id = ? LIMIT 1", [$id]) : null;
    if (!$noticia) {
        respond_err('Publicação não encontrada.', 404);
    }

    if ($acao === 'publicar') {
        Database::run("UPDATE `$tNoticias` SET status = 'publicado', data_publicacao = COALESCE(data_publicacao, NOW()) WHERE id = ?", [$id]);
        respond_ok('Publicação publicada com sucesso.');
    }
    if ($acao === 'despublicar') {
        Database::run("UPDATE `$tNoticias` SET status = 'rascunho' WHERE id = ?", [$id]);
        respond_ok('Publicação movida para rascunho.');
    }
    if ($acao === 'arquivar') {
        Database::run("UPDATE `$tNoticias` SET status = 'arquivado' WHERE id = ?", [$id]);
        respond_ok('Publicação arquivada.');
    }
    if ($acao === 'destaque') {
        $novo = ((int) $noticia['destaque']) === 1 ? 0 : 1;
        Database::run("UPDATE `$tNoticias` SET destaque = ? WHERE id = ?", [$novo, $id]);
        respond_ok($novo ? 'Publicação marcada como destaque.' : 'Destaque removido.');
    }
}

// ---------------------------------------------------------------------
// Filtros / ordenacao / paginacao
// ---------------------------------------------------------------------
$status  = (string) ($_GET['status'] ?? '');
$catId   = (int) ($_GET['categoria'] ?? 0);
$busca   = trim((string) ($_GET['busca'] ?? ''));
$ordem   = (string) ($_GET['ordem'] ?? 'recentes');
$pagina  = max(1, (int) ($_GET['p'] ?? 1));

$ordemMap = [
    'recentes'   => 'n.created_at DESC',
    'antigas'    => 'n.created_at ASC',
    'publicadas' => 'n.data_publicacao DESC',
    'populares'  => 'n.visualizacoes DESC',
    'curtidas'   => 'curtidas DESC',
    'titulo'     => 'n.titulo ASC',
];
$ordemSql = $ordemMap[$ordem] ?? $ordemMap['recentes'];

$where = [];
$params = [];
if (in_array($status, ['rascunho', 'agendado', 'publicado', 'arquivado'], true)) {
    $where[] = 'n.status = ?';
    $params[] = $status;
}
if ($catId > 0) {
    $where[] = 'n.categoria_id = ?';
    $params[] = $catId;
}
if ($busca !== '') {
    $where[] = '(n.titulo LIKE ? OR n.resumo LIKE ?)';
    $params[] = '%' . $busca . '%';
    $params[] = '%' . $busca . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$total = (int) Database::scalar("SELECT COUNT(*) FROM `$tNoticias` n $whereSql", $params);
$pg = paginate($total, $pagina, itens_por_pagina());

$rows = Database::all(
    "SELECT n.id, n.titulo, n.status, n.destaque, n.imagem_capa, n.visualizacoes, n.data_publicacao, n.created_at,
            c.nome AS categoria_nome, c.cor AS categoria_cor,
            a.nome AS autor_nome,
            (SELECT COUNT(*) FROM `$tLikes` l WHERE l.noticia_id = n.id) AS curtidas,
            (SELECT COUNT(*) FROM `$tComentarios` co WHERE co.noticia_id = n.id AND co.status <> 'excluido') AS comentarios
     FROM `$tNoticias` n
     LEFT JOIN `$tCategorias` c ON c.id = n.categoria_id
     LEFT JOIN `$tAdmins` a ON a.id = n.autor_id
     $whereSql
     ORDER BY $ordemSql
     LIMIT " . (int) $pg['perPage'] . " OFFSET " . (int) $pg['offset'],
    $params
);

$categorias = Database::all("SELECT id, nome FROM `$tCategorias` ORDER BY ordem, nome");

// Base para paginacao mantendo filtros
$qs = $_GET;
unset($qs['p']);
$baseUrl = APP_URL . '/noticias.php' . ($qs ? '?' . http_build_query($qs) : '');

$page_title = 'Notícias';
$active = 'noticias';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green d-flex justify-content-between align-items-center">
    <span><i class="bi bi-newspaper me-1"></i> Publicações</span>
    <a href="<?= h(APP_URL) ?>/noticia_form.php" class="btn btn-sm btn-light text-success fw-semibold">
      <i class="bi bi-plus-lg me-1"></i> Nova publicação
    </a>
  </div>
  <div class="card-body py-2">
    <form method="get" action="<?= h(APP_URL) ?>/noticias.php" class="row g-2 align-items-end mb-2">
      <div class="col-6 col-md-3">
        <label class="form-label">Buscar</label>
        <input type="text" name="busca" class="form-control form-control-sm search-box" value="<?= h($busca) ?>" placeholder="título ou resumo">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">Todos</option>
          <?php foreach (['rascunho' => 'Rascunho', 'agendado' => 'Agendado', 'publicado' => 'Publicado', 'arquivado' => 'Arquivado'] as $k => $lbl): ?>
            <option value="<?= h($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Categoria</label>
        <select name="categoria" class="form-select form-select-sm">
          <option value="">Todas</option>
          <?php foreach ($categorias as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= $catId === (int) $c['id'] ? ' selected' : '' ?>><?= h((string) $c['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Ordenar</label>
        <select name="ordem" class="form-select form-select-sm">
          <?php foreach (['recentes' => 'Mais recentes', 'antigas' => 'Mais antigas', 'publicadas' => 'Publicação', 'populares' => 'Mais vistas', 'curtidas' => 'Mais curtidas', 'titulo' => 'Título (A-Z)'] as $k => $lbl): ?>
            <option value="<?= h($k) ?>"<?= $ordem === $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button class="btn btn-sm btn-success flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filtrar</button>
        <a class="btn btn-sm btn-outline-secondary" href="<?= h(APP_URL) ?>/noticias.php">Limpar</a>
      </div>
    </form>

    <div class="table-toolbar mb-1">
      <span class="text-muted text-tiny">
        <span class="chip"><?= (int) $total ?> registro(s)</span>
        <?php if ($total > 0): ?>
          exibindo <?= (int) $pg['from'] ?>–<?= (int) $pg['to'] ?>
        <?php endif; ?>
      </span>
      <div><?= render_pagination($pg, $baseUrl) ?></div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th class="col-acoes">Ações</th>
            <th>Capa</th>
            <th>Título</th>
            <th>Categoria</th>
            <th>Autor</th>
            <th>Status</th>
            <th class="text-center">Dest.</th>
            <th class="text-center">Curt.</th>
            <th class="text-center">Com.</th>
            <th class="text-center">Views</th>
            <th>Publicação</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="11" class="text-center text-muted py-4">Nenhuma publicação encontrada.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="col-acoes">
                <div class="btn-group btn-group-sm" role="group">
                  <a href="<?= h(APP_URL) ?>/noticia_form.php?id=<?= (int) $r['id'] ?>" class="btn btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                  <?php if ($r['status'] !== 'publicado'): ?>
                    <button type="button" class="btn btn-outline-success" data-acao="publicar" data-id="<?= (int) $r['id'] ?>" title="Publicar"><i class="bi bi-send"></i></button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary" data-acao="despublicar" data-id="<?= (int) $r['id'] ?>" title="Despublicar"><i class="bi bi-arrow-return-left"></i></button>
                  <?php endif; ?>
                  <button type="button" class="btn <?= ((int) $r['destaque'] === 1) ? 'btn-warning' : 'btn-outline-warning' ?>" data-acao="destaque" data-id="<?= (int) $r['id'] ?>" title="Destaque"><i class="bi bi-star<?= ((int) $r['destaque'] === 1) ? '-fill' : '' ?>"></i></button>
                  <button type="button" class="btn btn-outline-danger" data-excluir="<?= (int) $r['id'] ?>" title="Excluir"><i class="bi bi-trash"></i></button>
                </div>
              </td>
              <td>
                <?php if (midia_video((string) $r['imagem_capa'])): ?>
                  <span class="thumb d-inline-flex align-items-center justify-content-center" aria-label="Capa em vídeo"><i class="bi bi-play-btn"></i></span>
                <?php elseif (!empty($r['imagem_capa'])): ?>
                  <img src="<?= h(upload_url((string) $r['imagem_capa'])) ?>" alt="" class="thumb">
                <?php else: ?>
                  <span class="thumb d-inline-flex align-items-center justify-content-center text-muted"><i class="bi bi-image"></i></span>
                <?php endif; ?>
              </td>
              <td><?= h(mb_strimwidth((string) $r['titulo'], 0, 64, '…', 'UTF-8')) ?></td>
              <td>
                <?php if (!empty($r['categoria_nome'])): ?>
                  <span class="chip" style="border-left:3px solid <?= h((string) ($r['categoria_cor'] ?: '#5d7e62')) ?>"><?= h((string) $r['categoria_nome']) ?></span>
                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
              </td>
              <td class="text-muted"><?= h((string) ($r['autor_nome'] ?: '—')) ?></td>
              <td><?= status_badge((string) $r['status']) ?></td>
              <td class="text-center"><?= ((int) $r['destaque'] === 1) ? '<i class="bi bi-star-fill text-warning"></i>' : '<i class="bi bi-star text-muted"></i>' ?></td>
              <td class="text-center"><?= (int) $r['curtidas'] ?></td>
              <td class="text-center"><?= (int) $r['comentarios'] ?></td>
              <td class="text-center text-muted"><?= (int) $r['visualizacoes'] ?></td>
              <td class="text-nowrap"><?= h(format_data((string) ($r['data_publicacao'] ?: $r['created_at']), true)) ?></td>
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
    var fd = new FormData();
    fd.append('acao', this.dataset.acao);
    fd.append('id', this.dataset.id);
    Green.post(Green.appUrl + '/noticias.php', fd).then(function (r) {
      Green.toast(r.message, r.ok ? 'success' : 'danger');
      if (r.ok) { setTimeout(function () { location.reload(); }, 600); }
    }).catch(function (e) { Green.toast(e.message, 'danger'); });
  });
});
document.querySelectorAll('[data-excluir]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = this.dataset.excluir;
    Green.confirm('Excluir esta publicação e todas as mídias vinculadas?', function () {
      var fd = new FormData();
      fd.append('id', id);
      Green.post(Green.appUrl + '/noticia_excluir.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function () { location.reload(); }, 600); }
      }).catch(function (e) { Green.toast(e.message, 'danger'); });
    });
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
