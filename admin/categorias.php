<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_nivel(['administrador', 'editor']);

$tCategorias = table('categorias');
$tNoticias   = table('noticias');

function categoria_slug_unico(string $base, int $ignoreId): string
{
    $slug = slugify($base);
    if ($slug === '') {
        $slug = 'categoria';
    }
    $t = table('categorias');
    $try = $slug;
    $i = 1;
    while ((int) Database::scalar("SELECT COUNT(*) FROM `$t` WHERE slug = ? AND id <> ?", [$try, $ignoreId]) > 0) {
        $i++;
        $try = $slug . '-' . $i;
    }
    return $try;
}

// ---------------------------------------------------------------------
// Acoes
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'salvar') {
        $id = (int) ($_POST['id'] ?? 0);
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $icone = trim((string) ($_POST['icone'] ?? ''));
        $cor = trim((string) ($_POST['cor'] ?? ''));
        $ordem = (int) ($_POST['ordem'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;

        if ($nome === '') {
            respond_err('Informe o nome da categoria.');
        }
        if ($cor !== '' && !preg_match('/^#[0-9a-fA-F]{3,8}$/', $cor)) {
            respond_err('Cor inválida. Use formato hexadecimal (ex.: #5d7e62).');
        }

        $slugInformado = trim((string) ($_POST['slug'] ?? ''));
        $slug = categoria_slug_unico($slugInformado !== '' ? $slugInformado : $nome, $id);

        if ($id > 0) {
            $existe = Database::one("SELECT id FROM `$tCategorias` WHERE id = ? LIMIT 1", [$id]);
            if (!$existe) {
                respond_err('Categoria não encontrada.', 404);
            }
            Database::run(
                "UPDATE `$tCategorias` SET nome = ?, slug = ?, descricao = ?, icone = ?, cor = ?, ordem = ?, status = ? WHERE id = ?",
                [$nome, $slug, $descricao ?: null, $icone ?: null, $cor ?: null, $ordem, $status, $id]
            );
            respond_ok('Categoria atualizada com sucesso.');
        }
        Database::run(
            "INSERT INTO `$tCategorias` (nome, slug, descricao, icone, cor, ordem, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
            [$nome, $slug, $descricao ?: null, $icone ?: null, $cor ?: null, $ordem, $status]
        );
        respond_ok('Categoria criada com sucesso.');
    }

    if ($acao === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $cat = Database::one("SELECT id, status FROM `$tCategorias` WHERE id = ? LIMIT 1", [$id]);
        if (!$cat) {
            respond_err('Categoria não encontrada.', 404);
        }
        $novo = ((int) $cat['status']) === 1 ? 0 : 1;
        Database::run("UPDATE `$tCategorias` SET status = ? WHERE id = ?", [$novo, $id]);
        respond_ok($novo ? 'Categoria ativada.' : 'Categoria desativada.');
    }

    if ($acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        $cat = Database::one("SELECT id FROM `$tCategorias` WHERE id = ? LIMIT 1", [$id]);
        if (!$cat) {
            respond_err('Categoria não encontrada.', 404);
        }
        Database::run("UPDATE `$tNoticias` SET categoria_id = NULL WHERE categoria_id = ?", [$id]);
        Database::run("DELETE FROM `$tCategorias` WHERE id = ?", [$id]);
        respond_ok('Categoria excluída com sucesso.');
    }

    respond_err('Ação inválida.');
}

$categorias = Database::all(
    "SELECT c.*, (SELECT COUNT(*) FROM `$tNoticias` n WHERE n.categoria_id = c.id) AS total_noticias
     FROM `$tCategorias` c ORDER BY c.ordem, c.nome"
);

$page_title = 'Categorias';
$active = 'categorias';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-header green d-flex justify-content-between align-items-center">
    <span><i class="bi bi-tags me-1"></i> Categorias</span>
    <button class="btn btn-sm btn-light text-success fw-semibold" data-bs-toggle="modal" data-bs-target="#categoriaModal" data-novo="1">
      <i class="bi bi-plus-lg me-1"></i> Nova categoria
    </button>
  </div>
  <div class="card-body py-2">
    <div class="table-toolbar mb-1">
      <span class="text-muted text-tiny"><span class="chip"><?= count($categorias) ?> categoria(s)</span></span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th class="col-acoes">Ações</th>
            <th>Nome</th>
            <th>Slug</th>
            <th>Descrição</th>
            <th class="text-center">Ícone</th>
            <th class="text-center">Cor</th>
            <th class="text-center">Ordem</th>
            <th class="text-center">Publicações</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$categorias): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">Nenhuma categoria cadastrada.</td></tr>
          <?php endif; ?>
          <?php foreach ($categorias as $c): ?>
            <tr>
              <td class="col-acoes">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-primary" data-editar
                          data-id="<?= (int) $c['id'] ?>"
                          data-nome="<?= h((string) $c['nome']) ?>"
                          data-slug="<?= h((string) $c['slug']) ?>"
                          data-descricao="<?= h((string) $c['descricao']) ?>"
                          data-icone="<?= h((string) $c['icone']) ?>"
                          data-cor="<?= h((string) $c['cor']) ?>"
                          data-ordem="<?= (int) $c['ordem'] ?>"
                          data-status="<?= (int) $c['status'] ?>"
                          data-bs-toggle="modal" data-bs-target="#categoriaModal" title="Editar"><i class="bi bi-pencil"></i></button>
                  <button type="button" class="btn btn-outline-secondary" data-toggle-status="<?= (int) $c['id'] ?>" title="Ativar/Desativar"><i class="bi bi-power"></i></button>
                  <button type="button" class="btn btn-outline-danger" data-excluir="<?= (int) $c['id'] ?>" title="Excluir"><i class="bi bi-trash"></i></button>
                </div>
              </td>
              <td class="fw-semibold"><?= h((string) $c['nome']) ?></td>
              <td><code><?= h((string) $c['slug']) ?></code></td>
              <td class="text-muted"><?= h((string) ($c['descricao'] ?: '—')) ?></td>
              <td class="text-center"><?= !empty($c['icone']) ? '<i class="' . h((string) $c['icone']) . '"></i> <span class="text-tiny text-muted">' . h((string) $c['icone']) . '</span>' : '—' ?></td>
              <td class="text-center">
                <?php if (!empty($c['cor'])): ?>
                  <span class="d-inline-block" style="width:16px;height:16px;border-radius:4px;border:1px solid #ccc;background:<?= h((string) $c['cor']) ?>"></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="text-center"><?= (int) $c['ordem'] ?></td>
              <td class="text-center"><?= (int) $c['total_noticias'] ?></td>
              <td class="text-center"><?= ativo_badge($c['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="categoriaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formCategoria" method="post" action="<?= h(APP_URL) ?>/categorias.php">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" id="cat_id" value="0">
        <div class="modal-header green">
          <h6 class="modal-title mb-0" id="catTitulo">Nova categoria</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-12">
              <label class="form-label" for="cat_nome">Nome *</label>
              <input type="text" class="form-control form-control-sm campo-critico" id="cat_nome" name="nome" required maxlength="80">
            </div>
            <div class="col-12">
              <label class="form-label" for="cat_slug">Slug <span class="text-muted">(gerado automaticamente se vazio)</span></label>
              <input type="text" class="form-control form-control-sm" id="cat_slug" name="slug" maxlength="80">
            </div>
            <div class="col-12">
              <label class="form-label" for="cat_descricao">Descrição</label>
              <input type="text" class="form-control form-control-sm" id="cat_descricao" name="descricao" maxlength="255">
            </div>
            <div class="col-7">
              <label class="form-label" for="cat_icone">Ícone <span class="text-muted">(classe, ex.: bi-newspaper)</span></label>
              <input type="text" class="form-control form-control-sm" id="cat_icone" name="icone" maxlength="60">
            </div>
            <div class="col-3">
              <label class="form-label" for="cat_cor">Cor</label>
              <input type="color" class="form-control form-control-sm form-control-color w-100" id="cat_cor" name="cor" value="#5d7e62">
            </div>
            <div class="col-2">
              <label class="form-label" for="cat_ordem">Ordem</label>
              <input type="number" class="form-control form-control-sm" id="cat_ordem" name="ordem" value="0">
            </div>
            <div class="col-12">
              <div class="form-check form-switch mt-2">
                <input class="form-check-input" type="checkbox" role="switch" id="cat_status" name="status" value="1" checked>
                <label class="form-check-label" for="cat_status">Ativa</label>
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
var modalCat = document.getElementById('categoriaModal');
modalCat.addEventListener('show.bs.modal', function (ev) {
  var btn = ev.relatedTarget;
  var novo = btn && btn.dataset.novo === '1';
  document.getElementById('catTitulo').textContent = novo ? 'Nova categoria' : 'Editar categoria';
  document.getElementById('cat_id').value = novo ? '0' : (btn.dataset.id || '0');
  document.getElementById('cat_nome').value = novo ? '' : (btn.dataset.nome || '');
  document.getElementById('cat_slug').value = novo ? '' : (btn.dataset.slug || '');
  document.getElementById('cat_descricao').value = novo ? '' : (btn.dataset.descricao || '');
  document.getElementById('cat_icone').value = novo ? '' : (btn.dataset.icone || '');
  document.getElementById('cat_cor').value = (novo || !btn.dataset.cor) ? '#5d7e62' : btn.dataset.cor;
  document.getElementById('cat_ordem').value = novo ? '0' : (btn.dataset.ordem || '0');
  document.getElementById('cat_status').checked = novo ? true : btn.dataset.status === '1';
});

document.getElementById('formCategoria').addEventListener('submit', function (e) {
  e.preventDefault();
  var fd = new FormData(this);
  Green.post(this.action, fd).then(function (r) {
    Green.toast(r.message, r.ok ? 'success' : 'danger');
    if (r.ok) { setTimeout(function () { location.reload(); }, 600); }
  }).catch(function (err) { Green.toast(err.message, 'danger'); });
});

document.querySelectorAll('[data-toggle-status]').forEach(function (b) {
  b.addEventListener('click', function () {
    var fd = new FormData();
    fd.append('acao', 'toggle'); fd.append('id', this.dataset.toggleStatus);
    Green.post(Green.appUrl + '/categorias.php', fd).then(function (r) {
      Green.toast(r.message, r.ok ? 'success' : 'danger');
      if (r.ok) { setTimeout(function () { location.reload(); }, 500); }
    });
  });
});
document.querySelectorAll('[data-excluir]').forEach(function (b) {
  b.addEventListener('click', function () {
    var id = this.dataset.excluir;
    Green.confirm('Excluir esta categoria? As publicações vinculadas ficarão sem categoria.', function () {
      var fd = new FormData();
      fd.append('acao', 'excluir'); fd.append('id', id);
      Green.post(Green.appUrl + '/categorias.php', fd).then(function (r) {
        Green.toast(r.message, r.ok ? 'success' : 'danger');
        if (r.ok) { setTimeout(function () { location.reload(); }, 500); }
      });
    });
  });
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
