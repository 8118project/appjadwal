</main>
<footer class="app-footer">
  <div>&copy; <?= date('Y') ?> Sistem Undian &amp; Jadwal Pencak Silat &middot; Admin: <strong><?= e($current_user->nama_lengkap) ?></strong></div>
  <div class="d-none d-sm-block">CodeIgniter 3 MVC &middot; PHP &amp; MySQL</div>
</footer>
</div>
</div>

<!-- Modal Keamanan Verifikasi Password Akun -->
<div class="modal fade no-print" id="modalResetSecurity" tabindex="-1" aria-labelledby="modalResetSecurityLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-danger text-white" id="resetSecurityHeader">
        <h5 class="modal-title fs-6 fw-bold" id="modalResetSecurityLabel">
          <i class="fas fa-shield-alt me-2"></i><span id="resetSecurityTitleText">Konfirmasi Keamanan Reset</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form id="formResetSecurityModal" onsubmit="return submitResetSecurityModal(event)">
        <div class="modal-body">
          <div class="alert alert-warning py-2 px-3 small mb-3">
            <i class="fas fa-exclamation-triangle me-1"></i>
            <span id="resetSecurityMessage">Apakah Anda yakin ingin mereset hasil undian / acakan?</span>
          </div>
          <div class="mb-2">
            <label for="inputResetSecurityCode" class="form-label small fw-semibold">
              <span id="resetSecurityLabelText">Kode Reset</span> <span class="text-muted fw-normal">(sesuai password login Anda)</span>
            </label>
            <div class="input-group">
              <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
              <input type="password" class="form-control" id="inputResetSecurityCode"
                     placeholder="Masukkan password login..." autocomplete="current-password" required>
              <button class="btn btn-outline-secondary" type="button" onclick="toggleResetSecurityCode()" title="Tampilkan / Sembunyikan">
                <i class="fas fa-eye" id="iconResetSecurityEye"></i>
              </button>
            </div>
            <div class="invalid-feedback d-block small" id="resetSecurityError" style="display:none !important;"></div>
          </div>
        </div>
        <div class="modal-footer bg-light py-2">
          <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger btn-sm fw-semibold" id="resetSecuritySubmitBtn">
            <i class="fas fa-trash-alt me-1" id="resetSecuritySubmitIcon"></i><span id="resetSecuritySubmitText">Verifikasi &amp; Reset</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/app.js?v=' . time()) ?>"></script>
<script>
(function() {
  var pendingResetForm = null;

  window.openResetSecurityModal = function(formEl, message, opts) {
    pendingResetForm = formEl;
    opts = opts || {};
    var headerEl    = document.getElementById('resetSecurityHeader');
    var titleEl     = document.getElementById('resetSecurityTitleText');
    var labelEl     = document.getElementById('resetSecurityLabelText');
    var submitBtn   = document.getElementById('resetSecuritySubmitBtn');
    var submitIcon  = document.getElementById('resetSecuritySubmitIcon');
    var submitText  = document.getElementById('resetSecuritySubmitText');
    var msgEl       = document.getElementById('resetSecurityMessage');
    var inputEl     = document.getElementById('inputResetSecurityCode');
    var errEl       = document.getElementById('resetSecurityError');
    var iconEl      = document.getElementById('iconResetSecurityEye');

    if (headerEl)   headerEl.className = 'modal-header ' + (opts.headerClass || 'bg-danger text-white');
    if (titleEl)    titleEl.textContent = opts.title || 'Konfirmasi Keamanan Reset';
    if (labelEl)    labelEl.textContent = opts.label || 'Kode Reset';
    if (submitBtn)  submitBtn.className = 'btn ' + (opts.btnClass || 'btn-danger') + ' btn-sm fw-semibold';
    if (submitIcon) submitIcon.className = (opts.btnIcon || 'fas fa-trash-alt') + ' me-1';
    if (submitText) submitText.textContent = opts.btnText || 'Verifikasi & Reset';
    if (msgEl && message) msgEl.textContent = message;
    if (inputEl) {
      inputEl.value = '';
      inputEl.type = 'password';
    }
    if (iconEl) iconEl.className = 'fas fa-eye';
    if (errEl) {
      errEl.textContent = '';
      errEl.style.setProperty('display', 'none', 'important');
    }
    var modalEl = document.getElementById('modalResetSecurity');
    if (modalEl && typeof bootstrap !== 'undefined') {
      var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    }
    return false;
  };

  window.toggleResetSecurityCode = function() {
    var inputEl = document.getElementById('inputResetSecurityCode');
    var iconEl = document.getElementById('iconResetSecurityEye');
    if (!inputEl) return;
    if (inputEl.type === 'password') {
      inputEl.type = 'text';
      if (iconEl) iconEl.className = 'fas fa-eye-slash';
    } else {
      inputEl.type = 'password';
      if (iconEl) iconEl.className = 'fas fa-eye';
    }
  };

  window.submitResetSecurityModal = function(e) {
    e.preventDefault();
    var inputEl = document.getElementById('inputResetSecurityCode');
    var errEl = document.getElementById('resetSecurityError');
    var code = inputEl ? inputEl.value : '';
    if (!code) {
      if (errEl) {
        errEl.textContent = 'Kode reset (password login) wajib diisi.';
        errEl.style.setProperty('display', 'block', 'important');
      }
      if (inputEl) inputEl.focus();
      return false;
    }
    if (pendingResetForm) {
      var hidden = pendingResetForm.querySelector('input[name="reset_code"]');
      if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'reset_code';
        pendingResetForm.appendChild(hidden);
      }
      hidden.value = code;
      pendingResetForm.submit();
    }
    return false;
  };

  var modalEl = document.getElementById('modalResetSecurity');
  if (modalEl) {
    modalEl.addEventListener('shown.bs.modal', function() {
      var inputEl = document.getElementById('inputResetSecurityCode');
      if (inputEl) inputEl.focus();
    });
  }
})();
</script>
</body>
</html>
