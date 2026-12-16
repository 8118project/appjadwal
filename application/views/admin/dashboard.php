<!-- Hero Turnamen Aktif -->
<?php if ($active_turnamen): ?>
<div class="hero-turnamen mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index:2">
    <div>
      <span class="hero-badge"><i class="fas fa-award"></i> Turnamen Aktif</span>
      <h4 class="fw-bold mb-1"><?= event_nama_html($active_turnamen, '-', FALSE) ?></h4>
      <div class="small opacity-75 d-flex flex-wrap gap-3">
        <span><i class="fas fa-map-marker-alt me-1"></i><?= e($active_turnamen->tempat ?: '-') ?></span>
        <span><i class="fas fa-calendar me-1"></i><?= tgl_indo($active_turnamen->tanggal_mulai) ?> &ndash; <?= tgl_indo($active_turnamen->tanggal_selesai) ?></span>
        <span><i class="fas fa-user-tie me-1"></i>TD: <?= e($active_turnamen->technical_delegate ?: '-') ?></span>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= site_url('dashboard/export_report') ?>" target="_blank" class="btn btn-warning btn-sm fw-semibold text-dark">
        <i class="fas fa-file-pdf me-1"></i>Export Report Turnamen
      </a>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- 6 KPI Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-primary-soft"><i class="fas fa-flag"></i></div>
      <div class="stat-label">Kontingen</div>
      <div class="stat-value"><?= (int)$summary->kontingen ?></div>
      <div class="stat-sub">Terdaftar</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-blue-soft"><i class="fas fa-layer-group"></i></div>
      <div class="stat-label">Kategori</div>
      <div class="stat-value"><?= (int)$summary->kategori ?></div>
      <div class="stat-sub"><?= (int)$summary->kat_prestasi ?>P &middot; <?= (int)$summary->kat_pemasalan ?>M &middot; <?= (int)$summary->kat_seni ?>J</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-emerald-soft"><i class="fas fa-users"></i></div>
      <div class="stat-label">Peserta</div>
      <div class="stat-value"><?= (int)$summary->peserta ?></div>
      <div class="stat-sub"><?= (int)$summary->pes_putra ?> Pa &middot; <?= (int)$summary->pes_putri ?> Pi</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-gold-soft"><i class="fas fa-th-large"></i></div>
      <div class="stat-label">Gelanggang</div>
      <div class="stat-value"><?= (int)$summary->gelanggang_aktif ?></div>
      <div class="stat-sub">Siap Aktif</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-blue-soft"><i class="fas fa-random"></i></div>
      <div class="stat-label">Partai Undian</div>
      <div class="stat-value"><?= (int)$summary->partai_total ?></div>
      <div class="stat-sub">Hasil Undian</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon-wrap bg-emerald-soft"><i class="fas fa-calendar-check"></i></div>
      <div class="stat-label">Terjadwal</div>
      <div class="stat-value"><?= (int)$summary->partai_terjadwal ?></div>
      <div class="stat-sub">dari <?= (int)$summary->partai_total ?> partai</div>
    </div>
  </div>
</div>

<!-- Alur Cepat 4 Langkah -->
<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-3">
    <a href="<?= site_url('peserta') ?>" class="workflow-step <?= $summary->peserta > 0 ? 'done' : '' ?>">
      <div class="workflow-num"><?= $summary->peserta > 0 ? '<i class="fas fa-check"></i>' : '1' ?></div>
      <div>
        <div class="fw-bold small">1. Data Peserta</div>
        <div class="text-muted" style="font-size:11.5px">Input manual atau import CSV</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-xl-3">
    <a href="<?= site_url('gelanggang') ?>" class="workflow-step <?= $summary->gelanggang_aktif > 0 ? 'done' : '' ?>">
      <div class="workflow-num"><?= $summary->gelanggang_aktif > 0 ? '<i class="fas fa-check"></i>' : '2' ?></div>
      <div>
        <div class="fw-bold small">2. Atur Gelanggang</div>
        <div class="text-muted" style="font-size:11.5px">Tentukan jumlah &amp; jam mulai</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-xl-3">
    <a href="<?= site_url('lotting') ?>" class="workflow-step <?= $summary->partai_total > 0 ? 'done' : '' ?>">
      <div class="workflow-num"><?= $summary->partai_total > 0 ? '<i class="fas fa-check"></i>' : '3' ?></div>
      <div>
        <div class="fw-bold small">3. Undian Bagan/Pool</div>
        <div class="text-muted" style="font-size:11.5px">Undi otomatis anti 1 kontingen</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-xl-3">
    <a href="<?= site_url('jadwal') ?>" class="workflow-step <?= $summary->partai_terjadwal > 0 ? 'done' : '' ?>">
      <div class="workflow-num"><?= $summary->partai_terjadwal > 0 ? '<i class="fas fa-check"></i>' : '4' ?></div>
      <div>
        <div class="fw-bold small">4. Generate Jadwal</div>
        <div class="text-muted" style="font-size:11.5px">Distribusi seimbang &amp; cetak</div>
      </div>
    </a>
  </div>
</div>

<!-- Bottom Grid: Distribusi Gelanggang & Top Kontingen -->
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <span><i class="fas fa-th-large me-2 text-primary"></i>Beban &amp; Estimasi per Gelanggang</span>
        <a href="<?= site_url('jadwal') ?>" class="btn btn-sm btn-light border">Lihat Jadwal</a>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Gelanggang</th>
              <th>Jam Mulai</th>
              <th class="text-center">Partai</th>
              <th class="text-end">Estimasi Durasi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($gel_load)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada gelanggang dibuat.</td></tr>
            <?php else: foreach ($gel_load as $gl): ?>
              <tr>
                <td>
                  <span class="partai-no-badge me-2" style="min-width:34px;height:26px;font-size:11.5px;"><?= e($gl->kode) ?></span>
                  <span class="fw-semibold"><?= e($gl->nama) ?></span>
                </td>
                <td class="text-muted"><?= e(substr($gl->jam_mulai, 0, 5)) ?> WIB</td>
                <td class="text-center"><span class="badge bg-blue-soft badge-pill"><?= (int)$gl->total_partai ?></span></td>
                <td class="text-end fw-medium">±<?= (int)$gl->total_menit ?> menit</td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <span><i class="fas fa-flag me-2 text-primary"></i>Top Kontingen</span>
        <a href="<?= site_url('kontingen') ?>" class="btn btn-sm btn-light border">Kelola</a>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th style="width:45px">#</th>
              <th>Kontingen</th>
              <th class="text-end">Peserta</th>
              <th style="width:130px">Proporsi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($top_kontingen)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data kontingen.</td></tr>
            <?php else: $no = 1; foreach ($top_kontingen as $tk):
              $pct = $summary->peserta > 0 ? round(($tk->total_peserta / $summary->peserta) * 100) : 0;
            ?>
              <tr>
                <td class="text-muted"><?= $no++ ?></td>
                <td class="fw-medium"><?= e($tk->nama) ?> <?php if ($tk->singkatan): ?><span class="small text-muted">(<?= e($tk->singkatan) ?>)</span><?php endif; ?></td>
                <td class="text-end fw-semibold"><?= (int)$tk->total_peserta ?></td>
                <td>
                  <div class="progress" style="height:7px;border-radius:99px">
                    <div class="progress-bar" style="width:<?= $pct ?>%;background-color:var(--primary)"></div>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
