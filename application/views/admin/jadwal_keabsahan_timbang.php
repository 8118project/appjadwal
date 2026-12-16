<?php
  $activeTab = isset($active_tab) ? $active_tab : 'partai';

  // URL Tab 1: Versi Partai
  $qParams = array();
  if (!empty($filters['gelanggang_id'])) $qParams['gelanggang_id'] = (int)$filters['gelanggang_id'];
  if (!empty($filters['jenjang']))       $qParams['jenjang']       = $filters['jenjang'];
  if (!empty($filters['level']))         $qParams['level']         = $filters['level'];
  if (!empty($filters['gender']))        $qParams['gender']        = $filters['gender'];
  if (!empty($filters['no_from']))       $qParams['no_from']       = (int)$filters['no_from'];
  if (!empty($filters['no_to']))         $qParams['no_to']         = (int)$filters['no_to'];
  $qParams['per_page'] = (int)$filters['per_page'];

  $printBaseUrl  = site_url('jadwal/keabsahan_timbang_print');
  $printAllUrl   = $printBaseUrl . '?' . http_build_query($qParams);
  $printBlankUrl = $printBaseUrl . '?mode=blank&per_page=' . (int)$filters['per_page'];

  // URL Tab 2: Versi Single
  $sf = isset($single_filters) ? $single_filters : array('kontingen_id'=>0,'jenjang'=>'','level'=>'','gender'=>'','per_page'=>4);
  $sqParams = array();
  if (!empty($sf['kontingen_id'])) $sqParams['kontingen_id'] = (int)$sf['kontingen_id'];
  if (!empty($sf['jenjang']))      $sqParams['jenjang']      = $sf['jenjang'];
  if (!empty($sf['level']))        $sqParams['level']        = $sf['level'];
  if (!empty($sf['gender']))       $sqParams['gender']       = $sf['gender'];
  $sqParams['per_page'] = (int)$sf['per_page'];

  $printSingleBase  = site_url('jadwal/keabsahan_timbang_single_print');
  $printSingleAll   = $printSingleBase . '?' . http_build_query($sqParams);
  $printSingleBlank = $printSingleBase . '?mode=blank&per_page=' . (int)$sf['per_page'];
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold"><i class="fas fa-weight text-danger me-2"></i>Keabsahan Timbang Badan</h4>
    <div class="text-muted small">Pilih versi blanko: <strong>Versi Partai (Biru vs Merah)</strong> atau <strong>Versi Single (1 Atlet per Blanko)</strong>.</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php if ($activeTab === 'single'): ?>
      <a href="<?= $printSingleBlank ?>" target="_blank" class="btn btn-outline-dark fw-semibold">
        <i class="far fa-file-alt me-1"></i> Blanko Kosong
      </a>
      <button type="button" id="btnPrintSelectedSingle" class="btn btn-primary fw-semibold" disabled onclick="printSelectedSingle()">
        <i class="fas fa-check-double me-1"></i> Cetak Terpilih (<span id="selSingleCnt">0</span>)
      </button>
      <a href="<?= $printSingleAll ?>" target="_blank" class="btn btn-danger fw-semibold <?= empty($peserta_list) ? 'disabled' : '' ?>">
        <i class="fas fa-print me-1"></i> Cetak Kolektif Semua (<?= count($peserta_list) ?> Atlet)
      </a>
    <?php else: ?>
      <a href="<?= $printBlankUrl ?>" target="_blank" class="btn btn-outline-dark fw-semibold">
        <i class="far fa-file-alt me-1"></i> Blanko Kosong
      </a>
      <button type="button" id="btnPrintSelected" class="btn btn-primary fw-semibold" disabled onclick="printSelectedTimbang()">
        <i class="fas fa-check-double me-1"></i> Cetak Terpilih (<span id="selTimbangCnt">0</span>)
      </button>
      <a href="<?= $printAllUrl ?>" target="_blank" class="btn btn-danger fw-semibold <?= empty($partai_list) ? 'disabled' : '' ?>">
        <i class="fas fa-print me-1"></i> Cetak Kolektif Semua (<?= count($partai_list) ?> Partai)
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- 2 Tab Versi Blanko -->
<ul class="nav nav-tabs mb-3 fw-semibold">
  <li class="nav-item">
    <a class="nav-link <?= ($activeTab === 'partai') ? 'active text-danger fw-bold' : 'text-dark' ?>"
       href="<?= site_url('jadwal/keabsahan_timbang?tab=partai') ?>">
      <i class="fas fa-user-friends me-1"></i> Versi Partai (Biru vs Merah)
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= ($activeTab === 'single') ? 'active text-danger fw-bold' : 'text-dark' ?>"
       href="<?= site_url('jadwal/keabsahan_timbang?tab=single') ?>">
      <i class="fas fa-user me-1"></i> Versi Single (Per Pesilat)
    </a>
  </li>
</ul>

<?php if ($activeTab === 'single'): ?>
  <!-- ==================== TAB 2: VERSI SINGLE (PER PESILAT) ==================== -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
      <form method="get" action="<?= site_url('jadwal/keabsahan_timbang') ?>" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="single">
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Kontingen</label>
          <select name="kontingen_id" class="form-select form-select-sm">
            <option value="">Semua Kontingen (<?= count($kontingen_list) ?>)</option>
            <?php foreach ($kontingen_list as $kt): ?>
              <option value="<?= (int)$kt->id ?>" <?= ((int)$sf['kontingen_id'] === (int)$kt->id) ? 'selected' : '' ?>>
                <?= e($kt->nama) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Jenjang</label>
          <select name="jenjang" class="form-select form-select-sm">
            <option value="">Semua Jenjang</option>
            <?php foreach ($jenjang_list as $jn): ?>
              <option value="<?= e($jn) ?>" <?= ($sf['jenjang'] === $jn) ? 'selected' : '' ?>><?= e($jn) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Klasifikasi</label>
          <select name="level" class="form-select form-select-sm">
            <option value="">Semua</option>
            <option value="PRESTASI" <?= ($sf['level'] === 'PRESTASI') ? 'selected' : '' ?>>Prestasi</option>
            <option value="PEMULA" <?= ($sf['level'] === 'PEMULA') ? 'selected' : '' ?>>Pemasalan</option>
          </select>
        </div>
        <div class="col-md-1">
          <label class="form-label small fw-semibold mb-1">Gender</label>
          <select name="gender" class="form-select form-select-sm">
            <option value="">Semua</option>
            <option value="Putra" <?= ($sf['gender'] === 'Putra') ? 'selected' : '' ?>>Putra</option>
            <option value="Putri" <?= ($sf['gender'] === 'Putri') ? 'selected' : '' ?>>Putri</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Per Lembar A4</label>
          <select name="per_page" id="selPerPageSingle" class="form-select form-select-sm">
            <option value="4" <?= ((int)$sf['per_page'] === 4) ? 'selected' : '' ?>>4 Form (Grid 2×2)</option>
            <option value="2" <?= ((int)$sf['per_page'] === 2) ? 'selected' : '' ?>>2 Form (Atas-Bawah)</option>
            <option value="1" <?= ((int)$sf['per_page'] === 1) ? 'selected' : '' ?>>1 Form (Penuh)</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
          <a href="<?= site_url('jadwal/keabsahan_timbang?tab=single') ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
        </div>
      </form>
    </div>
  </div>

  <?php if (empty($peserta_list)): ?>
    <div class="alert alert-warning">
      <i class="fas fa-info-circle me-1"></i> Tidak ada atlet tanding yang sesuai filter. Anda tetap dapat mencetak <strong>Blanko Kosong</strong> melalui tombol di kanan atas.
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr class="small">
              <th class="text-center" style="width:40px;">
                <input type="checkbox" class="form-check-input" id="chkAllSingle" onchange="toggleAllSingle(this)" title="Pilih Semua">
              </th>
              <th class="text-center" style="width:46px;">No</th>
              <th>Nama Pesilat</th>
              <th>Kontingen</th>
              <th class="text-center" style="width:120px;">Jenjang</th>
              <th>Kelas Tanding</th>
              <th class="text-center" style="width:76px;">Gender</th>
              <th class="text-end" style="width:100px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($peserta_list as $idx => $p):
              $oneSingleUrl = $printSingleBase . '?peserta_id=' . (int)$p->id . '&per_page=' . (int)$sf['per_page'];
              $klasLbl = ($p->kelas_jenis === 'TANDING_PRESTASI') ? 'Prestasi' : 'Pemasalan';
            ?>
              <tr class="small">
                <td class="text-center">
                  <input type="checkbox" class="form-check-input chk-single-item" value="<?= (int)$p->id ?>" onchange="syncSelectedSingle()">
                </td>
                <td class="text-center"><?= $idx + 1 ?></td>
                <td class="fw-bold"><?= e($p->nama) ?></td>
                <td><?= e($p->kontingen_nama) ?></td>
                <td class="text-center">
                  <div><?= e($p->kelas_jenjang) ?></div>
                  <div class="text-muted" style="font-size:10.5px;"><?= $klasLbl ?></div>
                </td>
                <td class="fw-semibold"><?= e($p->kelas_nama) ?></td>
                <td class="text-center"><?= e($p->gender) ?></td>
                <td class="text-end">
                  <a href="<?= $oneSingleUrl ?>" target="_blank" class="btn btn-outline-danger btn-sm">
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
  function getSelectedSingleIds() {
    var list = document.querySelectorAll('.chk-single-item:checked');
    var ids = [];
    for (var i = 0; i < list.length; i++) ids.push(list[i].value);
    return ids;
  }
  function syncSelectedSingle() {
    var ids = getSelectedSingleIds();
    var all = document.querySelectorAll('.chk-single-item');
    var chkAll = document.getElementById('chkAllSingle');
    if (chkAll) chkAll.checked = (all.length > 0 && ids.length === all.length);
    document.getElementById('selSingleCnt').textContent = ids.length;
    document.getElementById('btnPrintSelectedSingle').disabled = (ids.length === 0);
  }
  function toggleAllSingle(master) {
    var all = document.querySelectorAll('.chk-single-item');
    for (var i = 0; i < all.length; i++) all[i].checked = master.checked;
    syncSelectedSingle();
  }
  function printSelectedSingle() {
    var ids = getSelectedSingleIds();
    if (ids.length === 0) return;
    var pp = document.getElementById('selPerPageSingle') ? document.getElementById('selPerPageSingle').value : '4';
    window.open('<?= $printSingleBase ?>?ids=' + encodeURIComponent(ids.join(',')) + '&per_page=' + encodeURIComponent(pp), '_blank');
  }
  </script>

<?php else: ?>
  <!-- ==================== TAB 1: VERSI PARTAI (BIRU VS MERAH) ==================== -->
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

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
      <form method="get" action="<?= site_url('jadwal/keabsahan_timbang') ?>" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="partai">
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Gelanggang</label>
          <select name="gelanggang_id" class="form-select form-select-sm">
            <option value="">Semua Gelanggang</option>
            <?php foreach ($gelanggang_list as $gl): ?>
              <option value="<?= (int)$gl->id ?>" <?= ((int)$filters['gelanggang_id'] === (int)$gl->id) ? 'selected' : '' ?>>
                <?= e($gl->kode . ' — ' . $gl->nama) ?>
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
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">No. Partai (Dari – S/d)</label>
          <div class="input-group input-group-sm">
            <input type="number" name="no_from" min="1" class="form-control" placeholder="Dari" value="<?= $filters['no_from'] ?: '' ?>">
            <input type="number" name="no_to" min="1" class="form-control" placeholder="S/d" value="<?= $filters['no_to'] ?: '' ?>">
          </div>
        </div>
        <div class="col-md-1">
          <label class="form-label small fw-semibold mb-1">Per Lembar</label>
          <select name="per_page" id="selPerPageTimbang" class="form-select form-select-sm">
            <option value="2" <?= ((int)$filters['per_page'] === 2) ? 'selected' : '' ?>>2 Form</option>
            <option value="1" <?= ((int)$filters['per_page'] === 1) ? 'selected' : '' ?>>1 Form</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-dark btn-sm flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
          <a href="<?= site_url('jadwal/keabsahan_timbang?tab=partai') ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
        </div>
      </form>
    </div>
  </div>

  <?php if (empty($partai_list)): ?>
    <div class="alert alert-warning">
      <i class="fas fa-info-circle me-1"></i> Belum ada data partai tanding yang sesuai filter. Anda tetap dapat mencetak <strong>Blanko Kosong</strong> melalui tombol di kanan atas.
    </div>
  <?php else: ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr class="small">
              <th class="text-center" style="width:40px;">
                <input type="checkbox" class="form-check-input" id="chkAllTimbang" onchange="toggleAllTimbang(this)" title="Pilih Semua">
              </th>
              <th class="text-center" style="width:70px;">Partai</th>
              <th class="text-center" style="width:66px;">Gel.</th>
              <th class="text-center" style="width:110px;">Babak</th>
              <th>Kelas / Jenjang</th>
              <th class="text-white" style="background:#1d4ed8;">Sudut Biru</th>
              <th class="text-white" style="background:#dc2626;">Sudut Merah</th>
              <th class="text-end" style="width:100px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($partai_list as $pt):
              $oneUrl    = $printBaseUrl . '?partai_id=' . (int)$pt->id . '&per_page=' . (int)$filters['per_page'];
              $biruDisp  = preg_replace('/^\d+\.\s*/', '', trim((string)$pt->sudut_biru_label));
              $merahDisp = preg_replace('/^\d+\.\s*/', '', trim((string)$pt->sudut_merah_label));
            ?>
              <tr class="small">
                <td class="text-center">
                  <input type="checkbox" class="form-check-input chk-timbang-item" value="<?= (int)$pt->id ?>" onchange="syncSelectedTimbang()">
                </td>
                <td class="text-center fw-bold"><?= (int)$pt->no_partai > 0 ? (int)$pt->no_partai : '-' ?></td>
                <td class="text-center"><span class="badge bg-secondary"><?= e($pt->gelanggang_kode ?: '-') ?></span></td>
                <td class="text-center"><?= e($pt->babak) ?></td>
                <td>
                  <div class="fw-semibold"><?= e($pt->kategori_nama) ?> (<?= e($pt->kategori_gender) ?>)</div>
                  <div class="text-muted" style="font-size:11px;"><?= e($pt->kategori_jenjang) ?></div>
                </td>
                <td><?= e($biruDisp ?: '-') ?></td>
                <td><?= e($merahDisp ?: '-') ?></td>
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
  function getSelectedTimbangIds() {
    var list = document.querySelectorAll('.chk-timbang-item:checked');
    var ids = [];
    for (var i = 0; i < list.length; i++) ids.push(list[i].value);
    return ids;
  }
  function syncSelectedTimbang() {
    var ids = getSelectedTimbangIds();
    var all = document.querySelectorAll('.chk-timbang-item');
    var chkAll = document.getElementById('chkAllTimbang');
    if (chkAll) chkAll.checked = (all.length > 0 && ids.length === all.length);
    document.getElementById('selTimbangCnt').textContent = ids.length;
    document.getElementById('btnPrintSelected').disabled = (ids.length === 0);
  }
  function toggleAllTimbang(master) {
    var all = document.querySelectorAll('.chk-timbang-item');
    for (var i = 0; i < all.length; i++) all[i].checked = master.checked;
    syncSelectedTimbang();
  }
  function printSelectedTimbang() {
    var ids = getSelectedTimbangIds();
    if (ids.length === 0) return;
    var pp = document.getElementById('selPerPageTimbang') ? document.getElementById('selPerPageTimbang').value : '2';
    window.open('<?= $printBaseUrl ?>?ids=' + encodeURIComponent(ids.join(',')) + '&per_page=' + encodeURIComponent(pp), '_blank');
  }
  </script>
<?php endif; ?>
