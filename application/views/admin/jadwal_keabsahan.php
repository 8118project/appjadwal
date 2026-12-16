<?php
  $qParams = array();
  if (!empty($filters['kontingen_id']))   $qParams['kontingen_id'] = (int)$filters['kontingen_id'];
  if (!empty($filters['jenjang']))        $qParams['jenjang']      = $filters['jenjang'];
  if (!empty($filters['kategori_jenis'])) $qParams['kategori']     = $filters['kategori_jenis'];
  if (!empty($filters['level']))          $qParams['level']        = $filters['level'];
  if (!empty($filters['gender']))         $qParams['gender']       = $filters['gender'];
  $printAllUrl = site_url('jadwal/keabsahan_print') . (!empty($qParams) ? '?' . http_build_query($qParams) : '');
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold"><i class="fas fa-clipboard-check text-danger me-2"></i>Blanko Keabsahan Peserta</h4>
    <div class="text-muted small">Cetak formulir verifikasi berkas &amp; keabsahan atlet per kontingen (otomatis 1 kontingen per lembar cetak/PDF).</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= $printAllUrl ?>" target="_blank" class="btn btn-danger fw-semibold">
      <i class="fas fa-print me-1"></i> Cetak / PDF Semua (<?= count($grouped) ?> Kontingen)
    </a>
  </div>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('jadwal/keabsahan') ?>" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold mb-1">Kontingen</label>
        <select name="kontingen_id" class="form-select form-select-sm">
          <option value="">-- Semua Kontingen (<?= count($kontingen_list) ?>) --</option>
          <?php foreach ($kontingen_list as $kt): ?>
            <option value="<?= (int)$kt->id ?>" <?= ((int)$filters['kontingen_id'] === (int)$kt->id) ? 'selected' : '' ?>>
              <?= e($kt->nama) ?> (<?= (int)$kt->total_peserta ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold mb-1">Jenjang</label>
        <select name="jenjang" class="form-select form-select-sm">
          <option value="">Semua Jenjang</option>
          <?php foreach ($jenjang_list as $jn): ?>
            <option value="<?= e($jn) ?>" <?= ($filters['jenjang'] === $jn) ? 'selected' : '' ?>><?= e($jn) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold mb-1">Kategori</label>
        <select name="kategori" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="TANDING" <?= ($filters['kategori_jenis'] === 'TANDING') ? 'selected' : '' ?>>Tanding</option>
          <option value="SENI" <?= ($filters['kategori_jenis'] === 'SENI') ? 'selected' : '' ?>>Jurus</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold mb-1">Klasifikasi</label>
        <select name="level" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="PRESTASI" <?= ($filters['level'] === 'PRESTASI') ? 'selected' : '' ?>>Prestasi</option>
          <option value="PEMULA" <?= ($filters['level'] === 'PEMULA') ? 'selected' : '' ?>>Pemasalan</option>
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label small fw-semibold mb-1">Gender</label>
        <select name="gender" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="Putra" <?= ($filters['gender'] === 'Putra') ? 'selected' : '' ?>>Putra</option>
          <option value="Putri" <?= ($filters['gender'] === 'Putri') ? 'selected' : '' ?>>Putri</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
        <a href="<?= site_url('jadwal/keabsahan') ?>" class="btn btn-outline-secondary btn-sm" title="Reset Filter"><i class="fas fa-undo"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Ringkasan -->
<div class="d-flex flex-wrap gap-2 mb-3">
  <span class="badge bg-dark px-3 py-2 fs-6 fw-normal">Kontingen: <strong><?= count($grouped) ?></strong></span>
  <span class="badge bg-danger px-3 py-2 fs-6 fw-normal">Total Peserta: <strong><?= (int)$total_atlet ?></strong></span>
</div>

<?php if (empty($grouped)): ?>
  <div class="alert alert-warning">
    <i class="fas fa-info-circle me-1"></i> Tidak ada data peserta yang sesuai filter.
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th style="width:46px;" class="text-center">No</th>
            <th>Nama Kontingen</th>
            <th>Pelatih / Official</th>
            <th class="text-center" style="width:90px;">Putra</th>
            <th class="text-center" style="width:90px;">Putri</th>
            <th class="text-center" style="width:100px;">Total Atlet</th>
            <th class="text-end" style="width:220px;">Aksi Blanko</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($grouped as $idx => $g):
            $oneParams = $qParams;
            $oneParams['kontingen_id'] = (int)$g['id'];
            $printOneUrl = site_url('jadwal/keabsahan_print') . '?' . http_build_query($oneParams);
            $collapseId  = 'keabList_' . (int)$g['id'];
          ?>
            <tr>
              <td class="text-center fw-semibold"><?= $idx + 1 ?></td>
              <td class="fw-bold"><?= e($g['nama']) ?></td>
              <td class="text-muted small"><?= e($g['pelatih'] ?: '-') ?></td>
              <td class="text-center"><?= (int)$g['total_putra'] ?></td>
              <td class="text-center"><?= (int)$g['total_putri'] ?></td>
              <td class="text-center fw-bold"><?= count($g['peserta']) ?></td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>">
                  <i class="fas fa-eye me-1"></i>Lihat
                </button>
                <a href="<?= $printOneUrl ?>" target="_blank" class="btn btn-danger btn-sm">
                  <i class="fas fa-print me-1"></i>Cetak Blanko
                </a>
              </td>
            </tr>
            <tr class="collapse" id="<?= $collapseId ?>">
              <td colspan="7" class="bg-light p-3">
                <div class="table-responsive">
                  <table class="table table-sm table-bordered bg-white mb-0">
                    <thead class="table-secondary">
                      <tr class="text-center small">
                        <th style="width:36px;">No</th>
                        <th class="text-start">Nama Atlet</th>
                        <th style="width:60px;">L/P</th>
                        <th style="width:120px;">Jenjang</th>
                        <th style="width:130px;">Klasifikasi</th>
                        <th class="text-start">Kategori / Kelas</th>
                        <th style="width:65px;">BB</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($g['peserta'] as $pIdx => $p):
                        $klasLbl = ($p->kelas_jenis === 'SENI')
                          ? ($p->_is_prestasi ? 'Jurus Prestasi' : 'Jurus Pemasalan')
                          : ($p->_is_prestasi ? 'Tanding Prestasi' : 'Tanding Pemasalan');
                      ?>
                        <tr class="small">
                          <td class="text-center"><?= $pIdx + 1 ?></td>
                          <td class="fw-semibold"><?= e($p->nama) ?></td>
                          <td class="text-center"><?= (strtoupper((string)$p->gender) === 'PUTRI') ? 'P' : 'L' ?></td>
                          <td class="text-center"><?= e($p->kelas_jenjang) ?></td>
                          <td class="text-center"><?= e($klasLbl) ?></td>
                          <td><?= e($p->kelas_nama) ?></td>
                          <td class="text-center"><?= e($p->berat_badan ?: '-') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
