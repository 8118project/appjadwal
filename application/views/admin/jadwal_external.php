<style>
  .ext-arena-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    padding: 12px 14px;
    transition: all .15s ease;
    text-decoration: none;
    color: inherit;
    display: block;
  }
  .ext-arena-card:hover {
    border-color: #94a3b8;
    box-shadow: 0 4px 12px rgba(15, 23, 42, .08);
    transform: translateY(-1px);
  }
  .ext-arena-card.active {
    border-color: #b91c1c;
    background: #fef2f2;
    box-shadow: 0 0 0 2px rgba(185, 28, 28, .15);
  }
  .ext-arena-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #fff;
    padding: 12px 16px;
    border-radius: 10px 10px 0 0;
  }
  .tbl-ext-battle {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    font-size: 12px;
  }
  .tbl-ext-battle thead th {
    border: 1px solid #1e293b;
    padding: 7px 8px;
    text-align: center;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 11px;
    background: #f1f5f9;
    color: #0f172a;
  }
  .tbl-ext-battle thead th.th-biru {
    background: #1d4ed8;
    color: #fff;
  }
  .tbl-ext-battle thead th.th-merah {
    background: #dc2626;
    color: #fff;
  }
  .tbl-ext-battle tbody td {
    border-left: 1px solid #cbd5e1;
    border-right: 1px solid #cbd5e1;
    padding: 6px 8px;
    text-align: center;
    vertical-align: middle;
    overflow-wrap: break-word;
    word-wrap: break-word;
  }
  .tbl-ext-battle tbody tr.ext-row-top td {
    border-top: 1.5px solid #334155;
    border-bottom: 1px solid #e2e8f0;
    font-weight: 600;
    color: #0f172a;
  }
  .tbl-ext-battle tbody tr.ext-row-bot td {
    border-bottom: 1.5px solid #334155;
    font-size: 11px;
    color: #475569;
    background: #fafbfc;
  }
  .tbl-ext-jurus {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    font-size: 12px;
  }
  .tbl-ext-jurus th, .tbl-ext-jurus td {
    border: 1px solid #cbd5e1;
    padding: 7px 10px;
    vertical-align: middle;
    overflow-wrap: break-word;
    word-wrap: break-word;
  }
  .tbl-ext-jurus thead th {
    background: #f1f5f9;
    color: #0f172a;
    font-weight: 700;
    font-size: 11px;
    text-transform: uppercase;
    text-align: center;
  }
  .tbl-ext-jurus tbody tr:hover {
    background: #f8fafc;
  }
  .ext-pool-banner {
    background: #fef3c7;
    color: #92400e;
    font-weight: 700;
    font-size: 12px;
    padding: 7px 12px;
    border: 1px solid #fcd34d;
    border-bottom: none;
    border-radius: 6px 6px 0 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  @media print {
    .no-print { display: none !important; }
    .ext-arena-block { page-break-after: always; }
    .ext-arena-block:last-child { page-break-after: auto; }
  }
</style>

<div class="page-header no-print">
  <div>
    <h1 class="page-title"><i class="fas fa-file-import text-primary me-2"></i>Jadwal External</h1>
    <p class="page-subtitle">Konversi 2 arah: upload Excel <strong>Format Jadwal IPSI</strong> atau <strong>Format Scoring</strong> (Jurus &amp; Tanding), lalu export ke <strong>Format Scoring</strong> (Fungsi 1) maupun <strong>Format Jadwal IPSI</strong> (Fungsi 2).</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <?php
      $hasAnyJurusExt   = FALSE;
      $hasAnyTandingExt = FALSE;
      if (!empty($arena_summary)) {
          foreach ($arena_summary as $asChk) {
              if ((int)$asChk->total_jurus > 0) $hasAnyJurusExt = TRUE;
              if ((int)$asChk->total_tanding > 0) $hasAnyTandingExt = TRUE;
          }
      }
      $expExtQs = http_build_query(array_filter(array(
          'gelanggang' => $filter_gel > 0 ? $filter_gel : '',
          'q'          => $filter_q,
      )));
    ?>
    <?php if ($hasAnyTandingExt): ?>
      <a href="<?= site_url('jadwal/external_export_tanding' . ($expExtQs !== '' ? '?' . $expExtQs : '')) ?>" class="btn btn-danger btn-sm fw-semibold" title="Fungsi 1: Export ke Format Scoring Tanding (10 kolom)">
        <i class="fas fa-file-excel me-1"></i> Export Scoring Tanding<?= $filter_gel > 0 ? ' (G' . (int)$filter_gel . ')' : '' ?>
      </a>
    <?php endif; ?>
    <?php if ($hasAnyJurusExt): ?>
      <a href="<?= site_url('jadwal/external_export_jurus' . ($expExtQs !== '' ? '?' . $expExtQs : '')) ?>" class="btn btn-success btn-sm fw-semibold" title="Fungsi 1: Export ke Format Scoring Jurus (15 kolom)">
        <i class="fas fa-file-excel me-1"></i> Export Scoring Jurus<?= $filter_gel > 0 ? ' (G' . (int)$filter_gel . ')' : '' ?>
      </a>
    <?php endif; ?>
    <?php if (!empty($arena_summary)): ?>
      <a href="<?= site_url('jadwal/external_export_jadwal' . ($expExtQs !== '' ? '?' . $expExtQs : '')) ?>" class="btn btn-primary btn-sm fw-semibold" title="Fungsi 2: Export ke Format Jadwal IPSI (2 baris per partai + Kop Turnamen)">
        <i class="fas fa-table me-1"></i> Export Format Jadwal<?= $filter_gel > 0 ? ' (G' . (int)$filter_gel . ')' : '' ?>
      </a>
      <button type="button" class="btn btn-light border btn-sm" onclick="window.print()">
        <i class="fas fa-print text-primary me-1"></i> Cetak Jadwal
      </button>
      <form method="post" action="<?= site_url('jadwal/external_reset') ?>" class="d-inline"
            onsubmit="return confirm('Hapus SEMUA data Jadwal External pada turnamen ini?')">
        <button type="submit" class="btn btn-outline-danger btn-sm">
          <i class="fas fa-trash-alt me-1"></i> Hapus Semua
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- FORM UPLOAD EXCEL JADWAL TANDING & JADWAL JURUS -->
<div class="row g-3 mb-4 no-print">
  <!-- Upload Jadwal Tanding -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold text-dark">
          <i class="fas fa-fist-raised text-danger me-2"></i>Upload Excel Jadwal Tanding
        </h6>
        <span class="badge bg-danger bg-opacity-10 text-danger">.xlsx / .xls</span>
      </div>
      <div class="card-body">
        <form method="post" action="<?= site_url('jadwal/external_upload') ?>" enctype="multipart/form-data">
          <input type="hidden" name="jenis" value="TANDING">
          <div class="mb-3">
            <label class="form-label small fw-semibold mb-1">File Excel Jadwal Tanding <span class="text-muted fw-normal">(bisa pilih lebih dari 1 file)</span></label>
            <input type="file" name="excel_files[]" class="form-control form-control-sm" accept=".xlsx,.xls" multiple required>
            <div class="form-text" style="font-size:11px;">
              Mendukung <strong>Format Jadwal IPSI</strong> (2 baris/partai) maupun <strong>Format Scoring</strong> (<code>COMPETITION NUMBER, CLASS, GENDER, MATCH TYPE, KATEGORI, BLUE/RED PLAYER</code>). Nomor gelanggang terdeteksi otomatis.
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-sm-4">
              <label class="form-label small fw-semibold mb-1">Nomor Gelanggang</label>
              <select name="override_gelanggang" class="form-select form-select-sm">
                <option value="0">Deteksi Otomatis</option>
                <?php for ($g = 1; $g <= 12; $g++): ?>
                  <option value="<?= $g ?>">Paksa ke Gel. <?= $g ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-sm-4">
              <label class="form-label small fw-semibold mb-1">Sub-Kategori</label>
              <select name="default_kat_sub" class="form-select form-select-sm">
                <option value="">Otomatis</option>
                <option value="PEMASALAN">Pemasalan</option>
                <option value="PRESTASI">Prestasi</option>
              </select>
            </div>
            <div class="col-sm-4">
              <label class="form-label small fw-semibold mb-1">Mode Import</label>
              <select name="import_mode" class="form-select form-select-sm">
                <option value="replace">Timpa Lama</option>
                <option value="append">Tambahkan</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-danger btn-sm fw-semibold w-100">
            <i class="fas fa-upload me-1"></i> Upload &amp; Identifikasi Jadwal Tanding
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Upload Jadwal Jurus -->
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold text-dark">
          <i class="fas fa-star text-warning me-2"></i>Upload Excel Jadwal Jurus / Seni
        </h6>
        <span class="badge bg-warning bg-opacity-25 text-dark">.xlsx / .xls</span>
      </div>
      <div class="card-body">
        <form method="post" action="<?= site_url('jadwal/external_upload') ?>" enctype="multipart/form-data">
          <input type="hidden" name="jenis" value="JURUS">
          <div class="mb-3">
            <label class="form-label small fw-semibold mb-1">File Excel Jadwal Jurus <span class="text-muted fw-normal">(bisa pilih lebih dari 1 file)</span></label>
            <input type="file" name="excel_files[]" class="form-control form-control-sm" accept=".xlsx,.xls" multiple required>
            <div class="form-text" style="font-size:11px;">
              Mendukung format <strong>Pool / TGR</strong> (Partai, Nama, Kontingen), <strong>Battle Jurus</strong> (Biru vs Merah), maupun <strong>Format Scoring Jurus</strong> (15 kolom).
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-sm-6">
              <label class="form-label small fw-semibold mb-1">Nomor Gelanggang</label>
              <select name="override_gelanggang" class="form-select form-select-sm">
                <option value="0">Deteksi Otomatis (Disarankan)</option>
                <?php for ($g = 1; $g <= 12; $g++): ?>
                  <option value="<?= $g ?>">Paksa ke Gelanggang <?= $g ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label small fw-semibold mb-1">Mode Import</label>
              <select name="import_mode" class="form-select form-select-sm">
                <option value="replace">Timpa Jadwal Jurus Lama</option>
                <option value="append">Tambahkan ke Data yang Ada</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-warning btn-sm fw-semibold w-100 text-dark">
            <i class="fas fa-upload me-1"></i> Upload &amp; Identifikasi Jadwal Jurus
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php if (empty($arena_summary)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 text-muted">
      <i class="fas fa-file-excel fa-3x mb-3 text-success opacity-50"></i>
      <h6 class="fw-bold text-dark">Belum Ada Data Jadwal External</h6>
      <p class="small mb-0">
        Silakan upload file Excel <strong>Jadwal Tanding</strong> atau <strong>Jadwal Jurus</strong> pada form di atas.
        Sistem akan otomatis membaca isi sheet dan mengelompokkannya sesuai nomor gelanggang.
      </p>
    </div>
  </div>
<?php else: ?>
  <?php
    $grandTotal   = 0;
    $grandJurus   = 0;
    $grandTanding = 0;
    foreach ($arena_summary as $as) {
        $grandTotal   += (int)$as->total_partai;
        $grandJurus   += (int)$as->total_jurus;
        $grandTanding += (int)$as->total_tanding;
    }
  ?>

  <!-- RINGKASAN PER GELANGGANG -->
  <div class="mb-3 no-print">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
      <div class="small fw-bold text-uppercase text-muted">
        <i class="fas fa-th-large me-1 text-primary"></i> Gelanggang Teridentifikasi (<?= count($arena_summary) ?> Gelanggang)
      </div>
      <div class="small text-muted">
        Total: <strong><?= $grandTotal ?></strong> partai (Jurus: <strong><?= $grandJurus ?></strong> &middot; Tanding: <strong><?= $grandTanding ?></strong>)
      </div>
    </div>
    <div class="row g-2">
      <div class="col-6 col-md-3 col-xl-2">
        <?php
          $allUrl = site_url('jadwal/external') . ($filter_jenis !== '' ? '?jenis=' . urlencode($filter_jenis) : '');
        ?>
        <a href="<?= $allUrl ?>" class="ext-arena-card <?= ($filter_gel === 0) ? 'active' : '' ?>">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="fw-bold small">Semua Gel.</span>
            <span class="badge bg-dark"><?= $grandTotal ?></span>
          </div>
          <div class="d-flex gap-2" style="font-size:11px;">
            <span class="text-warning-emphasis">Jurus: <strong><?= $grandJurus ?></strong></span>
            <span class="text-danger">Tanding: <strong><?= $grandTanding ?></strong></span>
          </div>
        </a>
      </div>
      <?php foreach ($arena_summary as $as):
        $gNo = (int)$as->gelanggang_no;
        $gQs = http_build_query(array_filter(array(
            'gelanggang' => $gNo,
            'jenis'      => $filter_jenis,
            'q'          => $filter_q,
        )));
      ?>
        <div class="col-6 col-md-3 col-xl-2">
          <a href="<?= site_url('jadwal/external?' . $gQs) ?>" class="ext-arena-card <?= ($filter_gel === $gNo) ? 'active' : '' ?>">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="fw-bold small">Gelanggang <?= $gNo ?></span>
              <span class="badge bg-primary"><?= (int)$as->total_partai ?></span>
            </div>
            <div class="d-flex gap-2" style="font-size:11px;">
              <span class="text-warning-emphasis">Jurus: <strong><?= (int)$as->total_jurus ?></strong></span>
              <span class="text-danger">Tanding: <strong><?= (int)$as->total_tanding ?></strong></span>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- FILTER BAR -->
  <div class="card border-0 shadow-sm mb-3 no-print">
    <div class="card-body py-2 px-3">
      <form method="get" action="<?= site_url('jadwal/external') ?>" class="row g-2 align-items-end">
        <div class="col-sm-3 col-md-2">
          <label class="form-label small text-muted mb-1">Jenis Jadwal</label>
          <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Jenis</option>
            <option value="TANDING" <?= ($filter_jenis === 'TANDING') ? 'selected' : '' ?>>Tanding</option>
            <option value="JURUS" <?= ($filter_jenis === 'JURUS') ? 'selected' : '' ?>>Jurus / Seni</option>
          </select>
        </div>
        <div class="col-sm-3 col-md-3">
          <label class="form-label small text-muted mb-1">Nomor Gelanggang</label>
          <select name="gelanggang" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0">Semua Gelanggang</option>
            <?php foreach ($arena_summary as $as): ?>
              <option value="<?= (int)$as->gelanggang_no ?>" <?= ($filter_gel === (int)$as->gelanggang_no) ? 'selected' : '' ?>>
                Gelanggang <?= (int)$as->gelanggang_no ?> (<?= (int)$as->total_partai ?> partai)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-4 col-md-5">
          <label class="form-label small text-muted mb-1">Cari Atlet / Kontingen / Kelas</label>
          <input type="text" name="q" value="<?= e($filter_q) ?>" class="form-control form-control-sm" placeholder="Ketik nama atlet, kontingen, kelas, atau babak...">
        </div>
        <div class="col-sm-2 col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
            <i class="fas fa-search me-1"></i> Cari
          </button>
          <?php if ($filter_jenis !== '' || $filter_gel > 0 || $filter_q !== ''): ?>
            <a href="<?= site_url('jadwal/external') ?>" class="btn btn-light border btn-sm" title="Reset Filter">
              <i class="fas fa-undo"></i>
            </a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- DATA JADWAL PER GELANGGANG -->
  <?php if (empty($grouped)): ?>
    <div class="alert alert-warning">
      <i class="fas fa-info-circle me-1"></i> Tidak ada data jadwal yang cocok dengan filter pencarian.
    </div>
  <?php else: ?>
    <?php foreach ($grouped as $gNo => $gData):
      $jurusRows   = $gData['jurus'];
      $tandingRows = $gData['tanding'];
    ?>
      <div class="card border-0 shadow-sm mb-4 ext-arena-block">
        <div class="ext-arena-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-danger fs-6 px-3 py-2">G<?= (int)$gNo ?></span>
            <div>
              <h5 class="mb-0 fw-bold fs-6"><?= e($gData['gelanggang_label']) ?></h5>
              <div class="small opacity-75">
                Total <?= count($jurusRows) + count($tandingRows) ?> partai
                &middot; Jurus: <?= count($jurusRows) ?>
                &middot; Tanding: <?= count($tandingRows) ?>
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2 no-print">
            <form method="post" action="<?= site_url('jadwal/external_reset') ?>" class="d-inline"
                  onsubmit="return confirm('Hapus semua data Jadwal External pada Gelanggang <?= (int)$gNo ?>?')">
              <input type="hidden" name="gelanggang_no" value="<?= (int)$gNo ?>">
              <button type="submit" class="btn btn-sm btn-outline-light">
                <i class="fas fa-trash-alt me-1"></i> Hapus G<?= (int)$gNo ?>
              </button>
            </form>
          </div>
        </div>

        <div class="card-body p-3">
          <?php if (!empty($jurusRows)): ?>
            <?php
              // Pisahkan Jurus model Pool (tanpa sudut merah) dan Jurus model Battle (ada sudut merah)
              $jurusPoolRows   = array();
              $jurusBattleRows = array();
              foreach ($jurusRows as $jr) {
                  if (trim((string)$jr->merah_nama) !== '') {
                      $jurusBattleRows[] = $jr;
                  } else {
                      $jurusPoolRows[] = $jr;
                  }
              }
            ?>
            <div class="mb-4">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h6 class="mb-0 fw-bold text-dark">
                  <i class="fas fa-star text-warning me-1"></i> Jadwal Jurus / Seni — Gelanggang <?= (int)$gNo ?>
                  <span class="badge bg-warning bg-opacity-25 text-dark ms-1"><?= count($jurusRows) ?></span>
                </h6>
                <div class="d-flex flex-wrap gap-1 no-print">
                  <a href="<?= site_url('jadwal/external_export_jurus?gelanggang=' . (int)$gNo . ($filter_q !== '' ? '&q=' . rawurlencode($filter_q) : '')) ?>"
                     class="btn btn-success btn-sm fw-semibold" title="Fungsi 1: Export Format Scoring Jurus (15 kolom)">
                    <i class="fas fa-file-excel me-1"></i> Export Scoring G<?= (int)$gNo ?>
                  </a>
                  <a href="<?= site_url('jadwal/external_export_jadwal?jenis=JURUS&gelanggang=' . (int)$gNo . ($filter_q !== '' ? '&q=' . rawurlencode($filter_q) : '')) ?>"
                     class="btn btn-primary btn-sm fw-semibold" title="Fungsi 2: Export Format Jadwal IPSI">
                    <i class="fas fa-table me-1"></i> Export Format Jadwal G<?= (int)$gNo ?>
                  </a>
                </div>
              </div>

              <?php if (!empty($jurusPoolRows)): ?>
                <?php
                  // Kelompokkan berdasarkan judul Pool / Kategori (tetap menjaga urutan tampil)
                  $jurusGroups = array();
                  foreach ($jurusPoolRows as $jr) {
                      $kTitle = trim((string)$jr->kategori_kelas) !== '' ? trim((string)$jr->kategori_kelas) : 'JADWAL JURUS';
                      if (!isset($jurusGroups[$kTitle])) {
                          $jurusGroups[$kTitle] = array();
                      }
                      $jurusGroups[$kTitle][] = $jr;
                  }
                ?>
                <?php foreach ($jurusGroups as $poolTitle => $pItems): ?>
                  <div class="mb-3">
                    <div class="ext-pool-banner">
                      <span><i class="fas fa-layer-group me-1"></i> <?= e($poolTitle) ?></span>
                      <span class="badge bg-warning text-dark"><?= count($pItems) ?> peserta</span>
                    </div>
                    <div class="table-responsive">
                      <table class="tbl-ext-jurus">
                        <colgroup>
                          <col style="width:7%;">
                          <col style="width:36%;">
                          <col style="width:33%;">
                          <col style="width:8%;">
                          <col style="width:8%;">
                          <col style="width:8%;">
                        </colgroup>
                        <thead>
                          <tr>
                            <th>Partai</th>
                            <th>Nama Atlet / Tim</th>
                            <th>Kontingen</th>
                            <th>Waktu</th>
                            <th>Nilai</th>
                            <th>Ket</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($pItems as $jr):
                            $names = array_filter(array_map('trim', explode(' / ', (string)$jr->biru_nama)), function($v) { return $v !== ''; });
                            $nameHtml = count($names) > 1
                                ? implode('<br>', array_map(function($nm) { return e($nm); }, $names))
                                : e($jr->biru_nama ?: '-');
                          ?>
                            <tr>
                              <td class="text-center fw-bold"><?= (int)$jr->no_partai ?></td>
                              <td class="fw-semibold"><?= $nameHtml ?></td>
                              <td><?= e($jr->biru_kontingen ?: '-') ?></td>
                              <td class="text-center"><?= e($jr->waktu ?: '') ?></td>
                              <td class="text-center"><?= e($jr->nilai ?: '') ?></td>
                              <td class="text-center"><?= e($jr->keterangan ?: '') ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if (!empty($jurusBattleRows)): ?>
                <div class="table-responsive <?= !empty($jurusPoolRows) ? 'mt-3' : '' ?>">
                  <table class="tbl-ext-battle">
                    <colgroup>
                      <col style="width:7%;">
                      <col style="width:12%;">
                      <col style="width:26%;">
                      <col style="width:21%;">
                      <col style="width:26%;">
                      <col style="width:8%;">
                    </colgroup>
                    <thead>
                      <tr>
                        <th>Partai</th>
                        <th>Babak</th>
                        <th class="th-biru">Sudut Biru</th>
                        <th>Kategori / Kelas</th>
                        <th class="th-merah">Sudut Merah</th>
                        <th>Ket</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($jurusBattleRows as $row): ?>
                        <tr class="ext-row-top">
                          <td><?= (int)$row->no_partai ?></td>
                          <td><?= e($row->babak ?: '-') ?></td>
                          <td><?= e($row->biru_nama ?: '-') ?></td>
                          <td><?= e($row->kategori_kelas ?: '-') ?></td>
                          <td><?= e($row->merah_nama ?: '-') ?></td>
                          <td><?= e($row->keterangan ?: '') ?></td>
                        </tr>
                        <tr class="ext-row-bot">
                          <td></td>
                          <td></td>
                          <td><?= e($row->biru_kontingen ?: '') ?></td>
                          <td><?= e($row->kategori_sub ?: 'JURUS') ?></td>
                          <td><?= e($row->merah_kontingen ?: '') ?></td>
                          <td></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if (!empty($tandingRows)): ?>
            <div>
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h6 class="mb-0 fw-bold text-dark">
                  <i class="fas fa-fist-raised text-danger me-1"></i> Jadwal Tanding — Gelanggang <?= (int)$gNo ?>
                  <span class="badge bg-danger bg-opacity-10 text-danger ms-1"><?= count($tandingRows) ?></span>
                </h6>
                <div class="d-flex flex-wrap gap-1 no-print">
                  <a href="<?= site_url('jadwal/external_export_tanding?gelanggang=' . (int)$gNo . ($filter_q !== '' ? '&q=' . rawurlencode($filter_q) : '')) ?>"
                     class="btn btn-danger btn-sm fw-semibold" title="Fungsi 1: Export Format Scoring Tanding (10 kolom)">
                    <i class="fas fa-file-excel me-1"></i> Export Scoring G<?= (int)$gNo ?>
                  </a>
                  <a href="<?= site_url('jadwal/external_export_jadwal?jenis=TANDING&gelanggang=' . (int)$gNo . ($filter_q !== '' ? '&q=' . rawurlencode($filter_q) : '')) ?>"
                     class="btn btn-primary btn-sm fw-semibold" title="Fungsi 2: Export Format Jadwal IPSI (2 baris per partai)">
                    <i class="fas fa-table me-1"></i> Export Format Jadwal G<?= (int)$gNo ?>
                  </a>
                </div>
              </div>
              <div class="table-responsive">
                <table class="tbl-ext-battle">
                  <colgroup>
                    <col style="width:7%;">
                    <col style="width:12%;">
                    <col style="width:26%;">
                    <col style="width:21%;">
                    <col style="width:26%;">
                    <col style="width:8%;">
                  </colgroup>
                  <thead>
                    <tr>
                      <th>Partai</th>
                      <th>Babak</th>
                      <th class="th-biru">Sudut Biru</th>
                      <th>Kategori / Kelas</th>
                      <th class="th-merah">Sudut Merah</th>
                      <th>Ket</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($tandingRows as $row): ?>
                      <tr class="ext-row-top">
                        <td><?= (int)$row->no_partai ?></td>
                        <td><?= e($row->babak ?: '-') ?></td>
                        <td><?= e($row->biru_nama ?: '-') ?></td>
                        <td><?= e($row->kategori_kelas ?: '-') ?></td>
                        <td><?= e($row->merah_nama ?: '-') ?></td>
                        <td><?= e($row->keterangan ?: '') ?></td>
                      </tr>
                      <tr class="ext-row-bot">
                        <td></td>
                        <td></td>
                        <td><?= e($row->biru_kontingen ?: '') ?></td>
                        <td><?= e($row->kategori_sub ?: '') ?></td>
                        <td><?= e($row->merah_kontingen ?: '') ?></td>
                        <td></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
<?php endif; ?>
