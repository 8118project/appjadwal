<?php
$arenaCount = count($active_gelanggang);
$rumpunList = isset($rumpun_cfg['rumpuns']) ? $rumpun_cfg['rumpuns'] : array();

$kelolaExpQ = http_build_query(array_filter(array(
    'source'        => 'kelola',
    'gelanggang_id' => $gelanggang_id,
    'rumpun'        => $rumpun_filter,
    'kat'           => $kat_filter,
)));
$kelolaExpAllQ = http_build_query(array_filter(array(
    'source'     => 'kelola',
    'all_arenas' => '1',
    'rumpun'     => $rumpun_filter,
    'kat'        => $kat_filter,
)));

$buildPertandinganUrl = function($gidVal, $rmpVal, $katVal) {
    $q = array();
    if ($gidVal) $q['gelanggang_id'] = (int)$gidVal;
    if ($rmpVal !== '') $q['rumpun'] = $rmpVal;
    if ($katVal !== '') $q['kat'] = $katVal;
    return site_url('jadwal/pertandingan' . (!empty($q) ? '?' . http_build_query($q) : ''));
};
?>

<style>
.arena-tab-card {
  display: block;
  text-decoration: none;
  border: 1.5px solid #d9e2ec;
  border-radius: 10px;
  padding: 10px 14px;
  background: #ffffff;
  color: #0f172a;
  transition: all 0.16s ease;
}
.arena-tab-card:hover {
  border-color: #b91c1c;
  background: #fff5f5;
  transform: translateY(-1px);
}
.arena-tab-card.active {
  border-color: #b91c1c;
  background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
  box-shadow: 0 4px 12px rgba(185, 28, 28, 0.14);
}
/* Format Lembar Jadwal Resmi per Gelanggang */
.kelola-sheet {
  background: #ffffff;
  border: 1px solid #d9e2ec;
  border-radius: 10px;
  padding: 22px 26px;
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
  width: 92px;
  min-width: 92px;
  height: 82px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.jadwal-kop-logo img {
  max-height: 78px;
  max-width: 88px;
  object-fit: contain;
}
.jadwal-kop-center { flex: 1; text-align: center; line-height: 1.25; }
.jadwal-kop-eyebrow {
  display: inline-block;
  font-size: 10.5px;
  font-weight: 800;
  letter-spacing: 2.2px;
  text-transform: uppercase;
  color: #b91c1c;
  margin-bottom: 3px;
}
.jadwal-kop-title { font-size: 19px; font-weight: 900; letter-spacing: 0.6px; text-transform: uppercase; color: #0f172a; margin: 0; }
.jadwal-kop-divider { display: flex; align-items: center; justify-content: center; gap: 10px; margin: 7px auto 6px; max-width: 440px; }
.jadwal-kop-divider::before, .jadwal-kop-divider::after { content: ""; flex: 1; height: 2px; background: linear-gradient(90deg, transparent, #0f172a); }
.jadwal-kop-divider::after { background: linear-gradient(90deg, #0f172a, transparent); }
.jadwal-kop-diamond { width: 8px; height: 8px; background: #d97706; transform: rotate(45deg); flex-shrink: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.jadwal-kop-meta { font-size: 12px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; color: #334155; }
.jadwal-kop-footer {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 6px 20px; background: #0f172a !important; color: #ffffff !important;
  border-top: 2px solid #d97706; -webkit-print-color-adjust: exact; print-color-adjust: exact;
}
.jadwal-kop-arena-badge {
  display: inline-block; padding: 3px 16px; border-radius: 4px;
  background: #b91c1c !important; color: #ffffff !important;
  font-size: 12.5px; font-weight: 900; letter-spacing: 1.1px; text-transform: uppercase;
  -webkit-print-color-adjust: exact; print-color-adjust: exact;
}
.pool-block-wrap { margin-bottom: 18px; break-inside: avoid; }
.pool-block-title { text-align: center; font-size: 13px; font-weight: 800; text-transform: uppercase; padding: 6px 8px 4px; color: #000000; }
.tbl-jurus-pool { width: 100%; border-collapse: collapse; font-size: 12.5px; color: #000000; }
.tbl-jurus-pool th, .tbl-jurus-pool td { border: 1.5px solid #000000; padding: 5px 8px; vertical-align: middle; text-align: center; }
.tbl-jurus-pool thead th { background-color: #b4c6e7 !important; color: #000000; font-weight: 800; text-transform: uppercase; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.tbl-jurus-pool tbody td { background-color: #ffffff; font-weight: 600; }
.tbl-battle-jadwal { width: 100%; border-collapse: collapse; font-size: 12px; color: #000000; table-layout: fixed; }
.tbl-battle-jadwal th, .tbl-battle-jadwal td { border-left: 1.5px solid #000000; border-right: 1.5px solid #000000; padding: 4px 6px; text-align: center; vertical-align: middle; word-wrap: break-word; }
.tbl-battle-jadwal thead th { border-top: 1.5px solid #000000; border-bottom: 1.5px solid #000000; font-weight: 900; text-transform: uppercase; font-size: 12px; padding: 6px 5px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.tbl-battle-jadwal thead th.th-biru { background-color: #0070c0 !important; color: #000000; }
.tbl-battle-jadwal thead th.th-merah { background-color: #ff0000 !important; color: #000000; }
.tbl-battle-jadwal thead th.th-nilai-biru { background-color: #6fa8dc !important; color: #000000; }
.tbl-battle-jadwal thead th.th-nilai-merah { background-color: #e06666 !important; color: #000000; }
.tbl-battle-jadwal tbody tr.battle-row-top td { border-top: 1.5px solid #000000; border-bottom: 1px solid #d0d7de; background-color: #ffffff; font-weight: 500; font-size: 12px; padding-top: 5px; padding-bottom: 3px; }
.tbl-battle-jadwal tbody tr.battle-row-bot td { border-top: 1px solid #d0d7de; border-bottom: 1.5px solid #000000; background-color: #ffffff; font-weight: 900; font-size: 11.5px; padding-top: 3px; padding-bottom: 5px; }
.tbl-battle-jadwal tbody tr.battle-row-top td.col-partai-no { font-weight: 700; font-size: 13px; }
.tbl-battle-jadwal tbody tr.battle-row-top td.col-babak-txt { font-weight: 600; font-size: 11.5px; }
.tbl-battle-jadwal tbody tr.battle-row-top td.col-kat-top { font-weight: 800; font-size: 9.5px; line-height: 1.2; }
.tbl-battle-jadwal tbody tr.battle-row-bot td.col-kat-bot { font-weight: 900; font-size: 11.5px; }
.print-doc-table { width: 100%; border-collapse: collapse; border: none; }
.print-doc-table > thead > tr > td,
.print-doc-table > tbody > tr > td { border: none; padding: 0; }
.print-doc-table > thead { display: table-header-group; }
.section-page-break { margin-top: 22px; }
@media print {
  .no-print { display: none !important; }
  .kelola-sheet { border: none !important; border-radius: 0 !important; padding: 0 !important; margin: 0 !important; box-shadow: none !important; }
  .section-page-break { margin-top: 0; page-break-before: always; break-before: page; }
  .tbl-battle-jadwal thead, .tbl-jurus-pool thead { display: table-header-group; }
}
</style>

<div class="page-header no-print">
  <div>
    <h1 class="page-title"><i class="fas fa-calendar-check text-primary me-2"></i>Jadwal Pertandingan</h1>
    <p class="page-subtitle">Jadwal pertandingan resmi masing-masing gelanggang yang sudah jadi, siap cetak dan export PDF / Excel.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <a href="<?= site_url('jadwal/kelola') ?>" class="btn btn-light border btn-sm">
      <i class="fas fa-cogs text-primary me-1"></i> Atur Pembagian Jadwal
    </a>
    <?php if ($total_scheduled > 0): ?>
      <a href="<?= site_url('jadwal/export_pdf?' . $kelolaExpQ) ?>" target="_blank" class="btn btn-light border btn-sm fw-semibold">
        <i class="fas fa-file-pdf text-danger me-1"></i> Export PDF
      </a>
      <a href="<?= site_url('jadwal/export_excel?' . $kelolaExpQ) ?>" class="btn btn-light border btn-sm fw-semibold">
        <i class="fas fa-file-excel text-success me-1"></i> Export Excel (Gelanggang Ini)
      </a>
      <a href="<?= site_url('jadwal/export_excel?' . $kelolaExpAllQ) ?>" class="btn btn-light border btn-sm fw-semibold"
         title="Export semua gelanggang ke 1 file Excel (pisah sheet per Jurus, Tanding &amp; Gelanggang)">
        <i class="fas fa-file-excel text-success me-1"></i> Export Excel (Semua G)
      </a>
      <button type="button" class="btn btn-primary btn-sm fw-semibold" onclick="window.print()">
        <i class="fas fa-print me-1"></i> Cetak
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if ($total_scheduled <= 0): ?>
  <div class="card no-print">
    <div class="card-body text-center py-5 text-muted">
      <i class="fas fa-calendar-times fa-3x mb-3 opacity-25"></i>
      <h5 class="fw-bold text-dark mb-1">Belum Ada Jadwal Gelanggang yang Jadi</h5>
      <p class="small mb-3">Silakan atur pembagian klasifikasi ke masing-masing gelanggang terlebih dahulu melalui menu <strong>Master Kelola Jadwal</strong>.</p>
      <a href="<?= site_url('jadwal/kelola') ?>" class="btn btn-primary btn-sm fw-semibold">
        <i class="fas fa-cogs me-1"></i> Buka Master Kelola Jadwal
      </a>
    </div>
  </div>
<?php else:
  // Data Kop Resmi
  $bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
  $tglRange = '';
  if (!empty($active_turnamen->tanggal_mulai)) {
      $ts1 = strtotime($active_turnamen->tanggal_mulai);
      $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
      if ($ts1 && $ts2) {
          if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
              $d1 = (int)date('j', $ts1); $d2 = (int)date('j', $ts2);
              $tglRange = ($d1 === $d2) ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2)) : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
          } else {
              $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
          }
      }
  }
  $eventNama     = event_nama_text($active_turnamen);
  $eventNamaHtml = event_nama_html($active_turnamen);
  $eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
  $eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' ' : '') . $tglRange);
  $kopEyebrow  = 'JADWAL PERTANDINGAN';
  $logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
  $logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');
?>

  <!-- FILTER RUMPUN, KATEGORI, EXPORT & PILIHAN GELANGGANG -->
  <div id="hasilPlotGelanggang" class="card mb-3 no-print">
    <div class="card-body py-3">
      <!-- Baris 1: Filter Rumpun & Kategori + Menu Export -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="small fw-bold text-dark"><i class="fas fa-filter text-primary me-1"></i> Rumpun:</span>
          <div class="btn-group btn-group-sm flex-wrap" role="group">
            <a href="<?= $buildPertandinganUrl($gelanggang_id, '', $kat_filter) ?>"
               class="btn <?= ($rumpun_filter === '') ? 'btn-primary' : 'btn-light border' ?>">Semua Rumpun</a>
            <?php foreach ($rumpunList as $rmp): ?>
              <a href="<?= $buildPertandinganUrl($gelanggang_id, $rmp['id'], $kat_filter) ?>"
                 class="btn <?= ($rumpun_filter === $rmp['id']) ? 'btn-primary' : 'btn-light border' ?>"><?= e($rmp['nama']) ?></a>
            <?php endforeach; ?>
          </div>
          <div class="btn-group btn-group-sm ms-1" role="group">
            <a href="<?= $buildPertandinganUrl($gelanggang_id, $rumpun_filter, '') ?>"
               class="btn <?= ($kat_filter === '') ? 'btn-dark' : 'btn-light border' ?>">Semua</a>
            <a href="<?= $buildPertandinganUrl($gelanggang_id, $rumpun_filter, 'SENI') ?>"
               class="btn <?= ($kat_filter === 'SENI') ? 'btn-dark' : 'btn-light border' ?>">Jurus</a>
            <a href="<?= $buildPertandinganUrl($gelanggang_id, $rumpun_filter, 'TANDING') ?>"
               class="btn <?= ($kat_filter === 'TANDING') ? 'btn-dark' : 'btn-light border' ?>">Tanding</a>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
          <a href="<?= site_url('jadwal/export_pdf?' . $kelolaExpQ) ?>" target="_blank" class="btn btn-sm btn-light border fw-semibold">
            <i class="fas fa-file-pdf text-danger me-1"></i> Export PDF
          </a>
          <a href="<?= site_url('jadwal/export_excel?' . $kelolaExpQ) ?>" class="btn btn-sm btn-light border fw-semibold">
            <i class="fas fa-file-excel text-success me-1"></i> Export Excel
          </a>
          <a href="<?= site_url('jadwal/export_excel?' . $kelolaExpAllQ) ?>" class="btn btn-sm btn-light border fw-semibold"
             title="Export semua gelanggang ke 1 file Excel (pisah sheet per Jurus, Tanding &amp; Gelanggang)">
            <i class="fas fa-file-excel text-success me-1"></i> Semua G
          </a>
          <button type="button" class="btn btn-sm btn-light border fw-semibold" onclick="window.print()">
            <i class="fas fa-print text-primary me-1"></i> Cetak
          </button>
        </div>
      </div>

      <?php
      $activeRumpunObj = null;
      if ($rumpun_filter !== '') {
          foreach ($rumpunList as $rmp) {
              if ($rmp['id'] === $rumpun_filter) {
                  $activeRumpunObj = $rmp;
                  break;
              }
          }
      }
      if ($activeRumpunObj && count($activeRumpunObj['jenjangs']) >= 2):
          $curRmpMode = isset($activeRumpunObj['urutan_jenjang']) ? $activeRumpunObj['urutan_jenjang'] : 'pisah_jenjang';
          $retQ = array();
          if ($gelanggang_id) $retQ['gelanggang_id'] = (int)$gelanggang_id;
          if ($rumpun_filter !== '') $retQ['rumpun'] = $rumpun_filter;
          if ($kat_filter !== '') $retQ['kat'] = $kat_filter;
          $returnUrl = 'jadwal/pertandingan' . (!empty($retQ) ? '?' . http_build_query($retQ) : '');
          $jPreview = array_slice($activeRumpunObj['jenjangs'], 0, 2);
          $jA = $jPreview[0];
          $jB = $jPreview[1];
      ?>
      <!-- Pilihan Skema Gabung / Pisah Jenjang untuk Rumpun Terpilih -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-2 border" style="background:#f8fafc;">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="small fw-bold text-dark">
            <i class="fas fa-random text-primary me-1"></i> Skema Rumpun <?= e($activeRumpunObj['nama']) ?>:
          </span>
          <form method="post" action="<?= site_url('jadwal/set_rumpun_mode') ?>" class="d-inline-flex flex-wrap gap-1">
            <input type="hidden" name="rumpun_id" value="<?= e($activeRumpunObj['id']) ?>">
            <input type="hidden" name="return_url" value="<?= e($returnUrl) ?>">
            <button type="submit" name="urutan_jenjang" value="pisah_jenjang"
                    class="btn btn-sm <?= ($curRmpMode !== 'gabung_babak') ? 'btn-primary fw-semibold' : 'btn-light border' ?>">
              <i class="fas fa-list-ol me-1"></i> Pisah per Jenjang (Skema Sekarang)
            </button>
            <button type="submit" name="urutan_jenjang" value="gabung_babak"
                    class="btn btn-sm <?= ($curRmpMode === 'gabung_babak') ? 'btn-primary fw-semibold' : 'btn-light border' ?>">
              <i class="fas fa-layer-group me-1"></i> Gabung per Babak (1/4 → SF → Final)
            </button>
          </form>
        </div>
        <span class="small text-muted">
          <?php if ($curRmpMode === 'gabung_babak'): ?>
            Aktif: <strong>1/4 <?= e($jA) ?> → 1/4 <?= e($jB) ?> → SF <?= e($jA) ?> → SF <?= e($jB) ?> → Final <?= e($jA) ?> → Final <?= e($jB) ?></strong>
          <?php else: ?>
            Aktif: <strong><?= e($jA) ?></strong> tuntas sesuai skema, lanjut <strong><?= e($jB) ?></strong>
          <?php endif; ?>
        </span>
      </div>
      <?php endif; ?>

      <!-- Baris 2: Kartu Gelanggang 1 - N -->
      <div class="row g-2">
        <?php foreach ($active_gelanggang as $g):
          $gid = (int)$g->id;
          $st  = isset($arena_stats[$gid]) ? $arena_stats[$gid] : array('total_partai'=>0,'jurus_partai'=>0,'tanding_partai'=>0,'rumpun_names'=>array(),'min_no'=>null,'max_no'=>null);
          $isSel = ($gelanggang_id === $gid);
          $rmpNames = !empty($st['rumpun_names']) ? array_keys($st['rumpun_names']) : array();
          $rmpLbl = !empty($rmpNames) ? implode(' & ', $rmpNames) : 'Kosong';
        ?>
          <div class="col-6 col-md-4 col-xl-<?= ($arenaCount <= 2) ? '6' : (($arenaCount === 3) ? '4' : '3') ?>">
            <a href="<?= $buildPertandinganUrl($gid, $rumpun_filter, $kat_filter) ?>"
               class="arena-tab-card h-100 <?= $isSel ? 'active' : '' ?>">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold <?= $isSel ? 'text-primary' : 'text-dark' ?>">
                  <i class="fas fa-th-large me-1"></i><?= e($g->kode) ?> &middot; <?= e($g->nama) ?>
                </span>
                <span class="badge <?= $isSel ? 'bg-primary' : 'bg-dark' ?>"><?= (int)$st['total_partai'] ?> Partai</span>
              </div>
              <div class="d-flex flex-wrap gap-1 mb-1">
                <span class="badge bg-blue-soft">Jurus: <?= (int)$st['jurus_partai'] ?></span>
                <span class="badge bg-primary-soft">Tanding: <?= (int)$st['tanding_partai'] ?></span>
                <?php if ($st['min_no'] !== null): ?>
                  <span class="badge bg-light text-dark border">#<?= (int)$st['min_no'] ?>–#<?= (int)$st['max_no'] ?></span>
                <?php endif; ?>
              </div>
              <div class="text-muted" style="font-size:11px;"><?= e($rmpLbl) ?></div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- DATA JADWAL GELANGGANG TERPILIH -->
  <?php
    $selectedArena = null;
    foreach ($active_gelanggang as $g) {
        if ((int)$g->id === (int)$gelanggang_id) {
            $selectedArena = $g;
            break;
        }
    }
    if ($selectedArena):
      $dualJurusMap   = isset($dual_jurus_map) ? $dual_jurus_map : detect_dual_jurus_jenjang($partai);
      $seniPoolBlocks = array();
      $battleRows     = array();
      $feederNoMap    = array();

      foreach ($partai as $pt) {
          $isSeniPool = ($pt->kategori_jenis === 'SENI' && strtoupper((string)$pt->kategori_model_bagan) !== 'BATTLE');
          if ($isSeniPool) {
              $bKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
              if (!isset($seniPoolBlocks[$bKey])) {
                  $totalPoolsKat = isset($kat_pool_set[(int)$pt->kategori_id]) ? count($kat_pool_set[(int)$pt->kategori_id]) : 1;
                  $seniPoolBlocks[$bKey] = array(
                      'title' => format_jurus_pool_title($pt, $totalPoolsKat, $dualJurusMap),
                      'items' => array(),
                  );
              }
              $seniPoolBlocks[$bKey]['items'][] = $pt;
          } else {
              $battleRows[] = $pt;
              if ((int)$pt->bracket_pos > 0) {
                  $fKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no) . '_' . max(1, (int)$pt->babak_order) . '_' . (int)$pt->bracket_pos;
                  $feederNoMap[$fKey] = (int)$pt->no_partai;
              }
          }
      }
  ?>
    <?php if (empty($partai)): ?>
      <div class="card">
        <div class="card-body text-center py-4 text-muted">
          <i class="fas fa-inbox fa-2x mb-2 opacity-25"></i>
          <div class="small">Tidak ada jadwal partai pada <strong><?= e($selectedArena->nama) ?></strong> untuk filter rumpun/kategori yang dipilih.</div>
        </div>
      </div>
    <?php else:
      $renderKelolaKop = function() use ($logoLeft, $logoRight, $kopEyebrow, $eventNamaHtml, $eventSub, $selectedArena) {
    ?>
        <div class="jadwal-kop">
          <div class="jadwal-kop-accent"></div>
          <div class="jadwal-kop-body">
            <div class="jadwal-kop-logo">
              <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
            </div>
            <div class="jadwal-kop-center">
              <div class="jadwal-kop-eyebrow"><?= e($kopEyebrow) ?></div>
              <div class="jadwal-kop-title"><?= $eventNamaHtml ?></div>
              <div class="jadwal-kop-divider"><span class="jadwal-kop-diamond"></span></div>
              <?php if ($eventSub !== ''): ?><div class="jadwal-kop-meta"><?= e($eventSub) ?></div><?php endif; ?>
            </div>
            <div class="jadwal-kop-logo">
              <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
            </div>
          </div>
          <div class="jadwal-kop-footer">
            <div class="jadwal-kop-arena-badge"><?= e(strtoupper($selectedArena->nama)) ?></div>
          </div>
        </div>
    <?php
      };
    ?>
      <div class="kelola-sheet">
        <!-- Bagian Jurus Model Pool (Kop berulang di tiap lembar cetak) -->
        <?php if (!empty($seniPoolBlocks)): ?>
          <table class="print-doc-table">
            <thead><tr><td><?php $renderKelolaKop(); ?></td></tr></thead>
            <tbody><tr><td>
              <?php foreach ($seniPoolBlocks as $blk): ?>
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
                        $memberNames = array_filter(array_map('trim', explode(' / ', $namaAtlet)), function($v){ return $v !== ''; });
                        $namaHtml = (count($memberNames) > 1) ? implode('<br>', array_map(function($nm){ return e(strtoupper($nm)); }, $memberNames)) : e(strtoupper($namaAtlet));
                      ?>
                        <tr>
                          <td style="font-weight:700;"><?= (int)$row->no_partai ?></td>
                          <td style="line-height:1.45;"><?= $namaHtml ?></td>
                          <td><?= e(strtoupper($kontingen)) ?></td>
                          <td></td>
                          <td></td>
                          <td></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endforeach; ?>
            </td></tr></tbody>
          </table>
        <?php endif; ?>

        <!-- Bagian Tanding & Jurus Battle (Mulai di halaman baru setelah Jurus, Kop berulang tiap lembar) -->
        <?php if (!empty($battleRows)): ?>
          <table class="print-doc-table <?= !empty($seniPoolBlocks) ? 'section-page-break' : '' ?>">
            <thead><tr><td><?php $renderKelolaKop(); ?></td></tr></thead>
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
                  <?php foreach ($battleRows as $row):
                    $babakClean = preg_replace('/\s+Pool\s+\d+$/i', '', trim((string)$row->babak));
                    $babakUpper = strtoupper($babakClean);
                    if (strpos($babakUpper, 'PERTIGAPULUHDUA') !== FALSE) $babakDisplay = '1/32 Final';
                    elseif (strpos($babakUpper, 'PERENAMBELAS') !== FALSE) $babakDisplay = '1/16 Final';
                    elseif (strpos($babakUpper, 'PERDELAPAN') !== FALSE) $babakDisplay = '1/8 Final';
                    elseif (strpos($babakUpper, 'PEREMPAT') !== FALSE) $babakDisplay = '1/4 Final';
                    elseif (strpos($babakUpper, 'SEMI FINAL') !== FALSE) $babakDisplay = 'Semi Final';
                    elseif ($babakUpper === 'FINAL') $babakDisplay = 'Final';
                    else $babakDisplay = ucwords(strtolower($babakClean));

                    $parseCorner = function($side, $pid, $rawLabel, $kontDb) use ($row, $feederNoMap) {
                        $raw = trim((string)$rawLabel);
                        if (empty($pid) && stripos($raw, 'Pemenang') !== FALSE) {
                            $prevOrder = max(1, (int)$row->babak_order) - 1;
                            $bpos = (int)$row->bracket_pos;
                            $fPos = ($side === 'biru') ? ($bpos * 2 - 1) : ($bpos * 2);
                            $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . $prevOrder . '_' . $fPos;
                            if ($prevOrder >= 1 && $bpos > 0 && isset($feederNoMap[$fKey])) {
                                return array('top' => 'PEMENANG PARTAI', 'bot' => (string)$feederNoMap[$fKey]);
                            }
                            return array('top' => 'PEMENANG PARTAI', 'bot' => '-');
                        }
                        if (empty($pid) && stripos($raw, 'BYE') !== FALSE) return array('top' => 'BYE', 'bot' => 'BYE');
                        $clean = preg_replace('/^\d+\.\s*/', '', $raw);
                        $nama = $clean; $kont = !empty($kontDb) ? trim((string)$kontDb) : '';
                        if (preg_match('/^(.*)\s+\(([^()]+)\)$/', $clean, $m)) {
                            $nama = trim($m[1]);
                            if ($kont === '') $kont = trim($m[2]);
                        }
                        return array('top' => strtoupper($nama), 'bot' => strtoupper($kont));
                    };
                    $biru  = $parseCorner('biru', $row->sudut_biru_id, $row->sudut_biru_label, $row->biru_kontingen_nama);
                    $merah = $parseCorner('merah', $row->sudut_merah_id, $row->sudut_merah_label, $row->merah_kontingen_nama);
                    $fmtTeam = function($txt) {
                        $p = array_filter(array_map('trim', explode(' / ', (string)$txt)), function($v){ return $v !== ''; });
                        return (count($p) > 1) ? implode('<br>', array_map(function($nm){ return e($nm); }, $p)) : e($txt);
                    };

                    $totalPoolsKat = isset($kat_pool_set[(int)$row->kategori_id]) ? count($kat_pool_set[(int)$row->kategori_id]) : 1;
                    $kParts = array();
                    if (!empty($row->kategori_jenjang)) $kParts[] = '(' . strtoupper(trim((string)$row->kategori_jenjang)) . ')';
                    $kNamaTxt = trim((string)$row->kategori_nama);
                    $kParts[] = strtoupper($kNamaTxt);
                    if (!empty($row->kategori_gender) && stripos($kNamaTxt, $row->kategori_gender) === FALSE) $kParts[] = strtoupper(trim((string)$row->kategori_gender));
                    if ($totalPoolsKat > 1) $kParts[] = 'POOL ' . max(1, (int)$row->pool_no);
                    $katTop = implode(' ', $kParts);

                    $isPrestasiRow = ($row->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$row->kategori_sub) === 'PRESTASI');
                    $katBot = ($row->kategori_jenis === 'SENI') ? (!empty($row->kategori_sub) ? strtoupper(trim((string)$row->kategori_sub)) : 'JURUS BATTLE') : ($isPrestasiRow ? 'PRESTASI' : 'PEMASALAN');
                  ?>
                    <tr class="battle-row-top">
                      <td class="col-partai-no"><?= (int)$row->no_partai ?></td>
                      <td class="col-babak-txt"><?= e($babakDisplay) ?></td>
                      <td style="line-height:1.4;"><?= $fmtTeam($biru['top']) ?></td>
                      <td class="col-kat-top"><?= e($katTop) ?></td>
                      <td style="line-height:1.4;"><?= $fmtTeam($merah['top']) ?></td>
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
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
