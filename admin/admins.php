<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador']);

$tAdmins = table('admins');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'salvar') {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $senha = (string) ($_POST['senha'] ?? '');
        $nivel = (string) ($_POST['nivel'] ?? 'editor');
        $setor = trim((string) ($_POST['setor'] ?? ''));
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if ($nome === '') {
            respond_err('Informe o nome.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond_err('Informe um e-mail válido.');
        }
        if (!in_array($nivel, ['administrador', 'editor', 'moderador'], true)) {
            respond_err('Nível inválido.');
        }

        $dup = Database::one("SELECT id FROM `$tAdmins` WHERE email = ? AND id <> ? LIMIT 1", [$email, $id]);
        if ($dup) {
            respond_err('Já existe um administrador com este e-mail.');
        }

        if ($id > 0) {
            $atual = Database::one("SELECT id FROM `$tAdmins` WHERE id = ? LIMIT 1", [$id]);
            if (!$atual) {
                respond_err('Administrador não encontrado.', 404);
            }
            // Nao permite que o proprio usuario se desative
            if ($id === admin_id() && $ativo === 0) {
                respond_err('Você não pode desativar a própria conta.');
            }
            if ($senha !== '') {
                if (mb_strlen($senha, 'UTF-8') < 6) {
                    respond_err('A senha deve ter ao menos 6 caracteres.');
                }
                Database::run(
                    "UPDATE `$tAdmins` SET nome = ?, email = ?, senha_hash = ?, nivel = ?, setor = ?, ativo = ? WHERE id = ?",
                    [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $nivel, $setor ?: null, $ativo, $id]
                );
            } else {
                Database::run(
                    "UPDATE `$tAdmins` SET nome = ?, email = ?, nivel = ?, setor = ?, ativo = ? WHERE id = ?",
                    [$nome, $email, $nivel, $setor ?: null, $ativo, $id]
                );
            }
            respond_ok('Administrador atualizado com sucesso.');
        }

        if (mb_strlen($senha, 'UTF-8') < 6) {
            respond_err('Informe uma senha de ao menos 6 caracteres.');
        }
        Database::run(
            "INSERT INTO `$tAdmins` (nome, email, senha_hash, nivel, setor, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $nivel, $setor ?: null, $ativo]
        );
        respond_ok('Administrador cadastrado com sucesso.');
    }

    if ($acao === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === admin_id()) {
            respond_err('Você não pode desativar a própria conta.');
        }
        $adm = Database::one("SELECT id, ativo FROM `$tAdmins` WHERE id = ? LIMIT 1", [$id]);
        if (!$adm) {
            respond_err('Administrador não encontrado.', 404);
        }
        $novo = ((int) $adm['ativo']) === 1 ? 0 : 1;
        Database::run("UPDATE `$tAdmins` SET ativo = ? WHERE id = ?", [$novo, $id]);
        respond_ok($novo ? 'Administrador ativado.' : 'Administrador desativado.');
    }

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === admin_id()) {
            respond_err('Você não pode excluir a própria conta.');
        }
        $adm = Database::one("SELECT id, nome FROM `$tAdmins` WHERE id = ? LIMIT 1", [$id]);
        if (!$adm) {
            respond_err('Administrador não encontrado.', 404);
        }
        $totalAdmins = (int) Database::scalar("SELECT COUNT(*) FROM `$tAdmins` WHERE nivel = 'administrador' AND ativo = 1");
        if ($adm && $totalAdmins <= 1) {
            $ehAdmin = Database::one("SELECT id FROM `$tAdmins` WHERE id = ? AND nivel = 'administrador' LIMIT 1", [$id]);
            if ($ehAdmin) {
                respond_err('É necessário manter ao menos um administrador ativo.');
            }
        }
        Database::run("DELETE FROM `$tAdmins` WHERE id = ?", [$id]);
        respond_ok('Administrador excluído.');
    }

    respond_err('Ação inválida.');
}

$admins = Database::all("SELECT * FROM `$tAdmins` ORDER BY nome");

$page_title = 'Administradores';
$active = 'admins';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green d-flex justify-content-between align-items-center">
    <span><i class="bi bi-shield-lock me-1"></i> Administradores do painel</span>
    <button class="btn btn-sm btn-light text-success fw-semibold" data-bs-toggle="modal" data-bs-target="#adminModal" data-novo="1">
      <i class="bi bi-plus-lg me-1"></i> Novo administrador
    </button>
  </div>
  <div class="card-body py-2">
    <div class="table-toolbar mb-1">
      <span class="text-muted text-tiny"><span class="chip"><?= count($admins) ?> usuário(s)</span></span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th class="col-acoes">Ações</th>
            <th>Nome</th>
            <th>E-mail</th>
            <th class="text-center">Nível</th>
            <th>Setor</th>
            <th>Último acesso</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$admins): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Nenhum administrador cadastrado.</td></tr>
          <?php endif; ?>
          <?php foreach ($admins as $a):
            $souEu = ((int) $a['id'] === admin_id());
            ?>
            <tr>
              <td class="col-acoes">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-primary" data-editar
                          data-id="<?= (int) $a['id'] ?>"
                          data-nome="<?= h((string) $a['nome']) ?>"
                          data-email="<?= h((string) $a['email']) ?>"
                          data-nivel="<?= h((string) $a['nivel']) ?>"
                          data-setor="<?= h((string) $a['setor']) ?>"
                          data-ativo="<?= (int) $a['ativo'] ?>"
                          data-bs-toggle="modal" data-bs-target="#adminModal" title="Editar"><i class="bi bi-pencil"></i></button>
                  <?php if (!$souEu): ?>
                    <button type="button" class="btn btn-outline-secondary" data-toggle="<?= (int) $a['id'] ?>" title="Ativar/Desativar"><i class="bi bi-power"></i></button>
                    <button type="button" class="btn btn-outline-danger" data-excluir="<?= (int) $a['id'] ?>" title="Excluir"><i class="bi bi-trash"></i></button>
                  <?php endif; ?>
                </div>
              </td>
              <td class="fw-semibold"><?= h((string) $a['nome']) ?><?= $souEu ? ' <span class="badge text-bg-light text-muted badge-status border">você</span>' : '' ?></td>
              <td><?= h((string) $a['email']) ?></td>
              <td class="text-center"><?= nivel_badge((string) $a['nivel']) ?></td>
              <td class="text-muted"><?= h((string) ($a['setor'] ?: '—')) ?></td>
              <td class="text-nowrap"><?= h(format_data($a['ultimo_acesso'] === null ? null : (string) $a['ultimo_acesso'], true)) ?></td>
              <td class="text-center"><?= ativo_badge($a['ativo']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="adminModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="formAdmin">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" id="adm_id" value="0">
        <div class="modal-header green">
          <h6 class="modal-title mb-0" id="admTitulo">Novo administrador</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label" for="adm_nome">Nome *</label>
              <input type="text" class="form-control form-control-sm campo-critico" id="adm_nome" name="nome" required maxlength="120">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="adm_email">E-mail *</label>
              <input type="email" class="form-control form-control-sm" id="adm_email" name="email" required maxlength="160">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="adm_senha">Senha <span class="text-muted" id="adm_senha_hint">(obrigatória)</span></label>
              <input type="text" class="form-control form-control-sm" id="adm_senha" name="senha" autocomplete="new-password">
            </div>
            <div class="col-md-3">
              <label class="form-label" for="adm_nivel">Nível *</label>
              <select class="form-select form-select-sm" id="adm_nivel" name="nivel">
                <option value="administrador">Administrador</option>
                <option value="editor">Editor</option>
                <option value="moderador">Moderador</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label" for="adm_setor">Setor</label>
              <input type="text" class="form-control form-control-sm" id="adm_setor" name="setor" maxlength="80">
            </div>
            <div class="col-12">
              <div class="form-check form-switch mt-1">
                <input class="form-check-input" type="checkbox" role="switch" id="adm_ativo" name="ativo" value="1" checked>
                <label class="form-check-label" for="adm_ativo">Ativo</label>
              </div>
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
<?php
$page_scripts = <<<'HTML'
<script>
var modalAdm = document.getElementById('adminModal');
modalAdm.addEventListener('show.bs.modal', function (ev) {
  var btn = ev.relatedTarget;
  var novo = btn && btn.dataset.novo === '1';
  document.getElementById('admTitulo').textContent = novo ? 'Novo administrador' : 'Editar administrador';
  document.getElementById('adm_id').value = novo ? '0' : (btn.dataset.id || '0');
  document.getElementById('adm_nome').value = novo ? '' : (btn.dataset.nome || '');
  document.getElementById('adm_email').value = novo ? '' : (btn.dataset.email || '');
  document.getElementById('adm_nivel').value = novo ? 'editor' : (btn.dataset.nivel || 'editor');
  document.getElementById('adm_setor').value = novo ? '' : (btn.dataset.setor || '');
  document.getElementById('adm_ativo').checked = novo ? true : btn.dataset.ativo === '1';
  document.getElementById('adm_senha').value = '';
  document.getElementById('adm_senha').required = novo;
  document.getElementById('adm_senha_hint').textContent = novo ? '(obrigatória)' : '(deixe vazio para manter)';
});

document.getElementById('formAdmin').addEventListener('submit', function (e) {
  e.preventDefault();
  Green.post(Green.appUrl + '/admins.php', new FormData(this)).then(function (r) {
    Green.toast(r.message, r.ok ? 'success' : 'danger');
    if (r.ok) { bootstrap.Modal.getInstance(modalAdm).hide(); setTimeout(function(){ location.reload(); }, 500); }
  }).catch(function (e2) { Green.toast(e2.message, 'danger'); });
});

document.querySelectorAll('[data-toggle]').forEach(function (b) {
  b.addEventListener('click', function () {
    var fd = new FormData(); fd.append('acao', 'toggle'); fd.append('id', this.dataset.toggle);
    Green.post(Green.appUrl + '/admins.php', fd).then(function (r) {
      Green.toast(r.message, r.ok ? 'success' : 'danger');
      if (r.ok) { setTimeout(function(){ location.reload(); }, 500); }
    });
  });
});
document.querySelectorAll('[data-excluir]').forEach(function (b) {
  b.addEventListener('click', function () {
    var id = this.dataset.excluir;
    Green.confirm('Excluir este administrador?', function () {
      var fd = new FormData(); fd.append('acao', 'excluir'); fd.append('id', id);
      Green.post(Green.appUrl + '/admins.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function(){ location.reload(); }, 500); }
      });
    });
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
