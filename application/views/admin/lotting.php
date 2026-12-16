<div class="page-header no-print">
  <div>
    <h1 class="page-title"><i class="fas fa-random text-primary me-2"></i>Undian (Bagan &amp; Pool)</h1>
    <p class="page-subtitle">Pengundian otomatis mengikuti struktur bagan standar IPSI, aturan maksimal pool, &amp; separasi kontingen.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <a href="<?= site_url('pool') ?>" class="btn btn-light border">
      <i class="fas fa-sliders-h text-primary me-1"></i> Aturan Pool
    </a>
    <form method="post" action="<?= site_url('lotting/generate') ?>" class="d-inline-flex align-items-center gap-1"
          onsubmit="<?= !empty($has_any_lotting) ? "return openResetSecurityModal(this, 'Sudah ada hasil undian. Proses ulang semua kategori akan menghapus & menyusun ulang hasil undian yang tidak dikunci.')" : "return confirm('Jalankan Undian / Penyusunan Bagan untuk semua kategori?')" ?>">
      <select name="lotting_mode" id="globalLottingMode" class="form-select form-select-sm select-lotting-mode" style="width:auto;" title="Metode Pengacakan" onchange="syncLottingMode(this.value)">
        <option value="diundi" <?= ($lotting_mode === 'diundi') ? 'selected' : '' ?>>Diundi (Acak)</option>
        <option value="tidak_diundi" <?= ($lotting_mode === 'tidak_diundi') ? 'selected' : '' ?>>Tidak Diundi (Urutan Upload)</option>
      </select>
      <select name="bye_position" id="globalByePos" class="form-select form-select-sm" style="width:auto;" title="Posisi BYE Standar IPSI" onchange="syncByePos(this.value)">
        <option value="top" <?= ($bye_position === 'top') ? 'selected' : '' ?>>BYE: Atas (Top)</option>
        <option value="below" <?= ($bye_position === 'below') ? 'selected' : '' ?>>BYE: Bawah (Below)</option>
      </select>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-dice me-1"></i> Undian Semua Kategori
      </button>
    </form>
    <?php if (!empty($partai)): ?>
      <form method="post" action="<?= site_url('lotting/reset') ?>" class="d-inline"
            onsubmit="return openResetSecurityModal(this, 'Reset SEMUA hasil acakan / undian di turnamen ini? (Data peserta & aturan pool tetap aman)')">
        <button type="submit" class="btn btn-outline-danger">
          <i class="fas fa-trash-alt me-1"></i> Reset Acakan
        </button>
      </form>
    <?php endif; ?>
    <?php
      $lottingPdfParams = array();
      if (!empty($jenjangs)) $lottingPdfParams['jenjang'] = $jenjangs;
      if ($level !== '') $lottingPdfParams['level'] = $level;
      if ($kategori_jenis !== '') $lottingPdfParams['kategori'] = $kategori_jenis;
      if ($gender !== '') $lottingPdfParams['gender'] = $gender;
      if (!empty($has_kelas_filter)) {
          $lottingPdfParams['has_kelas_filter'] = '1';
          if (!empty($selected_kat_ids)) {
              $lottingPdfParams['kategori_ids'] = $selected_kat_ids;
          }
      }
      $lottingPdfBase = site_url('lotting/export_pdf') . (!empty($lottingPdfParams) ? '?' . http_build_query($lottingPdfParams) : '');
    ?>
    <a href="<?= e($lottingPdfBase) ?>" id="btnCetakBaganPdf" target="_blank" class="btn btn-light border" data-base-url="<?= e($lottingPdfBase) ?>">
      <i class="fas fa-print text-primary me-1"></i> Cetak Bagan / PDF
    </a>
    <a href="<?= site_url('jadwal') ?>" class="btn btn-outline-primary">
      <i class="fas fa-calendar-alt me-1"></i> Generate Jadwal
    </a>
  </div>
</div>

<!-- Filter & Mode Tampilan -->
<?php
$selKatCount = isset($selected_kat_ids) ? count($selected_kat_ids) : count($kategori);
$allKatCount = count($kategori);
$hasAnyFilter = (!empty($jenjangs) || $level !== '' || $kategori_jenis !== '' || $gender !== '' || !empty($has_kelas_filter));
$jenjangBtnLabel = 'Semua Jenjang';
if (count($jenjangs) === 1) {
    $jenjangBtnLabel = $jenjangs[0];
} elseif (count($jenjangs) > 1) {
    $jenjangBtnLabel = count($jenjangs) . ' Jenjang Dipilih';
}
$kelasBtnLabel = 'Semua Kelas (' . $allKatCount . ')';
if (!empty($has_kelas_filter)) {
    $kelasBtnLabel = ($selKatCount === 0) ? '0 Kelas Dipilih' : ($selKatCount . ' / ' . $allKatCount . ' Kelas');
}
?>
<div class="card mb-3 no-print" style="overflow: visible; position: relative; z-index: 25;">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('lotting') ?>" id="formLottingFilter" class="row g-2 align-items-end">
      <input type="hidden" name="has_kelas_filter" id="hasKelasFilterInput" value="<?= !empty($has_kelas_filter) ? '1' : '0' ?>">
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Jenjang</label>
        <div class="dropdown w-100">
          <button type="button" class="form-select form-select-sm text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="<?= e($jenjangBtnLabel) ?>">
            <?= e($jenjangBtnLabel) ?>
          </button>
          <div class="dropdown-menu p-2 shadow" style="min-width: 320px; max-height: 340px; overflow-y: auto; z-index: 1060;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom small">
              <span class="fw-semibold text-muted">Pilih Jenjang (Multi)</span>
              <div class="d-flex gap-2">
                <a href="javascript:void(0)" class="text-primary text-decoration-none" onclick="toggleAllLottingJenjang(true)">Pilih Semua</a>
                <a href="javascript:void(0)" class="text-danger text-decoration-none" onclick="toggleAllLottingJenjang(false)">Kosongkan</a>
              </div>
            </div>
            <?php foreach ($jenjang_list as $jIdx => $jl):
              $isChecked = in_array($jl, $jenjangs, TRUE);
              $st = isset($jenjang_status[$jl]) ? $jenjang_status[$jl] : array('done' => 0, 'total' => 0);
              $badgeCls = ($st['total'] > 0 && $st['done'] >= $st['total']) ? 'bg-emerald-soft' : ($st['done'] > 0 ? 'bg-gold-soft' : 'bg-light text-muted border');
            ?>
              <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded small" style="cursor:pointer;">
                <span class="d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input m-0 chk-lotting-jenjang" name="jenjang[]" value="<?= e($jl) ?>" <?= $isChecked ? 'checked' : '' ?>>
                  <span><?= e($jl) ?></span>
                </span>
                <span class="badge <?= $badgeCls ?>" style="font-size:10px;"><?= (int)$st['done'] ?>/<?= (int)$st['total'] ?></span>
              </label>
            <?php endforeach; ?>
            <div class="pt-2 mt-2 border-top d-flex justify-content-end">
              <button type="submit" class="btn btn-sm btn-primary w-100" onclick="resetLottingKelasSelection();">
                <i class="fas fa-check me-1"></i> Terapkan Jenjang
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Level</label>
        <select name="level" class="form-select form-select-sm" onchange="resetLottingKelasSelection(); this.form.submit();">
          <option value="">Semua Level</option>
          <option value="PRESTASI" <?= ($level === 'PRESTASI') ? 'selected' : '' ?>>Prestasi</option>
          <option value="PEMULA" <?= ($level === 'PEMULA') ? 'selected' : '' ?>>Pemula / Pemasalan</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kategori Lomba</label>
        <select name="kategori" class="form-select form-select-sm" onchange="resetLottingKelasSelection(); this.form.submit();">
          <option value="">Semua Kategori</option>
          <?php
            $klOpts = isset($kategori_lomba_list) ? $kategori_lomba_list : array();
            if ($kategori_jenis !== '' && !in_array($kategori_jenis, $klOpts, TRUE)) {
                $klOpts[] = $kategori_jenis;
            }
            foreach ($klOpts as $klOpt):
          ?>
            <option value="<?= e($klOpt) ?>" <?= ($kategori_jenis === $klOpt) ? 'selected' : '' ?>><?= e($klOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label small text-muted mb-1">Gender</label>
        <select name="gender" class="form-select form-select-sm" onchange="resetLottingKelasSelection(); this.form.submit();">
          <option value="">Semua</option>
          <option value="Putra" <?= ($gender === 'Putra') ? 'selected' : '' ?>>Putra</option>
          <option value="Putri" <?= ($gender === 'Putri') ? 'selected' : '' ?>>Putri</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Kelas (<?= $selKatCount ?>/<?= $allKatCount ?>)</label>
        <div class="dropdown w-100">
          <button type="button" id="btnFilterLottingKelas" class="form-select form-select-sm text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="<?= e($kelasBtnLabel) ?>">
            <?= e($kelasBtnLabel) ?>
          </button>
          <div class="dropdown-menu p-2 shadow" style="min-width: 360px; max-height: 380px; overflow-y: auto; z-index: 1060;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom small">
              <span class="fw-semibold text-muted">Pilih Kelas Tampil (Checklist)</span>
              <div class="d-flex gap-2">
                <a href="javascript:void(0)" class="text-primary text-decoration-none" onclick="toggleAllLottingKelas(true)">Pilih Semua</a>
                <a href="javascript:void(0)" class="text-danger text-decoration-none" onclick="toggleAllLottingKelas(false)">Kosongkan</a>
              </div>
            </div>
            <input type="text" id="searchLottingKelas" class="form-control form-control-sm mb-2" placeholder="Cari kelas..." oninput="filterLottingKelasChecklist(this.value)">
            <div id="lottingKelasChecklistWrap" style="max-height: 220px; overflow-y: auto;">
              <?php foreach ($kategori as $k):
                $kLombaLbl = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
                $isKatChecked = isset($selected_kat_ids) ? in_array((int)$k->id, $selected_kat_ids, TRUE) : TRUE;
              ?>
                <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded small lotting-kelas-item" style="cursor:pointer;">
                  <span class="d-flex align-items-center gap-2 text-truncate">
                    <input type="checkbox" class="form-check-input m-0 chk-lotting-kelas" name="kategori_ids[]" value="<?= (int)$k->id ?>" <?= $isKatChecked ? 'checked' : '' ?> onchange="updateLottingKelasBtnLabel()">
                    <span class="text-truncate"><?= !empty($k->is_lotted) ? '✓ ' : '☐ ' ?><?= e($k->nama) ?> — <?= e($k->gender) ?> [<?= e($kLombaLbl) ?>]</span>
                  </span>
                  <span class="badge bg-light text-muted border flex-shrink-0" style="font-size:10px;"><?= (int)$k->total_peserta ?> Org</span>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="pt-2 mt-2 border-top d-flex justify-content-end">
              <button type="submit" class="btn btn-sm btn-primary w-100" onclick="document.getElementById('hasKelasFilterInput').value='1';">
                <i class="fas fa-check me-1"></i> Terapkan Kelas
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-2 d-flex flex-wrap justify-content-md-end gap-1">
        <?php if ($hasAnyFilter): ?>
          <a href="<?= site_url('lotting') ?>" class="btn btn-sm btn-light border" title="Reset Filter">
            <i class="fas fa-undo"></i>
          </a>
        <?php endif; ?>
        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-primary" id="btnModeBagan" onclick="switchLottingView('bagan')">
            <i class="fas fa-sitemap me-1"></i> Bagan
          </button>
          <button type="button" class="btn btn-light border" id="btnModeTabel" onclick="switchLottingView('tabel')">
            <i class="fas fa-table me-1"></i> Tabel
          </button>
        </div>
      </div>
    </form>

    <?php
      $cntPartaiJurus = 0;
      $cntPartaiTanding = 0;
      if (!empty($partai)) {
          foreach ($partai as $pSum) {
              if (strtoupper((string)$pSum->kategori_jenis) === 'SENI') {
                  $cntPartaiJurus++;
              } else {
                  $cntPartaiTanding++;
              }
          }
      }
      $cntPartaiTotal = $cntPartaiJurus + $cntPartaiTanding;
    ?>
    <?php if ($hasAnyFilter || $cntPartaiTotal > 0): ?>
      <div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted d-flex flex-wrap align-items-center gap-1">
          <?php if ($hasAnyFilter): ?>
            <i class="fas fa-filter text-primary me-1"></i>
            <span>Filter aktif:</span>
            <?php foreach ($jenjangs as $jv): ?><span class="badge bg-light text-dark border"><?= e($jv) ?></span><?php endforeach; ?>
            <?php if ($level !== ''): ?><span class="badge <?= $level === 'PRESTASI' ? 'bg-primary-soft' : 'bg-emerald-soft' ?>"><?= e($level) ?></span><?php endif; ?>
            <?php if ($kategori_jenis !== ''): ?><span class="badge bg-blue-soft"><?= $kategori_jenis === 'SENI' ? 'JURUS' : e($kategori_jenis) ?></span><?php endif; ?>
            <?php if ($gender !== ''): ?><span class="badge bg-blue-soft"><?= e($gender) ?></span><?php endif; ?>
            <?php if (!empty($has_kelas_filter)): ?><span class="badge bg-gold-soft"><?= $selKatCount ?>/<?= $allKatCount ?> Kelas Dipilih</span><?php else: ?><span class="badge bg-light text-dark border"><?= count($kategori) ?> Kelas</span><?php endif; ?>
          <?php else: ?>
            <i class="fas fa-chart-bar text-primary me-1"></i>
            <span>Ringkasan Semua Kelas (<?= count($kategori) ?> Kelas):</span>
          <?php endif; ?>
          <span class="badge bg-gold-soft ms-1"><i class="fas fa-star me-1"></i>Partai Jurus: <strong><?= $cntPartaiJurus ?></strong></span>
          <span class="badge bg-blue-soft"><i class="fas fa-fist-raised me-1"></i>Partai Tanding: <strong><?= $cntPartaiTanding ?></strong></span>
          <span class="badge bg-emerald-soft"><i class="fas fa-layer-group me-1"></i>Total Partai: <strong><?= $cntPartaiTotal ?></strong></span>
        </div>
        <?php if ($hasAnyFilter): ?>
        <div class="d-flex flex-wrap gap-2">
          <?php if (!empty($partai)): ?>
          <form method="post" action="<?= site_url('lotting/reset') ?>" class="d-inline" onsubmit="return openResetSecurityModal(this, 'Reset hasil acakan HANYA untuk kelas yang sesuai filter saat ini?')">
            <?php foreach ($jenjangs as $jv): ?><input type="hidden" name="jenjang[]" value="<?= e($jv) ?>"><?php endforeach; ?>
            <input type="hidden" name="level" value="<?= e($level) ?>">
            <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
            <input type="hidden" name="gender" value="<?= e($gender) ?>">
            <?php if (!empty($has_kelas_filter)): ?>
              <input type="hidden" name="has_kelas_filter" value="1">
              <?php foreach ($selected_kat_ids as $skid): ?><input type="hidden" name="kategori_ids[]" value="<?= (int)$skid ?>"><?php endforeach; ?>
            <?php endif; ?>
            <button type="submit" class="btn btn-sm btn-outline-danger">
              <i class="fas fa-trash-alt me-1"></i>
              <?= $selKatCount === 1 ? 'Reset Kelas Ini' : 'Reset Sesuai Filter' ?>
            </button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= site_url('lotting/generate') ?>" class="d-inline-flex align-items-center gap-1"
                onsubmit="<?= !empty($has_filtered_lotting) ? "return openResetSecurityModal(this, 'Sudah ada hasil undian pada filter ini. Proses ulang akan menghapus & menyusun ulang hasil undian yang tidak dikunci.')" : "return confirm('Jalankan proses undian / penyusunan bagan hanya untuk kelas yang sesuai filter saat ini?')" ?>">
            <?php foreach ($jenjangs as $jv): ?><input type="hidden" name="jenjang[]" value="<?= e($jv) ?>"><?php endforeach; ?>
            <input type="hidden" name="level" value="<?= e($level) ?>">
            <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
            <input type="hidden" name="gender" value="<?= e($gender) ?>">
            <?php if (!empty($has_kelas_filter)): ?>
              <input type="hidden" name="has_kelas_filter" value="1">
              <?php foreach ($selected_kat_ids as $skid): ?><input type="hidden" name="kategori_ids[]" value="<?= (int)$skid ?>"><?php endforeach; ?>
            <?php endif; ?>
            <input type="hidden" name="bye_position" id="filterByePos" value="<?= e($bye_position) ?>">
            <select name="lotting_mode" id="filterLottingMode" class="form-select form-select-sm select-lotting-mode" style="width:auto;" title="Metode Pengacakan" onchange="syncLottingMode(this.value)">
              <option value="diundi" <?= ($lotting_mode === 'diundi') ? 'selected' : '' ?>>Diundi (Acak)</option>
              <option value="tidak_diundi" <?= ($lotting_mode === 'tidak_diundi') ? 'selected' : '' ?>>Tidak Diundi (Urutan Upload)</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">
              <i class="fas fa-dice me-1"></i>
              <?= $selKatCount === 1 ? 'Undian / Proses Ulang Kelas Ini' : 'Undian Sesuai Filter (' . $selKatCount . ' Kelas)' ?>
            </button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (empty($partai)): ?>
  <div class="card">
    <div class="card-body text-center text-muted py-5">
      <i class="fas fa-sitemap fa-2x mb-2 opacity-25 d-block"></i>
      Belum ada hasil undian. Pastikan <a href="<?= site_url('pool') ?>">Aturan Pool</a> sudah sesuai, lalu klik <strong>Undian Semua Kategori</strong>.
    </div>
  </div>
<?php else: ?>

<?php
$eventTitle = (!empty($active_turnamen) && !empty($active_turnamen->nama)) ? $active_turnamen->nama : 'KEJUARAAN PENCAK SILAT';

// Helper untuk memisahkan "No. Nama Peserta (Nama Kontingen)" menjadi [nama, kontingen] (mendukung tanda kurung bersarang)
$splitSlotLabel = function($label) {
    $raw = trim((string)$label);
    if ($raw === '' || stripos($raw, 'BYE') === 0 || stripos($raw, 'Pemenang ') === 0 || stripos($raw, 'Menunggu') === 0) {
        return array($raw, '');
    }
    if (substr($raw, -1) === ')') {
        $depth = 0;
        $openPos = -1;
        for ($i = strlen($raw) - 1; $i >= 0; $i--) {
            $ch = $raw[$i];
            if ($ch === ')') $depth++;
            elseif ($ch === '(') {
                $depth--;
                if ($depth === 0) {
                    $openPos = $i;
                    break;
                }
            }
        }
        if ($openPos > 0) {
            $nama = trim(substr($raw, 0, $openPos));
            $kont = trim(substr($raw, $openPos + 1, -1));
            if ($nama !== '' && $kont !== '') {
                return array($nama, $kont);
            }
        }
    }
    return array($raw, '');
};

// Peta jumlah peserta asli per kategori dari master kategori
$katPesertaMap = array();
foreach ($kategori as $kItem) {
    $katPesertaMap[(int)$kItem->id] = (int)$kItem->total_peserta;
}

// Kelompokkan partai berdasarkan Kategori -> Pool + hitung jumlah partai per identitas babak
$byKat = array();
foreach ($partai as $p) {
    $kid = (int)$p->kategori_id;
    if (!isset($byKat[$kid])) {
        $byKat[$kid] = array(
            'nama'          => $p->kategori_nama,
            'jenjang'       => $p->kategori_jenjang,
            'gender'        => $p->kategori_gender,
            'jenis'         => $p->kategori_jenis,
            'is_pool_seni'  => ($p->sudut_merah_label === 'Penampilan Seni'),
            'pools'         => array(),
            'total_partai'  => 0,
            'total_peserta' => isset($katPesertaMap[$kid]) ? $katPesertaMap[$kid] : 0,
            'peserta_ids'   => array(),
            'round_counts'  => array(),
        );
    }
    $pno = max(1, (int)$p->pool_no);
    if (!isset($byKat[$kid]['pools'][$pno])) {
        $byKat[$kid]['pools'][$pno] = array();
    }
    $byKat[$kid]['pools'][$pno][] = $p;
    $byKat[$kid]['total_partai']++;

    if (!empty($p->sudut_biru_id))  $byKat[$kid]['peserta_ids'][(int)$p->sudut_biru_id] = TRUE;
    if (!empty($p->sudut_merah_id)) $byKat[$kid]['peserta_ids'][(int)$p->sudut_merah_id] = TRUE;

    if (!$byKat[$kid]['is_pool_seni']) {
        $baseBabak = trim(preg_replace('/\s+Pool\s+\d+$/i', '', (string)$p->babak));
        $rKey = (int)$p->babak_order . '|' . strtoupper($baseBabak);
        if (!isset($byKat[$kid]['round_counts'][$rKey])) {
            $byKat[$kid]['round_counts'][$rKey] = array(
                'order' => (int)$p->babak_order,
                'label' => strtoupper($baseBabak),
                'count' => 0,
            );
        }
        $byKat[$kid]['round_counts'][$rKey]['count']++;
    }
}
foreach ($byKat as $kid => &$kData) {
    if ($kData['total_peserta'] <= 0) {
        $kData['total_peserta'] = count($kData['peserta_ids']);
    }
    if (!empty($kData['round_counts'])) {
        uasort($kData['round_counts'], function($a, $b) {
            return $a['order'] <=> $b['order'];
        });
    }
}
unset($kData);
$hasLegacyBracket = FALSE;
foreach ($partai as $pCheck) {
    if ($pCheck->sudut_merah_label !== 'Penampilan Seni' && (int)(isset($pCheck->bracket_pos) ? $pCheck->bracket_pos : 0) === 0) {
        $hasLegacyBracket = TRUE;
        break;
    }
}
?>

<!-- ================= MODE 1: STRUKTUR BAGAN VISUAL IPSI ================= -->
<div id="viewModeBagan">
  <?php if ($hasLegacyBracket): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small no-print">
      <div>
        <i class="fas fa-exclamation-triangle me-1"></i>
        <strong>Data undian lama terdeteksi:</strong> posisi slot BYE standar IPSI belum tersimpan di database untuk data ini. Klik tombol di kanan agar posisi BYE langsung mengikuti rumus standar IPSI.
      </div>
      <form method="post" action="<?= site_url('lotting/generate') ?>" class="d-inline"
            onsubmit="<?= !empty($has_filtered_lotting) ? "return openResetSecurityModal(this, 'Terapkan Posisi BYE IPSI akan mengacak ulang hasil undian lama pada filter ini.')" : "return confirm('Terapkan Posisi BYE IPSI sekarang?')" ?>">
        <?php foreach ($jenjangs as $jv): ?><input type="hidden" name="jenjang[]" value="<?= e($jv) ?>"><?php endforeach; ?>
        <input type="hidden" name="level" value="<?= e($level) ?>">
        <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
        <input type="hidden" name="gender" value="<?= e($gender) ?>">
        <input type="hidden" name="kategori_id" value="<?= (int)$kategori_id ?>">
        <input type="hidden" name="bye_position" value="<?= e($bye_position) ?>">
        <input type="hidden" name="lotting_mode" class="hidden-lotting-mode" value="<?= e($lotting_mode) ?>">
        <button type="submit" class="btn btn-sm btn-warning fw-bold">
          <i class="fas fa-sync-alt me-1"></i> Terapkan Posisi BYE IPSI Sekarang
        </button>
      </form>
    </div>
  <?php endif; ?>
  <?php if (!$kategori_id && count($byKat) > 15): ?>
    <div class="alert alert-info py-2 small no-print">
      <i class="fas fa-info-circle me-1"></i>
      Menampilkan <strong><?= count($byKat) ?> kelas</strong>. Pilih salah satu kelas di dropdown filter di atas agar tampilan bagan lebih fokus dan cepat dicetak.
    </div>
  <?php endif; ?>

  <?php foreach ($byKat as $kid => $kat):
    $isPutri = (strtoupper((string)$kat['gender']) === 'PUTRI');
  ?>
    <div class="card mb-4">
      <!-- KOP IDENTITAS EVENT & BAGAN (Gaya drowing818) -->
      <div class="ipsi-kop">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div>
            <div class="ipsi-kop-event">
              <i class="fas fa-trophy text-warning me-1"></i><?= e($eventTitle) ?>
            </div>
            <h2 class="ipsi-kop-title">
              <i class="fas fa-sitemap text-primary me-1"></i>
              BAGAN PERTANDINGAN <?= e(strtoupper($kat['nama'])) ?> (<?= e(strtoupper($kat['gender'])) ?>)
            </h2>
            <div class="ipsi-kop-badges">
              <span class="ipsi-badge"><i class="fas fa-graduation-cap text-muted"></i> <?= e($kat['jenjang']) ?></span>
              <span class="ipsi-badge <?= $isPutri ? 'ipsi-badge-putri' : 'ipsi-badge-putra' ?>">
                <i class="fas <?= $isPutri ? 'fa-venus' : 'fa-mars' ?>"></i> <?= e(strtoupper($kat['gender'])) ?>
              </span>
              <span class="ipsi-badge"><i class="fas fa-bookmark text-muted"></i> <?= ($kat['jenis'] === 'SENI') ? 'JURUS' : str_replace('_', ' ', e($kat['jenis'])) ?></span>
              <span class="ipsi-badge ipsi-badge-peserta">
                <i class="fas fa-users"></i> <?= (int)$kat['total_peserta'] ?> Peserta
              </span>
              <span class="ipsi-badge ipsi-badge-count">
                <i class="fas fa-layer-group"></i> <?= count($kat['pools']) ?> Pool &middot; <?= (int)$kat['total_partai'] ?> Partai
              </span>
              <?php if (!$kat['is_pool_seni']): ?>
                <span class="ipsi-badge"><i class="fas fa-sort-amount-down text-muted"></i> Posisi BYE: <?= strtoupper(e($bye_position)) ?></span>
              <?php endif; ?>
            </div>
            <?php if (!$kat['is_pool_seni'] && !empty($kat['round_counts'])): ?>
              <div class="ipsi-kop-badges mt-2">
                <?php foreach ($kat['round_counts'] as $rc): ?>
                  <span class="ipsi-badge ipsi-badge-round">
                    <i class="fas fa-flag-checkered text-primary"></i>
                    <?= e($rc['label']) ?>: <strong><?= (int)$rc['count'] ?> Partai</strong>
                  </span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="no-print">
            <span class="ipsi-badge"><i class="fas fa-shield-alt text-primary"></i> <?= $kat['is_pool_seni'] ? 'Bagan Pool Jurus' : 'Single Elimination IPSI' ?></span>
          </div>
        </div>
      </div>

      <?php if ($kat['is_pool_seni']): ?>
        <!-- Tampilan Bagan Pool Seni (Urutan 1, 2, 3, 4, 5...) -->
        <div class="card-body">
          <div class="row g-3">
            <?php foreach ($kat['pools'] as $pno => $items):
              // Cek apakah ada kontingen yang terpaksa muncul > 1 kali dalam 1 Pool Jurus
              $poolKontCounts = array();
              foreach ($items as $itTmp) {
                  $kVal = !empty($itTmp->biru_kontingen_nama) ? trim((string)$itTmp->biru_kontingen_nama) : '';
                  if ($kVal === '') {
                      list($tmpN, $tmpK) = $splitSlotLabel($itTmp->sudut_biru_label ?: '');
                      $kVal = trim($tmpK);
                  }
                  if ($kVal !== '') {
                      $kUp = strtoupper($kVal);
                      if (!isset($poolKontCounts[$kUp])) $poolKontCounts[$kUp] = 0;
                      $poolKontCounts[$kUp]++;
                  }
              }
              $hasDupInPool = FALSE;
              foreach ($poolKontCounts as $cVal) {
                  if ($cVal > 1) { $hasDupInPool = TRUE; break; }
              }
            ?>
              <div class="col-md-6 col-xl-4">
                <div class="seni-pool-card" <?= $hasDupInPool ? 'style="border:2px solid #f59e0b;"' : '' ?>>
                  <div class="seni-pool-header">
                    <span><i class="fas fa-star text-warning me-2"></i>Pool <?= $pno ?></span>
                    <div class="d-flex align-items-center gap-1">
                      <?php if ($hasDupInPool): ?>
                        <span class="badge bg-warning text-dark no-print" style="font-size:10px;" title="Ada peserta sekontingen di dalam 1 pool ini">&#9888; Sekontingen</span>
                      <?php endif; ?>
                      <span class="badge bg-light text-dark"><?= count($items) ?> Penampilan</span>
                    </div>
                  </div>
                  <?php foreach ($items as $idx => $item):
                    $kVal = !empty($item->biru_kontingen_nama) ? trim((string)$item->biru_kontingen_nama) : '';
                    if ($kVal === '') {
                        list($tmpN, $tmpK) = $splitSlotLabel($item->sudut_biru_label ?: '');
                        $kVal = trim($tmpK);
                    }
                    $isDupItem = ($kVal !== '' && isset($poolKontCounts[strtoupper($kVal)]) && $poolKontCounts[strtoupper($kVal)] > 1);
                  ?>
                    <div class="seni-pool-item" <?= $isDupItem ? 'style="background:#fffbeb;"' : '' ?>>
                      <span class="seni-order-no"><?= $idx + 1 ?></span>
                      <div class="flex-grow-1">
                        <div class="fw-semibold">
                          <?= e($item->sudut_biru_label) ?>
                          <?php if ($isDupItem): ?>
                            <span class="badge bg-warning text-dark ms-1 no-print" style="font-size:9.5px;">&#9888; Sekontingen</span>
                          <?php endif; ?>
                        </div>
                        <?php if ($item->gelanggang_id): ?>
                          <div class="small text-muted"><?= e($item->gelanggang_kode) ?> &middot; Partai #<?= (int)$item->no_partai ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php else: ?>
        <!-- Tampilan Bagan Pohon Bergaris Standar IPSI per Pool -->
        <?php foreach ($kat['pools'] as $pno => $items):
          // Susun babak berdasarkan babak_order (1..totalRounds)
          $roundsRaw = array();
          $maxRound = 1;
          foreach ($items as $m) {
              $ro = max(1, (int)$m->babak_order);
              if ($ro > $maxRound) $maxRound = $ro;
              if (!isset($roundsRaw[$ro])) {
                  $roundsRaw[$ro] = array('title' => $m->babak, 'byPos' => array(), 'list' => array());
              }
              $roundsRaw[$ro]['list'][] = $m;
              $bpos = isset($m->bracket_pos) ? (int)$m->bracket_pos : 0;
              if ($bpos > 0) {
                  $roundsRaw[$ro]['byPos'][$bpos] = $m;
              }
          }
          // Normalisasi urutan babak jika ada kelas 1 peserta lama (babak_order = 5)
          $roundKeys = array_keys($roundsRaw);
          sort($roundKeys);
          $totalRounds = count($roundKeys);

          // Bangun matriks slot binary-tree: $treeRounds[$rIdx] berisi array slot 1..2^(totalRounds - rIdx)
          $treeRounds = array();
          for ($ri = 0; $ri < $totalRounds; $ri++) {
              $origKey = $roundKeys[$ri];
              $rInfo = $roundsRaw[$origKey];
              $expectedSlots = (int)pow(2, $totalRounds - 1 - $ri);
              $slots = array();

              if (!empty($rInfo['byPos'])) {
                  for ($s = 1; $s <= $expectedSlots; $s++) {
                      $slots[$s] = isset($rInfo['byPos'][$s]) ? $rInfo['byPos'][$s] : null;
                  }
              } else {
                  // Fallback untuk hasil lotting lama sebelum kolom bracket_pos terisi
                  for ($s = 1; $s <= $expectedSlots; $s++) {
                      $slots[$s] = isset($rInfo['list'][$s - 1]) ? $rInfo['list'][$s - 1] : null;
                  }
              }

              $diffFromFinal = $totalRounds - 1 - $ri;
              $titleCls = '';
              if ($diffFromFinal === 0) $titleCls = 'round-final';
              elseif ($diffFromFinal === 1) $titleCls = 'round-semi';
              elseif ($diffFromFinal === 2) $titleCls = 'round-qf';

              $treeRounds[$ri] = array(
                  'title'       => $rInfo['title'],
                  'titleCls'    => $titleCls,
                  'slots'       => $slots,
                  'match_count' => count($rInfo['list']),
              );
          }
        ?>
          <?php if (count($kat['pools']) > 1):
            $poolPesertaIds = array();
            foreach ($items as $pm) {
                if (!empty($pm->sudut_biru_id))  $poolPesertaIds[(int)$pm->sudut_biru_id] = TRUE;
                if (!empty($pm->sudut_merah_id)) $poolPesertaIds[(int)$pm->sudut_merah_id] = TRUE;
            }
          ?>
            <div class="px-3 py-2 bg-light border-bottom small fw-bold text-primary d-flex justify-content-between align-items-center">
              <span><i class="fas fa-sitemap me-1"></i> Pool <?= $pno ?> (<?= count($poolPesertaIds) ?> Peserta &middot; <?= count($items) ?> Partai)</span>
              <span class="text-muted fw-normal"><?= $totalRounds ?> Babak</span>
            </div>
          <?php endif; ?>

          <div class="ipsi-bracket-scroll border-bottom">
            <div class="ipsi-bracket-tree">
              <?php for ($ri = 0; $ri < $totalRounds; $ri++):
                $tr = $treeRounds[$ri];
                $isLastRound = ($ri === $totalRounds - 1);
                $matchSeq = 0;
              ?>
                <div class="ipsi-round">
                  <div class="ipsi-round-title <?= $tr['titleCls'] ?>">
                    <span><?= e($tr['title']) ?></span>
                    <span class="ipsi-round-count"><?= (int)$tr['match_count'] ?> Partai</span>
                  </div>
                  <div class="ipsi-round-body">
                    <?php foreach ($tr['slots'] as $slotPos => $m):
                      if ($m === null):
                    ?>
                      <!-- Slot BYE disembunyikan di babak awal: peserta BYE langsung tampil di babak berikutnya -->
                      <div class="ipsi-slot-wrap is-bye-spacer">
                        <div class="bracket-match-card">
                          <div class="bracket-match-meta"><span>BYE</span></div>
                          <div class="bracket-slot slot-blue"><span>&nbsp;</span></div>
                          <div class="bracket-slot slot-red"><span>&nbsp;</span></div>
                        </div>
                      </div>
                    <?php else:
                      $matchSeq++;
                      $isBye = (stripos((string)$m->sudut_merah_label, 'BYE') !== FALSE);
                      $isBlueTbd = (stripos((string)$m->sudut_biru_label, 'Pemenang ') === 0 || stripos((string)$m->sudut_biru_label, 'Menunggu') === 0);
                      $isRedTbd  = (stripos((string)$m->sudut_merah_label, 'Pemenang ') === 0 || stripos((string)$m->sudut_merah_label, 'Menunggu') === 0);

                      // Cek apakah ada anak di babak sebelumnya yang terhubung ke match ini
                      $hasIn = FALSE;
                      if ($ri > 0) {
                          $prevSlots = $treeRounds[$ri - 1]['slots'];
                          $c1 = isset($prevSlots[$slotPos * 2 - 1]) ? $prevSlots[$slotPos * 2 - 1] : null;
                          $c2 = isset($prevSlots[$slotPos * 2]) ? $prevSlots[$slotPos * 2] : null;
                          if ($c1 !== null || $c2 !== null) {
                              $hasIn = TRUE;
                          }
                      }

                      // Garis keluar ke babak berikutnya (ganjil = ke bawah, genap = ke atas)
                      $outCls = '';
                      if (!$isLastRound) {
                          $outCls = ($slotPos % 2 === 1) ? 'has-out-top' : 'has-out-bot';
                      }
                      $wrapClasses = trim('ipsi-slot-wrap ' . $outCls . ($hasIn ? ' has-in' : ''));
                    ?>
                          <?php
                            list($bNama, $bKont) = $splitSlotLabel($m->sudut_biru_label ?: 'Menunggu pemenang..');
                            list($rNama, $rKont) = $splitSlotLabel($m->sudut_merah_label ?: 'Menunggu pemenang..');
                            $isSameKont = (!$isBye && !$isBlueTbd && !$isRedTbd
                                && !empty($m->sudut_biru_id) && !empty($m->sudut_merah_id)
                                && $bKont !== '' && $rKont !== ''
                                && strcasecmp(trim($bKont), trim($rKont)) === 0);
                          ?>
                      <div class="<?= $wrapClasses ?>">
                        <div class="bracket-match-card" <?= $isSameKont ? 'style="border:2px solid #f59e0b; background:#fffbeb;"' : '' ?>>
                          <div class="bracket-match-meta">
                            <span><?= $m->gelanggang_id ? e($m->gelanggang_kode) . ' &middot; Partai #' . (int)$m->no_partai : 'Partai #' . $matchSeq ?></span>
                            <span>
                              <?php if ($isSameKont): ?>
                                <span class="badge bg-warning text-dark no-print" style="font-size:9.5px;" title="Terpaksa bertemu kontingen sama di babak awal">&#9888; Sekontingen</span>
                              <?php else: ?>
                                <?= $m->estimasi_jam ? e($m->estimasi_jam) : e($m->babak) ?>
                              <?php endif; ?>
                            </span>
                          </div>
                          <div class="bracket-slot slot-blue <?= $isBlueTbd ? 'slot-tbd' : '' ?>">
                            <span class="bracket-slot-dot"></span>
                            <div class="bracket-slot-text">
                              <div class="bracket-slot-name"><?= e($bNama) ?></div>
                              <?php if ($bKont !== ''): ?>
                                <div class="bracket-slot-kontingen"><?= e($bKont) ?></div>
                              <?php endif; ?>
                            </div>
                          </div>
                          <div class="bracket-slot <?= $isBye ? 'slot-bye' : 'slot-red' ?> <?= $isRedTbd ? 'slot-tbd' : '' ?>">
                            <span class="bracket-slot-dot"></span>
                            <div class="bracket-slot-text">
                              <div class="bracket-slot-name"><?= e($rNama) ?></div>
                              <?php if ($rKont !== ''): ?>
                                <div class="bracket-slot-kontingen"><?= e($rKont) ?></div>
                              <?php endif; ?>
                            </div>
                          </div>
                        </div>
                      </div>
                    <?php endif; endforeach; ?>
                  </div>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<!-- ================= MODE 2: TABEL PARTAI ================= -->
<div id="viewModeTabel" style="display:none;">
  <div class="card">
    <div class="card-header">
      <span>Hasil Undian Partai <span class="badge bg-primary-soft badge-pill ms-1"><?= count($partai) ?> Partai</span></span>
    </div>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th style="width:55px">#</th>
            <th>Kategori / Kelas</th>
            <th>Babak / Pool</th>
            <th>Sudut Biru</th>
            <th class="text-center" style="width:45px">VS</th>
            <th>Sudut Merah</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php
            // Hitung duplikasi kontingen dalam 1 pool Jurus untuk Mode Tabel
            $tblSeniPoolKont = array();
            foreach ($partai as $ptTmp) {
                if ($ptTmp->sudut_merah_label === 'Penampilan Seni') {
                    $pk = (int)$ptTmp->kategori_id . '_' . max(1, (int)$ptTmp->pool_no);
                    $kv = !empty($ptTmp->biru_kontingen_nama) ? trim((string)$ptTmp->biru_kontingen_nama) : '';
                    if ($kv === '') {
                        list($tn, $tk) = $splitSlotLabel($ptTmp->sudut_biru_label ?: '');
                        $kv = trim($tk);
                    }
                    if ($kv !== '') {
                        $ku = strtoupper($kv);
                        if (!isset($tblSeniPoolKont[$pk][$ku])) $tblSeniPoolKont[$pk][$ku] = 0;
                        $tblSeniPoolKont[$pk][$ku]++;
                    }
                }
            }
            $no = 1;
            foreach ($partai as $p):
              list($tbNama, $tbKont) = $splitSlotLabel($p->sudut_biru_label ?: '');
              list($trNama, $trKont) = $splitSlotLabel($p->sudut_merah_label ?: '');
              $isTblSameKont = FALSE;
              if ($p->sudut_merah_label === 'Penampilan Seni') {
                  $pk = (int)$p->kategori_id . '_' . max(1, (int)$p->pool_no);
                  $kv = !empty($p->biru_kontingen_nama) ? trim((string)$p->biru_kontingen_nama) : trim($tbKont);
                  if ($kv !== '' && isset($tblSeniPoolKont[$pk][strtoupper($kv)]) && $tblSeniPoolKont[$pk][strtoupper($kv)] > 1) {
                      $isTblSameKont = TRUE;
                  }
              } else {
                  $isTblSameKont = (!empty($p->sudut_biru_id) && !empty($p->sudut_merah_id)
                      && $tbKont !== '' && $trKont !== ''
                      && stripos((string)$p->sudut_merah_label, 'BYE') === FALSE
                      && strcasecmp(trim($tbKont), trim($trKont)) === 0);
              }
          ?>
            <tr <?= $isTblSameKont ? 'class="table-warning"' : '' ?>>
              <td class="text-muted"><?= $no++ ?></td>
              <td>
                <div class="fw-semibold">
                  <?= e($p->kategori_nama) ?>
                  <?php if ($isTblSameKont): ?>
                    <span class="badge bg-warning text-dark ms-1 no-print" style="font-size:10px;" title="Terpaksa bertemu kontingen sama">&#9888; Sekontingen</span>
                  <?php endif; ?>
                </div>
                <div class="small text-muted"><?= e($p->kategori_jenjang) ?> &middot; <?= e($p->kategori_gender) ?></div>
              </td>
              <td><span class="badge bg-light text-dark border"><?= e($p->babak) ?></span></td>
              <td><span class="corner-blue"><i class="fas fa-user"></i> <?= e($p->sudut_biru_label ?: '-') ?></span></td>
              <td class="text-center fw-bold text-muted small"><?= ($p->sudut_merah_label === 'Penampilan Seni') ? '&bull;' : 'VS' ?></td>
              <td>
                <?php if ($p->sudut_merah_label === 'Penampilan Seni'): ?>
                  <span class="badge bg-gold-soft badge-pill"><i class="fas fa-star me-1"></i>Penampilan Jurus (Pool)</span>
                <?php else: ?>
                  <span class="corner-red"><i class="fas fa-user"></i> <?= e($p->sudut_merah_label ?: '-') ?></span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if ($p->gelanggang_id): ?>
                  <span class="badge bg-emerald-soft badge-pill"><?= e($p->gelanggang_kode) ?> #<?= (int)$p->no_partai ?></span>
                <?php else: ?>
                  <span class="badge bg-gold-soft badge-pill">Siap Dijadwalkan</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php endif; ?>

<script>
function toggleAllLottingJenjang(checked) {
  document.querySelectorAll('.chk-lotting-jenjang').forEach(function(cb) {
    cb.checked = !!checked;
  });
}
function toggleAllLottingKelas(checked) {
  document.querySelectorAll('.chk-lotting-kelas').forEach(function(cb) {
    const item = cb.closest('.lotting-kelas-item');
    if (!item || item.style.display !== 'none') {
      cb.checked = !!checked;
    }
  });
  updateLottingKelasBtnLabel();
}
function filterLottingKelasChecklist(q) {
  const query = (q || '').trim().toLowerCase();
  document.querySelectorAll('.lotting-kelas-item').forEach(function(lbl) {
    const txt = lbl.textContent.toLowerCase();
    lbl.style.display = (!query || txt.indexOf(query) !== -1) ? '' : 'none';
  });
}
function updateLottingKelasBtnLabel() {
  const all = document.querySelectorAll('.chk-lotting-kelas');
  const checked = document.querySelectorAll('.chk-lotting-kelas:checked');
  const btn = document.getElementById('btnFilterLottingKelas');
  if (!btn) return;
  if (checked.length === all.length) {
    btn.textContent = 'Semua Kelas (' + all.length + ')';
  } else if (checked.length === 0) {
    btn.textContent = '0 Kelas Dipilih';
  } else {
    btn.textContent = checked.length + ' / ' + all.length + ' Kelas';
  }
}
function resetLottingKelasSelection() {
  const hk = document.getElementById('hasKelasFilterInput');
  if (hk) hk.value = '0';
  document.querySelectorAll('.chk-lotting-kelas').forEach(function(cb) {
    cb.disabled = true;
  });
}
function syncByePos(val) {
  const f = document.getElementById('filterByePos');
  if (f) f.value = val;
}
function syncLottingMode(val) {
  document.querySelectorAll('.select-lotting-mode').forEach(function(el) {
    el.value = val;
  });
  document.querySelectorAll('.hidden-lotting-mode').forEach(function(el) {
    el.value = val;
  });
}
function switchLottingView(mode) {
  const vBagan = document.getElementById('viewModeBagan');
  const vTabel = document.getElementById('viewModeTabel');
  const bBagan = document.getElementById('btnModeBagan');
  const bTabel = document.getElementById('btnModeTabel');
  const btnPdf = document.getElementById('btnCetakBaganPdf');
  if (!vBagan || !vTabel) return;

  if (mode === 'tabel') {
    vBagan.style.display = 'none';
    vTabel.style.display = 'block';
    bTabel.className = 'btn btn-primary';
    bBagan.className = 'btn btn-light border';
  } else {
    vBagan.style.display = 'block';
    vTabel.style.display = 'none';
    bBagan.className = 'btn btn-primary';
    bTabel.className = 'btn btn-light border';
  }
  if (btnPdf) {
    const base = btnPdf.getAttribute('data-base-url') || '';
    const sep = base.indexOf('?') !== -1 ? '&' : '?';
    btnPdf.href = base + sep + 'mode=' + encodeURIComponent(mode);
  }
}
</script>
