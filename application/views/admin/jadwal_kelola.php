<?php
$arenaCount = count($active_gelanggang);
$recArenas  = isset($recommendation['arenas']) ? $recommendation['arenas'] : array();
$recMap     = isset($recommendation['map']) ? $recommendation['map'] : array();
$recAvg     = isset($recommendation['avg_partai']) ? $recommendation['avg_partai'] : 0;
$recDiff    = isset($recommendation['diff_partai']) ? $recommendation['diff_partai'] : 0;
$totalAllPartai  = isset($recommendation['total_partai']) ? (int)$recommendation['total_partai'] : 0;
$totalAllJurus   = isset($recommendation['total_jurus']) ? (int)$recommendation['total_jurus'] : 0;
$totalAllTanding = isset($recommendation['total_tanding']) ? (int)$recommendation['total_tanding'] : 0;
$rumpunList      = isset($rumpun_cfg['rumpuns']) ? $rumpun_cfg['rumpuns'] : array();
$jenjToRmp       = isset($rumpun_cfg['jenjang_to_rumpun']) ? $rumpun_cfg['jenjang_to_rumpun'] : array();
$allJenjangs     = isset($rumpun_cfg['all_jenjangs']) ? $rumpun_cfg['all_jenjangs'] : array();
$isCustomRumpun  = !empty($rumpun_cfg['is_custom']);

$arenaNameMap = array();
foreach ($active_gelanggang as $g) {
    $arenaNameMap[(int)$g->id] = $g->kode . ' (' . $g->nama . ')';
}

$byArena = array();
foreach ($partai as $pt) {
    $gid = (int)$pt->gelanggang_id;
    if ($gid <= 0) continue;
    if (!isset($byArena[$gid])) {
        $byArena[$gid] = array(
            'id'    => $gid,
            'nama'  => $pt->gelanggang_nama ?: ('Gelanggang #' . $gid),
            'kode'  => $pt->gelanggang_kode ?: ('G' . $gid),
            'items' => array(),
        );
    }
    $byArena[$gid]['items'][] = $pt;
}
?>

<style>
.arena-pill-btn {
  display: inline-block;
  padding: 2px 9px;
  font-size: 11.5px;
  font-weight: 600;
  border-radius: 99px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #64748b;
  cursor: pointer;
  transition: all 0.14s ease;
  user-select: none;
}
.arena-pill-btn:hover {
  border-color: #94a3b8;
  background-color: #f8fafc;
  color: #1e293b;
}
.cb-block-arena:checked + .arena-pill-btn {
  background-color: #b91c1c;
  border-color: #991b1b;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(185, 28, 28, 0.28);
}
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
    <h1 class="page-title"><i class="fas fa-cogs text-primary me-2"></i>Master Kelola Jadwal</h1>
    <p class="page-subtitle">Atur jumlah gelanggang, pembagian klasifikasi Jurus &amp; Tanding per gelanggang, penomoran partai, serta rekomendasi pembagian merata.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCustomizeRumpun">
      <i class="fas fa-layer-group me-1"></i> Customize Rumpun
      <?php if ($isCustomRumpun): ?><span class="badge bg-primary ms-1"><?= count($rumpunList) ?></span><?php endif; ?>
    </button>
    <a href="<?= site_url('gelanggang') ?>" class="btn btn-light border btn-sm">
      <i class="fas fa-th-large text-primary me-1"></i> Detail Gelanggang
    </a>
    <?php if ($total_scheduled > 0):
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
    ?>
      <a href="<?= site_url('jadwal/export_pdf?' . $kelolaExpQ) ?>" target="_blank" class="btn btn-light border btn-sm fw-semibold">
        <i class="fas fa-file-pdf text-danger me-1"></i> Export PDF
      </a>
      <a href="<?= site_url('jadwal/export_excel?' . $kelolaExpAllQ) ?>" class="btn btn-light border btn-sm fw-semibold"
         title="Export semua gelanggang ke 1 file Excel (pisah sheet per Jurus, Tanding &amp; Gelanggang)">
        <i class="fas fa-file-excel text-success me-1"></i> Export Excel (Semua G)
      </a>
      <form method="post" action="<?= site_url('jadwal/reset') ?>" class="d-inline"
            onsubmit="return openResetSecurityModal(this, 'Reset pembagian gelanggang untuk semua partai yang tidak dikunci? Masukkan password akun login Anda untuk melanjutkan.', {
              headerClass: 'bg-danger text-white',
              title: 'Konfirmasi Reset Pembagian',
              label: 'Password Akun',
              btnClass: 'btn-danger',
              btnIcon: 'fas fa-trash-alt',
              btnText: 'Verifikasi & Reset Pembagian'
            })">
        <button type="submit" class="btn btn-outline-danger btn-sm">
          <i class="fas fa-trash-alt me-1"></i> Reset Pembagian
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- 1. ATUR JUMLAH GELANGGANG & RINGKASAN TOTAL PARTAI -->
<div class="row g-3 mb-3 no-print">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body py-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0"><i class="fas fa-th-large text-primary me-1"></i> 1. Jumlah Gelanggang Aktif</h6>
          <span class="badge bg-primary-soft"><?= $arenaCount ?> Gelanggang</span>
        </div>
        <form method="post" action="<?= site_url('jadwal/set_gelanggang_count') ?>" class="d-flex align-items-center gap-2">
          <input type="number" name="jumlah_gelanggang" id="inputJumlahGelanggang"
                 value="<?= max(1, $arenaCount) ?>" min="1" max="20"
                 class="form-control form-control-sm" style="max-width:95px;">
          <button type="submit" class="btn btn-primary btn-sm fw-semibold">
            <i class="fas fa-save me-1"></i> Simpan Jumlah
          </button>
          <div class="ms-auto d-none d-sm-flex gap-1">
            <?php foreach (array(2, 3, 4, 6) as $preset): ?>
              <button type="button" class="btn btn-xs btn-light border"
                      onclick="document.getElementById('inputJumlahGelanggang').value=<?= $preset ?>;">
                <?= $preset ?>G
              </button>
            <?php endforeach; ?>
          </div>
        </form>
        <div class="mt-2 small text-muted">
          Gelanggang aktif:
          <?php if (empty($active_gelanggang)): ?>
            <span class="text-danger">Belum ada</span>
          <?php else: ?>
            <?php foreach ($active_gelanggang as $g): ?>
              <span class="badge bg-light text-dark border me-1"><?= e($g->kode) ?></span>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body py-3 d-flex flex-column justify-content-between">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0"><i class="fas fa-chart-bar text-primary me-1"></i> Ringkasan Partai Siap Dijadwalkan</h6>
          <span class="badge <?= $total_scheduled > 0 ? 'bg-emerald-soft' : 'bg-light text-muted border' ?>">
            <?= $total_scheduled ?> / <?= $totalAllPartai ?> Terjadwal
          </span>
        </div>
        <div class="row g-2 text-center">
          <div class="col-4">
            <div class="border rounded-2 py-2 bg-light">
              <div class="small text-muted">Total Partai</div>
              <div class="fs-5 fw-bold text-dark"><?= $totalAllPartai ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="border rounded-2 py-2" style="background:#eef4ff;">
              <div class="small text-primary">Partai Jurus</div>
              <div class="fs-5 fw-bold text-primary"><?= $totalAllJurus ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="border rounded-2 py-2" style="background:#fff1f2;">
              <div class="small text-danger">Partai Tanding</div>
              <div class="fs-5 fw-bold text-danger"><?= $totalAllTanding ?></div>
            </div>
          </div>
        </div>
        <div class="small text-muted mt-2">
          Target rata-rata per gelanggang: <strong><?= $recAvg ?> partai</strong> (untuk <?= max(1, $arenaCount) ?> gelanggang aktif).
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (empty($blocks)): ?>
  <div class="card">
    <div class="card-body text-center py-5 text-muted">
      <i class="fas fa-dice fa-3x mb-3 opacity-25"></i>
      <h6 class="fw-bold text-dark">Belum Ada Partai Hasil Undian</h6>
      <p class="small mb-3">Silakan lakukan Undian terlebih dahulu di halaman Generate Jadwal atau Undian sebelum mengatur pembagian gelanggang.</p>
      <a href="<?= site_url('jadwal') ?>" class="btn btn-sm btn-primary">
        <i class="fas fa-calendar-alt me-1"></i> Buka Generate Jadwal
      </a>
    </div>
  </div>
<?php elseif (empty($active_gelanggang)): ?>
  <div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>Belum ada gelanggang aktif. Atur <strong>Jumlah Gelanggang Aktif</strong> di atas terlebih dahulu.
  </div>
<?php else: ?>

  <!-- 2. REKOMENDASI PEMBAGIAN MERATA -->
  <div class="card mb-3 no-print border-primary">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
      <div>
        <span class="fw-bold text-primary"><i class="fas fa-magic me-1"></i> 4. Rekomendasi Pembagian Partai Merata</span>
        <span class="badge bg-emerald-soft ms-2">Rata-rata: <?= $recAvg ?> partai/gelanggang</span>
        <span class="badge bg-light text-dark border ms-1">Selisih Max–Min: <?= $recDiff ?> partai</span>
      </div>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="applyRecToForm()">
          <i class="fas fa-fill-drip me-1"></i> Isi ke Form Manual
        </button>
        <form method="post" action="<?= site_url('jadwal/apply_recommendation') ?>" class="d-inline"
              onsubmit="return openResetSecurityModal(this, 'Terapkan langsung rekomendasi pembagian merata ke <?= $arenaCount ?> gelanggang? Masukkan password akun Anda untuk melanjutkan.', { title: 'Konfirmasi Pembagian & Penomoran', label: 'Password Akun', btnText: 'Verifikasi & Terapkan', btnIcon: 'fas fa-bolt', headerClass: 'bg-primary text-white', btnClass: 'btn-primary' })">
          <input type="hidden" name="schedule_scheme" value="<?= e($schedule_scheme) ?>">
          <button type="submit" class="btn btn-sm btn-primary fw-semibold">
            <i class="fas fa-bolt me-1"></i> Terapkan Rekomendasi Langsung
          </button>
        </form>
      </div>
    </div>
    <div class="card-body py-3">
      <div class="row g-2">
        <?php foreach ($recArenas as $ra): ?>
          <div class="col-md-6 col-xl-<?= ($arenaCount <= 2) ? '6' : (($arenaCount === 3) ? '4' : '3') ?>">
            <div class="border rounded-2 p-2 h-100 bg-light">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark"><?= e($ra['kode']) ?> &middot; <?= e($ra['nama']) ?></span>
                <span class="badge bg-dark"><?= (int)$ra['total_partai'] ?> Partai</span>
              </div>
              <?php if (!empty($ra['kelompok_usia'])): ?>
                <div class="mb-1">
                  <span class="badge bg-gold-soft" style="font-size:10.5px;"><?= e($ra['kelompok_usia']) ?></span>
                </div>
              <?php endif; ?>
              <div class="d-flex gap-1 mb-2">
                <span class="badge bg-blue-soft">Jurus: <?= (int)$ra['jurus_partai'] ?></span>
                <span class="badge bg-primary-soft">Tanding: <?= (int)$ra['tanding_partai'] ?></span>
              </div>
              <div class="small text-muted" style="font-size:11.5px; line-height:1.45;">
                <?php foreach ($ra['blocks'] as $rb): ?>
                  <div>
                    <i class="fas <?= $rb['kat_group'] === 'SENI' ? 'fa-star text-primary' : 'fa-fist-raised text-danger' ?> me-1" style="font-size:10px;"></i>
                    <?= e($rb['label']) ?> <strong>(<?= (int)$rb['total_partai'] ?>)</strong>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- 3. FORM ATUR PARTAI PER GELANGGANG (G1, G2, ...) & PENOMORAN PARTAI -->
  <form method="post" action="<?= site_url('jadwal/save_distribution') ?>" id="formKelolaDistribusi" class="no-print"
        onsubmit="return openResetSecurityModal(this, 'Simpan perubahan pembagian gelanggang & penomoran partai? Masukkan password akun Anda untuk melanjutkan.', { title: 'Konfirmasi Pembagian & Penomoran', label: 'Password Akun', btnText: 'Verifikasi & Simpan', btnIcon: 'fas fa-save', headerClass: 'bg-primary text-white', btnClass: 'btn-primary' })">
    <div class="card mb-3">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <span class="fw-bold text-dark">
          <i class="fas fa-sliders-h text-primary me-1"></i> 2 &amp; 3. Atur Pembagian per Gelanggang (Jurus &amp; Tanding) &amp; Penomoran Partai
        </span>
        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
          <i class="fas fa-save me-1"></i> Simpan Pembagian &amp; Penomoran
        </button>
      </div>
      <div class="card-body">
        <!-- Live Monitor Beban per Gelanggang (Update otomatis saat dropdown diubah) -->
        <div class="row g-2 mb-3" id="liveArenaCards">
          <?php foreach ($active_gelanggang as $g):
            $gid = (int)$g->id;
            $st  = isset($arena_stats[$gid]) ? $arena_stats[$gid] : array('jurus_partai' => 0, 'tanding_partai' => 0, 'total_partai' => 0, 'min_no' => null, 'max_no' => null);
          ?>
            <div class="col-md-6 col-xl-<?= ($arenaCount <= 2) ? '6' : (($arenaCount === 3) ? '4' : '3') ?>">
              <div class="border rounded-2 p-2 h-100" data-live-arena="<?= $gid ?>">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-bold text-dark"><?= e($g->kode) ?> — <?= e($g->nama) ?></span>
                  <span class="badge bg-dark live-total"><?= (int)$st['total_partai'] ?> Partai</span>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-1 mb-2">
                  <div>
                    <span class="badge bg-blue-soft live-jurus">Jurus: <?= (int)$st['jurus_partai'] ?></span>
                    <span class="badge bg-primary-soft live-tanding">Tanding: <?= (int)$st['tanding_partai'] ?></span>
                  </div>
                  <div class="input-group input-group-sm per-arena-start-wrap" style="width:115px;" title="Nomor partai mulai khusus gelanggang ini">
                    <span class="input-group-text py-0 px-1" style="font-size:10.5px;">No#</span>
                    <input type="number" name="arena_start_no[<?= $gid ?>]"
                           value="<?= $st['min_no'] ? (int)$st['min_no'] : 1 ?>" min="1"
                           class="form-control form-control-sm py-0 px-1 text-center" style="font-size:11.5px;">
                  </div>
                </div>
                <div class="progress" style="height:6px;">
                  <div class="progress-bar bg-primary live-bar" role="progressbar" style="width:0%"></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Live Sub Total Partai Terpilih -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 mb-3 rounded-2 border"
             style="background:#f8fafc;" id="liveSubtotalBar" data-grand-total="<?= (int)$totalAllPartai ?>">
          <div class="small fw-bold text-dark">
            <i class="fas fa-calculator text-primary me-1"></i> Sub Total Terpilih:
            <span class="badge bg-dark ms-1" id="subTotalAll">0 Partai</span>
            <span class="badge bg-blue-soft ms-1" id="subTotalJurus">Jurus: 0</span>
            <span class="badge bg-primary-soft ms-1" id="subTotalTanding">Tanding: 0</span>
          </div>
          <div class="small text-muted">
            Dari total <strong><?= (int)$totalAllPartai ?></strong> partai &middot;
            Sisa belum dibagi: <strong class="text-danger" id="subTotalSisa"><?= (int)$totalAllPartai ?></strong> partai
          </div>
        </div>

        <!-- Pengaturan Konfigurasi Penomoran Partai -->
        <?php
          $curNumbering    = !empty($kelola_opts['numbering']) ? $kelola_opts['numbering'] : 'per_gelanggang';
          $curKatNumbering = !empty($kelola_opts['kat_numbering']) ? $kelola_opts['kat_numbering'] : 'lanjut';
          $curStartNo      = !empty($kelola_opts['start_no']) ? (int)$kelola_opts['start_no'] : 1;
        ?>
        <input type="hidden" name="schedule_scheme" value="<?= e($schedule_scheme) ?>">
        <input type="hidden" name="hari" value="1">
        <input type="hidden" name="sesi" value="Pagi">
        <div class="row g-2 mb-3 p-2 bg-light border rounded-2 align-items-end">
          <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Mode Penomoran Antar Gelanggang</label>
            <select name="numbering" id="selectNumbering" class="form-select form-select-sm" onchange="toggleStartNoInputs()">
              <option value="per_gelanggang" <?= ($curNumbering === 'per_gelanggang') ? 'selected' : '' ?>>Per Gelanggang (G1: 1.., G2: 1.. / custom)</option>
              <option value="global" <?= ($curNumbering === 'global') ? 'selected' : '' ?>>Global Berlanjut (G1: 1..N, G2: N+1..)</option>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Penomoran Jurus &amp; Tanding</label>
            <select name="kat_numbering" id="selectKatNumbering" class="form-select form-select-sm">
              <option value="lanjut" <?= ($curKatNumbering === 'lanjut') ? 'selected' : '' ?>>Berlanjut (Jurus → Tanding, misal Jurus 1–20, Tanding 21..)</option>
              <option value="reset_awal" <?= ($curKatNumbering === 'reset_awal') ? 'selected' : '' ?>>Mulai dari Awal (Jurus: 1.., Tanding: 1..)</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small text-muted mb-1">No. Mulai Default</label>
            <input type="number" name="start_no" value="<?= $curStartNo ?>" min="1" class="form-control form-control-sm">
          </div>
        </div>

        <!-- Filter Instan Klasifikasi (tanpa menghilangkan centang di baris lain) -->
        <div class="row g-2 mb-2 align-items-end">
          <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Filter Kategori</label>
            <select id="fltBlockKat" class="form-select form-select-sm" onchange="filterBlockRows()">
              <option value="">Semua Kategori</option>
              <option value="SENI">Jurus</option>
              <option value="TANDING">Tanding</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Filter Level</label>
            <select id="fltBlockLvl" class="form-select form-select-sm" onchange="filterBlockRows()">
              <option value="">Semua Level</option>
              <option value="PRESTASI">Prestasi</option>
              <option value="PEMULA">Pemasalan</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label small text-muted mb-0">Rumpun</label>
              <a href="javascript:void(0)" class="small text-primary text-decoration-none" style="font-size:10.5px;"
                 data-bs-toggle="modal" data-bs-target="#modalCustomizeRumpun">
                <i class="fas fa-edit"></i> Atur
              </a>
            </div>
            <select id="fltBlockRumpun" class="form-select form-select-sm" onchange="filterBlockRows()">
              <option value="">Semua Rumpun</option>
              <?php foreach ($rumpunList as $rmp): ?>
                <option value="<?= e($rmp['id']) ?>"><?= e($rmp['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Status Bagi</label>
            <select id="fltBlockStatus" class="form-select form-select-sm" onchange="filterBlockRows()">
              <option value="">Semua Status</option>
              <option value="UNASSIGNED">Belum Dibagi</option>
              <option value="ASSIGNED">Sudah Dibagi</option>
              <option value="MULTI">Dibagi &gt;1 Gelanggang</option>
            </select>
          </div>
          <div class="col-8 col-md-3">
            <label class="form-label small text-muted mb-1">Cari Jenjang</label>
            <input type="text" id="fltBlockSearch" class="form-control form-control-sm"
                   placeholder="Ketik jenjang (mis. usia dini, remaja)..." oninput="filterBlockRows()">
          </div>
          <div class="col-4 col-md-1 d-grid">
            <button type="button" class="btn btn-sm btn-light border" onclick="resetBlockFilter()" title="Reset Filter Klasifikasi">
              <i class="fas fa-undo"></i>
            </button>
          </div>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small text-muted">
          <span id="fltBlockCountInfo">Menampilkan <?= count($blocks) ?> dari <?= count($blocks) ?> klasifikasi</span>
          <div class="d-flex flex-wrap align-items-center gap-1">
            <span>Terapkan ke baris tampil:</span>
            <?php foreach ($active_gelanggang as $g): ?>
              <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px;"
                      onclick="bulkToggleVisibleArena(<?= (int)$g->id ?>)" title="Toggle <?= e($g->kode) ?> pada semua baris yang tampil">
                + <?= e($g->kode) ?>
              </button>
            <?php endforeach; ?>
            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:11px;"
                    onclick="bulkClearVisibleArena()" title="Kosongkan gelanggang pada semua baris yang tampil">
              Kosongkan
            </button>
          </div>
        </div>

        <!-- Tabel Penempatan Klasifikasi -> Gelanggang -->
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width:95px;">Kategori</th>
                <th style="width:115px;">Level</th>
                <th>Jenjang</th>
                <th class="text-center" style="width:105px;">Jml Partai</th>
                <th class="text-center" style="width:120px;">Rekomendasi</th>
                <th style="min-width:240px;">Main di Gelanggang <span class="text-muted fw-normal small">(bisa pilih lebih dari 1)</span></th>
              </tr>
            </thead>
            <tbody>
              <?php
                $savedAssignQuotas = (isset($kelola_opts['assign_quota']) && is_array($kelola_opts['assign_quota'])) ? $kelola_opts['assign_quota'] : array();
              ?>
              <?php foreach ($blocks as $blk):
                $bKey    = $blk['key'];
                $bHash   = md5($bKey);
                $curGids = isset($blk['current_gelanggang_ids']) ? $blk['current_gelanggang_ids'] : array();
                $recGid  = isset($recMap[$bKey]) ? (int)$recMap[$bKey] : 0;
                $jUp     = strtoupper(trim((string)$blk['jenjang']));
                $blkRmpId = isset($jenjToRmp[$jUp]) ? $jenjToRmp[$jUp]['id'] : 'OTHER';
                $rowQuotas = isset($savedAssignQuotas[$bKey]) ? $savedAssignQuotas[$bKey] : (isset($savedAssignQuotas[$bHash]) ? $savedAssignQuotas[$bHash] : array());
              ?>
                <tr class="block-assign-row"
                    data-block-key="<?= e($bKey) ?>"
                    data-block-hash="<?= e($bHash) ?>"
                    data-saved-quotas='<?= e(json_encode($rowQuotas)) ?>'
                    data-kat-group="<?= e($blk['kat_group']) ?>"
                    data-level="<?= e($blk['level']) ?>"
                    data-rumpun="<?= e($blkRmpId) ?>"
                    data-jenjang="<?= e(strtolower($blk['jenjang'])) ?>"
                    data-partai="<?= (int)$blk['total_partai'] ?>"
                    data-rec-gid="<?= $recGid ?>">
                  <td>
                    <span class="badge <?= $blk['kat_group'] === 'SENI' ? 'bg-blue-soft' : 'bg-primary-soft' ?>">
                      <?= $blk['kat_group'] === 'SENI' ? 'JURUS' : 'TANDING' ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge <?= $blk['level'] === 'PRESTASI' ? 'bg-gold-soft' : 'bg-emerald-soft' ?>">
                      <?= $blk['level'] === 'PRESTASI' ? 'PRESTASI' : 'PEMASALAN' ?>
                    </span>
                  </td>
                  <td class="fw-semibold small"><?= e($blk['jenjang']) ?></td>
                  <td class="text-center fw-bold"><?= (int)$blk['total_partai'] ?></td>
                  <td class="text-center small">
                    <?php if ($recGid && isset($arenaNameMap[$recGid])): ?>
                      <span class="badge bg-light text-primary border"><?= e($arenaNameMap[$recGid]) ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                      <?php foreach ($active_gelanggang as $g):
                        $gid = (int)$g->id;
                        $isChecked = in_array($gid, $curGids, TRUE);
                        $cbId = 'cb_' . md5($bKey . '_' . $gid);
                      ?>
                        <input type="checkbox"
                               class="btn-check cb-block-arena"
                               id="<?= $cbId ?>"
                               name="assign[<?= md5($bKey) ?>][]"
                               value="<?= $gid ?>"
                               <?= $isChecked ? 'checked' : '' ?>
                               onchange="recalcLiveArenas()">
                        <label class="arena-pill-btn" for="<?= $cbId ?>">
                          <?= e($g->kode) ?>
                        </label>
                      <?php endforeach; ?>
                      <span class="small text-muted ms-1 row-split-info" style="font-size:10.5px;"></span>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
        <span class="small text-muted">
          <i class="fas fa-info-circle text-primary me-1"></i>
          Ubah pilihan gelanggang di atas lalu klik <strong>Simpan Pembagian &amp; Penomoran</strong> untuk menerapkan nomor partai.
        </span>
        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
          <i class="fas fa-save me-1"></i> Simpan Pembagian &amp; Penomoran
        </button>
      </div>
    </div>
  </form>

  <!-- 4. FILTER RUMPUN & DETAIL GELANGGANG 1 - N (KLIK GELANGGANG UNTUK LIHAT JADWALNYA) -->
  <?php if ($total_scheduled > 0):
    $buildKelolaUrl = function($gidVal, $rmpVal, $katVal) {
        $q = array();
        if ($gidVal) $q['gelanggang_id'] = (int)$gidVal;
        if ($rmpVal !== '') $q['rumpun'] = $rmpVal;
        if ($katVal !== '') $q['kat'] = $katVal;
        return site_url('jadwal/kelola' . (!empty($q) ? '?' . http_build_query($q) : '')) . '#hasilPlotGelanggang';
    };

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
    <div id="hasilPlotGelanggang" class="card mb-3 no-print">
      <div class="card-body py-3">
        <!-- Baris 1: Filter Rumpun & Kategori -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-bold text-dark"><i class="fas fa-filter text-primary me-1"></i> Rumpun:</span>
            <div class="btn-group btn-group-sm flex-wrap" role="group">
              <a href="<?= $buildKelolaUrl($gelanggang_id, '', $kat_filter) ?>"
                 class="btn <?= ($rumpun_filter === '') ? 'btn-primary' : 'btn-light border' ?>">Semua Rumpun</a>
              <?php foreach ($rumpunList as $rmp): ?>
                <a href="<?= $buildKelolaUrl($gelanggang_id, $rmp['id'], $kat_filter) ?>"
                   class="btn <?= ($rumpun_filter === $rmp['id']) ? 'btn-primary' : 'btn-light border' ?>"><?= e($rmp['nama']) ?></a>
              <?php endforeach; ?>
            </div>
            <div class="btn-group btn-group-sm ms-1" role="group">
              <a href="<?= $buildKelolaUrl($gelanggang_id, $rumpun_filter, '') ?>"
                 class="btn <?= ($kat_filter === '') ? 'btn-dark' : 'btn-light border' ?>">Semua</a>
              <a href="<?= $buildKelolaUrl($gelanggang_id, $rumpun_filter, 'SENI') ?>"
                 class="btn <?= ($kat_filter === 'SENI') ? 'btn-dark' : 'btn-light border' ?>">Jurus</a>
              <a href="<?= $buildKelolaUrl($gelanggang_id, $rumpun_filter, 'TANDING') ?>"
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
            $returnUrl = 'jadwal/kelola' . (!empty($retQ) ? '?' . http_build_query($retQ) : '');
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

        <!-- Baris 2: Kartu Detail Gelanggang 1 - N (Klik untuk lihat jadwalnya) -->
        <div class="row g-2">
          <?php foreach ($active_gelanggang as $g):
            $gid = (int)$g->id;
            $st  = isset($arena_stats[$gid]) ? $arena_stats[$gid] : array('total_partai'=>0,'jurus_partai'=>0,'tanding_partai'=>0,'rumpun_names'=>array(),'min_no'=>null,'max_no'=>null);
            $isSel = ($gelanggang_id === $gid);
            $rmpNames = !empty($st['rumpun_names']) ? array_keys($st['rumpun_names']) : array();
            $rmpLbl = !empty($rmpNames) ? implode(' & ', $rmpNames) : 'Kosong';
          ?>
            <div class="col-6 col-md-4 col-xl-<?= ($arenaCount <= 2) ? '6' : (($arenaCount === 3) ? '4' : '3') ?>">
              <a href="<?= $buildKelolaUrl($gid, $rumpun_filter, $kat_filter) ?>"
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

    <!-- DATA JADWAL GELANGGANG YANG DIKLIK -->
    <?php
      $selectedArena = null;
      foreach ($active_gelanggang as $g) {
          if ((int)$g->id === (int)$gelanggang_id) {
              $selectedArena = $g;
              break;
          }
      }
      if ($selectedArena):
        $dualJurusMap = isset($dual_jurus_map) ? $dual_jurus_map : detect_dual_jurus_jenjang($partai);
        // Kelompokkan partai per Rumpun agar masing-masing Rumpun tampil sebagai jadwal berdiri sendiri (PARTAI 1 - AKHIR)
        $rumpunGroups = array();
        $rumpunNameLookup = array();
        foreach ($rumpunList as $rmp) {
            $rumpunNameLookup[$rmp['id']] = $rmp['nama'];
        }
        $rumpunOrder = array_keys($rumpunNameLookup);
        $rumpunOrder[] = 'OTHER';
        $partaiByRumpun = array();
        foreach ($partai as $pt) {
            $jKey  = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
            $rmpId = isset($jenjToRmp[$jKey]) ? $jenjToRmp[$jKey]['id'] : 'OTHER';
            if (!isset($partaiByRumpun[$rmpId])) $partaiByRumpun[$rmpId] = array();
            $partaiByRumpun[$rmpId][] = $pt;
        }
        foreach ($rumpunOrder as $rmpId) {
            if (empty($partaiByRumpun[$rmpId])) continue;
            $rumpunGroups[] = array(
                'id'    => $rmpId,
                'nama'  => isset($rumpunNameLookup[$rmpId]) ? $rumpunNameLookup[$rmpId] : 'Lainnya',
                'items' => $partaiByRumpun[$rmpId],
            );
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
        foreach ($rumpunGroups as $rmpGrp):
          $seniPoolBlocks = array();
          $battleRows     = array();
          $feederNoMap    = array();

          foreach ($rmpGrp['items'] as $pt) {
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

          $arenaBadgeTxt = strtoupper($selectedArena->nama);
          if ($rmpGrp['nama'] !== '') {
              $arenaBadgeTxt .= ' · ' . strtoupper($rmpGrp['nama']);
          }
          $renderKelolaKop = function() use ($logoLeft, $logoRight, $kopEyebrow, $eventNamaHtml, $eventSub, $arenaBadgeTxt) {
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
              <div class="jadwal-kop-arena-badge"><?= e($arenaBadgeTxt) ?></div>
            </div>
          </div>
      <?php
          };
      ?>
        <div class="kelola-sheet mb-4">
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
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

<?php endif; ?>

<script>
function recalcLiveArenas() {
  var totals = {};
  var arenaCodes = {};
  var maxVal = 1;
  document.querySelectorAll('[data-live-arena]').forEach(function(card) {
    var gid = card.getAttribute('data-live-arena');
    totals[gid] = { total: 0, jurus: 0, tanding: 0 };
    var titleEl = card.querySelector('.fw-bold');
    arenaCodes[gid] = titleEl ? titleEl.textContent.split('—')[0].trim() : ('G' + gid);
  });

  var multiRows = [];

  // Pass 1: Hitung dulu blok yang hanya masuk 1 gelanggang
  document.querySelectorAll('.block-assign-row').forEach(function(row) {
    var p = parseInt(row.getAttribute('data-partai') || '0', 10);
    var kg = row.getAttribute('data-kat-group');
    var checked = row.querySelectorAll('.cb-block-arena:checked');
    var infoEl = row.querySelector('.row-split-info');
    if (checked.length === 0) {
      if (infoEl) { infoEl.textContent = ''; infoEl.removeAttribute('data-gids-key'); }
      return;
    }
    if (checked.length === 1) {
      if (infoEl) { infoEl.textContent = ''; infoEl.removeAttribute('data-gids-key'); }
      var gid = checked[0].value;
      if (totals[gid]) {
        totals[gid].total += p;
        if (kg === 'SENI') totals[gid].jurus += p;
        else totals[gid].tanding += p;
      }
    } else {
      var gids = [];
      checked.forEach(function(cb) { gids.push(cb.value); });
      multiRows.push({ row: row, p: p, kg: kg, gids: gids, infoEl: infoEl });
    }
  });

  // Pass 2: Untuk blok yang masuk >1 gelanggang, dukung kuota custom berurutan (misal G1: 40, G2: 10)
  // atau default berimbang (water-filling) lalu tampilkan input kuota yang bisa diubah langsung
  multiRows.forEach(function(item) {
    var bHash = item.row.getAttribute('data-block-hash') || '';
    var savedQ = {};
    try { savedQ = JSON.parse(item.row.getAttribute('data-saved-quotas') || '{}') || {}; } catch(e) { savedQ = {}; }

    // Cek apakah sudah ada input kuota aktif yang memang diubah manual / dikunci oleh user untuk kombinasi gelanggang yang sama
    var existingInputs = item.infoEl ? item.infoEl.querySelectorAll('.input-split-quota') : [];
    var existingKey = item.infoEl ? (item.infoEl.getAttribute('data-gids-key') || '') : '';
    var isCustomEdited = item.infoEl ? (item.infoEl.getAttribute('data-custom-edited') === '1') : false;
    var curKey = item.gids.join(',');
    var alloc = {};
    var usedCustom = false;
    var hasPartialLock = false;

    if (existingKey === curKey && existingInputs.length === item.gids.length) {
      var lockedMap = {};
      var lockedSum = 0;
      var unlockedGids = [];
      existingInputs.forEach(function(inp) {
        var g = inp.getAttribute('data-gid');
        var v = Math.max(0, parseInt(inp.value || '0', 10) || 0);
        if (inp.getAttribute('data-locked') === '1') {
          lockedMap[g] = v;
          lockedSum += v;
        } else {
          unlockedGids.push(g);
        }
      });

      if (Object.keys(lockedMap).length > 0) {
        if (unlockedGids.length === 0) {
          // Semua gelanggang pada baris ini dikunci
          item.gids.forEach(function(g) { alloc[g] = lockedMap[g]; });
          usedCustom = true;
        } else {
          // Sebagian dikunci: pertahankan yang dikunci, bagi sisa partai ke gelanggang yang tidak dikunci
          hasPartialLock = true;
          item.gids.forEach(function(g) {
            alloc[g] = (typeof lockedMap[g] !== 'undefined') ? lockedMap[g] : 0;
          });
          var remP = Math.max(0, item.p - lockedSum);
          var simUnlocked = {};
          unlockedGids.forEach(function(g) { simUnlocked[g] = totals[g] ? totals[g].total : 0; });
          for (var uIdx = 0; uIdx < remP; uIdx++) {
            var bestUg = unlockedGids[0];
            var bestULoad = simUnlocked[bestUg];
            for (var uk = 1; uk < unlockedGids.length; uk++) {
              var cug = unlockedGids[uk];
              if (simUnlocked[cug] < bestULoad) {
                bestULoad = simUnlocked[cug];
                bestUg = cug;
              }
            }
            alloc[bestUg]++;
            simUnlocked[bestUg]++;
          }
          usedCustom = true;
        }
      } else if (isCustomEdited) {
        var sumEx = 0;
        existingInputs.forEach(function(inp) {
          var g = inp.getAttribute('data-gid');
          var v = Math.max(0, parseInt(inp.value || '0', 10) || 0);
          alloc[g] = v;
          sumEx += v;
        });
        if (sumEx > 0) usedCustom = true;
      }
    } else if (existingKey === '' && Object.keys(savedQ).length === item.gids.length) {
      var allMatch = item.gids.every(function(g) { return typeof savedQ[g] !== 'undefined'; });
      if (allMatch) {
        var sumSv = 0;
        item.gids.forEach(function(g) {
          var v = Math.max(0, parseInt(savedQ[g], 10) || 0);
          alloc[g] = v;
          sumSv += v;
        });
        if (sumSv > 0 && sumSv === item.p) usedCustom = true;
      }
    }

    if (!usedCustom) {
      item.gids.forEach(function(g) { alloc[g] = 0; });
      var simTotals = {};
      item.gids.forEach(function(g) { simTotals[g] = totals[g] ? totals[g].total : 0; });
      for (var i = 0; i < item.p; i++) {
        var bestG = item.gids[0];
        var bestLoad = simTotals[bestG];
        for (var k = 1; k < item.gids.length; k++) {
          var cg = item.gids[k];
          if (simTotals[cg] < bestLoad) {
            bestLoad = simTotals[cg];
            bestG = cg;
          }
        }
        alloc[bestG]++;
        simTotals[bestG]++;
      }
    }

    item.gids.forEach(function(g) {
      var cnt = alloc[g] || 0;
      if (totals[g]) {
        totals[g].total += cnt;
        if (item.kg === 'SENI') totals[g].jurus += cnt;
        else totals[g].tanding += cnt;
      }
    });

    if (item.infoEl) {
      if (existingKey !== curKey || existingInputs.length !== item.gids.length) {
        item.infoEl.setAttribute('data-gids-key', curKey);
        if (usedCustom) {
          item.infoEl.setAttribute('data-custom-edited', '1');
        } else {
          item.infoEl.removeAttribute('data-custom-edited');
        }
        var html = '<span class="d-inline-flex flex-wrap align-items-center gap-1 ms-1">';
        item.gids.forEach(function(g, gIdx) {
          html += '<span class="split-quota-pill d-inline-flex align-items-center border rounded px-1 bg-light" style="font-size:10.5px;" title="Jumlah partai berurutan untuk ' + arenaCodes[g] + '">'
            + '<span class="fw-bold text-dark me-1">' + arenaCodes[g] + ':</span>'
            + '<input type="number" min="0" max="' + item.p + '" '
            + 'name="assign_quota[' + bHash + '][' + g + ']" '
            + 'value="' + (alloc[g] || 0) + '" '
            + 'data-gid="' + g + '" data-gidx="' + gIdx + '" data-locked="0" '
            + 'class="input-split-quota border-0 bg-transparent text-center fw-bold text-primary" '
            + 'style="width:36px;font-size:11px;outline:none;" '
            + 'oninput="onSplitQuotaChange(this)">'
            + '<button type="button" class="btn-lock-quota btn btn-link p-0 ms-1 text-muted" '
            + 'onclick="toggleQuotaLock(this)" title="Kunci kuota ' + arenaCodes[g] + ' agar tidak berubah otomatis" '
            + 'style="font-size:10px;line-height:1;text-decoration:none;">'
            + '<i class="fas fa-unlock"></i></button>'
            + '</span>';
        });
        html += '</span>';
        item.infoEl.innerHTML = html;
      } else if (!usedCustom || hasPartialLock) {
        existingInputs.forEach(function(inp) {
          if (inp.getAttribute('data-locked') === '1') return;
          var g = inp.getAttribute('data-gid');
          inp.value = alloc[g] || 0;
        });
      }
    }
  });

  document.querySelectorAll('[data-live-arena]').forEach(function(card) {
    var gid = card.getAttribute('data-live-arena');
    if (totals[gid] && totals[gid].total > maxVal) maxVal = totals[gid].total;
  });
  var sumAll = 0, sumJurus = 0, sumTanding = 0;
  document.querySelectorAll('[data-live-arena]').forEach(function(card) {
    var gid = card.getAttribute('data-live-arena');
    var t = totals[gid] || { total: 0, jurus: 0, tanding: 0 };
    sumAll += t.total;
    sumJurus += t.jurus;
    sumTanding += t.tanding;
    card.querySelector('.live-total').textContent = t.total + ' Partai';
    card.querySelector('.live-jurus').textContent = 'Jurus: ' + t.jurus;
    card.querySelector('.live-tanding').textContent = 'Tanding: ' + t.tanding;
    var pct = Math.round((t.total / maxVal) * 100);
    card.querySelector('.live-bar').style.width = pct + '%';
  });

  var subBar = document.getElementById('liveSubtotalBar');
  if (subBar) {
    var grandTotal = parseInt(subBar.getAttribute('data-grand-total') || '0', 10);
    var sisa = Math.max(0, grandTotal - sumAll);
    var elAll = document.getElementById('subTotalAll');
    var elJ   = document.getElementById('subTotalJurus');
    var elT   = document.getElementById('subTotalTanding');
    var elS   = document.getElementById('subTotalSisa');
    if (elAll) elAll.textContent = sumAll + ' Partai';
    if (elJ)   elJ.textContent   = 'Jurus: ' + sumJurus;
    if (elT)   elT.textContent   = 'Tanding: ' + sumTanding;
    if (elS) {
      elS.textContent = sisa;
      elS.className = (sisa === 0) ? 'text-success' : 'text-danger';
    }
  }
}

function toggleQuotaLock(btnEl) {
  var pill = btnEl.closest('.split-quota-pill');
  if (!pill) return;
  var inp = pill.querySelector('.input-split-quota');
  var icon = btnEl.querySelector('i');
  if (!inp) return;
  var isLocked = (inp.getAttribute('data-locked') === '1');
  if (isLocked) {
    inp.setAttribute('data-locked', '0');
    inp.readOnly = false;
    pill.classList.remove('border-danger', 'bg-danger', 'bg-opacity-10');
    pill.classList.add('bg-light');
    btnEl.classList.remove('text-danger');
    btnEl.classList.add('text-muted');
    btnEl.title = 'Kunci kuota agar tidak berubah otomatis';
    if (icon) icon.className = 'fas fa-unlock';
    recalcLiveArenas();
  } else {
    inp.setAttribute('data-locked', '1');
    inp.readOnly = true;
    pill.classList.remove('bg-light');
    pill.classList.add('border-danger', 'bg-danger', 'bg-opacity-10');
    btnEl.classList.remove('text-muted');
    btnEl.classList.add('text-danger');
    btnEl.title = 'Kuota dikunci — klik untuk membuka kunci';
    if (icon) icon.className = 'fas fa-lock';
  }
}

function onSplitQuotaChange(inputEl) {
  if (inputEl.getAttribute('data-locked') === '1') return;
  var row = inputEl.closest('.block-assign-row');
  if (!row) return;
  var infoEl = row.querySelector('.row-split-info');
  if (infoEl) infoEl.setAttribute('data-custom-edited', '1');
  var totalP = parseInt(row.getAttribute('data-partai') || '0', 10);
  var inputs = Array.prototype.slice.call(row.querySelectorAll('.input-split-quota'));
  if (inputs.length >= 2) {
    var changedIdx = inputs.indexOf(inputEl);
    var sumLocked = 0;
    inputs.forEach(function(inp, i) {
      if (i !== changedIdx && inp.getAttribute('data-locked') === '1') {
        sumLocked += Math.max(0, parseInt(inp.value || '0', 10) || 0);
      }
    });
    var maxAllowed = Math.max(0, totalP - sumLocked);
    var val = Math.max(0, Math.min(maxAllowed, parseInt(inputEl.value || '0', 10) || 0));
    inputEl.value = val;

    // Cari gelanggang lain yang TIDAK dikunci untuk menyerap selisihnya (utamakan yang paling kanan)
    var targetAdjIdx = -1;
    for (var j = inputs.length - 1; j >= 0; j--) {
      if (j !== changedIdx && inputs[j].getAttribute('data-locked') !== '1') {
        targetAdjIdx = j;
        break;
      }
    }
    if (targetAdjIdx !== -1) {
      var sumOther = 0;
      inputs.forEach(function(inp, i) {
        if (i !== targetAdjIdx) sumOther += Math.max(0, parseInt(inp.value || '0', 10) || 0);
      });
      inputs[targetAdjIdx].value = Math.max(0, totalP - sumOther);
    }
  }
  recalcLiveArenas();
}

function applyRecToForm() {
  document.querySelectorAll('.block-assign-row').forEach(function(row) {
    var recGid = row.getAttribute('data-rec-gid');
    row.querySelectorAll('.cb-block-arena').forEach(function(cb) {
      cb.checked = (recGid && recGid !== '0' && cb.value === recGid);
    });
  });
  recalcLiveArenas();
}

function toggleStartNoInputs() {
  var mode = document.getElementById('selectNumbering') ? document.getElementById('selectNumbering').value : 'per_gelanggang';
  document.querySelectorAll('.per-arena-start-wrap').forEach(function(el) {
    el.style.display = (mode === 'per_gelanggang') ? 'flex' : 'none';
  });
}

function filterBlockRows() {
  var fKat    = (document.getElementById('fltBlockKat') ? document.getElementById('fltBlockKat').value : '');
  var fLvl    = (document.getElementById('fltBlockLvl') ? document.getElementById('fltBlockLvl').value : '');
  var fRumpun = (document.getElementById('fltBlockRumpun') ? document.getElementById('fltBlockRumpun').value : '');
  var fStatus = (document.getElementById('fltBlockStatus') ? document.getElementById('fltBlockStatus').value : '');
  var fSearch = (document.getElementById('fltBlockSearch') ? document.getElementById('fltBlockSearch').value.trim().toLowerCase() : '');

  var rows = document.querySelectorAll('.block-assign-row');
  var shown = 0;
  rows.forEach(function(row) {
    var kg   = row.getAttribute('data-kat-group') || '';
    var lvl  = row.getAttribute('data-level') || '';
    var rmp  = row.getAttribute('data-rumpun') || '';
    var jenj = row.getAttribute('data-jenjang') || '';
    var cnt  = row.querySelectorAll('.cb-block-arena:checked').length;

    var ok = true;
    if (fKat && kg !== fKat) ok = false;
    if (fLvl && lvl !== fLvl) ok = false;
    if (fRumpun && rmp !== fRumpun) ok = false;
    if (fStatus === 'UNASSIGNED' && cnt !== 0) ok = false;
    if (fStatus === 'ASSIGNED' && cnt === 0) ok = false;
    if (fStatus === 'MULTI' && cnt <= 1) ok = false;
    if (fSearch && jenj.indexOf(fSearch) === -1) ok = false;

    row.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  var info = document.getElementById('fltBlockCountInfo');
  if (info) {
    info.textContent = 'Menampilkan ' + shown + ' dari ' + rows.length + ' klasifikasi';
  }
}

function resetBlockFilter() {
  ['fltBlockKat', 'fltBlockLvl', 'fltBlockRumpun', 'fltBlockStatus', 'fltBlockSearch'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.value = '';
  });
  filterBlockRows();
}

function bulkToggleVisibleArena(gid) {
  var gidStr = String(gid);
  document.querySelectorAll('.block-assign-row').forEach(function(row) {
    if (row.style.display === 'none') return;
    var cb = row.querySelector('.cb-block-arena[value="' + gidStr + '"]');
    if (cb) cb.checked = true;
  });
  recalcLiveArenas();
}

function bulkClearVisibleArena() {
  document.querySelectorAll('.block-assign-row').forEach(function(row) {
    if (row.style.display === 'none') return;
    row.querySelectorAll('.cb-block-arena').forEach(function(cb) { cb.checked = false; });
  });
  recalcLiveArenas();
}

document.addEventListener('DOMContentLoaded', function() {
  recalcLiveArenas();
  toggleStartNoInputs();
  filterBlockRows();
});

// ================= CUSTOMIZE RUMPUN MODAL =================
var ALL_JENJANGS = <?= json_encode(array_values($allJenjangs)) ?>;
var rumpunRowSeq = <?= count($rumpunList) + 1 ?>;

function addRumpunCard() {
  var idx = rumpunRowSeq++;
  var container = document.getElementById('rumpunEditorList');
  if (!container) return;
  var div = document.createElement('div');
  div.className = 'border rounded-2 p-3 mb-2 bg-light rumpun-editor-item';
  var pillsHtml = '';
  ALL_JENJANGS.forEach(function(jn, jIdx) {
    var cid = 'rmp_cb_' + idx + '_' + jIdx;
    var safeVal = jn.replace(/"/g, '&quot;');
    pillsHtml += '<input type="checkbox" class="btn-check cb-block-arena cb-rumpun-jenjang" id="' + cid + '" name="rumpun_jenjang[' + idx + '][]" value="' + safeVal + '" data-jenjang-key="' + safeVal.toUpperCase() + '" onchange="enforceUniqueJenjang(this)">'
      + '<label class="arena-pill-btn" for="' + cid + '">' + safeVal + '</label> ';
  });
  div.innerHTML = '<div class="d-flex align-items-center gap-2 mb-2">'
    + '<input type="text" name="rumpun_nama[' + idx + ']" class="form-control form-control-sm fw-bold" placeholder="Nama Rumpun (mis. Usia Dini, Pra Remaja, Hari 1...)" required>'
    + '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRumpunCard(this)" title="Hapus Rumpun"><i class="fas fa-trash"></i></button>'
    + '</div>'
    + '<div class="small text-muted mb-1">Pilih jenjang yang masuk rumpun ini:</div>'
    + '<div class="d-flex flex-wrap gap-1 mb-2">' + (pillsHtml || '<span class="small text-muted">Belum ada jenjang.</span>') + '</div>'
    + '<div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">'
    + '<span class="small fw-semibold text-dark">Urutan Jenjang:</span>'
    + '<select name="rumpun_urutan[' + idx + ']" class="form-select form-select-sm" style="max-width:360px;">'
    + '<option value="pisah_jenjang">Pisah per Jenjang (Skema Sekarang)</option>'
    + '<option value="gabung_babak">Gabung per Babak (mis. 1/4 Remaja → 1/4 Dewasa → SF → Final)</option>'
    + '</select>'
    + '</div>';
  container.appendChild(div);
}

function removeRumpunCard(btn) {
  var items = document.querySelectorAll('.rumpun-editor-item');
  if (items.length <= 1) {
    alert('Minimal harus ada 1 rumpun.');
    return;
  }
  var card = btn.closest('.rumpun-editor-item');
  if (card) card.remove();
}

function enforceUniqueJenjang(cb) {
  if (!cb.checked) return;
  var jKey = cb.getAttribute('data-jenjang-key');
  document.querySelectorAll('.cb-rumpun-jenjang').forEach(function(other) {
    if (other !== cb && other.getAttribute('data-jenjang-key') === jKey) {
      other.checked = false;
    }
  });
}
</script>

<!-- Modal Customize Rumpun -->
<div class="modal fade no-print" id="modalCustomizeRumpun" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" action="<?= site_url('jadwal/save_rumpun') ?>">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">
            <i class="fas fa-layer-group text-primary me-2"></i>Customize Rumpun Klasifikasi
          </h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted mb-3">
            Tentukan kelompok <strong>Rumpun</strong> beserta jenjang di dalamnya (misal: <em>Usia Dini</em>, <em>Pra Remaja</em>, <em>Remaja – Dewasa</em>, atau per hari).
            Rumpun ini menjadi dasar otomatis untuk <strong>Filter Rumpun</strong>, <strong>Rekomendasi Pembagian Merata</strong>, dan <strong>Label Gelanggang</strong>.
          </p>

          <div id="rumpunEditorList">
            <?php foreach ($rumpunList as $rIdx => $rmp):
              $selJenjUpper = array_map(function($v){ return strtoupper(trim($v)); }, $rmp['jenjangs']);
            ?>
              <div class="border rounded-2 p-3 mb-2 bg-light rumpun-editor-item">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <input type="text" name="rumpun_nama[<?= $rIdx ?>]" value="<?= e($rmp['nama']) ?>"
                         class="form-control form-control-sm fw-bold" placeholder="Nama Rumpun" required>
                  <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRumpunCard(this)" title="Hapus Rumpun">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
                <div class="small text-muted mb-1">Pilih jenjang yang masuk rumpun ini:</div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                  <?php if (empty($allJenjangs)): ?>
                    <span class="small text-muted">Belum ada jenjang pada turnamen ini.</span>
                  <?php else: ?>
                    <?php foreach ($allJenjangs as $jIdx => $jn):
                      $cid = 'rmp_cb_' . $rIdx . '_' . $jIdx;
                      $checked = in_array(strtoupper(trim($jn)), $selJenjUpper, TRUE);
                    ?>
                      <input type="checkbox"
                             class="btn-check cb-block-arena cb-rumpun-jenjang"
                             id="<?= $cid ?>"
                             name="rumpun_jenjang[<?= $rIdx ?>][]"
                             value="<?= e($jn) ?>"
                             data-jenjang-key="<?= e(strtoupper(trim($jn))) ?>"
                             <?= $checked ? 'checked' : '' ?>
                             onchange="enforceUniqueJenjang(this)">
                      <label class="arena-pill-btn" for="<?= $cid ?>"><?= e($jn) ?></label>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
                <?php $uMode = isset($rmp['urutan_jenjang']) ? $rmp['urutan_jenjang'] : 'pisah_jenjang'; ?>
                <div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
                  <span class="small fw-semibold text-dark">Urutan Jenjang:</span>
                  <select name="rumpun_urutan[<?= $rIdx ?>]" class="form-select form-select-sm" style="max-width:360px;">
                    <option value="pisah_jenjang" <?= ($uMode !== 'gabung_babak') ? 'selected' : '' ?>>Pisah per Jenjang (Skema Sekarang)</option>
                    <option value="gabung_babak" <?= ($uMode === 'gabung_babak') ? 'selected' : '' ?>>Gabung per Babak (mis. 1/4 Remaja → 1/4 Dewasa → SF → Final)</option>
                  </select>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <button type="button" class="btn btn-sm btn-outline-primary fw-semibold mt-1" onclick="addRumpunCard()">
            <i class="fas fa-plus me-1"></i> Tambah Rumpun Baru
          </button>
        </div>
        <div class="modal-footer d-flex justify-content-between">
          <button type="submit" name="reset_default" value="1" class="btn btn-sm btn-outline-secondary"
                  onclick="return confirm('Kembalikan rumpun ke default (Usia Dini – Pra Remaja & Remaja – Dewasa)?')">
            <i class="fas fa-undo me-1"></i> Reset Default
          </button>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold">
              <i class="fas fa-save me-1"></i> Simpan Rumpun
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
