<?php
declare(strict_types=1);
if (!defined('GREEN_ADMIN')) {
    http_response_code(403);
    exit('Acesso negado.');
}

$active = $active ?? '';

$menu = [
    ['k' => 'dashboard',      'label' => 'Dashboard',       'icon' => 'bi-speedometer2', 'url' => APP_URL . '/dashboard.php',      'show' => true],
    ['k' => 'noticias',       'label' => 'Notícias',        'icon' => 'bi-newspaper',    'url' => APP_URL . '/noticias.php',       'show' => pode_publicacoes()],
    ['k' => 'categorias',     'label' => 'Categorias',      'icon' => 'bi-tags',         'url' => APP_URL . '/categorias.php',     'show' => pode_publicacoes()],
    ['k' => 'enquetes',       'label' => 'Enquete',         'icon' => 'bi-bar-chart-line','url' => APP_URL . '/enquetes.php',       'show' => pode_publicacoes()],
    ['k' => 'comentarios',    'label' => 'Comentários',     'icon' => 'bi-chat-dots',    'url' => APP_URL . '/comentarios.php',    'show' => pode_moderar()],
    ['k' => 'aniversariantes','label' => 'Aniversariantes', 'icon' => 'bi-gift',         'url' => APP_URL . '/aniversariantes.php','show' => true],
    ['k' => 'matriculas',     'label' => 'Atualizar Matrículas', 'icon' => 'bi-person-vcard', 'url' => APP_URL . '/matriculas.php',    'show' => pode_admin()],
    ['k' => 'admins',         'label' => 'Administradores', 'icon' => 'bi-shield-lock',  'url' => APP_URL . '/admins.php',         'show' => pode_admin()],
    ['k' => 'configuracoes',  'label' => 'Configurações',   'icon' => 'bi-sliders',      'url' => APP_URL . '/configuracoes.php',  'show' => pode_admin()],
];
?>
<aside class="app-sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <i class="bi bi-hexagon-fill"></i>
    <span class="sidebar-label"><?= h((string) config_get('app_nome', APP_NAME)) ?></span>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($menu as $it): if (!$it['show']) { continue; } ?>
      <a class="sidebar-link<?= $active === $it['k'] ? ' active' : '' ?>" href="<?= h($it['url']) ?>" title="<?= h($it['label']) ?>">
        <i class="bi <?= h($it['icon']) ?>"></i>
        <span class="sidebar-label"><?= h($it['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a class="sidebar-link<?= $active === 'perfil' ? ' active' : '' ?>" href="<?= h(APP_URL) ?>/perfil.php" title="Meu perfil">
      <i class="bi bi-person-gear"></i><span class="sidebar-label">Meu perfil</span>
    </a>
    <a class="sidebar-link" href="<?= h(APP_URL) ?>/logout.php" title="Sair">
      <i class="bi bi-box-arrow-right"></i><span class="sidebar-label">Sair</span>
    </a>
  </div>
</aside>
