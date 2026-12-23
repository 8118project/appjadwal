<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h5 class="fw-bold mb-0"><i class="fas fa-history me-2 text-primary"></i><?= !empty($is_superadmin) ? 'Log Aksi' : 'Log Aksi Saya' ?></h5>
    <div class="small text-muted">
      <?php if (!empty($is_superadmin)): ?>
        Riwayat aktivitas login dan perubahan data seluruh user &amp; event (200 terbaru)
      <?php else: ?>
        Riwayat aktivitas login dan perubahan data akun Anda sendiri (200 terbaru)
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <form method="get" class="row g-2 align-items-center">
      <?php if (!empty($is_superadmin)): ?>
        <div class="col-md-2"><input type="text" name="username" value="<?= e($filters['username']) ?>" class="form-control form-control-sm" placeholder="Username"></div>
      <?php endif; ?>
      <div class="<?= !empty($is_superadmin) ? 'col-md-2' : 'col-md-3' ?>">
        <select name="event" class="form-select form-select-sm" title="Filter Event">
          <option value=""><?= !empty($is_superadmin) ? 'Semua Event' : 'Semua Event Saya' ?></option>
          <option value="global" <?= $filters['event'] === 'global' ? 'selected' : '' ?>>Global / Sistem</option>
          <?php foreach ($filter_events as $ev): ?>
            <option value="<?= (int)$ev->id ?>" <?= (string)$filters['event'] === (string)$ev->id ? 'selected' : '' ?>><?= e($ev->nama) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="<?= !empty($is_superadmin) ? 'col-md-2' : 'col-md-3' ?>"><input type="text" name="aksi" value="<?= e($filters['aksi']) ?>" class="form-control form-control-sm" placeholder="Aksi (LOGIN, CREATE...)"></div>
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
        <tr>
          <th>Waktu</th>
          <th>Event / Turnamen</th>
          <th>Username</th>
          <th>Aksi</th>
          <th>Tabel / Record</th>
          <th>Rincian Detail</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan log aksi.</td></tr>
        <?php else: foreach ($rows as $r):
          $aksiUpper = strtoupper((string)$r->aksi);
          $badgeClass = 'bg-primary-soft';
          if (strpos($aksiUpper, 'FAILED') !== FALSE || strpos($aksiUpper, 'DENIED') !== FALSE || strpos($aksiUpper, 'BLOCKED') !== FALSE) {
            $badgeClass = 'bg-danger-subtle text-danger';
          } elseif ($aksiUpper === 'SESSION_EXPIRED' || strpos($aksiUpper, 'RESET') !== FALSE || strpos($aksiUpper, 'DELETE') !== FALSE || strpos($aksiUpper, 'CLEAR') !== FALSE) {
            $badgeClass = 'bg-warning-subtle text-warning-emphasis';
          } elseif ($aksiUpper === 'LOGIN' || $aksiUpper === 'LOGOUT') {
            $badgeClass = 'bg-info-subtle text-info-emphasis';
          }
        ?>
          <tr>
            <td class="small text-muted text-nowrap"><?= e($r->created_at) ?></td>
            <td class="small">
              <?php if (!empty($r->turnamen_nama)): ?>
                <span class="badge bg-light text-dark border fw-normal"><?= e($r->turnamen_nama) ?></span>
              <?php elseif (!empty($r->turnamen_id)): ?>
                <span class="badge bg-light text-muted border fw-normal">Event #<?= (int)$r->turnamen_id ?></span>
              <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary fw-normal">Global / Sistem</span>
              <?php endif; ?>
            </td>
            <td class="fw-semibold"><?= e($r->username) ?></td>
            <td><span class="badge <?= $badgeClass ?> badge-pill"><?= e($r->aksi) ?></span></td>
            <td class="small"><code><?= e($r->tabel) ?><?= $r->record_id ? '#' . $r->record_id : '' ?></code></td>
            <td class="small"><?= e($r->detail) ?></td>
            <td class="small text-muted"><?= e($r->ip_address) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
