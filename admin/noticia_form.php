<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

$tNoticias   = table('noticias');
$tMidias     = table('midias');
$tCategorias = table('categorias');

$id = (int) ($_GET['id'] ?? 0);
$editando = $id > 0;

$noticia = [
    'id' => 0, 'titulo' => '', 'resumo' => '', 'conteudo' => '',
    'imagem_capa' => null, 'categoria_id' => null, 'setor' => '',
    'status' => 'rascunho', 'destaque' => 0, 'permitir_like' => 1,
    'permitir_comentarios' => 1, 'data_publicacao' => null,
    'data_agendamento' => null, 'data_expiracao' => null,
];

$midias = [];
if ($editando) {
    $dbRow = Database::one("SELECT * FROM `$tNoticias` WHERE id = ? LIMIT 1", [$id]);
    if (!$dbRow) {
        flash('Publicação não encontrada.', 'danger');
        redirect(APP_URL . '/noticias.php');
    }
    $noticia = $dbRow;
    $midias = Database::all("SELECT id, tipo, url, ordem FROM `$tMidias` WHERE noticia_id = ? ORDER BY ordem, id", [$id]);
}

$categorias = Database::all("SELECT id, nome FROM `$tCategorias` ORDER BY ordem, nome");

function dt_local(?string $v): string
{
    if ($v === null || $v === '' || strncmp($v, '0000-00-00', 10) === 0) {
        return '';
    }
    $ts = strtotime($v);
    return $ts === false ? '' : date('Y-m-d\TH:i', $ts);
}

$page_title = $editando ? 'Editar publicação' : 'Nova publicação';
$active = 'noticias';
$page_quill = true;
require __DIR__ . '/includes/header.php';
?>
<form method="post" action="<?= h(APP_URL) ?>/noticia_salvar.php" enctype="multipart/form-data" id="formNoticia">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $noticia['id'] ?>">

  <div class="d-flex justify-content-between align-items-center mb-2">
    <a href="<?= h(APP_URL) ?>/noticias.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-sm text-white" style="background:#5d7e62;"><i class="bi bi-check-lg me-1"></i> Salvar</button>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header green"><i class="bi bi-pencil-square me-1"></i> Conteúdo</div>
        <div class="card-body">
          <div class="mb-2">
            <label class="form-label" for="titulo">Título *</label>
            <input type="text" class="form-control form-control-sm campo-critico" id="titulo" name="titulo" required maxlength="180" value="<?= h((string) $noticia['titulo']) ?>">
          </div>
          <div class="mb-2">
            <label class="form-label" for="resumo">Resumo</label>
            <textarea class="form-control form-control-sm" id="resumo" name="resumo" rows="2" maxlength="300" placeholder="Breve resumo exibido no feed"><?= h((string) $noticia['resumo']) ?></textarea>
          </div>
          <label class="form-label">Conteúdo</label>
          <div id="quillConteudo" class="quill-editor" data-input="#conteudo" data-placeholder="Escreva o conteúdo da publicação..."></div>
          <input type="hidden" id="conteudo" name="conteudo" value="<?= h((string) $noticia['conteudo']) ?>">
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-images me-1"></i> Mídia de capa</div>
        <div class="card-body">
          <?php if (!empty($noticia['imagem_capa'])): ?>
            <div class="mb-2">
              <?php if (midia_video((string) $noticia['imagem_capa'])): ?>
                <video src="<?= h(upload_url((string) $noticia['imagem_capa'])) ?>" controls playsinline preload="metadata" class="capa-preview"></video>
              <?php else: ?>
                <img src="<?= h(upload_url((string) $noticia['imagem_capa'])) ?>" alt="Capa atual" class="capa-preview">
              <?php endif; ?>
              <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" name="remover_capa" id="remover_capa" value="1">
                <label class="form-check-label text-danger" for="remover_capa">Remover capa atual</label>
              </div>
            </div>
          <?php endif; ?>
          <input type="file" class="form-control form-control-sm" name="capa" id="capa" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,.mp4">
          <div class="form-text">Imagem JPG, PNG, WEBP ou GIF até <?= round(MAX_UPLOAD_SIZE / 1048576) ?> MB, ou vídeo MP4 até <?= round(MAX_VIDEO_UPLOAD_SIZE / 1048576) ?> MB (preferencialmente H.264/AAC).</div>
          <div id="capaPreview" class="mt-2"></div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-collection me-1"></i> Galeria de mídias</div>
        <div class="card-body">
          <?php if ($midias): ?>
            <div class="mb-2">
              <?php foreach ($midias as $m): ?>
                <label class="media-item" title="Marcar para remover">
                  <?php if ($m['tipo'] === 'video'): ?>
                    <video src="<?= h(upload_url((string) $m['url'])) ?>" width="90" height="70" controls playsinline preload="metadata"></video>
                  <?php else: ?>
                    <img src="<?= h(upload_url((string) $m['url'])) ?>" alt="">
                  <?php endif; ?>
                  <input type="checkbox" class="form-check-input remove-media" name="midias_remover[]" value="<?= (int) $m['id'] ?>">
                </label>
              <?php endforeach; ?>
            </div>
            <div class="form-text mb-2">Marque a mídia para removê-la ao salvar.</div>
          <?php endif; ?>
          <input type="file" class="form-control form-control-sm" name="galeria[]" id="galeria" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,.mp4" multiple>
          <div class="form-text">Até <?= round(MAX_UPLOAD_SIZE / 1048576) ?> MB por imagem e <?= round(MAX_VIDEO_UPLOAD_SIZE / 1048576) ?> MB por vídeo MP4.</div>
          <div id="galeriaPreview" class="mt-2"></div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-sliders me-1"></i> Configurações</div>
        <div class="card-body">
          <div class="mb-2">
            <label class="form-label" for="categoria_id">Categoria</label>
            <select class="form-select form-select-sm select2" id="categoria_id" name="categoria_id" data-placeholder="Selecione...">
              <option value="">Sem categoria</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= ((int) $noticia['categoria_id'] === (int) $c['id']) ? ' selected' : '' ?>><?= h((string) $c['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label" for="setor">Setor responsável</label>
            <input type="text" class="form-control form-control-sm" id="setor" name="setor" maxlength="80" value="<?= h((string) $noticia['setor']) ?>" placeholder="Ex.: Comunicação">
          </div>
          <div class="mb-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select form-select-sm" id="status" name="status">
              <?php foreach (['rascunho' => 'Rascunho', 'agendado' => 'Agendado', 'publicado' => 'Publicado', 'arquivado' => 'Arquivado'] as $k => $lbl): ?>
                <option value="<?= h($k) ?>"<?= $noticia['status'] === $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="d-flex gap-3 mb-2">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" name="destaque" id="destaque" value="1"<?= ((int) $noticia['destaque'] === 1) ? ' checked' : '' ?>>
              <label class="form-check-label" for="destaque">Destaque</label>
            </div>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" name="permitir_like" id="permitir_like" value="1"<?= ((int) $noticia['permitir_like'] === 1) ? ' checked' : '' ?>>
            <label class="form-check-label" for="permitir_like">Permitir curtidas</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" name="permitir_comentarios" id="permitir_comentarios" value="1"<?= ((int) $noticia['permitir_comentarios'] === 1) ? ' checked' : '' ?>>
            <label class="form-check-label" for="permitir_comentarios">Permitir comentários</label>
          </div>
          <hr class="my-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="notificar" id="notificar" value="1">
            <label class="form-check-label" for="notificar">Notificar todos os funcionários ao publicar</label>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><i class="bi bi-calendar-event me-1"></i> Datas</div>
        <div class="card-body">
          <div class="mb-2">
            <label class="form-label" for="data_publicacao">Publicação</label>
            <input type="datetime-local" class="form-control form-control-sm" id="data_publicacao" name="data_publicacao" value="<?= h(dt_local($noticia['data_publicacao'])) ?>">
          </div>
          <div class="mb-2">
            <label class="form-label" for="data_agendamento">Agendamento</label>
            <input type="datetime-local" class="form-control form-control-sm" id="data_agendamento" name="data_agendamento" value="<?= h(dt_local($noticia['data_agendamento'])) ?>">
          </div>
          <div class="mb-2">
            <label class="form-label" for="data_expiracao">Expiração</label>
            <input type="datetime-local" class="form-control form-control-sm" id="data_expiracao" name="data_expiracao" value="<?= h(dt_local($noticia['data_expiracao'])) ?>">
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
<?php
$page_scripts = <<<'HTML'
<script>
['capa', 'galeria'].forEach(function (id) {
  document.getElementById(id).addEventListener('change', function () {
    var wrap = document.getElementById(id + 'Preview');
    Array.from(wrap.children).forEach(function (el) { URL.revokeObjectURL(el.src); });
    wrap.replaceChildren();
    Array.from(this.files).forEach(function (f) {
      var video = f.type === 'video/mp4' || /\.mp4$/i.test(f.name);
      var el = document.createElement(video ? 'video' : 'img');
      if (video) { el.controls = true; el.playsInline = true; el.preload = 'metadata'; }
      el.className = 'capa-preview';
      el.src = URL.createObjectURL(f);
      wrap.appendChild(el);
    });
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
