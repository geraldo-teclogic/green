<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador']);

$campos = [
    'app_nome'              => ['Nome da aplicação', 'text'],
    'cor_primaria'          => ['Cor primária', 'color'],
    'cor_secundaria'        => ['Cor secundária', 'color'],
    'cor_fundo'             => ['Cor de fundo', 'color'],
    'cor_texto'             => ['Cor do texto', 'color'],
    'cor_alerta'            => ['Cor de alerta', 'color'],
    'itens_por_pagina'      => ['Itens por página', 'number'],
    'token_validade_horas'  => ['Validade do token (horas)', 'number'],
    'mensagem_boas_vindas'  => ['Mensagem de boas-vindas', 'textarea'],
    'permitir_cadastro'     => ['Permitir cadastro pelo app', 'bool'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($campos as $chave => $meta) {
        $tipo = $meta[1];
        if ($tipo === 'bool') {
            config_set($chave, isset($_POST[$chave]) ? '1' : '0');
            continue;
        }
        if (!array_key_exists($chave, $_POST)) {
            continue;
        }
        $valor = (string) $_POST[$chave];
        if ($tipo === 'color' && !preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
            continue; // ignora cor invalida
        }
        if ($tipo === 'number') {
            $valor = (string) max(0, (int) $valor);
        }
        config_set($chave, $valor);
    }

    respond_ok('Configurações salvas com sucesso.');
}

$page_title = 'Configurações';
$active = 'configuracoes';
require __DIR__ . '/includes/header.php';
?>
<form method="post" action="<?= h(APP_URL) ?>/configuracoes.php">
  <?= csrf_field() ?>
  <div class="d-flex justify-content-end mb-2">
    <button type="submit" class="btn btn-sm text-white" style="background:#5d7e62;"><i class="bi bi-check-lg me-1"></i> Salvar configurações</button>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header green"><i class="bi bi-sliders me-1"></i> Geral</div>
        <div class="card-body">
          <div class="mb-2">
            <label class="form-label" for="app_nome">Nome da aplicação</label>
            <input type="text" class="form-control form-control-sm campo-critico" id="app_nome" name="app_nome" value="<?= h((string) config_get('app_nome', APP_NAME)) ?>" maxlength="80">
          </div>
          <div class="mb-2">
            <label class="form-label" for="mensagem_boas_vindas">Mensagem de boas-vindas</label>
            <textarea class="form-control form-control-sm" id="mensagem_boas_vindas" name="mensagem_boas_vindas" rows="3"><?= h((string) config_get('mensagem_boas_vindas', '')) ?></textarea>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label" for="itens_por_pagina">Itens por página</label>
              <input type="number" min="1" class="form-control form-control-sm" id="itens_por_pagina" name="itens_por_pagina" value="<?= (int) config_get('itens_por_pagina', 10) ?>">
            </div>
            <div class="col-6">
              <label class="form-label" for="token_validade_horas">Validade do token (horas)</label>
              <input type="number" min="1" class="form-control form-control-sm" id="token_validade_horas" name="token_validade_horas" value="<?= (int) config_get('token_validade_horas', 720) ?>">
            </div>
          </div>
          <div class="form-check form-switch mt-3">
            <input class="form-check-input" type="checkbox" role="switch" id="permitir_cadastro" name="permitir_cadastro" value="1"<?= ((string) config_get('permitir_cadastro', '0')) === '1' ? ' checked' : '' ?>>
            <label class="form-check-label" for="permitir_cadastro">Permitir cadastro pelo app</label>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-header dark"><i class="bi bi-palette me-1"></i> Identidade visual</div>
        <div class="card-body">
          <div class="row g-2">
            <?php $cores = ['cor_primaria', 'cor_secundaria', 'cor_fundo', 'cor_texto', 'cor_alerta'];
            foreach ($cores as $ck):
              $val = (string) config_get($ck, '#5d7e62');
              if (!preg_match('/^#[0-9a-fA-F]{6}$/', $val)) { $val = '#5d7e62'; } ?>
              <div class="col-6 col-md-4">
                <label class="form-label" for="<?= h($ck) ?>"><?= h($campos[$ck][0]) ?></label>
                <input type="color" class="form-control form-control-sm form-control-color w-100" id="<?= h($ck) ?>" name="<?= h($ck) ?>" value="<?= h($val) ?>">
                <div class="form-text text-center"><code><?= h($val) ?></code></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
