<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$tAdmins = table('admins');
$meuId = admin_id();

$adm = Database::one("SELECT id, nome, email, nivel, setor, ativo, ultimo_acesso FROM `$tAdmins` WHERE id = ? LIMIT 1", [$meuId]);
if (!$adm) {
    logout();
    redirect(APP_URL . '/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'dados') {
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $setor = trim((string) ($_POST['setor'] ?? ''));

        if ($nome === '') {
            respond_err('Informe o nome.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond_err('Informe um e-mail válido.');
        }
        $dup = Database::one("SELECT id FROM `$tAdmins` WHERE email = ? AND id <> ? LIMIT 1", [$email, $meuId]);
        if ($dup) {
            respond_err('Este e-mail já está em uso.');
        }

        Database::run("UPDATE `$tAdmins` SET nome = ?, email = ?, setor = ? WHERE id = ?", [$nome, $email, $setor ?: null, $meuId]);
        $_SESSION['admin']['nome'] = $nome;
        $_SESSION['admin']['email'] = $email;
        $_SESSION['admin']['setor'] = $setor;
        respond_ok('Dados atualizados com sucesso.');
    }

    if ($acao === 'senha') {
        $atual = (string) ($_POST['senha_atual'] ?? '');
        $nova = (string) ($_POST['senha_nova'] ?? '');
        $conf = (string) ($_POST['senha_confirma'] ?? '');

        $row = Database::one("SELECT senha_hash FROM `$tAdmins` WHERE id = ? LIMIT 1", [$meuId]);
        if (!$row || !password_verify($atual, (string) $row['senha_hash'])) {
            respond_err('A senha atual está incorreta.');
        }
        if (mb_strlen($nova, 'UTF-8') < 6) {
            respond_err('A nova senha deve ter ao menos 6 caracteres.');
        }
        if ($nova !== $conf) {
            respond_err('A confirmação não confere com a nova senha.');
        }
        Database::run("UPDATE `$tAdmins` SET senha_hash = ? WHERE id = ?", [password_hash($nova, PASSWORD_DEFAULT), $meuId]);
        respond_ok('Senha alterada com sucesso.');
    }

    respond_err('Ação inválida.');
}

$page_title = 'Meu perfil';
$active = 'perfil';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header green"><i class="bi bi-person-gear me-1"></i> Dados do perfil</div>
      <div class="card-body">
        <form id="formDados">
          <?= csrf_field() ?>
          <input type="hidden" name="acao" value="dados">
          <div class="mb-2">
            <label class="form-label" for="pf_nome">Nome *</label>
            <input type="text" class="form-control form-control-sm campo-critico" id="pf_nome" name="nome" value="<?= h((string) $adm['nome']) ?>" required maxlength="120">
          </div>
          <div class="mb-2">
            <label class="form-label" for="pf_email">E-mail *</label>
            <input type="email" class="form-control form-control-sm" id="pf_email" name="email" value="<?= h((string) $adm['email']) ?>" required maxlength="160">
          </div>
          <div class="mb-2">
            <label class="form-label" for="pf_setor">Setor</label>
            <input type="text" class="form-control form-control-sm" id="pf_setor" name="setor" value="<?= h((string) $adm['setor']) ?>" maxlength="80">
          </div>
          <div class="mb-2">
            <label class="form-label">Nível</label>
            <div><?= nivel_badge((string) $adm['nivel']) ?></div>
          </div>
          <div class="mb-1">
            <label class="form-label">Último acesso</label>
            <div class="text-muted"><?= h(format_data($adm['ultimo_acesso'] === null ? null : (string) $adm['ultimo_acesso'], true)) ?></div>
          </div>
          <button type="submit" class="btn btn-sm text-white mt-2" style="background:#5d7e62;"><i class="bi bi-check-lg me-1"></i> Salvar dados</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header dark"><i class="bi bi-key me-1"></i> Alterar senha</div>
      <div class="card-body">
        <form id="formSenha">
          <?= csrf_field() ?>
          <input type="hidden" name="acao" value="senha">
          <div class="mb-2">
            <label class="form-label" for="senha_atual">Senha atual *</label>
            <input type="password" class="form-control form-control-sm" id="senha_atual" name="senha_atual" required autocomplete="current-password">
          </div>
          <div class="mb-2">
            <label class="form-label" for="senha_nova">Nova senha *</label>
            <input type="password" class="form-control form-control-sm campo-critico" id="senha_nova" name="senha_nova" required minlength="6" autocomplete="new-password">
          </div>
          <div class="mb-2">
            <label class="form-label" for="senha_confirma">Confirmar nova senha *</label>
            <input type="password" class="form-control form-control-sm" id="senha_confirma" name="senha_confirma" required minlength="6" autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-shield-check me-1"></i> Alterar senha</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$page_scripts = <<<'HTML'
<script>
document.getElementById('formDados').addEventListener('submit', function (e) {
  e.preventDefault();
  Green.post(Green.appUrl + '/perfil.php', new FormData(this)).then(function (r) {
    Green.toast(r.message, r.ok ? 'success' : 'danger');
  }).catch(function (e2) { Green.toast(e2.message, 'danger'); });
});
document.getElementById('formSenha').addEventListener('submit', function (e) {
  e.preventDefault();
  var f = this;
  Green.post(Green.appUrl + '/perfil.php', new FormData(f)).then(function (r) {
    Green.toast(r.message, r.ok ? 'success' : 'danger');
    if (r.ok) { f.reset(); }
  }).catch(function (e2) { Green.toast(e2.message, 'danger'); });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
