<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$tFunc = table('funcionarios');

$mesAtual = (int) date('n');
$anoAtual = (int) date('Y');
$mes = max(1, min(12, (int) ($_GET['mes'] ?? $mesAtual)));
$ano = max(1900, min(2100, (int) ($_GET['ano'] ?? $anoAtual)));

$meses = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

$hoje = Database::all(
    "SELECT id, nome, matricula, datanasc, foto, YEAR(CURDATE()) - YEAR(datanasc) AS idade
     FROM `$tFunc`
     WHERE datanasc IS NOT NULL
       AND MONTH(datanasc) = MONTH(CURDATE()) AND DAY(datanasc) = DAY(CURDATE())
     ORDER BY nome"
);

$doMes = Database::all(
    "SELECT id, nome, matricula, datanasc, foto,
            DAY(datanasc) AS dia,
            YEAR(?) - YEAR(datanasc) AS idade
     FROM `$tFunc`
     WHERE datanasc IS NOT NULL AND MONTH(datanasc) = ?
     ORDER BY DAY(datanasc), nome",
    [$ano, $mes]
);

$page_title = 'Aniversariantes';
$active = 'aniversariantes';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header" style="background:#fa3e3e;color:#fff;border-radius:15px 15px 0 0;">
        <i class="bi bi-balloon-heart-fill me-1"></i> Aniversariantes de hoje (<?= h(date('d/m/Y')) ?>)
      </div>
      <div class="card-body py-2">
        <?php if (!$hoje): ?>
          <p class="text-muted mb-0 small py-2">Nenhum aniversariante hoje.</p>
        <?php else: ?>
          <ul class="list-unstyled mb-0">
            <?php foreach ($hoje as $f): $uri = avatar_data_uri($f['foto']); ?>
              <li class="d-flex align-items-center gap-2 py-2 border-bottom">
                <?php if ($uri): ?>
                  <img src="<?= h($uri) ?>" class="avatar" alt="">
                <?php else: ?>
                  <span class="avatar"><?= h(avatar_iniciais((string) $f['nome'])) ?></span>
                <?php endif; ?>
                <span class="flex-grow-1">
                  <strong><?= h((string) $f['nome']) ?></strong><br>
                  <span class="text-muted text-tiny">mat. <?= h((string) $f['matricula']) ?> · <i class="bi bi-cake2"></i> <?= (int) $f['idade'] ?> anos</span>
                </span>
                <i class="bi bi-gift-fill text-danger fs-5"></i>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header green d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-heart me-1"></i> Aniversariantes do mês</span>
        <form method="get" action="<?= h(APP_URL) ?>/aniversariantes.php" class="d-flex gap-1">
          <select name="mes" class="form-select form-select-sm" style="width:auto;">
            <?php foreach ($meses as $k => $lbl): ?>
              <option value="<?= (int) $k ?>"<?= $mes === (int) $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="ano" class="form-control form-control-sm" style="width:90px;" value="<?= (int) $ano ?>">
          <button class="btn btn-sm btn-light text-success" type="submit"><i class="bi bi-funnel"></i></button>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th class="text-center" style="width:60px;">Dia</th>
              <th class="text-center" style="width:52px;">Foto</th>
              <th>Nome</th>
              <th>Matrícula</th>
              <th>Nascimento</th>
              <th class="text-center">Idade</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$doMes): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Nenhum aniversariante em <?= h($meses[$mes]) ?>.</td></tr>
            <?php endif; ?>
            <?php foreach ($doMes as $f):
              $uri = avatar_data_uri($f['foto']);
              $isHoje = ((int) $f['dia'] === (int) date('j') && $mes === $mesAtual);
              ?>
              <tr<?= $isHoje ? ' style="background:#fff6e3;"' : '' ?>>
                <td class="text-center fw-bold"><?= (int) $f['dia'] ?><?= $isHoje ? ' <i class="bi bi-star-fill text-warning"></i>' : '' ?></td>
                <td class="text-center">
                  <?php if ($uri): ?>
                    <img src="<?= h($uri) ?>" class="avatar" alt="">
                  <?php else: ?>
                    <span class="avatar"><?= h(avatar_iniciais((string) $f['nome'])) ?></span>
                  <?php endif; ?>
                </td>
                <td class="fw-semibold"><?= h((string) $f['nome']) ?></td>
                <td><code><?= h((string) $f['matricula']) ?></code></td>
                <td><?= h(format_data($f['datanasc'] === null ? null : (string) $f['datanasc'])) ?></td>
                <td class="text-center"><span class="chip"><?= (int) $f['idade'] ?> anos</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
