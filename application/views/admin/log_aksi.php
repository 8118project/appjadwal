<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="fw-bold mb-0"><i class="fas fa-history me-2 text-primary"></i>Log Aksi</h5>
    <div class="small text-muted">Riwayat aktivitas login dan perubahan data sistem (200 terbaru)</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <form method="get" class="row g-2 align-items-center">
      <div class="col-md-3"><input type="text" name="username" value="<?= e($filters['username']) ?>" class="form-control form-control-sm" placeholder="Username"></div>
      <div class="col-md-3"><input type="text" name="aksi" value="<?= e($filters['aksi']) ?>" class="form-control form-control-sm" placeholder="Aksi (LOGIN, CREATE, UPDATE...)"></div>
      <div class="col-md-2"><input type="date" name="dari" value="<?= e($filters['dari']) ?>" class="form-control form-control-sm" title="Dari tanggal"></div>
      <div class="col-md-2"><input type="date" name="hingga" value="<?= e($filters['hingga']) ?>" class="form-control form-control-sm" title="Hingga tanggal"></div>
      <div class="col-md-2 d-flex gap-1">
        <button class="btn btn-sm btn-outline-primary flex-grow-1">Filter</button>
        <a href="<?= site_url('log-aksi') ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>Waktu</th><th>Username</th><th>Aksi</th><th>Tabel / Record</th><th>Rincian Detail</th><th>IP Address</th></tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan log aksi.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td class="small text-muted text-nowrap"><?= e($r->created_at) ?></td>
            <td class="fw-semibold"><?= e($r->username) ?></td>
            <td><span class="badge bg-primary-soft badge-pill"><?= e($r->aksi) ?></span></td>
            <td class="small"><code><?= e($r->tabel) ?><?= $r->record_id ? '#' . $r->record_id : '' ?></code></td>
            <td class="small"><?= e($r->detail) ?></td>
            <td class="small text-muted"><?= e($r->ip_address) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
