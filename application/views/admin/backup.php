<?php
$formatBytes = function($bytes) {
    $b = (float)$bytes;
    if ($b >= 1048576) return number_format($b / 1048576, 2, ',', '.') . ' MB';
    if ($b >= 1024) return number_format($b / 1024, 1, ',', '.') . ' KB';
    return number_format($b, 0, ',', '.') . ' B';
};
?>
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-database text-primary me-2"></i>Backup Database</h1>
    <p class="page-subtitle">Unduh cadangan lengkap database (<code><?= e($db_name) ?></code>) dalam format <code>.sql</code> atau <code>.zip</code>.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('backup/download?format=sql&save_only=1') ?>" class="btn btn-outline-secondary">
      <i class="fas fa-save me-1"></i> Simpan ke Folder Aplikasi
    </a>
    <a href="<?= site_url('backup/download?format=sql') ?>" class="btn btn-outline-primary">
      <i class="fas fa-file-code me-1"></i> Backup &amp; Unduh (.SQL)
    </a>
    <a href="<?= site_url('backup/download?format=zip') ?>" class="btn btn-primary">
      <i class="fas fa-file-archive me-1"></i> Backup &amp; Unduh (.ZIP)
    </a>
  </div>
</div>

<!-- Ringkasan Database -->
<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-blue">
      <div class="stat-icon-wrap"><i class="fas fa-server"></i></div>
      <div class="stat-label">Nama Database</div>
      <div class="stat-value" style="font-size:18px;"><?= e($db_name) ?></div>
      <div class="stat-sub">MySQL / MariaDB</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-gold">
      <div class="stat-icon-wrap"><i class="fas fa-table"></i></div>
      <div class="stat-label">Total Tabel</div>
      <div class="stat-value"><?= count($tables) ?></div>
      <div class="stat-sub">Siap di-backup</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-silver">
      <div class="stat-icon-wrap"><i class="fas fa-list-ol"></i></div>
      <div class="stat-label">Total Baris Data</div>
      <div class="stat-value"><?= number_format((int)$total_rows, 0, ',', '.') ?></div>
      <div class="stat-sub">Semua tabel</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-bronze">
      <div class="stat-icon-wrap"><i class="fas fa-hdd"></i></div>
      <div class="stat-label">Estimasi Ukuran</div>
      <div class="stat-value" style="font-size:20px;"><?= $formatBytes($total_bytes) ?></div>
      <div class="stat-sub">Data + Index</div>
    </div>
  </div>
</div>

<form method="post" action="<?= site_url('backup/download') ?>">
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <i class="fas fa-check-square text-primary me-2"></i>
        <span>Pilih Tabel untuk Di-backup</span>
        <span class="badge bg-primary-soft badge-pill ms-1" id="backupSelectedCount"><?= count($tables) ?> / <?= count($tables) ?> Tabel</span>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-light border" onclick="toggleAllBackupTables(true)">Pilih Semua</button>
        <button type="button" class="btn btn-sm btn-light border text-danger" onclick="toggleAllBackupTables(false)">Kosongkan</button>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th style="width:45px" class="text-center">
              <input type="checkbox" class="form-check-input" id="chkBackupMaster" checked onchange="toggleAllBackupTables(this.checked)">
            </th>
            <th>Nama Tabel</th>
            <th>Engine</th>
            <th class="text-end">Jumlah Baris</th>
            <th class="text-end">Ukuran</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tables as $t): ?>
            <tr>
              <td class="text-center">
                <input type="checkbox" class="form-check-input chk-backup-table" name="tables[]" value="<?= e($t['name']) ?>" checked onchange="updateBackupCount()">
              </td>
              <td class="fw-semibold"><code><?= e($t['name']) ?></code></td>
              <td><span class="badge bg-light text-dark border"><?= e($t['engine']) ?></span></td>
              <td class="text-end fw-semibold"><?= number_format((int)$t['rows'], 0, ',', '.') ?></td>
              <td class="text-end text-muted small"><?= $formatBytes($t['size_bytes']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-3">
      <div class="d-flex align-items-center gap-2">
        <label class="small fw-semibold text-muted mb-0">Format File:</label>
        <select name="format" class="form-select form-select-sm" style="width:auto;">
          <option value="sql">SQL (.sql) — Siap Import phpMyAdmin</option>
          <option value="zip">ZIP (.zip) — Terkompresi Lebih Kecil</option>
        </select>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="submit" name="save_only" value="1" class="btn btn-outline-secondary" onclick="return validateBackupSubmit()">
          <i class="fas fa-save me-1"></i> Simpan ke Folder Aplikasi
        </button>
        <button type="submit" class="btn btn-primary" onclick="return validateBackupSubmit()">
          <i class="fas fa-download me-1"></i> Simpan &amp; Download Backup
        </button>
      </div>
    </div>
  </div>
</form>

<!-- Daftar File Backup Tersimpan di Folder Aplikasi -->
<div class="card mt-3">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <i class="fas fa-folder-open text-primary me-2"></i>
      <span>File Backup Tersimpan di Folder Aplikasi</span>
      <span class="badge bg-blue-soft badge-pill ms-1"><?= count($saved_backups) ?> File</span>
    </div>
    <span class="small text-muted">Lokasi: <code><?= e($backup_dir) ?></code></span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:50px">#</th>
          <th>Nama File Backup</th>
          <th class="text-center">Format</th>
          <th class="text-end">Ukuran</th>
          <th>Tanggal Dibuat</th>
          <th class="text-end" style="width:140px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($saved_backups)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              Belum ada file backup tersimpan di folder <code>backups/</code>. Klik tombol backup di atas untuk menyimpan otomatis.
            </td>
          </tr>
        <?php else: $bno = 1; foreach ($saved_backups as $sb): ?>
          <tr>
            <td class="text-muted"><?= $bno++ ?></td>
            <td class="fw-semibold"><code><?= e($sb['name']) ?></code></td>
            <td class="text-center"><span class="badge <?= $sb['ext'] === 'ZIP' ? 'bg-gold-soft' : 'bg-blue-soft' ?> badge-pill"><?= e($sb['ext']) ?></span></td>
            <td class="text-end small text-muted"><?= $formatBytes($sb['size_bytes']) ?></td>
            <td class="small"><?= date('d/m/Y H:i:s', $sb['mtime']) ?></td>
            <td class="text-end">
              <a href="<?= site_url('backup/download_file/' . rawurlencode($sb['name'])) ?>" class="btn btn-sm btn-light border me-1" title="Download">
                <i class="fas fa-download text-primary"></i>
              </a>
              <a href="<?= site_url('backup/delete_file/' . rawurlencode($sb['name'])) ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus file backup ini?')" title="Hapus">
                <i class="fas fa-trash text-danger"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function toggleAllBackupTables(checked) {
  document.querySelectorAll('.chk-backup-table').forEach(function(cb) {
    cb.checked = !!checked;
  });
  var master = document.getElementById('chkBackupMaster');
  if (master) master.checked = !!checked;
  updateBackupCount();
}
function updateBackupCount() {
  var all = document.querySelectorAll('.chk-backup-table');
  var checked = document.querySelectorAll('.chk-backup-table:checked');
  var badge = document.getElementById('backupSelectedCount');
  if (badge) badge.textContent = checked.length + ' / ' + all.length + ' Tabel';
  var master = document.getElementById('chkBackupMaster');
  if (master) master.checked = (all.length > 0 && checked.length === all.length);
}
function validateBackupSubmit() {
  var checked = document.querySelectorAll('.chk-backup-table:checked');
  if (checked.length === 0) {
    alert('Pilih minimal 1 tabel untuk di-backup.');
    return false;
  }
  return true;
}
</script>
