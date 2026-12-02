<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged()) {
    redirect(APP_URL . '/dashboard.php');
}

$email = '';
$redirectTo = $_GET['redirect'] ?? $_POST['redirect'] ?? '';
// Evita open redirect: aceita apenas caminhos locais
if (!is_string($redirectTo) || $redirectTo === '' || strpos($redirectTo, '//') === 0 || (!preg_match('#^/#', $redirectTo))) {
    $redirectTo = APP_URL . '/dashboard.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        flash('Informe e-mail e senha.', 'warning');
    } else {
        try {
            $res = login_admin($email, $senha);
        } catch (Throwable $e) {
            $res = ['ok' => false, 'message' => 'Erro ao processar o login. Tente novamente.'];
        }
        if ($res['ok']) {
            flash($res['message'], 'success');
            redirect($redirectTo);
        }
        flash($res['message'], 'danger');
    }
}

$flashes = take_flashes();
$app_nome = (string) config_get('app_nome', APP_NAME);
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar · <?= h($app_nome) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= h(APP_URL) ?>/assets/favicon.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= h(APP_URL) ?>/assets/css/admin.css" rel="stylesheet">
<style>
  body { background: #5d7e62; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
  .login-card { width: 100%; max-width: 380px; border-radius: 15px; overflow: hidden; }
  .login-brand { background: #5d7e62; color: #fff; text-align: center; padding: 24px 20px 18px; }
  .login-brand i { font-size: 34px; color: #b3c67f; }
  .login-brand h1 { font-size: 20px; font-weight: 800; margin: 8px 0 2px; }
  .login-brand p { font-size: 12px; opacity: .85; margin: 0; }
  .login-body { background: #fff; padding: 20px; }
  .login-foot { text-align: center; font-size: 11px; color: rgba(255,255,255,.85); margin-top: 12px; }
</style>
</head>
<body>
<div>
  <div class="card login-card shadow-lg">
    <div class="login-brand">
      <i class="bi bi-hexagon-fill"></i>
      <h1><?= h($app_nome) ?></h1>
      <p>Painel Administrativo</p>
    </div>
    <div class="login-body">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= h($f['type']) ?> py-2 small mb-2" role="alert"><?= h($f['message']) ?></div>
      <?php endforeach; ?>

      <form method="post" action="<?= h(APP_URL) ?>/login.php" autocomplete="off" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= h($redirectTo) ?>">
        <div class="mb-2">
          <label class="form-label" for="email">E-mail</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" value="<?= h($email) ?>" required autofocus placeholder="seu@email.com.br">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="senha">Senha</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="senha" name="senha" required placeholder="••••••••">
            <button class="btn btn-outline-secondary" type="button" id="toggleSenha" tabindex="-1"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn btn-sm w-100 text-white" style="background:#5d7e62;">
          <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
        </button>
      </form>
    </div>
  </div>
  <div class="login-foot">&copy; <?= date('Y') ?> <?= h($app_nome) ?></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('toggleSenha').addEventListener('click', function () {
    var i = document.getElementById('senha');
    i.type = i.type === 'password' ? 'text' : 'password';
    this.querySelector('i').className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
</script>
</body>
</html>
