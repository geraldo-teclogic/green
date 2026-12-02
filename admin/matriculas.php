<?php
declare(strict_types=1);
/**
 * GREEN CONECTA - Atualizar Matriculas
 * Importa uma planilha Excel (.xlsx) para a tabela de funcionarios,
 * usando a MATRICULA como chave (registros existentes sao sobrescritos).
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/importar_matriculas.php';

require_nivel(['administrador']);

$tFuncionarios = table('funcionarios');
$extensoes = ['xlsx', 'xlsm'];

// ---------------------------------------------------------------------
// Acoes
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'importar') {
        $arquivo = $_FILES['arquivo'] ?? null;
        if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            respond_err('Selecione o arquivo .xlsx para importar.');
        }
        if ((int) $arquivo['error'] !== UPLOAD_ERR_OK) {
            respond_err('Falha no envio do arquivo (código ' . (int) $arquivo['error'] . ').');
        }
        if (!is_uploaded_file((string) $arquivo['tmp_name'])) {
            respond_err('Arquivo inválido.');
        }
        if ((int) $arquivo['size'] > 10 * 1024 * 1024) {
            respond_err('O arquivo excede o limite de 10 MB.');
        }
        if (!in_array(strtolower((string) pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION)), $extensoes, true)) {
            respond_err('Formato não suportado. Envie um arquivo .xlsx.');
        }

        try {
            $linhas  = xlsx_ler_linhas((string) $arquivo['tmp_name']);
            $colunas = matriculas_mapear_colunas($linhas);
            $resumo  = matriculas_importar($linhas, $colunas, $tFuncionarios);
        } catch (Throwable $e) {
            respond_err($e->getMessage());
        }

        if ($resumo['total'] === 0) {
            respond_err('A planilha não possui linhas com matrícula para importar.');
        }

        respond_ok(
            sprintf(
                'Importação concluída: %d incluída(s), %d atualizada(s), %d ignorada(s).',
                $resumo['inseridos'],
                $resumo['atualizados'],
                $resumo['ignorados']
            ),
            ['resumo' => $resumo]
        );
    }

    respond_err('Ação inválida.');
}

// ---------------------------------------------------------------------
// Listagem
// ---------------------------------------------------------------------
$busca = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($busca !== '') {
    $where  = 'WHERE matricula LIKE ? OR nome LIKE ?';
    $params = ['%' . $busca . '%', '%' . $busca . '%'];
}

$total = (int) Database::scalar("SELECT COUNT(*) FROM `$tFuncionarios` $where", $params);
$pag   = paginate($total, (int) ($_GET['p'] ?? 1), itens_por_pagina());
$registros = Database::all(
    "SELECT id, matricula, nome, datanasc FROM `$tFuncionarios` $where ORDER BY nome, matricula LIMIT {$pag['perPage']} OFFSET {$pag['offset']}",
    $params
);

$baseUrl = APP_URL . '/matriculas.php' . ($busca !== '' ? '?q=' . rawurlencode($busca) : '');

$page_title = 'Atualizar Matrículas';
$active = 'matriculas';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green d-flex justify-content-between align-items-center">
    <span><i class="bi bi-person-vcard me-1"></i> Atualizar Matrículas</span>
    <button class="btn btn-sm btn-light text-success fw-semibold" data-bs-toggle="modal" data-bs-target="#importarModal">
      <i class="bi bi-file-earmark-excel me-1"></i> Importar Excel
    </button>
  </div>
  <div class="card-body py-2">
    <div class="table-toolbar mb-2">
      <span class="text-muted text-tiny"><span class="chip"><?= (int) $total ?> funcionário(s)</span></span>
      <form class="d-flex gap-1 ms-auto" method="get" action="<?= h(APP_URL) ?>/matriculas.php">
        <input type="search" class="form-control form-control-sm campo-critico" name="q" value="<?= h($busca) ?>" placeholder="Matrícula ou nome" style="max-width:240px">
        <button class="btn btn-sm btn-outline-secondary" type="submit" title="Buscar"><i class="bi bi-search"></i></button>
        <?php if ($busca !== ''): ?>
          <a class="btn btn-sm btn-outline-secondary" href="<?= h(APP_URL) ?>/matriculas.php" title="Limpar"><i class="bi bi-x-lg"></i></a>
        <?php endif; ?>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Matrícula</th>
            <th>Nome</th>
            <th>Data de nascimento</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$registros): ?>
            <tr><td colspan="3" class="text-center text-muted py-4">Nenhum funcionário encontrado.</td></tr>
          <?php endif; ?>
          <?php foreach ($registros as $r): ?>
            <tr>
              <td><span class="badge text-bg-warning font-monospace"><?= h((string) $r['matricula']) ?></span></td>
              <td class="fw-semibold"><?= h((string) ($r['nome'] ?: '—')) ?></td>
              <td><?= h(format_data((string) $r['datanasc'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex justify-content-between align-items-center">
      <span class="text-muted text-tiny">Exibindo <?= (int) $pag['from'] ?>–<?= (int) $pag['to'] ?> de <?= (int) $total ?></span>
      <?= render_pagination($pag, $baseUrl) ?>
    </div>
  </div>
</div>

<div class="modal fade" id="importarModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formImportar" method="post" action="<?= h(APP_URL) ?>/matriculas.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="importar">
        <div class="modal-header green">
          <h6 class="modal-title mb-0"><i class="bi bi-file-earmark-excel me-1"></i> Importar planilha</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted text-tiny mb-2">
            A planilha deve conter as colunas <strong>MATRICULA</strong>, <strong>NOME</strong> e <strong>DATANASC</strong>.
            Matrículas já cadastradas serão atualizadas; as novas serão incluídas.
          </p>
          <label class="form-label" for="arquivo">Arquivo Excel (.xlsx) *</label>
          <input type="file" class="form-control form-control-sm campo-critico" id="arquivo" name="arquivo" accept=".xlsx,.xlsm" required>
          <div class="form-text">Tamanho máximo: 10 MB.</div>
          <div id="importarProgresso" class="alert alert-secondary py-2 mt-3 mb-0 d-none text-tiny">
            <span class="spinner-border spinner-border-sm me-2"></span> Importando, aguarde...
          </div>
          <div id="importarResumo" class="mt-3 d-none"></div>
        </div>
        <div class="modal-footer py-1">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sm text-white" id="btnImportar" style="background:#5d7e62;">
            <i class="bi bi-upload me-1"></i> Importar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$page_scripts = <<<'HTML'
<script>
var formImportar = document.getElementById('formImportar');
formImportar.addEventListener('submit', function (e) {
  e.preventDefault();
  var progresso = document.getElementById('importarProgresso');
  var resumo = document.getElementById('importarResumo');
  var botao = document.getElementById('btnImportar');

  resumo.classList.add('d-none');
  resumo.innerHTML = '';
  progresso.classList.remove('d-none');
  botao.disabled = true;

  Green.post(formImportar.action, new FormData(formImportar)).then(function (r) {
    progresso.classList.add('d-none');
    botao.disabled = false;
    Green.toast(r.message, r.ok ? 'success' : 'danger');
    if (!r.ok || !r.resumo) { return; }

    var box = document.createElement('div');
    box.className = 'alert alert-success py-2 mb-0 text-tiny';
    ['Total de linhas: ' + r.resumo.total,
     'Incluídos: ' + r.resumo.inseridos + ' · Atualizados: ' + r.resumo.atualizados + ' · Ignorados: ' + r.resumo.ignorados
    ].forEach(function (texto) {
      var div = document.createElement('div');
      div.textContent = texto;
      box.appendChild(div);
    });
    if (r.resumo.detalhes && r.resumo.detalhes.length) {
      var ul = document.createElement('ul');
      ul.className = 'mb-0 mt-1 ps-3';
      r.resumo.detalhes.forEach(function (texto) {
        var li = document.createElement('li');
        li.textContent = texto;
        ul.appendChild(li);
      });
      box.appendChild(ul);
    }
    resumo.appendChild(box);
    resumo.classList.remove('d-none');
    setTimeout(function () { location.reload(); }, 2500);
  }).catch(function (err) {
    progresso.classList.add('d-none');
    botao.disabled = false;
    Green.toast(err.message, 'danger');
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
