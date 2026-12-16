<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="fw-bold mb-0"><i class="fas fa-user-shield me-2 text-primary"></i>Kelola User</h5>
    <div class="small text-muted">Atur akun global (semua event) atau akun khusus untuk 1 event tertentu</div>
  </div>
  <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalUser" onclick="resetUser()">
    <i class="fas fa-plus me-1"></i>Tambah User
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Batasan Event</th><th>Status</th><th>Last Login</th><th class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r->username) ?></td>
            <td><?= e($r->nama_lengkap) ?></td>
            <td><span class="badge bg-primary-soft badge-pill"><?= e(role_label($r->role)) ?></span></td>
            <td class="small">
              <?php if (empty($r->turnamen_id)): ?>
                <span class="badge bg-dark badge-pill"><i class="fas fa-globe me-1"></i>Semua Event</span>
              <?php else: ?>
                <span class="badge bg-light text-dark border badge-pill"><i class="fas fa-lock me-1 text-primary"></i><?= e($r->turnamen_nama ?: 'Event #' . $r->turnamen_id) ?></span>
              <?php endif; ?>
            </td>
            <td><?= $r->is_active ? '<span class="badge bg-success badge-pill">Aktif</span>' : '<span class="badge bg-secondary badge-pill">Nonaktif</span>' ?></td>
            <td class="small text-muted"><?= e($r->last_login ?: '-') ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-light border" onclick='editUser(<?= json_encode($r) ?>)'><i class="fas fa-edit"></i></button>
              <a href="<?= site_url('users/delete/' . $r->id) ?>" data-confirm="Hapus user <?= e($r->username) ?>?" class="btn btn-sm btn-light border text-danger"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah/Edit User -->
<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= site_url('users/save') ?>" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalUserTitle">Tambah User</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="u_id" value="0">
        <div class="mb-2"><label class="form-label small fw-semibold">Username *</label><input type="text" name="username" id="u_username" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="nama_lengkap" id="u_nama" class="form-control" required></div>
        <div class="row g-2 mb-2">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Role</label>
            <select name="role" id="u_role" class="form-select">
              <option value="superadmin">Superadmin (Akses Penuh)</option>
              <option value="admin">Admin (Hanya Kelola Turnamen Sendiri)</option>
              <option value="operator">Operator</option>
              <option value="operator_skor">Operator Skor</option>
              <option value="viewer">Viewer</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Batasan Event</label>
            <?php if ($is_global_user): ?>
              <select name="turnamen_id" id="u_turnamen" class="form-select">
                <option value="">Semua Event (Global)</option>
                <?php foreach ($all_turnamen as $t): ?>
                  <option value="<?= $t->id ?>"><?= e($t->nama) ?> (<?= e($t->tahun) ?>)</option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="hidden" name="turnamen_id" value="<?= $turnamen_id ?>">
              <input type="text" class="form-control" value="<?= e($active_turnamen ? $active_turnamen->nama : '') ?>" disabled>
            <?php endif; ?>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Password <span class="text-muted fw-normal">(kosongkan jika tidak ganti)</span></label>
          <input type="password" name="password" id="u_pass" class="form-control">
        </div>
        <div class="form-check form-switch mt-2">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="u_active" checked>
          <label class="form-check-label small" for="u_active">Akun Aktif</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetUser() {
  document.getElementById('modalUserTitle').textContent = 'Tambah User';
  document.getElementById('u_id').value = 0;
  document.getElementById('u_username').value = '';
  document.getElementById('u_nama').value = '';
  document.getElementById('u_role').value = 'operator';
  const ut = document.getElementById('u_turnamen');
  if (ut) ut.value = '';
  document.getElementById('u_pass').value = '';
  document.getElementById('u_active').checked = true;
}
function editUser(r) {
  document.getElementById('modalUserTitle').textContent = 'Edit User';
  document.getElementById('u_id').value = r.id;
  document.getElementById('u_username').value = r.username;
  document.getElementById('u_nama').value = r.nama_lengkap;
  document.getElementById('u_role').value = r.role;
  const ut = document.getElementById('u_turnamen');
  if (ut) ut.value = r.turnamen_id ? String(r.turnamen_id) : '';
  document.getElementById('u_pass').value = '';
  document.getElementById('u_active').checked = !!parseInt(r.is_active);
  new bootstrap.Modal(document.getElementById('modalUser')).show();
}
</script>
