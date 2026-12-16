<?php
  $qParams = array();
  if (!empty($filters['gelanggang_id'])) $qParams['gelanggang_id'] = (int)$filters['gelanggang_id'];
  if (!empty($filters['kontingen_id']))  $qParams['kontingen_id']  = (int)$filters['kontingen_id'];
  if (!empty($filters['jenjang']))       $qParams['jenjang']       = $filters['jenjang'];
  if (!empty($filters['level']))         $qParams['level']         = $filters['level'];
  if (!empty($filters['gender']))        $qParams['gender']        = $filters['gender'];

  $qParams['per_page'] = (int)$filters['per_page'];

  $printBaseUrl  = site_url('jadwal/keabsahan_deskripsi_print');
  $printAllUrl   = $printBaseUrl . '?' . http_build_query($qParams);
  $printBlankUrl = $printBaseUrl . '?mode=blank&per_page=' . (int)$filters['per_page'];
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold"><i class="fas fa-file-signature text-danger me-2"></i>Blanko Deskripsi Senjata (Ganda)</h4>
    <div class="text-muted small">Formulir resmi <strong>Deskripsi Senjata Jatuh / Tidak Jatuh</strong> (Golok, Toya, Senjata Tambahan) untuk kategori <strong>Ganda</strong>.</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= $printBlankUrl ?>" target="_blank" class="btn btn-outline-dark fw-semibold">
      <i class="far fa-file-alt me-1"></i> Blanko Kosong
    </a>
    <button type="button" id="btnPrintSelDesk" class="btn btn-primary fw-semibold" disabled onclick="printSelectedDesk()">
      <i class="fas fa-check-double me-1"></i> Cetak Terpilih (<span id="selDeskCnt">0</span>)
    </button>
    <a href="<?= $printAllUrl ?>" target="_blank" class="btn btn-danger fw-semibold <?= empty($entries) ? 'disabled' : '' ?>">
      <i class="fas fa-print me-1"></i> Cetak Kolektif Semua (<?= count($entries) ?> Pasangan)
    </a>
  </div>
</div>

<!-- Cetak Kolektif Cepat per Gelanggang -->
<?php if (!empty($gelanggang_list)): ?>
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center gap-2">
      <span class="small fw-bold text-dark me-1"><i class="fas fa-layer-group text-danger me-1"></i>Cetak Kolektif per Gelanggang:</span>
      <?php foreach ($gelanggang_list as $gl):
        if ((int)$gl->aktif !== 1) continue;
        $gParams = $qParams;
        $gParams['gelanggang_id'] = (int)$gl->id;
        $gPrintUrl = $printBaseUrl . '?' . http_build_query($gParams);
      ?>
        <a href="<?= $gPrintUrl ?>" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
          <i class="fas fa-print me-1"></i><?= e($gl->kode) ?> &mdash; <?= e($gl->nama) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('jadwal/keabsahan_deskripsi') ?>" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold mb-1">Kontingen</label>
        <select name="kontingen_id" class="form-select form-select-sm">
          <option value="">Semua Kontingen</option>
          <?php foreach ($kontingen_list as $kt): ?>
            <option value="<?= (int)$kt->id ?>" <?= ((int)$filters['kontingen_id'] === (int)$kt->id) ? 'selected' : '' ?>><?= e($kt->nama) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold mb-1">Gelanggang</label>
        <select name="gelanggang_id" class="form-select form-select-sm">
          <option value="">Semua</option>
          <?php foreach ($gelanggang_list as $gl): ?>
            <option value="<?= (int)$gl->id ?>" <?= ((int)$filters['gelanggang_id'] === (int)$gl->id) ? 'selected' : '' ?>><?= e($gl->kode . ' — ' . $gl->nama) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold mb-1">Jenjang</label>
        <select name="jenjang" class="form-select form-select-sm">
          <option value="">Semua</option>
          <?php foreach ($jenjang_list as $jn): ?>
            <option value="<?= e($jn) ?>" <?= ($filters['jenjang'] === $jn) ? 'selected' : '' ?>><?= e($jn) ?></option>
          <?php endforeach; ?>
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
        <a href="<?= site_url('jadwal/keabsahan_deskripsi') ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
      </div>
    </form>
  </div>
</div>

<?php if (empty($entries)): ?>
  <div class="alert alert-warning">
    <i class="fas fa-info-circle me-1"></i> Tidak ada pasangan Jurus Ganda yang sesuai filter. Anda tetap dapat mencetak <strong>Blanko Kosong</strong> melalui tombol di kanan atas.
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr class="small">
            <th class="text-center" style="width:40px;">
              <input type="checkbox" class="form-check-input" id="chkAllDesk" onchange="toggleAllDesk(this)" title="Pilih Semua">
            </th>
            <th class="text-center" style="width:74px;">Partai</th>
            <th>Pasangan Pesilat Ganda</th>
            <th>Kontingen</th>
            <th class="text-center" style="width:120px;">Jenjang</th>
            <th class="text-center" style="width:90px;">Gender</th>
            <th class="text-end" style="width:100px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($entries as $e):
            $oneUrl = $printBaseUrl . '?entry_id=' . rawurlencode($e['entry_id']);
          ?>
            <tr class="small">
              <td class="text-center">
                <input type="checkbox" class="form-check-input chk-desk-item" value="<?= e($e['entry_id']) ?>" onchange="syncSelectedDesk()">
              </td>
              <td class="text-center fw-bold">
                <?= $e['no_partai'] > 0 ? $e['no_partai'] : '-' ?>
                <?php if ($e['gelanggang_kode'] !== ''): ?>
                  <span class="badge bg-secondary ms-1"><?= e($e['gelanggang_kode']) ?></span>
                <?php endif; ?>
              </td>
              <td class="fw-semibold">
                <?php foreach ($e['names'] as $nIdx => $nm): ?>
                  <div><?= ($nIdx + 1) ?>. <?= e($nm) ?></div>
                <?php endforeach; ?>
              </td>
              <td><?= e($e['kontingen_nama']) ?></td>
              <td class="text-center">
                <div><?= e($e['jenjang']) ?></div>
                <div class="text-muted" style="font-size:10.5px;"><?= e($e['klasifikasi']) ?></div>
              </td>
              <td class="text-center"><?= e($e['gender']) ?></td>
              <td class="text-end">
                <a href="<?= $oneUrl ?>" target="_blank" class="btn btn-outline-danger btn-sm">
                  <i class="fas fa-print me-1"></i>Cetak
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<script>
function getSelectedDeskIds() {
  var list = document.querySelectorAll('.chk-desk-item:checked');
  var ids = [];
  for (var i = 0; i < list.length; i++) ids.push(list[i].value);
  return ids;
}
function syncSelectedDesk() {
  var ids = getSelectedDeskIds();
  var all = document.querySelectorAll('.chk-desk-item');
  var chkAll = document.getElementById('chkAllDesk');
  if (chkAll) chkAll.checked = (all.length > 0 && ids.length === all.length);
  document.getElementById('selDeskCnt').textContent = ids.length;
  document.getElementById('btnPrintSelDesk').disabled = (ids.length === 0);
}
function toggleAllDesk(master) {
  var all = document.querySelectorAll('.chk-desk-item');
  for (var i = 0; i < all.length; i++) all[i].checked = master.checked;
  syncSelectedDesk();
}
function printSelectedDesk() {
  var ids = getSelectedDeskIds();
  if (ids.length === 0) return;
  window.open('<?= $printBaseUrl ?>?ids=' + encodeURIComponent(ids.join(',')), '_blank');
}
</script>
