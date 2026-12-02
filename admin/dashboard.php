<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$tNoticias     = table('noticias');
$tLikes        = table('likes');
$tComentarios  = table('comentarios');
$tFunc         = table('funcionarios');
$tCategorias   = table('categorias');
$tAdmins       = table('admins');

$totalPublicadas = (int) Database::scalar("SELECT COUNT(*) FROM `$tNoticias` WHERE status = 'publicado'");
$totalFuncionarios = (int) Database::scalar("SELECT COUNT(*) FROM `$tFunc`");
$totalCurtidas   = (int) Database::scalar("SELECT COUNT(*) FROM `$tLikes`");
$totalComentarios = (int) Database::scalar("SELECT COUNT(*) FROM `$tComentarios` WHERE status <> 'excluido'");

$recentes = Database::all(
    "SELECT n.id, n.titulo, n.status, n.data_publicacao, n.created_at, c.nome AS categoria_nome, c.cor AS categoria_cor
     FROM `$tNoticias` n
     LEFT JOIN `$tCategorias` c ON c.id = n.categoria_id
     ORDER BY n.created_at DESC LIMIT 6"
);

$maisCurtidas = Database::all(
    "SELECT n.id, n.titulo,
            (SELECT COUNT(*) FROM `$tLikes` l WHERE l.noticia_id = n.id) AS curtidas
     FROM `$tNoticias` n
     WHERE n.status = 'publicado'
     ORDER BY curtidas DESC, n.data_publicacao DESC LIMIT 6"
);

$aniversariantesHoje = Database::all(
    "SELECT id, nome, matricula, datanasc FROM `$tFunc`
     WHERE datanasc IS NOT NULL
       AND MONTH(datanasc) = MONTH(CURDATE()) AND DAY(datanasc) = DAY(CURDATE())
     ORDER BY nome LIMIT 20"
);

$page_title = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="card stat-card">
      <div class="stat-body">
        <div class="stat-icon"><i class="bi bi-newspaper"></i></div>
        <div>
          <div class="stat-value"><?= number_format($totalPublicadas, 0, ',', '.') ?></div>
          <div class="stat-label">Publ. publicadas</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card alt">
      <div class="stat-body">
        <div class="stat-icon"><i class="bi bi-people"></i></div>
        <div>
          <div class="stat-value"><?= number_format($totalFuncionarios, 0, ',', '.') ?></div>
          <div class="stat-label">Funcionários</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card light">
      <div class="stat-body">
        <div class="stat-icon"><i class="bi bi-hand-thumbs-up"></i></div>
        <div>
          <div class="stat-value"><?= number_format($totalCurtidas, 0, ',', '.') ?></div>
          <div class="stat-label">Curtidas</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card danger">
      <div class="stat-body">
        <div class="stat-icon"><i class="bi bi-chat-dots"></i></div>
        <div>
          <div class="stat-value"><?= number_format($totalComentarios, 0, ',', '.') ?></div>
          <div class="stat-label">Comentários</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header green d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-1"></i> Publicações recentes</span>
        <?php if (pode_publicacoes()): ?>
          <a href="<?= h(APP_URL) ?>/noticias.php" class="small text-white text-decoration-none">ver todas <i class="bi bi-arrow-right"></i></a>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr><th>Título</th><th>Categoria</th><th>Status</th><th>Data</th></tr>
          </thead>
          <tbody>
            <?php if (!$recentes): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Nenhuma publicação cadastrada.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentes as $r): ?>
              <tr>
                <td>
                  <?php if (pode_publicacoes()): ?>
                    <a href="<?= h(APP_URL) ?>/noticia_form.php?id=<?= (int) $r['id'] ?>" class="text-decoration-none fw-semibold">
                      <?= h(mb_strimwidth((string) $r['titulo'], 0, 60, '…', 'UTF-8')) ?>
                    </a>
                  <?php else: ?>
                    <?= h(mb_strimwidth((string) $r['titulo'], 0, 60, '…', 'UTF-8')) ?>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($r['categoria_nome'])): ?>
                    <span class="chip" style="border-left:3px solid <?= h((string) ($r['categoria_cor'] ?: '#5d7e62')) ?>"><?= h((string) $r['categoria_nome']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td><?= status_badge((string) $r['status']) ?></td>
                <td class="text-nowrap"><?= h(format_data((string) ($r['data_publicacao'] ?: $r['created_at']), true)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header dark"><i class="bi bi-trophy me-1"></i> Publicações mais curtidas</div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>#</th><th>Título</th><th class="text-end">Curtidas</th></tr></thead>
          <tbody>
            <?php if (!$maisCurtidas): ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Sem dados.</td></tr>
            <?php endif; ?>
            <?php foreach ($maisCurtidas as $i => $m): ?>
              <tr>
                <td class="text-muted"><?= (int) $i + 1 ?></td>
                <td><?= h(mb_strimwidth((string) $m['titulo'], 0, 42, '…', 'UTF-8')) ?></td>
                <td class="text-end"><span class="badge text-bg-success badge-status"><?= (int) $m['curtidas'] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-gift text-danger me-1"></i> Aniversariantes de hoje</span>
        <a href="<?= h(APP_URL) ?>/aniversariantes.php" class="small text-decoration-none">ver mês <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="card-body py-2">
        <?php if (!$aniversariantesHoje): ?>
          <p class="text-muted mb-0 small">Nenhum aniversariante hoje.</p>
        <?php else: ?>
          <ul class="list-unstyled mb-0">
            <?php foreach ($aniversariantesHoje as $a): ?>
              <li class="d-flex align-items-center gap-2 py-1">
                <span class="avatar"><?= h(avatar_iniciais((string) $a['nome'])) ?></span>
                <span class="flex-grow-1"><?= h((string) $a['nome']) ?></span>
                <span class="text-muted text-tiny">mat. <?= h((string) $a['matricula']) ?></span>
                <i class="bi bi-balloon-heart-fill text-danger"></i>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
