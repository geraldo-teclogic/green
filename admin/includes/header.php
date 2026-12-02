<?php
declare(strict_types=1);
if (!defined('GREEN_ADMIN')) {
    http_response_code(403);
    exit('Acesso negado.');
}

$page_title = $page_title ?? 'Painel';
$active     = $active ?? '';
$admin_logado = current_admin();
$flashes = take_flashes();
$app_nome = (string) config_get('app_nome', APP_NAME);
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title) ?> · <?= h($app_nome) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= h(APP_URL) ?>/assets/favicon.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<?php if (!empty($page_quill)): ?>
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<?php endif; ?>
<link href="<?= h(APP_URL) ?>/assets/css/admin.css" rel="stylesheet">
<script>window.GREEN = { appUrl: <?= json_encode(APP_URL) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
</head>
<body>
<div class="app-wrapper" id="appWrapper">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="app-main">
    <header class="app-topbar">
      <button class="btn btn-sm btn-icon" id="sidebarToggle" type="button" title="Recolher / expandir menu">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="topbar-title"><?= h($page_title) ?></h1>
      <div class="topbar-actions">
        <div class="dropdown">
          <button class="btn btn-sm btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle"></i>
            <span class="d-none d-md-inline ms-1"><?= h($admin_logado['nome'] ?? '') ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-muted">
              <?= h(ucfirst((string) ($admin_logado['nivel'] ?? ''))) ?><?= !empty($admin_logado['setor']) ? ' · ' . h((string) $admin_logado['setor']) : '' ?>
            </span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= h(APP_URL) ?>/perfil.php"><i class="bi bi-person-gear me-1"></i> Meu perfil</a></li>
            <li><a class="dropdown-item text-danger" href="<?= h(APP_URL) ?>/logout.php"><i class="bi bi-box-arrow-right me-1"></i> Sair</a></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="app-content">
      <div class="container-fluid py-3">
        <div id="flashContainer">
          <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= h($f['type']) ?> alert-dismissible fade show py-2 mb-2" role="alert">
              <?= h($f['message']) ?>
              <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
          <?php endforeach; ?>
        </div>
