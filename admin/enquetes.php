<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

$tEnq  = table('enquetes');
$tOp   = table('enquetes_opcoes');
$tVoto = table('enquetes_votos');

/** Badge de status da enquete. */
function enquete_status_badge(string $status): string
{
    $map = [
        'agendada'  => ['Agendada', 'primary'],
        'ativa'     => ['Ativa', 'success'],
        'encerrada' => ['Encerrada', 'secondary'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge text-bg-' . $class . ' badge-status">' . h($label) . '</span>';
}

/** Status calculado a partir do periodo de postagem. */
function enquete_status_calc(?string $inicio, ?string $fim): string
{
    $agora = time();
    $ini = $inicio ? strtotime($inicio) : false;
    $f = $fim ? strtotime($fim) : false;
    if ($ini !== false && $agora < $ini) {
        return 'agendada';
    }
    if ($f !== false && $agora > $f) {
        return 'encerrada';
    }
    return 'ativa';
}

/** Converte datetime do banco (Y-m-d H:i:s) para <input type="datetime-local">. */
function enquete_dt_local(?string $valor): string
{
    if (!$valor) {
        return '';
    }
    $ts = strtotime($valor);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
}

// ---------------------------------------------------------------------
// Status automatico: agendada -> ativa -> encerrada
// ---------------------------------------------------------------------
Database::run("UPDATE `$tEnq` SET status = 'ativa' WHERE status = 'agendada' AND data_inicio <= NOW() AND data_fim >= NOW()");
Database::run("UPDATE `$tEnq` SET status = 'encerrada' WHERE status <> 'encerrada' AND data_fim < NOW()");

// ---------------------------------------------------------------------
// Resultados (AJAX/JSON)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['acao'] ?? '') === 'resultados') {
    $id = (int) ($_GET['id'] ?? 0);
    $enquete = Database::one("SELECT * FROM `$tEnq` WHERE id = ? LIMIT 1", [$id]);
    if (!$enquete) {
        json_out(['ok' => false, 'message' => 'Enquete não encontrada.'], 404);
    }
    $opcoes = Database::all(
        "SELECT o.id, o.texto, (SELECT COUNT(*) FROM `$tVoto` v WHERE v.opcao_id = o.id) AS votos
         FROM `$tOp` o WHERE o.enquete_id = ? ORDER BY o.ordem, o.id",
        [$id]
    );
    $total = 0;
    foreach ($opcoes as $o) {
        $total += (int) $o['votos'];
    }
    $itens = [];
    foreach ($opcoes as $o) {
        $votos = (int) $o['votos'];
        $itens[] = [
            'texto'      => (string) $o['texto'],
            'votos'      => $votos,
            'percentual' => $total > 0 ? round($votos * 100 / $total, 1) : 0,
        ];
    }
    json_out([
        'ok'     => true,
        'titulo' => (string) $enquete['titulo'],
        'total'  => $total,
        'opcoes' => $itens,
    ]);
}

// ---------------------------------------------------------------------
// Acoes
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'salvar') {
        $id = (int) ($_POST['id'] ?? 0);
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $tipo = (string) ($_POST['tipo'] ?? 'unica');
        $mostrar = isset($_POST['mostrar_resultados']) ? 1 : 0;

        if ($titulo === '') {
            respond_err('Informe o título/pergunta da enquete.');
        }
        if (!in_array($tipo, ['unica', 'multipla'], true)) {
            $tipo = 'unica';
        }

        $iniTs = strtotime(trim((string) ($_POST['data_inicio'] ?? '')));
        $fimTs = strtotime(trim((string) ($_POST['data_fim'] ?? '')));
        if ($iniTs === false) {
            respond_err('Informe a data/hora de início.');
        }
        if ($fimTs === false) {
            respond_err('Informe a data/hora de encerramento.');
        }
        if ($fimTs <= $iniTs) {
            respond_err('A data/hora final deve ser posterior à inicial.');
        }

        $lista = [];
        if (is_array($_POST['opcoes'] ?? null)) {
            foreach ($_POST['opcoes'] as $texto) {
                $texto = trim((string) $texto);
                if ($texto !== '') {
                    $lista[] = $texto;
                }
            }
        }
        $lista = array_slice($lista, 0, 20);

        $inicioSql = date('Y-m-d H:i:s', $iniTs);
        $fimSql = date('Y-m-d H:i:s', $fimTs);
        $status = enquete_status_calc($inicioSql, $fimSql);

        if ($id > 0) {
            $existente = Database::one("SELECT id FROM `$tEnq` WHERE id = ? LIMIT 1", [$id]);
            if (!$existente) {
                respond_err('Enquete não encontrada.', 404);
            }
            Database::run(
                "UPDATE `$tEnq` SET titulo = ?, descricao = ?, tipo = ?, status = ?,
                        data_inicio = ?, data_fim = ?, mostrar_resultados = ? WHERE id = ?",
                [$titulo, $descricao ?: null, $tipo, $status, $inicioSql, $fimSql, $mostrar, $id]
            );
            // As opções só podem ser alteradas enquanto não houver votos.
            $votos = (int) Database::scalar("SELECT COUNT(*) FROM `$tVoto` WHERE enquete_id = ?", [$id]);
            if ($votos === 0) {
                if (count($lista) < 2) {
                    respond_err('Informe ao menos 2 opções de resposta.');
                }
                Database::run("DELETE FROM `$tOp` WHERE enquete_id = ?", [$id]);
                $ordem = 0;
                foreach ($lista as $texto) {
                    Database::insert(
                        "INSERT INTO `$tOp` (enquete_id, texto, ordem, created_at) VALUES (?, ?, ?, NOW())",
                        [$id, $texto, $ordem++]
                    );
                }
            }
            respond_ok('Enquete atualizada com sucesso.');
        }

        if (count($lista) < 2) {
            respond_err('Informe ao menos 2 opções de resposta.');
        }
        $novoId = Database::insert(
            "INSERT INTO `$tEnq` (titulo, descricao, tipo, status, data_inicio, data_fim, mostrar_resultados, autor_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [$titulo, $descricao ?: null, $tipo, $status, $inicioSql, $fimSql, $mostrar, admin_id()]
        );
        $ordem = 0;
        foreach ($lista as $texto) {
            Database::insert(
                "INSERT INTO `$tOp` (enquete_id, texto, ordem, created_at) VALUES (?, ?, ?, NOW())",
                [$novoId, $texto, $ordem++]
            );
        }
        respond_ok('Enquete criada com sucesso.');
    }

    if ($acao === 'encerrar') {
        $id = (int) ($_POST['id'] ?? 0);
        $e = Database::one("SELECT id FROM `$tEnq` WHERE id = ? LIMIT 1", [$id]);
        if (!$e) {
            respond_err('Enquete não encontrada.', 404);
        }
        Database::run("UPDATE `$tEnq` SET status = 'encerrada' WHERE id = ?", [$id]);
        respond_ok('Enquete encerrada. A votação foi bloqueada.');
    }

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        $e = Database::one("SELECT id FROM `$tEnq` WHERE id = ? LIMIT 1", [$id]);
        if (!$e) {
            respond_err('Enquete não encontrada.', 404);
        }
        Database::run("DELETE FROM `$tEnq` WHERE id = ?", [$id]);
        respond_ok('Enquete excluída com sucesso.');
    }

    respond_err('Ação inválida.');
}

// ---------------------------------------------------------------------
// Listagem
// ---------------------------------------------------------------------
$enquetes = Database::all(
    "SELECT e.*,
            (SELECT COUNT(*) FROM `$tOp` o WHERE o.enquete_id = e.id) AS total_opcoes,
            (SELECT COUNT(*) FROM `$tVoto` v WHERE v.enquete_id = e.id) AS total_votos
     FROM `$tEnq` e
     ORDER BY e.created_at DESC, e.id DESC"
);

$opcoesPorEnquete = [];
foreach (Database::all("SELECT enquete_id, texto FROM `$tOp` ORDER BY enquete_id, ordem, id") as $o) {
    $opcoesPorEnquete[(int) $o['enquete_id']][] = (string) $o['texto'];
}

$page_title = 'Enquetes';
$active = 'enquetes';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green d-flex justify-content-between align-items-center">
    <span><i class="bi bi-bar-chart-line me-1"></i> Enquetes</span>
    <button class="btn btn-sm btn-light text-success fw-semibold" data-bs-toggle="modal" data-bs-target="#enqueteModal" data-novo="1">
      <i class="bi bi-plus-lg me-1"></i> Nova enquete
    </button>
  </div>
  <div class="card-body py-2">
    <div class="table-toolbar mb-1">
      <span class="text-muted text-tiny"><span class="chip"><?= count($enquetes) ?> enquete(s)</span></span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th class="col-acoes">Ações</th>
            <th>Pergunta</th>
            <th class="text-center">Tipo</th>
            <th>Período de postagem</th>
            <th class="text-center">Opções</th>
            <th class="text-center">Votos</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$enquetes): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Nenhuma enquete cadastrada.</td></tr>
          <?php endif; ?>
          <?php foreach ($enquetes as $enq):
              $eid = (int) $enq['id'];
              $votos = (int) $enq['total_votos'];
              $statusReal = enquete_status_calc((string) $enq['data_inicio'], (string) $enq['data_fim']);
              if ((string) $enq['status'] === 'encerrada') {
                  $statusReal = 'encerrada';
              }
              $opcoesJson = json_encode($opcoesPorEnquete[$eid] ?? [], JSON_UNESCAPED_UNICODE);
          ?>
            <tr>
              <td class="col-acoes">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-primary" data-editar
                          data-id="<?= $eid ?>"
                          data-titulo="<?= h((string) $enq['titulo']) ?>"
                          data-descricao="<?= h((string) $enq['descricao']) ?>"
                          data-tipo="<?= h((string) $enq['tipo']) ?>"
                          data-inicio="<?= h(enquete_dt_local((string) $enq['data_inicio'])) ?>"
                          data-fim="<?= h(enquete_dt_local((string) $enq['data_fim'])) ?>"
                          data-mostrar="<?= (int) $enq['mostrar_resultados'] ?>"
                          data-votos="<?= $votos ?>"
                          data-opcoes="<?= h((string) $opcoesJson) ?>"
                          data-bs-toggle="modal" data-bs-target="#enqueteModal" title="Editar"><i class="bi bi-pencil"></i></button>
                  <button type="button" class="btn btn-outline-success" data-resultados="<?= $eid ?>" title="Resultados"><i class="bi bi-pie-chart"></i></button>
                  <?php if ($statusReal !== 'encerrada'): ?>
                    <button type="button" class="btn btn-outline-warning" data-encerrar="<?= $eid ?>" title="Encerrar votação"><i class="bi bi-stop-circle"></i></button>
                  <?php endif; ?>
                  <button type="button" class="btn btn-outline-danger" data-excluir="<?= $eid ?>" title="Excluir"><i class="bi bi-trash"></i></button>
                </div>
              </td>
              <td>
                <div class="fw-semibold"><?= h((string) $enq['titulo']) ?></div>
                <?php if (!empty($enq['descricao'])): ?>
                  <div class="text-muted text-tiny"><?= h((string) $enq['descricao']) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if ((string) $enq['tipo'] === 'multipla'): ?>
                  <span class="badge text-bg-info"><i class="bi bi-check2-square me-1"></i>Múltipla</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary"><i class="bi bi-record-circle me-1"></i>Única</span>
                <?php endif; ?>
              </td>
              <td class="text-tiny">
                <div><i class="bi bi-play-circle text-success me-1"></i><?= h(format_data((string) $enq['data_inicio'], true)) ?></div>
                <div><i class="bi bi-stop-circle text-danger me-1"></i><?= h(format_data((string) $enq['data_fim'], true)) ?></div>
              </td>
              <td class="text-center"><?= (int) $enq['total_opcoes'] ?></td>
              <td class="text-center fw-semibold"><?= $votos ?></td>
              <td class="text-center"><?= enquete_status_badge($statusReal) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal cadastro/edição -->
<div class="modal fade" id="enqueteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <form id="formEnquete" method="post" action="<?= h(APP_URL) ?>/enquetes.php">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" id="enq_id" value="0">
        <div class="modal-header green">
          <h6 class="modal-title mb-0" id="enqTitulo">Nova enquete</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-12">
              <label class="form-label" for="enq_titulo">Pergunta / Título *</label>
              <input type="text" class="form-control form-control-sm campo-critico" id="enq_titulo" name="titulo" required maxlength="200">
            </div>
            <div class="col-12">
              <label class="form-label" for="enq_descricao">Descrição</label>
              <input type="text" class="form-control form-control-sm" id="enq_descricao" name="descricao" maxlength="500">
            </div>
            <div class="col-md-4">
              <label class="form-label d-block">Tipo de resposta</label>
              <div class="btn-group" role="group">
                <input type="radio" class="btn-check" name="tipo" id="tipo_unica" value="unica" checked>
                <label class="btn btn-sm btn-outline-secondary" for="tipo_unica">Escolha única</label>
                <input type="radio" class="btn-check" name="tipo" id="tipo_multipla" value="multipla">
                <label class="btn btn-sm btn-outline-secondary" for="tipo_multipla">Múltipla escolha</label>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="enq_inicio">Início da postagem *</label>
              <input type="datetime-local" class="form-control form-control-sm" id="enq_inicio" name="data_inicio" required>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="enq_fim">Encerramento *</label>
              <input type="datetime-local" class="form-control form-control-sm" id="enq_fim" name="data_fim" required>
            </div>
            <div class="col-12">
              <div class="form-check form-switch mt-1">
                <input class="form-check-input" type="checkbox" role="switch" id="enq_mostrar" name="mostrar_resultados" value="1" checked>
                <label class="form-check-label" for="enq_mostrar">Exibir resultados parciais após o voto</label>
              </div>
            </div>
            <div class="col-12">
              <hr class="my-1">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0">Opções de resposta *</label>
                <button type="button" class="btn btn-sm btn-outline-success" id="btnAddOpcao">
                  <i class="bi bi-plus-lg me-1"></i> Adicionar opção
                </button>
              </div>
              <div id="opcoesBloqueadas" class="alert alert-warning py-1 px-2 text-tiny mb-1" style="display:none;">
                <i class="bi bi-lock me-1"></i> Esta enquete já possui votos. As opções não podem mais ser alteradas.
              </div>
              <div id="opcoesWrap"></div>
            </div>
          </div>
        </div>
        <div class="modal-footer py-1">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sm text-white" style="background:#5d7e62;">Salvar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal resultados -->
<div class="modal fade" id="resultadoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header green">
        <h6 class="modal-title mb-0"><i class="bi bi-pie-chart me-1"></i> <span id="resultadoTitulo">Resultados</span></h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="resultadoBody"></div>
      <div class="modal-footer py-1">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>
<?php
$page_scripts = <<<'HTML'
<script>
var GREEN_RESULTADOS_URL = GREEN.appUrl + '/enquetes.php?acao=resultados&id=';

function enqEsc(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
  });
}

function enqAddOpcao(valor, bloqueado) {
  var wrap = document.getElementById('opcoesWrap');
  var div = document.createElement('div');
  div.className = 'input-group input-group-sm mb-1';
  div.innerHTML =
    '<input type="text" class="form-control form-control-sm" name="opcoes[]" maxlength="255" placeholder="Texto da opção">' +
    '<button type="button" class="btn btn-outline-danger" data-remover-opcao title="Remover"><i class="bi bi-x-lg"></i></button>';
  var input = div.querySelector('input');
  input.value = valor || '';
  if (bloqueado) {
    input.disabled = true;
    div.querySelector('[data-remover-opcao]').disabled = true;
  }
  wrap.appendChild(div);
}

document.getElementById('btnAddOpcao').addEventListener('click', function () {
  enqAddOpcao('', false);
});

document.getElementById('opcoesWrap').addEventListener('click', function (ev) {
  var btn = ev.target.closest('[data-remover-opcao]');
  if (!btn) { return; }
  if (document.querySelectorAll('#opcoesWrap .input-group').length <= 2) {
    Green.toast('Informe ao menos 2 opções.', 'warning');
    return;
  }
  btn.closest('.input-group').remove();
});

var modalEnq = document.getElementById('enqueteModal');
modalEnq.addEventListener('show.bs.modal', function (ev) {
  var btn = ev.relatedTarget;
  var novo = btn && btn.dataset.novo === '1';
  var votos = novo ? 0 : parseInt(btn.dataset.votos || '0', 10);
  var bloqueado = votos > 0;

  document.getElementById('enqTitulo').textContent = novo ? 'Nova enquete' : 'Editar enquete';
  document.getElementById('enq_id').value = novo ? '0' : (btn.dataset.id || '0');
  document.getElementById('enq_titulo').value = novo ? '' : (btn.dataset.titulo || '');
  document.getElementById('enq_descricao').value = novo ? '' : (btn.dataset.descricao || '');
  document.getElementById('enq_inicio').value = novo ? '' : (btn.dataset.inicio || '');
  document.getElementById('enq_fim').value = novo ? '' : (btn.dataset.fim || '');
  document.getElementById('enq_mostrar').checked = novo ? true : btn.dataset.mostrar === '1';

  var tipo = novo ? 'unica' : (btn.dataset.tipo || 'unica');
  document.querySelectorAll('input[name="tipo"]').forEach(function (r) {
    r.checked = (r.value === tipo);
  });

  var lista = [];
  if (!novo && btn.dataset.opcoes) {
    try { lista = JSON.parse(btn.dataset.opcoes) || []; } catch (e) { lista = []; }
  }
  if (!lista.length) { lista = ['', '']; }

  document.getElementById('opcoesWrap').innerHTML = '';
  lista.forEach(function (t) { enqAddOpcao(t, bloqueado); });

  document.getElementById('opcoesBloqueadas').style.display = bloqueado ? '' : 'none';
  document.getElementById('btnAddOpcao').disabled = bloqueado;
});

document.getElementById('formEnquete').addEventListener('submit', function (e) {
  e.preventDefault();
  if (document.querySelectorAll('#opcoesWrap input[name="opcoes[]"]').length < 2) {
    Green.toast('Informe ao menos 2 opções de resposta.', 'warning');
    return;
  }
  var fd = new FormData(this);
  Green.post(this.action, fd).then(function (r) {
    Green.toast(r.message, r.ok ? 'success' : 'danger');
    if (r.ok) { setTimeout(function () { location.reload(); }, 600); }
  }).catch(function (err) { Green.toast(err.message, 'danger'); });
});

document.querySelectorAll('[data-encerrar]').forEach(function (b) {
  b.addEventListener('click', function () {
    var id = this.dataset.encerrar;
    Green.confirm('Encerrar esta enquete agora? A votação será bloqueada.', function () {
      var fd = new FormData();
      fd.append('acao', 'encerrar');
      fd.append('id', id);
      Green.post(GREEN.appUrl + '/enquetes.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function () { location.reload(); }, 500); }
      });
    });
  });
});

document.querySelectorAll('[data-excluir]').forEach(function (b) {
  b.addEventListener('click', function () {
    var id = this.dataset.excluir;
    Green.confirm('Excluir esta enquete? Todos os votos registrados serão removidos.', function () {
      var fd = new FormData();
      fd.append('acao', 'excluir');
      fd.append('id', id);
      Green.post(GREEN.appUrl + '/enquetes.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function () { location.reload(); }, 500); }
      });
    });
  });
});

document.querySelectorAll('[data-resultados]').forEach(function (b) {
  b.addEventListener('click', function () {
    var body = document.getElementById('resultadoBody');
    document.getElementById('resultadoTitulo').textContent = 'Resultados';
    body.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-success" role="status"></div></div>';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('resultadoModal')).show();

    Green.get(GREEN_RESULTADOS_URL + this.dataset.resultados).then(function (d) {
      if (!d || !d.ok) {
        body.innerHTML = '<div class="alert alert-danger mb-0">' + enqEsc((d && d.message) || 'Erro ao carregar.') + '</div>';
        return;
      }
      document.getElementById('resultadoTitulo').textContent = d.titulo;
      var html = '<div class="mb-3 text-muted small"><i class="bi bi-people me-1"></i>Total de votos: <strong>' + d.total + '</strong></div>';
      if (!d.opcoes.length) {
        html += '<div class="text-muted">Nenhuma opção cadastrada.</div>';
      }
      d.opcoes.forEach(function (o) {
        html += '<div class="mb-3">' +
          '<div class="d-flex justify-content-between small mb-1"><span>' + enqEsc(o.texto) + '</span>' +
          '<span class="fw-semibold">' + o.votos + ' voto(s) · ' + o.percentual + '%</span></div>' +
          '<div class="progress" style="height:18px">' +
          '<div class="progress-bar bg-success" role="progressbar" style="width:' + o.percentual + '%">' + o.percentual + '%</div>' +
          '</div></div>';
      });
      body.innerHTML = html;
    }).catch(function () {
      body.innerHTML = '<div class="alert alert-danger mb-0">Falha ao carregar os resultados.</div>';
    });
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
