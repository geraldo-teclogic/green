<?php
declare(strict_types=1);
if (!defined('GREEN_ADMIN')) {
    http_response_code(403);
    exit('Acesso negado.');
}
?>
      </div><!-- /container-fluid -->
    </main>
    <footer class="app-footer">
      <span>&copy; <?= date('Y') ?> <?= h((string) config_get('app_nome', APP_NAME)) ?> · Painel Administrativo</span>
    </footer>
  </div><!-- /app-main -->
</div><!-- /app-wrapper -->

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<div class="modal fade" id="greenConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white py-2">
        <h6 class="modal-title mb-0"><i class="bi bi-exclamation-triangle me-1"></i> Confirmar</h6>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body small" id="greenConfirmBody">Tem certeza?</div>
      <div class="modal-footer py-1">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-sm btn-danger" id="greenConfirmOk">Confirmar</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
<?php if (!empty($page_quill)): ?>
<script src="https://cdn.quilljs.com/1.3.7/quill.js"></script>
<?php endif; ?>
<script src="<?= h(APP_URL) ?>/assets/js/admin.js"></script>
<?= $page_scripts ?? '' ?>
</body>
</html>
