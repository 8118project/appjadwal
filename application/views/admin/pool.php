<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-sliders-h text-primary me-2"></i>Aturan Maks. Peserta per Pool</h1>
    <p class="page-subtitle">Tentukan batas maksimal peserta per pool &amp; durasi partai untuk tiap jenjang pendidikan, kategori lomba, dan pemula/prestasi sebelum pengundian.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('lotting') ?>" class="btn btn-outline-primary">
      <i class="fas fa-random me-1"></i> Lanjut ke Undian
    </a>
  </div>
</div>

<?php
$uniqueJenjang = array();
$uniqueKategoriLomba = array();
foreach ($pool_groups as $pg) {
    if (!in_array($pg->jenjang, $uniqueJenjang, TRUE)) {
        $uniqueJenjang[] = $pg->jenjang;
    }
    $klVal = kategori_lomba_label(isset($pg->kategori_lomba) ? $pg->kategori_lomba : '', $pg->jenis);
    if (!in_array($klVal, $uniqueKategoriLomba, TRUE)) {
        $uniqueKategoriLomba[] = $klVal;
    }
}
sort($uniqueKategoriLomba);
?>

<!-- Filter Bar: Jenjang Pendidikan, Kategori Lomba, Level -->
<?php if (!empty($pool_groups)): ?>
<!-- Ringkasan Estimasi Partai & Medali (Update Realtime) -->
<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-blue">
      <div class="stat-icon-wrap"><i class="fas fa-fist-raised"></i></div>
      <div class="stat-label">Estimasi Partai</div>
      <div class="stat-value" id="sumEstPartai">0</div>
      <div class="stat-sub" id="sumEstDurasi">±0 jam total</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-gold">
      <div class="stat-icon-wrap" style="width:52px; height:52px; border-radius:14px;">
        <svg viewBox="0 0 64 64" width="38" height="38" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="gRibbon1" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#ef4444"/><stop offset="100%" stop-color="#991b1b"/></linearGradient>
            <radialGradient id="gCoin1" cx="35%" cy="30%" r="70%"><stop offset="0%" stop-color="#fef08a"/><stop offset="55%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#b45309"/></radialGradient>
          </defs>
          <polygon points="18,4 30,4 35,24 25,24" fill="url(#gRibbon1)"/>
          <polygon points="46,4 34,4 29,24 39,24" fill="#dc2626"/>
          <circle cx="32" cy="40" r="19" fill="url(#gCoin1)" stroke="#fef9c3" stroke-width="2.2"/>
          <circle cx="32" cy="40" r="14.5" fill="none" stroke="#92400e" stroke-opacity="0.35" stroke-width="1.5"/>
          <text x="32" y="47" text-anchor="middle" font-family="Poppins,sans-serif" font-weight="800" font-size="20" fill="#78350f">1</text>
        </svg>
      </div>
      <div class="stat-label">Medali Emas</div>
      <div class="stat-value" id="sumEstEmas">0</div>
      <div class="stat-sub">Juara 1 / Pool</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-silver">
      <div class="stat-icon-wrap" style="width:52px; height:52px; border-radius:14px;">
        <svg viewBox="0 0 64 64" width="38" height="38" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="gRibbon2" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#1e3a8a"/></linearGradient>
            <radialGradient id="gCoin2" cx="35%" cy="30%" r="70%"><stop offset="0%" stop-color="#ffffff"/><stop offset="55%" stop-color="#cbd5e1"/><stop offset="100%" stop-color="#64748b"/></radialGradient>
          </defs>
          <polygon points="18,4 30,4 35,24 25,24" fill="url(#gRibbon2)"/>
          <polygon points="46,4 34,4 29,24 39,24" fill="#2563eb"/>
          <circle cx="32" cy="40" r="19" fill="url(#gCoin2)" stroke="#f8fafc" stroke-width="2.2"/>
          <circle cx="32" cy="40" r="14.5" fill="none" stroke="#475569" stroke-opacity="0.35" stroke-width="1.5"/>
          <text x="32" y="47" text-anchor="middle" font-family="Poppins,sans-serif" font-weight="800" font-size="20" fill="#334155">2</text>
        </svg>
      </div>
      <div class="stat-label">Medali Perak</div>
      <div class="stat-value" id="sumEstPerak">0</div>
      <div class="stat-sub">Juara 2 / Pool</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card stat-card-modern stat-grad-bronze">
      <div class="stat-icon-wrap" style="width:52px; height:52px; border-radius:14px;">
        <svg viewBox="0 0 64 64" width="38" height="38" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="gRibbon3" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#065f46"/></linearGradient>
            <radialGradient id="gCoin3" cx="35%" cy="30%" r="70%"><stop offset="0%" stop-color="#fed7aa"/><stop offset="55%" stop-color="#ea580c"/><stop offset="100%" stop-color="#7c2d12"/></radialGradient>
          </defs>
          <polygon points="18,4 30,4 35,24 25,24" fill="url(#gRibbon3)"/>
          <polygon points="46,4 34,4 29,24 39,24" fill="#059669"/>
          <circle cx="32" cy="40" r="19" fill="url(#gCoin3)" stroke="#ffedd5" stroke-width="2.2"/>
          <circle cx="32" cy="40" r="14.5" fill="none" stroke="#7c2d12" stroke-opacity="0.4" stroke-width="1.5"/>
          <text x="32" y="47" text-anchor="middle" font-family="Poppins,sans-serif" font-weight="800" font-size="20" fill="#431407">3</text>
        </svg>
      </div>
      <div class="stat-label">Medali Perunggu</div>
      <div class="stat-value" id="sumEstPerunggu">0</div>
      <div class="stat-sub" id="sumEstTotalMedali">Total 0 Medali</div>
    </div>
  </div>
</div>

<!-- Detail Estimasi Partai per Jenjang & Kategori (Update Realtime) -->
<div class="card mb-3">
  <div class="card-header py-2">
    <div class="d-flex align-items-center gap-2">
      <i class="fas fa-list-ul text-primary"></i>
      <span class="small fw-bold">Detail Estimasi Partai per Jenjang &amp; Kategori</span>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2" id="sumKatGlobalBadges">
      <span class="badge bg-gold-soft" style="font-size:13px; padding:6px 12px;"><i class="fas fa-star me-1"></i>Jurus: <strong id="sumGlobalJurus">0</strong></span>
      <span class="badge bg-blue-soft" style="font-size:13px; padding:6px 12px;"><i class="fas fa-fist-raised me-1"></i>Tanding: <strong id="sumGlobalTanding">0</strong></span>
      <span class="badge bg-emerald-soft" style="font-size:13px; padding:6px 12px;">Total: <strong id="sumGlobalTotal">0</strong> Partai</span>
    </div>
  </div>
  <div class="card-body py-2 px-3">
    <div class="row g-2" id="jenjangBreakdownBody"></div>
  </div>
</div>

<div class="card mb-3" style="overflow: visible; position: relative; z-index: 25;">
  <div class="card-body py-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small text-muted mb-1">Jenjang Pendidikan</label>
        <div class="dropdown w-100">
          <button type="button" id="btnFilterPoolJenjang" class="form-select form-select-sm text-start text-truncate" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
            Semua Jenjang Pendidikan
          </button>
          <div class="dropdown-menu p-2 shadow" style="min-width: 320px; max-height: 340px; overflow-y: auto; z-index: 1060;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom small">
              <span class="fw-semibold text-muted">Pilih Jenjang (Multi)</span>
              <div class="d-flex gap-2">
                <a href="javascript:void(0)" class="text-primary text-decoration-none" onclick="toggleAllPoolJenjang(true)">Pilih Semua</a>
                <a href="javascript:void(0)" class="text-danger text-decoration-none" onclick="toggleAllPoolJenjang(false)">Kosongkan</a>
              </div>
            </div>
            <?php foreach ($uniqueJenjang as $uj): ?>
              <label class="d-flex align-items-center gap-2 px-2 py-1 rounded small" style="cursor:pointer;">
                <input type="checkbox" class="form-check-input m-0 chk-pool-jenjang" value="<?= e($uj) ?>" onchange="applyPoolFilter()">
                <span><?= e($uj) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Kategori Lomba</label>
        <select id="filterPoolKategori" class="form-select form-select-sm" onchange="applyPoolFilter()">
          <option value="">Semua Kategori</option>
          <?php foreach ($uniqueKategoriLomba as $ukl): ?>
            <option value="<?= e($ukl) ?>"><?= e($ukl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Level</label>
        <select id="filterPoolLevel" class="form-select form-select-sm" onchange="applyPoolFilter()">
          <option value="">Semua Level</option>
          <option value="PEMULA">PEMULA / PEMASALAN</option>
          <option value="PRESTASI">PRESTASI</option>
        </select>
      </div>
      <div class="col-md-1">
        <button type="button" class="btn btn-light border btn-sm w-100" onclick="resetPoolFilter()" title="Reset Filter">
          <i class="fas fa-undo"></i>
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div>
      <i class="fas fa-layer-group text-primary me-2"></i>
      <span>Daftar Kelompok Jenjang &amp; Kategori</span>
      <span class="badge bg-primary-soft badge-pill ms-1" id="poolVisibleCount"><?= count($pool_groups) ?> Kelompok</span>
    </div>
    <span class="badge bg-blue-soft badge-pill">Isi 0 = 1 Bagan Penuh (Tanpa Dipecah Pool)</span>
  </div>

  <?php if (empty($pool_groups)): ?>
    <div class="card-body text-center text-muted py-5">
      <i class="fas fa-sliders-h fa-2x mb-2 opacity-25 d-block"></i>
      Belum ada data kategori/peserta. Upload data peserta terlebih dahulu di menu <a href="<?= site_url('peserta') ?>">Data Peserta</a>.
    </div>
  <?php else: ?>
    <form method="post" action="<?= site_url('pool/save') ?>"
          onsubmit="return openResetSecurityModal(this, 'Simpan perubahan aturan maksimal pool &amp; durasi? Masukkan password akun Anda untuk melanjutkan.', { title: 'Konfirmasi Pengaturan Pool', label: 'Password Akun', btnText: 'Verifikasi & Simpan', btnIcon: 'fas fa-save', headerClass: 'bg-primary text-white', btnClass: 'btn-primary' })">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th style="width:50px">#</th>
              <th>Jenjang Pendidikan</th>
              <th>Kategori Lomba</th>
              <th>Level</th>
              <th style="width:195px">Model Bagan</th>
              <th class="text-center">Jumlah Kelas</th>
              <th class="text-center">Total Peserta</th>
              <th style="width:140px">Maks. Pool</th>
              <th style="width:125px">Durasi</th>
              <th class="text-center" style="width:105px">Est. Partai</th>
              <th class="text-center" style="width:165px">Est. Medali (E/P/Pg)</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($pool_groups as $idx => $g):
              $isSeni = ($g->jenis === 'SENI');
              $lombaLabel = kategori_lomba_label(isset($g->kategori_lomba) ? $g->kategori_lomba : '', $g->jenis);
              $lombaBadge = kategori_lomba_badge_class($lombaLabel);

              $isPrestasi = ($g->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$g->sub_kategori) === 'PRESTASI');
              $levelLabel = $isPrestasi ? 'PRESTASI' : 'PEMULA / PEMASALAN';
              $levelBadge = $isPrestasi ? 'bg-primary-soft' : 'bg-emerald-soft';
              $curModel = (!empty($g->model_bagan) && strtoupper($g->model_bagan) === 'BATTLE') ? 'BATTLE' : ($isSeni ? 'POOL' : 'BATTLE');
            ?>
              <tr class="pool-rule-row"
                  data-filter-jenjang="<?= e($g->jenjang) ?>"
                  data-filter-kategori="<?= e($lombaLabel) ?>"
                  data-jenis="<?= e($g->jenis) ?>"
                  data-filter-level="<?= $isPrestasi ? 'PRESTASI' : 'PEMULA' ?>"
                  data-class-counts='<?= json_encode($g->class_counts) ?>'>
                <td class="text-muted pool-row-no"><?= $no++ ?></td>
                <td class="fw-semibold">
                  <?= e($g->jenjang) ?>
                  <input type="hidden" name="rules[<?= $idx ?>][jenjang]" value="<?= e($g->jenjang) ?>">
                  <input type="hidden" name="rules[<?= $idx ?>][kategori_lomba]" value="<?= e($lombaLabel) ?>">
                  <input type="hidden" name="rules[<?= $idx ?>][jenis]" value="<?= e($g->jenis) ?>">
                  <input type="hidden" name="rules[<?= $idx ?>][sub_kategori]" value="<?= e($g->sub_kategori) ?>">
                </td>
                <td><span class="badge <?= $lombaBadge ?> badge-pill"><?= e($lombaLabel) ?></span></td>
                <td><span class="badge <?= $levelBadge ?> badge-pill"><?= $levelLabel ?></span></td>
                <td>
                  <?php if ($isSeni): ?>
                    <select name="rules[<?= $idx ?>][model_bagan]" class="form-select form-select-sm fw-medium pool-model-input" onchange="recalcAllPoolEstimates()">
                      <option value="POOL" <?= $curModel === 'POOL' ? 'selected' : '' ?>>Bagan Pool (1, 2, 3...)</option>
                      <option value="BATTLE" <?= $curModel === 'BATTLE' ? 'selected' : '' ?>>Bagan Battle (A vs B)</option>
                    </select>
                  <?php else: ?>
                    <input type="hidden" name="rules[<?= $idx ?>][model_bagan]" value="BATTLE" class="pool-model-input">
                    <span class="badge bg-light text-dark border"><i class="fas fa-bolt text-primary me-1"></i>Battle (A vs B)</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <button type="button"
                          class="btn btn-sm btn-light border rounded-pill fw-semibold px-3"
                          onclick="showPoolKelasDetail(this)"
                          data-jenjang="<?= e($g->jenjang) ?>"
                          data-jenis="<?= e($g->jenis) ?>"
                          data-sub="<?= e($g->sub_kategori) ?>"
                          data-lomba="<?= e($lombaLabel) ?>"
                          data-level="<?= e($levelLabel) ?>"
                          title="Klik untuk melihat detail kelas &amp; jumlah peserta">
                    <?= (int)$g->total_kelas ?> Kelas <i class="fas fa-eye ms-1 text-primary small"></i>
                  </button>
                </td>
                <td class="text-center fw-semibold"><?= (int)$g->total_peserta ?></td>
                <td>
                  <div class="input-group input-group-sm">
                    <input type="number" name="rules[<?= $idx ?>][pool_size]" value="<?= (int)$g->pool_size ?>" min="0" max="64" class="form-control fw-semibold text-center pool-size-input" oninput="recalcAllPoolEstimates()" required>
                    <span class="input-group-text">org</span>
                  </div>
                </td>
                <td>
                  <div class="input-group input-group-sm">
                    <input type="number" name="rules[<?= $idx ?>][durasi_menit]" value="<?= (int)$g->durasi_menit ?>" min="1" max="30" class="form-control text-center pool-durasi-input" oninput="recalcAllPoolEstimates()" required>
                    <span class="input-group-text">mnt</span>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge bg-blue-soft badge-pill fw-bold row-est-partai">0</span>
                </td>
                <td class="text-center small text-nowrap row-est-medali">
                  -
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-3">
        <div class="small text-muted">
          <i class="fas fa-info-circle text-primary me-1"></i>
          Pembagian pool otomatis diseimbangkan (misal 5 peserta dengan maks. 4/pool dibagi menjadi <strong>3 &amp; 2</strong>, bukan 4 &amp; 1).
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-save me-1"></i> Simpan Aturan Pool
        </button>
      </div>
    </form>
  <?php endif; ?>
</div>

<!-- Modal Detail Kelas per Kelompok Pool -->
<div class="modal fade" id="modalPoolKelasDetail" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <div>
          <h6 class="modal-title fw-bold mb-0" id="poolDetailTitle">Detail Kelas</h6>
          <div class="small text-muted" id="poolDetailSubtitle">-</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0">
        <div id="poolDetailLoading" class="text-center text-muted py-5">
          <div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat daftar kelas...
        </div>
        <div class="table-responsive" id="poolDetailTableWrap" style="display:none;">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th style="width:45px">#</th>
                <th>Nama Kelas</th>
                <th>Gender</th>
                <th class="text-center">Jumlah Peserta</th>
                <th class="text-center">Estimasi Pool</th>
                <th class="text-center">Est. Partai</th>
                <th class="text-center">Est. Medali (E/P/Pg)</th>
                <th class="text-end" style="width:75px">Peserta</th>
              </tr>
            </thead>
            <tbody id="poolDetailTbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer bg-light d-flex justify-content-between">
        <div class="small text-muted" id="poolDetailSummary">-</div>
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function toggleAllPoolJenjang(checked) {
  document.querySelectorAll('.chk-pool-jenjang').forEach(cb => {
    cb.checked = !!checked;
  });
  applyPoolFilter();
}

function applyPoolFilter() {
  const checkedJenjangs = [];
  document.querySelectorAll('.chk-pool-jenjang:checked').forEach(cb => {
    checkedJenjangs.push(cb.value);
  });
  const btnJ = document.getElementById('btnFilterPoolJenjang');
  if (btnJ) {
    if (checkedJenjangs.length === 0) btnJ.textContent = 'Semua Jenjang Pendidikan';
    else if (checkedJenjangs.length === 1) btnJ.textContent = checkedJenjangs[0];
    else btnJ.textContent = checkedJenjangs.length + ' Jenjang Dipilih';
  }

  const kat  = (document.getElementById('filterPoolKategori')?.value || '').trim();
  const lvl  = (document.getElementById('filterPoolLevel')?.value || '').trim();

  const rows = document.querySelectorAll('.pool-rule-row');
  let visible = 0;
  rows.forEach(tr => {
    const rJenj = tr.getAttribute('data-filter-jenjang') || '';
    const rKat  = tr.getAttribute('data-filter-kategori') || '';
    const rLvl  = tr.getAttribute('data-filter-level') || '';

    const matchJenj = (checkedJenjangs.length === 0 || checkedJenjangs.includes(rJenj));
    const match = matchJenj && (!kat || rKat === kat) && (!lvl || rLvl === lvl);
    tr.style.display = match ? '' : 'none';
    if (match) {
      visible++;
      const noCell = tr.querySelector('.pool-row-no');
      if (noCell) noCell.textContent = visible;
    }
  });

  const badge = document.getElementById('poolVisibleCount');
  if (badge) {
    badge.textContent = (visible === rows.length)
      ? rows.length + ' Kelompok'
      : visible + ' / ' + rows.length + ' Kelompok';
  }
  recalcAllPoolEstimates();
}

function calcGroupEstimate(classCounts, maxPool, isSeniPool) {
  let partai = 0, byePartai = 0, emas = 0, perak = 0, perunggu = 0;
  classCounts.forEach(item => {
    const rawTotal = (typeof item === 'object' && item !== null) ? (parseInt(item.cnt, 10) || 0) : (parseInt(item, 10) || 0);
    const teamSize = (typeof item === 'object' && item !== null) ? (parseInt(item.team_size, 10) || 1) : 1;
    if (rawTotal <= 0) return;

    // Hitung jumlah unit/tim (Beregu: 3 org = 1 tim, Ganda: 2 org = 1 tim, Tunggal/Tanding: 1 org = 1 unit)
    const totalUnits = Math.ceil(rawTotal / teamSize);

    let poolSizes = [];
    if (maxPool <= 0 || totalUnits <= maxPool) {
      poolSizes = [totalUnits];
    } else {
      const numPools = Math.ceil(totalUnits / maxPool);
      const base = Math.floor(totalUnits / numPools);
      const extra = totalUnits % numPools;
      for (let i = 0; i < numPools; i++) {
        poolSizes.push(base + (i < extra ? 1 : 0));
      }
    }

    poolSizes.forEach(n => {
      // Estimasi medali per pool (dikalikan teamSize: Beregu = 3 medali/juara, Ganda = 2 medali/juara)
      if (n >= 1) emas += 1 * teamSize;
      if (n >= 2) perak += 1 * teamSize;
      if (n === 3) perunggu += 1 * teamSize;
      else if (n >= 4) perunggu += 2 * teamSize;

      // Estimasi jumlah partai per pool
      if (isSeniPool) {
        partai += n; // Penampilan urut 1, 2, 3, 4, 5... (per tim/unit)
      } else {
        if (n === 1) {
          partai += 1;     // Tetap dihitung 1 partai (lawan BYE)
          byePartai += 1;
        } else if (n >= 2) {
          partai += (n - 1); // Sistem gugur A vs B (per tim/unit)
        }
      }
    });
  });
  return { partai, byePartai, emas, perak, perunggu };
}

function recalcAllPoolEstimates() {
  let sumPartai = 0, sumBye = 0, sumMenit = 0, sumEmas = 0, sumPerak = 0, sumPerunggu = 0;
  const sumByKat = {};
  const byJenjang = {};
  document.querySelectorAll('.pool-rule-row').forEach(tr => {
    let counts = [];
    try { counts = JSON.parse(tr.getAttribute('data-class-counts') || '[]'); } catch (e) {}
    const maxPool = parseInt(tr.querySelector('.pool-size-input')?.value, 10) || 0;
    const durasi  = parseInt(tr.querySelector('.pool-durasi-input')?.value, 10) || 5;
    const kat     = tr.getAttribute('data-filter-kategori') || 'TANDING';
    const jenis   = tr.getAttribute('data-jenis') || 'TANDING_PRESTASI';
    const rJenj   = tr.getAttribute('data-filter-jenjang') || 'LAINNYA';
    const model   = (tr.querySelector('.pool-model-input')?.value || 'BATTLE').toUpperCase();
    const isSeniPool = (jenis === 'SENI' && model !== 'BATTLE');

    const est = calcGroupEstimate(counts, maxPool, isSeniPool);

    const pEl = tr.querySelector('.row-est-partai');
    if (pEl) {
      pEl.innerHTML = est.partai + (isSeniPool ? ' Penampilan' : ' Partai')
        + (est.byePartai > 0 ? ' <span class="text-warning-emphasis" style="font-size:10px">(' + est.byePartai + ' BYE)</span>' : '');
    }

    const mEl = tr.querySelector('.row-est-medali');
    if (mEl) {
      mEl.innerHTML = `<span class="badge bg-gold-soft me-1" title="Emas">🥇 ${est.emas}</span>`
                    + `<span class="badge bg-light text-dark border me-1" title="Perak">🥈 ${est.perak}</span>`
                    + `<span class="badge bg-primary-soft" title="Perunggu">🥉 ${est.perunggu}</span>`;
    }

    if (tr.style.display !== 'none') {
      sumPartai += est.partai;
      sumBye    += est.byePartai;
      sumMenit  += est.partai * durasi;
      sumEmas   += est.emas;
      sumPerak  += est.perak;
      sumPerunggu += est.perunggu;

      if (!sumByKat[kat]) sumByKat[kat] = 0;
      sumByKat[kat] += est.partai;

      if (!byJenjang[rJenj]) {
        byJenjang[rJenj] = { byKat: {}, total: 0, menit: 0, bye: 0 };
      }
      if (!byJenjang[rJenj].byKat[kat]) byJenjang[rJenj].byKat[kat] = 0;
      byJenjang[rJenj].byKat[kat] += est.partai;
      byJenjang[rJenj].total += est.partai;
      byJenjang[rJenj].menit += est.partai * durasi;
      byJenjang[rJenj].bye   += est.byePartai;
    }
  });

  const elP = document.getElementById('sumEstPartai');
  const elD = document.getElementById('sumEstDurasi');
  const elE = document.getElementById('sumEstEmas');
  const elS = document.getElementById('sumEstPerak');
  const elB = document.getElementById('sumEstPerunggu');
  const elT = document.getElementById('sumEstTotalMedali');

  if (elP) elP.textContent = sumPartai.toLocaleString('id-ID');
  if (elD) elD.textContent = '±' + (sumMenit / 60).toFixed(1) + ' jam' + (sumBye > 0 ? ' • ' + sumBye + ' Partai BYE' : ' (' + sumMenit.toLocaleString('id-ID') + ' mnt)');
  if (elE) elE.textContent = sumEmas.toLocaleString('id-ID');
  if (elS) elS.textContent = sumPerak.toLocaleString('id-ID');
  if (elB) elB.textContent = sumPerunggu.toLocaleString('id-ID');
  if (elT) elT.textContent = 'Total ' + (sumEmas + sumPerak + sumPerunggu).toLocaleString('id-ID') + ' Medali';

  const katBadgeClasses = ['bg-blue-soft', 'bg-gold-soft', 'bg-purple-soft', 'bg-teal-soft', 'bg-indigo-soft', 'bg-primary-soft'];
  const katBoxStyles = [
    { bg: '#eff6ff', border: '#bfdbfe', label: '#1e40af', val: '#1d4ed8' },
    { bg: '#fffbeb', border: '#fde68a', label: '#92400e', val: '#b45309' },
    { bg: '#f5f3ff', border: '#ddd6fe', label: '#5b21b6', val: '#6d28d9' },
    { bg: '#f0fdfa', border: '#99f6e4', label: '#115e59', val: '#0f766e' },
    { bg: '#eef2ff', border: '#c7d2fe', label: '#3730a3', val: '#4338ca' },
    { bg: '#fef2f2', border: '#fecaca', label: '#991b1b', val: '#b91c1c' }
  ];
  const globalBadgesWrap = document.getElementById('sumKatGlobalBadges');
  if (globalBadgesWrap) {
    const katKeys = Object.keys(sumByKat).sort();
    let html = katKeys.map((kName, kIdx) => {
      const cls = kName === 'TANDING' ? 'bg-blue-soft' : (kName === 'JURUS' ? 'bg-gold-soft' : katBadgeClasses[(kIdx + 2) % katBadgeClasses.length]);
      const icon = kName === 'TANDING' ? 'fa-fist-raised' : 'fa-star';
      return `<span class="badge ${cls}" style="font-size:13px; padding:6px 12px;"><i class="fas ${icon} me-1"></i>${escapeHtmlPool(kName)}: <strong>${sumByKat[kName].toLocaleString('id-ID')}</strong></span>`;
    }).join('');
    html += `<span class="badge bg-emerald-soft" style="font-size:13px; padding:6px 12px;">Total: <strong id="sumGlobalTotal">${sumPartai.toLocaleString('id-ID')}</strong> Partai</span>`;
    globalBadgesWrap.innerHTML = html;
  }

  const wrap = document.getElementById('jenjangBreakdownBody');
  if (wrap) {
    const keys = Object.keys(byJenjang);
    const palettes = [
      { border: '#2563eb', bg: '#eff6ff', head: '#1e40af', pillBg: '#dbeafe', pillTxt: '#1d4ed8' },
      { border: '#059669', bg: '#ecfdf5', head: '#065f46', pillBg: '#d1fae5', pillTxt: '#047857' },
      { border: '#dc2626', bg: '#fef2f2', head: '#991b1b', pillBg: '#fee2e2', pillTxt: '#b91c1c' },
      { border: '#d97706', bg: '#fffbeb', head: '#92400e', pillBg: '#fef3c7', pillTxt: '#b45309' },
      { border: '#7c3aed', bg: '#f5f3ff', head: '#5b21b6', pillBg: '#ede9fe', pillTxt: '#6d28d9' },
      { border: '#0891b2', bg: '#ecfeff', head: '#155e75', pillBg: '#cffafe', pillTxt: '#0e7490' }
    ];
    if (keys.length === 0) {
      wrap.innerHTML = '<div class="col-12 small text-muted py-2 text-center">Tidak ada data jenjang yang cocok dengan filter.</div>';
    } else {
      wrap.innerHTML = keys.map((jName, idx) => {
        const d = byJenjang[jName];
        const tot = d.total;
        const jam = (d.menit / 60).toFixed(1);
        const pal = palettes[idx % palettes.length];
        const safeName = escapeHtmlPool(jName);
        const kNames = Object.keys(d.byKat).sort();
        const katBoxesHtml = kNames.map((kName, kIdx) => {
          const st = kName === 'TANDING' ? katBoxStyles[0] : (kName === 'JURUS' ? katBoxStyles[1] : katBoxStyles[(kIdx + 2) % katBoxStyles.length]);
          const icon = kName === 'TANDING' ? 'fa-fist-raised' : 'fa-star';
          return `<div class="rounded-2 px-3 py-2 d-flex justify-content-between align-items-center" style="background:${st.bg}; border:1px solid ${st.border};">
            <span class="text-truncate me-2" style="font-size:12px; font-weight:700; color:${st.label};" title="${escapeHtmlPool(kName)}"><i class="fas ${icon} me-1"></i>${escapeHtmlPool(kName)}</span>
            <span class="flex-shrink-0" style="font-size:15px; font-weight:800; color:${st.val};">${d.byKat[kName].toLocaleString('id-ID')} <span style="font-size:11px; font-weight:600;">Partai</span></span>
          </div>`;
        }).join('');
        return `<div class="col-md-6 col-xl-4">
          <div class="rounded-3 h-100 overflow-hidden shadow-sm" style="border:1.5px solid ${pal.border}33; border-top:4px solid ${pal.border}; background:#ffffff;">
            <div class="px-3 py-2 d-flex justify-content-between align-items-center gap-2" style="background:${pal.bg}; border-bottom:1px solid ${pal.border}22;">
              <span class="fw-bold text-truncate" style="font-size:13px; color:${pal.head};" title="${safeName}">
                <i class="fas fa-graduation-cap me-1"></i>${safeName}
              </span>
              <span class="badge flex-shrink-0" style="background:${pal.pillBg}; color:${pal.pillTxt}; font-size:12px; padding:4px 9px;">±${jam} jam</span>
            </div>
            <div class="p-2">
              <div class="row g-2 align-items-stretch">
                <div class="col-7 d-flex flex-column gap-2">
                  ${katBoxesHtml}
                </div>
                <div class="col-5">
                  <div class="rounded-2 py-2 px-2 h-100 d-flex flex-column justify-content-center align-items-center text-center" style="background:#ecfdf5; border:1px solid #a7f3d0;">
                    <div style="font-size:11.5px; font-weight:700; color:#065f46;"><i class="fas fa-layer-group me-1"></i>Total Partai</div>
                    <div style="font-size:26px; font-weight:800; color:#047857; line-height:1.1; margin:2px 0;">${tot.toLocaleString('id-ID')}</div>
                    <div style="font-size:11px; font-weight:600; color:#065f46;">${d.bye > 0 ? d.bye + ' Partai BYE' : 'Partai'}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>`;
      }).join('');
    }
  }
}

document.addEventListener('DOMContentLoaded', recalcAllPoolEstimates);

function resetPoolFilter() {
  document.querySelectorAll('.chk-pool-jenjang').forEach(cb => { cb.checked = false; });
  const f2 = document.getElementById('filterPoolKategori');
  const f3 = document.getElementById('filterPoolLevel');
  if (f2) f2.value = '';
  if (f3) f3.value = '';
  applyPoolFilter();
}

function calcPoolPreview(total, maxPool, teamSize) {
  total = parseInt(total, 10) || 0;
  maxPool = parseInt(maxPool, 10) || 0;
  teamSize = parseInt(teamSize, 10) || 1;
  if (total === 0) return '<span class="text-muted">Kosong</span>';
  const units = Math.ceil(total / teamSize);
  const unitLabel = teamSize > 1 ? ' Tim' : '';
  if (maxPool <= 0 || units <= maxPool) {
    return '<span class="badge bg-blue-soft badge-pill">1 Pool (' + units + unitLabel + ')</span>';
  }
  const numPools = Math.ceil(units / maxPool);
  const base = Math.floor(units / numPools);
  const extra = units % numPools;
  const parts = [];
  for (let i = 0; i < numPools; i++) {
    parts.push(base + (i < extra ? 1 : 0));
  }
  return '<span class="badge bg-emerald-soft badge-pill">' + numPools + ' Pool (' + parts.join(', ') + unitLabel + ')</span>';
}

function escapeHtmlPool(s) {
  return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function showPoolKelasDetail(btn) {
  const jenjang = btn.getAttribute('data-jenjang') || '';
  const jenis   = btn.getAttribute('data-jenis') || '';
  const sub     = btn.getAttribute('data-sub') || '';
  const lomba   = btn.getAttribute('data-lomba') || '';
  const level   = btn.getAttribute('data-level') || '';

  // Ambil nilai input maks. pool & model bagan terbaru di baris yang diklik (bahkan sebelum disimpan)
  const tr = btn.closest('tr');
  const poolInput = tr ? tr.querySelector('input[name*="[pool_size]"]') : null;
  const currentMaxPool = poolInput ? parseInt(poolInput.value, 10) : 0;
  const modelInput = tr ? tr.querySelector('.pool-model-input') : null;
  const currentModel = (modelInput ? modelInput.value : 'BATTLE').toUpperCase();
  const isSeniPool = (jenis === 'SENI' && currentModel !== 'BATTLE');

  document.getElementById('poolDetailTitle').textContent = jenjang;
  document.getElementById('poolDetailSubtitle').textContent = lomba + ' • ' + level + ' • ' + (isSeniPool ? 'Bagan Pool' : 'Bagan Battle') + ' • Maks. Pool: ' + (currentMaxPool === 0 ? 'Penuh (0)' : currentMaxPool + ' org');
  document.getElementById('poolDetailLoading').style.display = 'block';
  document.getElementById('poolDetailTableWrap').style.display = 'none';
  document.getElementById('poolDetailSummary').textContent = '';

  const modal = new bootstrap.Modal(document.getElementById('modalPoolKelasDetail'));
  modal.show();

  const url = '<?= site_url('pool/detail_kelas') ?>?jenjang=' + encodeURIComponent(jenjang) + '&jenis=' + encodeURIComponent(jenis) + '&sub_kategori=' + encodeURIComponent(sub) + '&kategori_lomba=' + encodeURIComponent(lomba);
  fetch(url)
    .then(r => r.json())
    .then(res => {
      const tbody = document.getElementById('poolDetailTbody');
      const rows = (res && res.rows) ? res.rows : [];
      let totalPeserta = 0;
      let totalPartai = 0;
      let totalBye = 0;
      let totalEmas = 0, totalPerak = 0, totalPerunggu = 0;

      if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada kelas ditemukan.</td></tr>';
      } else {
        tbody.innerHTML = rows.map((r, i) => {
          const cnt = parseInt(r.total_peserta, 10) || 0;
          const ts  = parseInt(r.team_size, 10) || 1;
          const unitCnt = cnt > 0 ? Math.ceil(cnt / ts) : 0;
          const est = calcGroupEstimate([{ cnt: cnt, team_size: ts }], currentMaxPool, isSeniPool);
          totalPeserta += cnt;
          totalPartai += est.partai;
          totalBye += est.byePartai;
          totalEmas += est.emas;
          totalPerak += est.perak;
          totalPerunggu += est.perunggu;
          const gBadge = (r.gender === 'Putri')
            ? '<span class="badge bg-primary-soft badge-pill"><i class="fas fa-venus me-1"></i>Putri</span>'
            : '<span class="badge bg-blue-soft badge-pill"><i class="fas fa-mars me-1"></i>Putra</span>';
          const pesertaText = ts > 1
            ? `${cnt} Org <div class="small text-muted fw-normal">(${unitCnt} Tim &times; ${ts} org)</div>`
            : `${cnt} Org`;
          const partaiBadge = est.byePartai > 0
            ? `<span class="badge bg-gold-soft badge-pill fw-bold">${est.partai} Partai (BYE)</span>`
            : `<span class="badge bg-primary-soft badge-pill fw-bold">${est.partai} ${isSeniPool ? 'Penampilan' : 'Partai'}</span>`;
          const medaliHtml = `<span class="badge bg-gold-soft me-1" title="Emas">🥇 ${est.emas}</span>`
                           + `<span class="badge bg-light text-dark border me-1" title="Perak">🥈 ${est.perak}</span>`
                           + `<span class="badge bg-primary-soft" title="Perunggu">🥉 ${est.perunggu}</span>`;
          return `
            <tr>
              <td class="text-muted">${i + 1}</td>
              <td class="fw-semibold">${escapeHtmlPool(r.nama)}</td>
              <td>${gBadge}</td>
              <td class="text-center fw-bold">${pesertaText}</td>
              <td class="text-center">${calcPoolPreview(cnt, currentMaxPool, ts)}</td>
              <td class="text-center">${partaiBadge}</td>
              <td class="text-center small text-nowrap">${medaliHtml}</td>
              <td class="text-end">
                <a href="<?= site_url('peserta') ?>?kategori_id=${r.id}" class="btn btn-sm btn-light border" title="Lihat daftar peserta kelas ini">
                  <i class="fas fa-users text-primary"></i>
                </a>
              </td>
            </tr>
          `;
        }).join('');
      }

      const byeNote = (!isSeniPool)
        ? ' &middot; <span class="badge bg-gold-soft">Partai BYE: ' + totalBye + '</span>'
        : '';
      document.getElementById('poolDetailSummary').innerHTML =
        'Total: <strong>' + rows.length + ' Kelas</strong> &middot; <strong>' + totalPeserta + ' Peserta</strong> &middot; <strong>' + totalPartai + ' ' + (isSeniPool ? 'Penampilan' : 'Partai') + '</strong>' +
        byeNote +
        ' &middot; Medali: <span class="badge bg-gold-soft">🥇 ' + totalEmas + '</span> <span class="badge bg-light text-dark border">🥈 ' + totalPerak + '</span> <span class="badge bg-primary-soft">🥉 ' + totalPerunggu + '</span>';
      document.getElementById('poolDetailLoading').style.display = 'none';
      document.getElementById('poolDetailTableWrap').style.display = 'block';
    })
    .catch(() => {
      document.getElementById('poolDetailLoading').innerHTML = '<span class="text-danger">Gagal memuat detail kelas.</span>';
    });
}
</script>
