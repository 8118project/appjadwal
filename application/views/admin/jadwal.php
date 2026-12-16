<?php
$selKatCount = isset($selected_kat_ids) ? count($selected_kat_ids) : count($kelas_list);
$allKatCount = count($kelas_list);
$hasKelasFilter = !empty($has_kelas_filter);
$hasFilter = ($jenjang !== '' || $level !== '' || $kategori_jenis !== '' || $gender !== '' || $hasKelasFilter || !empty($kategori_id) || !empty($gelanggang_id));
$kelasBtnLabel = 'Semua Kelas (' . $allKatCount . ')';
if ($hasKelasFilter) {
    $kelasBtnLabel = ($selKatCount === 0) ? '0 Kelas Dipilih' : ($selKatCount . ' / ' . $allKatCount . ' Kelas');
}
$renderKatHiddenInputs = function() use ($hasKelasFilter, $selected_kat_ids, $kategori_id) {
    if ($hasKelasFilter) {
        echo '<input type="hidden" name="has_kelas_filter" value="1">';
        if (!empty($selected_kat_ids)) {
            foreach ($selected_kat_ids as $skId) {
                echo '<input type="hidden" name="kategori_ids[]" value="' . (int)$skId . '">';
            }
        }
    } elseif ($kategori_id) {
        echo '<input type="hidden" name="kategori_id" value="' . (int)$kategori_id . '">';
    }
};
$activeArenas = 0;
foreach ($gelanggang_list as $gl) {
    if (!empty($gl->aktif)) $activeArenas++;
}

// Helper format tanggal singkat ala kop jadwal (misal: 13 - 15 NOV 2026)
$bulanShort = array(
    1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR', 5 => 'MEI', 6 => 'JUN',
    7 => 'JUL', 8 => 'AGU', 9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES'
);
$tglRange = '';
if (!empty($active_turnamen->tanggal_mulai)) {
    $ts1 = strtotime($active_turnamen->tanggal_mulai);
    $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
    if ($ts1 && $ts2) {
        if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
            $d1 = (int)date('j', $ts1);
            $d2 = (int)date('j', $ts2);
            $bln = $bulanShort[(int)date('n', $ts2)];
            $thn = date('Y', $ts2);
            $tglRange = ($d1 === $d2) ? ($d1 . ' ' . $bln . ' ' . $thn) : ($d1 . ' - ' . $d2 . ' ' . $bln . ' ' . $thn);
        } else {
            $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
        }
    }
}
$eventNama     = event_nama_text($active_turnamen);
$eventNamaHtml = event_nama_html($active_turnamen);
$eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
$eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' ' : '') . $tglRange);
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');

// Hitung jumlah pool unik per kategori untuk menentukan apakah label "POOL X" perlu ditampilkan
$katPoolSet = array();
foreach ($partai as $pt) {
    $kid = (int)$pt->kategori_id;
    $pno = max(1, (int)$pt->pool_no);
    $katPoolSet[$kid][$pno] = TRUE;
}

// Pisahkan Jurus model bagan POOL vs Tanding / Jurus Battle (1 lembar utuh tanpa pecah per gelanggang)
$dualJurusMap    = isset($dual_jurus_map) ? $dual_jurus_map : detect_dual_jurus_jenjang($partai);
$seniPoolByArena = array();
$matchByArena    = array();

foreach ($partai as $pt) {
    $gid = 0;
    $gNama = '';
    $gKode = '';

    $isSeniPool = ($pt->kategori_jenis === 'SENI' && strtoupper((string)$pt->kategori_model_bagan) !== 'BATTLE');
    if ($isSeniPool) {
        if (!isset($seniPoolByArena[$gid])) {
            $seniPoolByArena[$gid] = array(
                'id'       => $gid,
                'nama'     => $gNama,
                'kode'     => $gKode,
                'jenjangs' => array(),
                'blocks'   => array(),
            );
        }
        if (!empty($pt->kategori_jenjang)) {
            $seniPoolByArena[$gid]['jenjangs'][$pt->kategori_jenjang] = TRUE;
        }
        $bKey = $pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
        if (!isset($seniPoolByArena[$gid]['blocks'][$bKey])) {
            $totalPoolsKat = isset($katPoolSet[(int)$pt->kategori_id]) ? count($katPoolSet[(int)$pt->kategori_id]) : 1;
            $seniPoolByArena[$gid]['blocks'][$bKey] = array(
                'title' => format_jurus_pool_title($pt, $totalPoolsKat, $dualJurusMap),
                'items' => array(),
            );
        }
        $seniPoolByArena[$gid]['blocks'][$bKey]['items'][] = $pt;
    } else {
        if (!isset($matchByArena[$gid])) {
            $matchByArena[$gid] = array(
                'id'       => $gid,
                'nama'     => $gNama,
                'kode'     => $gKode,
                'jenjangs' => array(),
                'types'    => array(),
                'items'    => array(),
            );
        }
        if (!empty($pt->kategori_jenjang)) {
            $matchByArena[$gid]['jenjangs'][$pt->kategori_jenjang] = TRUE;
        }
        $matchByArena[$gid]['types'][($pt->kategori_jenis === 'SENI') ? 'JURUS BATTLE' : 'TANDING'] = TRUE;
        $matchByArena[$gid]['items'][] = $pt;
    }
}

// Bangun peta nomor partai feeder (untuk menampilkan "PEMENANG PARTAI / [NO]" pada babak lanjutan)
$feederNoMap = array();
foreach ($matchByArena as $arenaTmp) {
    $tmpSeq = 1;
    foreach ($arenaTmp['items'] as $mRow) {
        $pNo = $tmpSeq++;
        $fKey = (int)$mRow->kategori_id . '_' . max(1, (int)$mRow->pool_no) . '_' . max(1, (int)$mRow->babak_order) . '_' . (int)$mRow->bracket_pos;
        if ((int)$mRow->bracket_pos > 0) {
            $feederNoMap[$fKey] = $pNo;
        }
    }
}
?>

<style>
.jadwal-pool-sheet {
  background: #ffffff;
  border: 1px solid #d9e2ec;
  border-radius: 10px;
  padding: 24px 28px;
  margin-bottom: 24px;
  color: #111111;
}
.jadwal-kop {
  position: relative;
  border: 2px solid #0f172a;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 18px;
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.jadwal-kop-accent {
  height: 6px;
  background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.jadwal-kop-body {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  padding: 14px 24px 12px;
}
.jadwal-kop-logo {
  width: 96px;
  min-width: 96px;
  height: 86px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.jadwal-kop-logo img {
  max-height: 82px;
  max-width: 92px;
  object-fit: contain;
  filter: drop-shadow(0 2px 3px rgba(15, 23, 42, 0.14));
}
.jadwal-kop-center {
  flex: 1;
  text-align: center;
  line-height: 1.25;
}
.jadwal-kop-eyebrow {
  display: inline-block;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 2.2px;
  text-transform: uppercase;
  color: #b91c1c;
  margin-bottom: 3px;
}
.jadwal-kop-title {
  font-size: 20px;
  font-weight: 900;
  letter-spacing: 0.6px;
  text-transform: uppercase;
  color: #0f172a;
  margin: 0;
}
.jadwal-kop-divider {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin: 7px auto 6px;
  max-width: 460px;
}
.jadwal-kop-divider::before,
.jadwal-kop-divider::after {
  content: "";
  flex: 1;
  height: 2px;
  background: linear-gradient(90deg, transparent, #0f172a);
}
.jadwal-kop-divider::after {
  background: linear-gradient(90deg, #0f172a, transparent);
}
.jadwal-kop-diamond {
  width: 8px;
  height: 8px;
  background: #d97706;
  transform: rotate(45deg);
  flex-shrink: 0;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.jadwal-kop-meta {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.8px;
  text-transform: uppercase;
  color: #334155;
}
.jadwal-kop-footer {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 6px 20px;
  background: #0f172a !important;
  color: #ffffff !important;
  border-top: 2px solid #d97706;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.jadwal-kop-cat {
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: #f8fafc;
}
.jadwal-kop-arena-badge {
  display: inline-block;
  padding: 3px 14px;
  border-radius: 4px;
  background: #b91c1c !important;
  color: #ffffff !important;
  font-size: 12.5px;
  font-weight: 900;
  letter-spacing: 1.1px;
  text-transform: uppercase;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.jadwal-kop-arena-badge.is-preview {
  background: #d97706 !important;
  color: #0f172a !important;
}
.pool-block-wrap {
  margin-bottom: 18px;
  break-inside: avoid;
}
.pool-block-title {
  text-align: center;
  font-size: 13px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  padding: 6px 8px 4px;
  color: #000000;
}
.tbl-jurus-pool {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
  color: #000000;
}
.tbl-jurus-pool th,
.tbl-jurus-pool td {
  border: 1.5px solid #000000;
  padding: 5px 8px;
  vertical-align: middle;
}
.tbl-jurus-pool thead th {
  background-color: #b4c6e7 !important;
  color: #000000;
  font-weight: 800;
  text-align: center;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.tbl-jurus-pool tbody td {
  background-color: #ffffff;
  font-weight: 600;
}
.tbl-jurus-pool td.col-partai {
  text-align: center;
  font-weight: 700;
  width: 7%;
}
.tbl-jurus-pool td.col-nama {
  text-align: center;
  width: 31%;
}
.tbl-jurus-pool td.col-kontingen {
  text-align: center;
  width: 31%;
}
.tbl-jurus-pool td.col-score {
  width: 10.5%;
  text-align: center;
}
/* Tabel Jadwal Tanding & Jurus Model Bagan Battle */
.tbl-battle-jadwal {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  color: #000000;
  table-layout: fixed;
}
.tbl-battle-jadwal th,
.tbl-battle-jadwal td {
  border-left: 1.5px solid #000000;
  border-right: 1.5px solid #000000;
  padding: 4px 6px;
  text-align: center;
  vertical-align: middle;
  word-wrap: break-word;
}
.tbl-battle-jadwal thead th {
  border-top: 1.5px solid #000000;
  border-bottom: 1.5px solid #000000;
  font-weight: 900;
  text-transform: uppercase;
  font-size: 12px;
  padding: 6px 5px;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.tbl-battle-jadwal thead th.th-biru {
  background-color: #0070c0 !important;
  color: #000000;
}
.tbl-battle-jadwal thead th.th-merah {
  background-color: #ff0000 !important;
  color: #000000;
}
.tbl-battle-jadwal thead th.th-nilai-biru {
  background-color: #6fa8dc !important;
  color: #000000;
}
.tbl-battle-jadwal thead th.th-nilai-merah {
  background-color: #e06666 !important;
  color: #000000;
}
.tbl-battle-jadwal tbody tr.battle-row-top td {
  border-top: 1.5px solid #000000;
  border-bottom: 1px solid #d0d7de;
  background-color: #ffffff;
  font-weight: 500;
  font-size: 12px;
  padding-top: 5px;
  padding-bottom: 3px;
}
.tbl-battle-jadwal tbody tr.battle-row-bot td {
  border-top: 1px solid #d0d7de;
  border-bottom: 1.5px solid #000000;
  background-color: #ffffff;
  font-weight: 900;
  font-size: 11.5px;
  padding-top: 3px;
  padding-bottom: 5px;
}
.tbl-battle-jadwal tbody tr.battle-row-top td.col-partai-no {
  font-weight: 700;
  font-size: 13px;
}
.tbl-battle-jadwal tbody tr.battle-row-top td.col-babak-txt {
  font-weight: 600;
  font-size: 11.5px;
}
.tbl-battle-jadwal tbody tr.battle-row-top td.col-kat-top {
  font-weight: 800;
  font-size: 9.5px;
  letter-spacing: 0.1px;
  line-height: 1.2;
}
.tbl-battle-jadwal tbody tr.battle-row-bot td.col-kat-bot {
  font-weight: 900;
  font-size: 11.5px;
  letter-spacing: 0.3px;
}
.tbl-battle-jadwal tbody tr.battle-row-top,
.tbl-battle-jadwal tbody tr.battle-row-bot {
  break-inside: avoid;
}
.print-doc-table { width: 100%; border-collapse: collapse; border: none; }
.print-doc-table > thead > tr > td,
.print-doc-table > tbody > tr > td { border: none; padding: 0; }
.print-doc-table > thead { display: table-header-group; }
@media print {
  .no-print { display: none !important; }
  .jadwal-pool-sheet {
    border: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
  }
  .jadwal-pool-sheet + .jadwal-pool-sheet {
    page-break-before: always;
    break-before: page;
  }
  .tbl-jurus-pool thead,
  .tbl-battle-jadwal thead {
    display: table-header-group;
  }
  .tbl-jurus-pool thead th,
  .tbl-battle-jadwal thead th {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}
</style>

<div class="page-header no-print">
  <div>
    <h1 class="page-title"><i class="fas fa-calendar-alt text-primary me-2"></i>Generate Jadwal Pertandingan</h1>
    <p class="page-subtitle">Undian &amp; distribusi partai ke gelanggang berdasarkan klasifikasi (Tanding / Jurus, Prestasi / Pemasalan, Jenjang).</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <form method="post" action="<?= site_url('jadwal/lotting') ?>" class="d-inline-flex align-items-center gap-1"
          onsubmit="<?= !empty($has_existing_lotting) ? "return openResetSecurityModal(this, 'Sudah ada hasil undian pada " . ($hasFilter ? 'klasifikasi filter aktif ini' : 'semua kategori') . ". Proses ulang akan menghapus & menyusun ulang hasil undian yang tidak dikunci.')" : "return confirm('Jalankan Undian / Penyusunan Bagan untuk " . ($hasFilter ? 'klasifikasi filter aktif ini' : 'semua kategori') . "?')" ?>">
      <input type="hidden" name="jenjang" value="<?= e($jenjang) ?>">
      <input type="hidden" name="level" value="<?= e($level) ?>">
      <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
      <input type="hidden" name="gender" value="<?= e($gender) ?>">
      <?php $renderKatHiddenInputs(); ?>
      <select name="lotting_mode" class="form-select form-select-sm select-lotting-mode" style="width:auto;" title="Metode Pengacakan" onchange="document.querySelectorAll('.select-lotting-mode').forEach(function(el){ el.value = this.value; }.bind(this))">
        <option value="diundi" <?= ($lotting_mode === 'diundi') ? 'selected' : '' ?>>Diundi (Acak)</option>
        <option value="tidak_diundi" <?= ($lotting_mode === 'tidak_diundi') ? 'selected' : '' ?>>Tidak Diundi (Urutan Upload)</option>
      </select>
      <select name="bye_position" class="form-select form-select-sm" style="width:auto;" title="Posisi BYE Standar IPSI">
        <option value="top" <?= ($bye_position === 'top') ? 'selected' : '' ?>>BYE: Atas</option>
        <option value="below" <?= ($bye_position === 'below') ? 'selected' : '' ?>>BYE: Bawah</option>
      </select>
      <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
        <i class="fas fa-dice me-1"></i> Undian <?= $hasFilter ? 'Klasifikasi Ini' : 'Semua' ?>
      </button>
    </form>
    <?php if (!empty($partai)): ?>
      <form method="post" action="<?= site_url('jadwal/reset_lotting') ?>" class="d-inline"
            onsubmit="return openResetSecurityModal(this, 'Reset hasil undian untuk <?= $hasFilter ? 'klasifikasi ini' : 'SEMUA kategori' ?>? (Data peserta & aturan pool tetap aman)')">
        <input type="hidden" name="jenjang" value="<?= e($jenjang) ?>">
        <input type="hidden" name="level" value="<?= e($level) ?>">
        <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
        <input type="hidden" name="gender" value="<?= e($gender) ?>">
        <?php $renderKatHiddenInputs(); ?>
        <button type="submit" class="btn btn-outline-danger btn-sm">
          <i class="fas fa-undo me-1"></i> Reset Undian
        </button>
      </form>
      <?php
        $expParams = array_filter(array(
            'jenjang'     => $jenjang,
            'level'       => $level,
            'kategori'    => $kategori_jenis,
            'gender'      => $gender,
            'scheme'      => $schedule_scheme,
        ));
        if ($hasKelasFilter && !empty($selected_kat_ids)) {
            $expParams['has_kelas_filter'] = '1';
            $expParams['kategori_ids']     = $selected_kat_ids;
        } elseif ($kategori_id) {
            $expParams['kategori_id']      = $kategori_id;
        }
        $expQuery = http_build_query($expParams);
        $expQs = ($expQuery !== '') ? ('?' . $expQuery) : '';
      ?>
      <a href="<?= site_url('jadwal/export_pdf') . $expQs ?>" target="_blank" class="btn btn-light border btn-sm fw-semibold">
        <i class="fas fa-file-pdf text-danger me-1"></i> Export PDF
      </a>
      <a href="<?= site_url('jadwal/export_excel') . $expQs ?>" class="btn btn-light border btn-sm fw-semibold">
        <i class="fas fa-file-excel text-success me-1"></i> Export Excel
      </a>
      <button type="button" class="btn btn-light border btn-sm" onclick="window.print()">
        <i class="fas fa-print text-primary me-1"></i> Cetak
      </button>
    <?php endif; ?>
  </div>
</div>

<!-- Form Skema Urutan Jadwal -->
<div class="card mb-3 no-print">
  <div class="card-body py-3">
    <form method="post" action="<?= site_url('jadwal/apply_scheme') ?>" class="row g-2 align-items-end">
      <input type="hidden" name="jenjang" value="<?= e($jenjang) ?>">
      <input type="hidden" name="level" value="<?= e($level) ?>">
      <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
      <input type="hidden" name="gender" value="<?= e($gender) ?>">
      <?php $renderKatHiddenInputs(); ?>
      <div class="col-12">
        <label class="form-label small text-muted mb-1">Skema Urutan Jadwal</label>
        <div class="input-group input-group-sm">
          <select name="schedule_scheme" class="form-select form-select-sm">
            <option value="babak_terdalam" <?= ($schedule_scheme === 'babak_terdalam') ? 'selected' : '' ?>>
              Babak Terdalam &amp; Per Jenjang (1/32 → 1/16 → 1/8 → 1/4 → SF → Final)
            </option>
            <option value="batch_sf_final" <?= ($schedule_scheme === 'batch_sf_final') ? 'selected' : '' ?>>
              Batch Semi Final → Final (3 Pool SF dilanjutkan Final, cocok Pemasalan)
            </option>
            <option value="per_kelas_tuntas" <?= ($schedule_scheme === 'per_kelas_tuntas') ? 'selected' : '' ?>>
              Selesaikan per Kelas / Pool (Semi Final → Final di Gelanggang sama)
            </option>
            <option value="babak_awal" <?= ($schedule_scheme === 'babak_awal') ? 'selected' : '' ?>>
              Standar: Babak Awal Semua Kelas (Babak 1 → Babak 2 → dst.)
            </option>
          </select>
          <button type="submit" class="btn btn-primary fw-semibold px-3" title="Terapkan skema urutan sekarang">
            <i class="fas fa-check me-1"></i> Terapkan
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Filter Jenjang, Level, Kategori, Gender, Kelas, Gelanggang -->
<div class="card mb-3 no-print" style="overflow: visible; position: relative; z-index: 25;">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('jadwal') ?>" id="formJadwalFilter" class="row g-2 align-items-end">
      <input type="hidden" name="has_kelas_filter" id="hasJadwalKelasFilterInput" value="<?= $hasKelasFilter ? '1' : '0' ?>">
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Jenjang</label>
        <select name="jenjang" class="form-select form-select-sm" onchange="resetJadwalKelasSelection(); this.form.submit();">
          <option value="">Semua Jenjang</option>
          <?php foreach ($jenjang_list as $jl): ?>
            <option value="<?= e($jl) ?>" <?= ($jenjang === $jl) ? 'selected' : '' ?>><?= e($jl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Level</label>
        <select name="level" class="form-select form-select-sm" onchange="resetJadwalKelasSelection(); this.form.submit();">
          <option value="">Semua Level</option>
          <option value="PRESTASI" <?= ($level === 'PRESTASI') ? 'selected' : '' ?>>Prestasi</option>
          <option value="PEMULA" <?= ($level === 'PEMULA') ? 'selected' : '' ?>>Pemula / Pemasalan</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kategori Lomba</label>
        <select name="kategori" class="form-select form-select-sm" onchange="resetJadwalKelasSelection(); this.form.submit();">
          <option value="">Semua Kategori</option>
          <?php
            $klJadwalOpts = isset($kategori_lomba_list) ? $kategori_lomba_list : array();
            if ($kategori_jenis !== '' && !in_array($kategori_jenis, $klJadwalOpts, TRUE)) {
                $klJadwalOpts[] = $kategori_jenis;
            }
            foreach ($klJadwalOpts as $klOpt):
          ?>
            <option value="<?= e($klOpt) ?>" <?= ($kategori_jenis === $klOpt) ? 'selected' : '' ?>><?= e($klOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label small text-muted mb-1">Gender</label>
        <select name="gender" class="form-select form-select-sm" onchange="resetJadwalKelasSelection(); this.form.submit();">
          <option value="">Semua</option>
          <option value="Putra" <?= ($gender === 'Putra') ? 'selected' : '' ?>>Putra</option>
          <option value="Putri" <?= ($gender === 'Putri') ? 'selected' : '' ?>>Putri</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small text-muted mb-1">Kelas (<?= $selKatCount ?>/<?= $allKatCount ?>)</label>
        <div class="dropdown w-100">
          <button type="button" id="btnFilterJadwalKelas" class="form-select form-select-sm text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="<?= e($kelasBtnLabel) ?>">
            <?= e($kelasBtnLabel) ?>
          </button>
          <div class="dropdown-menu p-2 shadow" style="min-width: 360px; max-height: 380px; overflow-y: auto; z-index: 1060;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom small">
              <span class="fw-semibold text-muted">Pilih Kelas Tampil (Checklist)</span>
              <div class="d-flex gap-2">
                <a href="javascript:void(0)" class="text-primary text-decoration-none" onclick="toggleAllJadwalKelas(true)">Pilih Semua</a>
                <a href="javascript:void(0)" class="text-danger text-decoration-none" onclick="toggleAllJadwalKelas(false)">Kosongkan</a>
              </div>
            </div>
            <input type="text" id="searchJadwalKelas" class="form-control form-control-sm mb-2" placeholder="Cari kelas..." oninput="filterJadwalKelasChecklist(this.value)">
            <div id="jadwalKelasChecklistWrap" style="max-height: 220px; overflow-y: auto;">
              <?php foreach ($kelas_list as $kl):
                $isKatChecked = isset($selected_kat_ids) ? in_array((int)$kl->id, $selected_kat_ids, TRUE) : TRUE;
              ?>
                <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded small jadwal-kelas-item" style="cursor:pointer;">
                  <span class="d-flex align-items-center gap-2 text-truncate">
                    <input type="checkbox" class="form-check-input m-0 chk-jadwal-kelas" name="kategori_ids[]" value="<?= (int)$kl->id ?>" <?= $isKatChecked ? 'checked' : '' ?> onchange="updateJadwalKelasBtnLabel()">
                    <span class="text-truncate"><?= e($kl->nama) ?> — <?= e($kl->gender) ?> [<?= ($kl->jenis === 'SENI') ? 'JURUS' : str_replace('_', ' ', e($kl->jenis)) ?>]</span>
                  </span>
                  <span class="badge bg-light text-muted border flex-shrink-0" style="font-size:10px;"><?= (int)$kl->total_peserta ?> Org</span>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="pt-2 mt-2 border-top d-flex justify-content-end">
              <button type="submit" class="btn btn-sm btn-primary w-100" onclick="document.getElementById('hasJadwalKelasFilterInput').value='1';">
                <i class="fas fa-check me-1"></i> Terapkan Kelas
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-1 d-flex justify-content-md-end">
        <?php if ($hasFilter): ?>
          <a href="<?= site_url('jadwal') ?>" class="btn btn-sm btn-light border w-100" title="Reset Filter">
            <i class="fas fa-undo"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>

    <div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small">
      <div class="text-muted">
        <i class="fas fa-filter text-primary me-1"></i>
        <?php if ($hasFilter): ?>
          Filter aktif:
          <?php if ($jenjang !== ''): ?><span class="badge bg-light text-dark border"><?= e($jenjang) ?></span><?php endif; ?>
          <?php if ($level !== ''): ?><span class="badge <?= $level === 'PRESTASI' ? 'bg-primary-soft' : 'bg-emerald-soft' ?>"><?= e($level) ?></span><?php endif; ?>
          <?php if ($kategori_jenis !== ''): ?><span class="badge bg-blue-soft"><?= $kategori_jenis === 'SENI' ? 'JURUS' : e($kategori_jenis) ?></span><?php endif; ?>
          <?php if ($gender !== ''): ?><span class="badge bg-blue-soft"><?= e($gender) ?></span><?php endif; ?>
          <?php if ($hasKelasFilter): ?><span class="badge bg-gold-soft"><?= $selKatCount ?> / <?= $allKatCount ?> Kelas Terpilih</span><?php endif; ?>
        <?php else: ?>
          Menampilkan semua jenjang, level, kategori, gender, dan kelas.
        <?php endif; ?>
      </div>
      <div>
        <span class="badge bg-light text-dark border me-1"><?= count($kelas_list) ?> Kelas</span>
        <span class="badge bg-primary-soft"><?= count($partai) ?> Partai</span>
      </div>
    </div>
  </div>
</div>

<?php if (empty($partai)): ?>
  <div class="card no-print">
    <div class="card-body text-center py-5 text-muted">
      <i class="fas fa-calendar-times fa-3x mb-3 opacity-25"></i>
      <h6 class="fw-bold text-dark">Belum Ada Partai Hasil Undian</h6>
      <p class="small mb-3">
        Anda dapat langsung menjalankan <strong>Undian (Lotting)</strong> untuk <?= count($kelas_list) ?> kelas pada klasifikasi ini di bawah ini, atau membuka halaman Undian lengkap.
      </p>
      <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
        <?php if (!empty($kelas_list)): ?>
          <form method="post" action="<?= site_url('jadwal/lotting') ?>" class="d-inline-flex align-items-center gap-2"
                onsubmit="return confirm('Jalankan Undian untuk <?= count($kelas_list) ?> kelas pada klasifikasi ini?')">
            <input type="hidden" name="jenjang" value="<?= e($jenjang) ?>">
            <input type="hidden" name="level" value="<?= e($level) ?>">
            <input type="hidden" name="kategori" value="<?= e($kategori_jenis) ?>">
            <input type="hidden" name="gender" value="<?= e($gender) ?>">
            <?php $renderKatHiddenInputs(); ?>
            <select name="lotting_mode" class="form-select form-select-sm select-lotting-mode" style="width:auto;" title="Metode Pengacakan" onchange="document.querySelectorAll('.select-lotting-mode').forEach(function(el){ el.value = this.value; }.bind(this))">
              <option value="diundi" <?= ($lotting_mode === 'diundi') ? 'selected' : '' ?>>Diundi (Acak)</option>
              <option value="tidak_diundi" <?= ($lotting_mode === 'tidak_diundi') ? 'selected' : '' ?>>Tidak Diundi (Urutan Upload)</option>
            </select>
            <select name="bye_position" class="form-select form-select-sm" style="width:auto;">
              <option value="top" <?= ($bye_position === 'top') ? 'selected' : '' ?>>BYE: Atas (Top)</option>
              <option value="below" <?= ($bye_position === 'below') ? 'selected' : '' ?>>BYE: Bawah (Below)</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold">
              <i class="fas fa-dice me-1"></i> Jalankan Undian Klasifikasi Ini (<?= count($kelas_list) ?> Kelas)
            </button>
          </form>
        <?php endif; ?>
        <a href="<?= site_url('lotting') ?>" class="btn btn-sm btn-light border">
          <i class="fas fa-random me-1"></i> Buka Halaman Undian
        </a>
      </div>
    </div>
  </div>
<?php else: ?>

  <!-- =========================================================
       JADWAL JURUS MODEL BAGAN POOL (FORMAT LEMBAR CETAK IPSI)
       ========================================================= -->
  <?php if (!empty($seniPoolByArena)): ?>
    <?php foreach ($seniPoolByArena as $arena):
      $jenjKeys = array_keys($arena['jenjangs']);
      $subJurus = 'JURUS';
      if ($jenjang !== '') {
          $subJurus = 'JURUS ' . strtoupper($jenjang);
      } elseif (count($jenjKeys) === 1) {
          $subJurus = 'JURUS ' . strtoupper($jenjKeys[0]);
      }
      $previewNo = 1;
    ?>
      <?php
        $kopEyebrow = 'JADWAL PERTANDINGAN';
        $isPreviewArena = empty($arena['id']);
      ?>
      <div class="jadwal-pool-sheet">
        <table class="print-doc-table">
          <thead><tr><td>
            <div class="jadwal-kop">
              <div class="jadwal-kop-accent"></div>
              <div class="jadwal-kop-body">
                <div class="jadwal-kop-logo">
                  <?php if ($logoLeft !== ''): ?>
                    <img src="<?= $logoLeft ?>" alt="Logo Kiri">
                  <?php endif; ?>
                </div>
                <div class="jadwal-kop-center">
                  <div class="jadwal-kop-eyebrow"><?= e($kopEyebrow) ?></div>
                  <div class="jadwal-kop-title"><?= $eventNamaHtml ?></div>
                  <div class="jadwal-kop-divider"><span class="jadwal-kop-diamond"></span></div>
                  <?php if ($eventSub !== ''): ?>
                    <div class="jadwal-kop-meta"><?= e($eventSub) ?></div>
                  <?php endif; ?>
                </div>
                <div class="jadwal-kop-logo">
                  <?php if ($logoRight !== ''): ?>
                    <img src="<?= $logoRight ?>" alt="Logo Kanan">
                  <?php endif; ?>
                </div>
              </div>
              <?php if (!$isPreviewArena): ?>
                <div class="jadwal-kop-footer">
                  <div class="jadwal-kop-arena-badge"><?= e(strtoupper($arena['nama'])) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </td></tr></thead>
          <tbody><tr><td>

        <?php foreach ($arena['blocks'] as $blk): ?>
          <div class="pool-block-wrap">
            <div class="pool-block-title"><?= e($blk['title']) ?></div>
            <table class="tbl-jurus-pool">
              <thead>
                <tr>
                  <th style="width:7%;">PARTAI</th>
                  <th style="width:31%;">NAMA</th>
                  <th style="width:31%;">KONTINGEN</th>
                  <th style="width:10.5%;">WAKTU</th>
                  <th style="width:10.5%;">NILAI</th>
                  <th style="width:10%;">KET</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($blk['items'] as $row):
                  $noDisplay = $previewNo++;
                  // Pisahkan Nama & Kontingen dari label (mendukung Tunggal, Ganda, Regu, & kontingen bertanda kurung)
                  $rawLabel = trim((string)$row->sudut_biru_label);
                  $namaAtlet = $rawLabel;
                  $kontingen = !empty($row->biru_kontingen_nama) ? trim((string)$row->biru_kontingen_nama) : '';
                  $stripped = FALSE;
                  foreach (array($row->biru_kontingen_singkatan, $row->biru_kontingen_nama) as $kCand) {
                      $kCand = trim((string)$kCand);
                      if ($kCand !== '' && substr($rawLabel, -strlen(' (' . $kCand . ')')) === ' (' . $kCand . ')') {
                          $namaAtlet = trim(substr($rawLabel, 0, -strlen(' (' . $kCand . ')')));
                          $stripped = TRUE;
                          break;
                      }
                  }
                  if (!$stripped && preg_match('/^(.*)\s+\(([^()]+)\)$/', $rawLabel, $m)) {
                      $namaAtlet = trim($m[1]);
                      if ($kontingen === '') $kontingen = trim($m[2]);
                  }
                  // Untuk Ganda (2 org) & Regu (3 org), tampilkan tiap nama anggota di baris terpisah
                  $memberNames = array_filter(array_map('trim', explode(' / ', $namaAtlet)), function($v) { return $v !== ''; });
                  if (count($memberNames) > 1) {
                      $namaHtml = implode('<br>', array_map(function($nm) { return e(strtoupper($nm)); }, $memberNames));
                  } else {
                      $namaHtml = e(strtoupper($namaAtlet));
                  }
                ?>
                  <tr>
                    <td class="col-partai"><?= $noDisplay ?></td>
                    <td class="col-nama" style="line-height:1.45;"><?= $namaHtml ?></td>
                    <td class="col-kontingen"><?= e(strtoupper($kontingen)) ?></td>
                    <td class="col-score"></td>
                    <td class="col-score"></td>
                    <td class="col-score"></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endforeach; ?>
          </td></tr></tbody>
        </table>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- =========================================================
       JADWAL TANDING & JURUS MODEL BAGAN BATTLE (FORMAT CETAK IPSI)
       ========================================================= -->
  <?php if (!empty($matchByArena)): ?>
    <?php foreach ($matchByArena as $arena):
      $typeKeys = array_keys($arena['types']);
      $typePrefix = implode(' & ', $typeKeys);
      $jenjKeys = array_keys($arena['jenjangs']);
      if ($jenjang !== '') {
          $subBattle = $typePrefix . ' ' . strtoupper($jenjang);
      } elseif (count($jenjKeys) === 1) {
          $subBattle = $typePrefix . ' ' . strtoupper($jenjKeys[0]);
      } elseif (count($jenjKeys) === 2) {
          $subBattle = $typePrefix . ' ' . strtoupper($jenjKeys[0]) . ' DAN ' . strtoupper($jenjKeys[1]);
      } else {
          $subBattle = $typePrefix;
      }
      $previewBattleNo = 1;
    ?>
      <?php
        $kopEyebrow = 'JADWAL PERTANDINGAN';
        $isPreviewArena = empty($arena['id']);
      ?>
      <div class="jadwal-pool-sheet">
        <table class="print-doc-table">
          <thead><tr><td>
            <div class="jadwal-kop">
              <div class="jadwal-kop-accent"></div>
              <div class="jadwal-kop-body">
                <div class="jadwal-kop-logo">
                  <?php if ($logoLeft !== ''): ?>
                    <img src="<?= $logoLeft ?>" alt="Logo Kiri">
                  <?php endif; ?>
                </div>
                <div class="jadwal-kop-center">
                  <div class="jadwal-kop-eyebrow"><?= e($kopEyebrow) ?></div>
                  <div class="jadwal-kop-title"><?= $eventNamaHtml ?></div>
                  <div class="jadwal-kop-divider"><span class="jadwal-kop-diamond"></span></div>
                  <?php if ($eventSub !== ''): ?>
                    <div class="jadwal-kop-meta"><?= e($eventSub) ?></div>
                  <?php endif; ?>
                </div>
                <div class="jadwal-kop-logo">
                  <?php if ($logoRight !== ''): ?>
                    <img src="<?= $logoRight ?>" alt="Logo Kanan">
                  <?php endif; ?>
                </div>
              </div>
              <?php if (!$isPreviewArena): ?>
                <div class="jadwal-kop-footer">
                  <div class="jadwal-kop-arena-badge"><?= e(strtoupper($arena['nama'])) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </td></tr></thead>
          <tbody><tr><td>

        <table class="tbl-battle-jadwal">
          <thead>
            <tr>
              <th style="width:6%;">PARTAI</th>
              <th style="width:10%;">BABAK</th>
              <th class="th-biru" style="width:27%;">BIRU</th>
              <th style="width:18%;">KATEGORI / KELAS</th>
              <th class="th-merah" style="width:27%;">MERAH</th>
              <th class="th-nilai-biru" style="width:6%;">NILAI</th>
              <th class="th-nilai-merah" style="width:6%;">NILAI</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($arena['items'] as $row):
              $noDisplay = $previewBattleNo++;

              // Format nama babak ringkas (1/32 Final, 1/16 Final, 1/8 Final, 1/4 Final, Semi Final, Final)
              $babakClean = preg_replace('/\s+Pool\s+\d+$/i', '', trim((string)$row->babak));
              $babakUpper = strtoupper($babakClean);
              if (strpos($babakUpper, 'PERTIGAPULUHDUA') !== FALSE) {
                  $babakDisplay = '1/32 Final';
              } elseif (strpos($babakUpper, 'PERENAMBELAS') !== FALSE) {
                  $babakDisplay = '1/16 Final';
              } elseif (strpos($babakUpper, 'PERDELAPAN') !== FALSE) {
                  $babakDisplay = '1/8 Final';
              } elseif (strpos($babakUpper, 'PEREMPAT') !== FALSE) {
                  $babakDisplay = '1/4 Final';
              } elseif (strpos($babakUpper, 'SEMI FINAL') !== FALSE) {
                  $babakDisplay = 'Semi Final';
              } elseif ($babakUpper === 'FINAL') {
                  $babakDisplay = 'Final';
              } else {
                  $babakDisplay = ucwords(strtolower($babakClean));
              }

              // Helper ekstrak nama + kontingen atau "PEMENANG PARTAI" + nomor partai feeder
              $parseCorner = function($side, $pesertaId, $rawLabel, $kontingenDb) use ($row, $feederNoMap) {
                  $raw = trim((string)$rawLabel);
                  if (empty($pesertaId) && stripos($raw, 'Pemenang') !== FALSE) {
                      $prevOrder = max(1, (int)$row->babak_order) - 1;
                      $bpos = (int)$row->bracket_pos;
                      $feederPos = ($side === 'biru') ? ($bpos * 2 - 1) : ($bpos * 2);
                      $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . $prevOrder . '_' . $feederPos;
                      if ($prevOrder >= 1 && $bpos > 0 && isset($feederNoMap[$fKey])) {
                          return array('top' => 'PEMENANG PARTAI', 'bot' => (string)$feederNoMap[$fKey]);
                      }
                      if (preg_match('/#(\d+)/', $raw, $mm)) {
                          return array('top' => 'PEMENANG PARTAI', 'bot' => '#' . $mm[1]);
                      }
                      return array('top' => 'PEMENANG PARTAI', 'bot' => '-');
                  }
                  if (empty($pesertaId) && stripos($raw, 'BYE') !== FALSE) {
                      return array('top' => 'BYE', 'bot' => 'BYE');
                  }
                  // Hapus awalan nomor undian seperti "1. "
                  $clean = preg_replace('/^\d+\.\s*/', '', $raw);
                  $nama = $clean;
                  $kont = '';
                  if (preg_match('/^(.*)\s+\(([^()]+)\)$/', $clean, $m)) {
                      $nama = trim($m[1]);
                      $kont = trim($m[2]);
                  }
                  if (!empty($kontingenDb)) {
                      $kont = $kontingenDb;
                  }
                  return array('top' => strtoupper($nama), 'bot' => strtoupper($kont));
              };

              $biru  = $parseCorner('biru', $row->sudut_biru_id, $row->sudut_biru_label, $row->biru_kontingen_nama);
              $merah = $parseCorner('merah', $row->sudut_merah_id, $row->sudut_merah_label, $row->merah_kontingen_nama);
              $fmtTeamHtml = function($txt) {
                  $parts = array_filter(array_map('trim', explode(' / ', (string)$txt)), function($v) { return $v !== ''; });
                  if (count($parts) > 1) {
                      return implode('<br>', array_map(function($nm) { return e($nm); }, $parts));
                  }
                  return e($txt);
              };

              // Kolom KATEGORI / KELAS (baris atas: jenjang + kelas + gender + pool; baris bawah: PEMASALAN / PRESTASI / JURUS BATTLE)
              $totalPoolsKat = isset($katPoolSet[(int)$row->kategori_id]) ? count($katPoolSet[(int)$row->kategori_id]) : 1;
              $katParts = array();
              if (!empty($row->kategori_jenjang)) $katParts[] = '(' . strtoupper(trim((string)$row->kategori_jenjang)) . ')';
              $katNamaTxt = trim((string)$row->kategori_nama);
              $katParts[] = strtoupper($katNamaTxt);
              if (!empty($row->kategori_gender) && stripos($katNamaTxt, $row->kategori_gender) === FALSE) {
                  $katParts[] = strtoupper(trim((string)$row->kategori_gender));
              }
              if ($totalPoolsKat > 1) {
                  $katParts[] = 'POOL ' . max(1, (int)$row->pool_no);
              }
              $katTop = implode(' ', $katParts);

              $isPrestasiRow = ($row->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$row->kategori_sub) === 'PRESTASI');
              if ($row->kategori_jenis === 'SENI') {
                  $katBot = !empty($row->kategori_sub) ? strtoupper(trim((string)$row->kategori_sub)) : 'JURUS BATTLE';
              } else {
                  $katBot = $isPrestasiRow ? 'PRESTASI' : 'PEMASALAN';
              }
            ?>
              <tr class="battle-row-top">
                <td class="col-partai-no"><?= $noDisplay ?></td>
                <td class="col-babak-txt"><?= e($babakDisplay) ?></td>
                <td style="line-height:1.4;"><?= $fmtTeamHtml($biru['top']) ?></td>
                <td class="col-kat-top"><?= e($katTop) ?></td>
                <td style="line-height:1.4;"><?= $fmtTeamHtml($merah['top']) ?></td>
                <td></td>
                <td></td>
              </tr>
              <tr class="battle-row-bot">
                <td></td>
                <td></td>
                <td><?= e($biru['bot']) ?></td>
                <td class="col-kat-bot"><?= e($katBot) ?></td>
                <td><?= e($merah['bot']) ?></td>
                <td></td>
                <td></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
          </td></tr></tbody>
        </table>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

<?php endif; ?>

<script>
function toggleAllJadwalKelas(checked) {
  document.querySelectorAll('.chk-jadwal-kelas').forEach(function(cb) {
    const item = cb.closest('.jadwal-kelas-item');
    if (!item || item.style.display !== 'none') {
      cb.checked = !!checked;
    }
  });
  updateJadwalKelasBtnLabel();
}
function filterJadwalKelasChecklist(q) {
  const query = (q || '').trim().toLowerCase();
  document.querySelectorAll('.jadwal-kelas-item').forEach(function(lbl) {
    const txt = lbl.textContent.toLowerCase();
    lbl.style.display = (!query || txt.indexOf(query) !== -1) ? '' : 'none';
  });
}
function updateJadwalKelasBtnLabel() {
  const all = document.querySelectorAll('.chk-jadwal-kelas');
  const checked = document.querySelectorAll('.chk-jadwal-kelas:checked');
  const btn = document.getElementById('btnFilterJadwalKelas');
  if (!btn) return;
  if (checked.length === all.length) {
    btn.textContent = 'Semua Kelas (' + all.length + ')';
  } else if (checked.length === 0) {
    btn.textContent = '0 Kelas Dipilih';
  } else {
    btn.textContent = checked.length + ' / ' + all.length + ' Kelas';
  }
}
function resetJadwalKelasSelection() {
  const hk = document.getElementById('hasJadwalKelasFilterInput');
  if (hk) hk.value = '0';
  document.querySelectorAll('.chk-jadwal-kelas').forEach(function(cb) {
    cb.disabled = true;
  });
}
</script>
