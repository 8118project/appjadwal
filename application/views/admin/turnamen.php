<?php
  $tStats = isset($turnamen_stats) ? $turnamen_stats : array();
  $accIds = isset($accessible_turnamen_ids) ? $accessible_turnamen_ids : array();
  $canSeeList = !empty($is_superadmin) || !empty($is_admin) || !empty($is_global_user);
  $canCreateEvent = !empty($is_superadmin) || !empty($is_admin) || !empty($is_global_user);
?>
<style>
  .ev-hero {
    background: linear-gradient(125deg, #0f172a 0%, #1e293b 52%, #7f1d1d 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.16);
  }
  .ev-hero::after {
    content: "";
    position: absolute;
    right: -40px;
    top: -40px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(251, 191, 36, 0.18) 0%, rgba(251, 191, 36, 0) 70%);
    pointer-events: none;
  }
  .ev-hero-logo {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.96);
    padding: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    flex-shrink: 0;
  }
  .ev-hero-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }

  .ev-card {
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    display: flex;
    flex-direction: column;
    height: 100%;
  }
  .ev-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.10);
  }
  .ev-card.is-current {
    border: 2px solid #dc2626;
    box-shadow: 0 8px 22px rgba(220, 38, 38, 0.12);
  }
  .ev-card-banner {
    height: 7px;
    background: linear-gradient(90deg, #334155 0%, #64748b 100%);
  }
  .ev-card.is-current .ev-card-banner {
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 45%, #d97706 75%, #1d4ed8 100%);
  }
  .ev-card-logo {
    width: 52px;
    height: 52px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
    flex-shrink: 0;
  }
  .ev-card-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
  .ev-stat-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 8px 6px;
    text-align: center;
  }
  .ev-stat-val { font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.1; }
  .ev-stat-lbl { font-size: 10px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; }

  .ev-section-title {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #0f172a;
    border-left: 3.5px solid #dc2626;
    padding-left: 8px;
    margin-bottom: 12px;
  }
  .ev-logo-drop {
    border: 1.5px dashed #cbd5e1;
    border-radius: 12px;
    padding: 12px;
    background: #f8fafc;
    transition: border-color 0.15s, background 0.15s;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .ev-logo-drop:hover { border-color: #dc2626; background: #fff5f5; }
  .ev-logo-stage {
    height: 96px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 6px;
    margin-bottom: 10px;
  }
  .ev-logo-stage img { max-height: 82px; max-width: 100%; object-fit: contain; }

  .ev-kop-preview {
    border: 1.5px solid #0f172a;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
    margin-bottom: 14px;
    transition: all 0.2s ease;
  }
  .ev-kop-preview-accent {
    height: 5px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%);
    transition: all 0.2s ease;
  }
  .ev-kop-preview-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 18px;
    transition: all 0.2s ease;
  }
  .ev-kop-preview-logo {
    width: 58px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    transition: all 0.2s ease;
  }
  .ev-kop-preview-logo img { max-height: 46px; max-width: 52px; object-fit: contain; }

  .kop-tpl-picker-wrap {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 20px;
  }
  .kop-tpl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
    gap: 10px;
    max-height: 370px;
    overflow-y: auto;
    padding: 2px 4px 4px 2px;
  }
  .kop-cat-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
  }
  .kop-cat-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 11px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .kop-cat-btn:hover { border-color: #64748b; color: #0f172a; }
  .kop-cat-btn.is-active {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
  }
  .kop-tpl-card {
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 10px;
    padding: 8px;
    cursor: pointer;
    transition: all 0.15s ease;
    position: relative;
    text-align: left;
  }
  .kop-tpl-card:hover {
    border-color: #64748b;
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
  }
  .kop-tpl-card.is-selected {
    border: 2px solid #dc2626;
    background: #fff5f5;
    box-shadow: 0 4px 14px rgba(220, 38, 38, 0.16);
  }
  .kop-tpl-check {
    position: absolute;
    top: 6px;
    right: 6px;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    background: #dc2626;
    color: #ffffff;
    font-size: 10px;
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 3;
    box-shadow: 0 2px 6px rgba(220,38,38,0.35);
  }
  .kop-tpl-card.is-selected .kop-tpl-check {
    display: flex;
  }
  .kop-tpl-mini {
    overflow: hidden;
    margin-bottom: 7px;
  }
  .kop-tpl-mini-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 8px;
    gap: 6px;
    min-height: 44px;
  }
  .kop-tpl-mini-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    flex-shrink: 0;
    opacity: 0.85;
  }
  .kop-tpl-mini-lines {
    flex: 1;
    text-align: center;
  }
  .kop-tpl-name {
    font-size: 11.5px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
  }
  .kop-tpl-desc {
    font-size: 10px;
    color: #64748b;
    line-height: 1.25;
    margin-top: 2px;
  }
</style>

<!-- HERO HEADER -->
<div class="ev-hero mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 position-relative" style="z-index:2;">
    <div class="d-flex align-items-center gap-3">
      <?php
        $heroLogo = '';
        if ($active_turnamen) {
            if (!empty($active_turnamen->logo_2)) $heroLogo = base_url($active_turnamen->logo_2);
            elseif (!empty($active_turnamen->logo_1)) $heroLogo = base_url($active_turnamen->logo_1);
        }
      ?>
      <div class="ev-hero-logo">
        <?php if ($heroLogo !== ''): ?>
          <img src="<?= $heroLogo ?>" alt="Logo Event">
        <?php else: ?>
          <i class="fas fa-trophy fa-2x text-danger"></i>
        <?php endif; ?>
      </div>
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge bg-danger text-uppercase" style="letter-spacing:0.6px;font-size:10px;">Manajemen Turnamen</span>
          <?php if ($active_turnamen): ?>
            <span class="badge bg-warning text-dark" style="font-size:10px;">Event Aktif #<?= (int)$active_turnamen->id ?></span>
          <?php endif; ?>
        </div>
        <h4 class="fw-bold mb-1 text-white">
          <?= $active_turnamen ? e($active_turnamen->nama) : 'Identitas &amp; Pengaturan Turnamen' ?>
        </h4>
        <div class="small text-white-50">
          <?php if ($active_turnamen): ?>
            <i class="fas fa-map-marker-alt me-1"></i><?= e($active_turnamen->tempat ?: 'Lokasi belum diatur') ?>
            <span class="mx-2">&bull;</span>
            <i class="far fa-calendar-alt me-1"></i><?= tgl_indo($active_turnamen->tanggal_mulai) ?> &ndash; <?= tgl_indo($active_turnamen->tanggal_selesai) ?>
          <?php else: ?>
            Kelola daftar kejuaraan, logo resmi, panitia, dan jadwal pelaksanaan.
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($canCreateEvent): ?>
      <button type="button" class="btn btn-warning fw-bold px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTurnamenBaru">
        <i class="fas fa-plus-circle me-1"></i> Buat Turnamen Baru
      </button>
    <?php endif; ?>
  </div>
</div>

<!-- DAFTAR SEMUA TURNAMEN (MODEL CARD SHOWCASE + TOGGLE TABEL) -->
<?php if ($canSeeList): ?>
<div class="mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h5 class="fw-bold mb-0"><i class="fas fa-trophy text-danger me-2"></i>Daftar Turnamen <span class="badge bg-dark rounded-pill ms-1"><?= count($all_turnamen) ?></span></h5>
      <div class="small text-muted">
        <?php if (!empty($is_admin)): ?>
          Anda dapat melihat semua daftar turnamen, namun hanya dapat membuka &amp; mengelola turnamen yang <strong>Anda buat sendiri</strong>.
        <?php else: ?>
          Klik <strong>Beralih Sesi</strong> untuk mengelola data, undian, dan jadwal masing-masing kejuaraan.
        <?php endif; ?>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <div class="input-group input-group-sm" style="width:230px;">
        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
        <input type="text" id="searchEventInput" class="form-control" placeholder="Cari nama / tempat / tahun..." oninput="filterEventCards()">
      </div>
      <div class="btn-group btn-group-sm" role="group">
        <button type="button" class="btn btn-dark active" id="btnViewGrid" onclick="switchEventView('grid')" title="Tampilan Kartu">
          <i class="fas fa-th-large"></i>
        </button>
        <button type="button" class="btn btn-outline-dark" id="btnViewTable" onclick="switchEventView('table')" title="Tampilan Tabel">
          <i class="fas fa-list"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- VIEW 1: GRID KARTU MODERN -->
  <div id="eventGridView" class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
    <?php foreach ($all_turnamen as $t):
      $isCur    = ((int)$t->id === (int)$turnamen_id);
      $canOpen  = !empty($is_superadmin) || in_array((int)$t->id, $accIds, TRUE);
      $st       = isset($tStats[(int)$t->id]) ? $tStats[(int)$t->id] : array('kontingen'=>0,'peserta'=>0,'partai'=>0);
      $cLogo    = !empty($t->logo_2) ? base_url($t->logo_2) : (!empty($t->logo_1) ? base_url($t->logo_1) : '');
      $searchHay = strtolower(trim($t->nama . ' ' . $t->tempat . ' ' . $t->tahun . ' ' . $t->technical_delegate));
    ?>
      <div class="col event-search-item" data-search="<?= e($searchHay) ?>">
        <div class="ev-card <?= $isCur ? 'is-current' : '' ?> <?= !$canOpen ? 'opacity-75' : '' ?>">
          <div class="ev-card-banner"></div>
          <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex align-items-start gap-3 mb-3">
              <div class="ev-card-logo">
                <?php if ($cLogo !== ''): ?>
                  <img src="<?= $cLogo ?>" alt="Logo">
                <?php else: ?>
                  <i class="fas fa-award fa-lg text-secondary opacity-50"></i>
                <?php endif; ?>
              </div>
              <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                  <span class="badge bg-light text-dark border" style="font-size:10px;"><?= e($t->tahun) ?></span>
                  <?php if ($isCur): ?>
                    <span class="badge bg-danger" style="font-size:10px;"><i class="fas fa-check-circle me-1"></i>Sesi Aktif</span>
                  <?php endif; ?>
                  <?php if ($t->is_active): ?>
                    <span class="badge bg-success" style="font-size:10px;"><i class="fas fa-star me-1"></i>Default</span>
                  <?php else: ?>
                    <span class="badge bg-secondary bg-opacity-25 text-dark" style="font-size:10px;">Arsip</span>
                  <?php endif; ?>
                  <?php if (!empty($is_admin)): ?>
                    <?php if ($canOpen): ?>
                      <span class="badge bg-primary" style="font-size:10px;"><i class="fas fa-user-check me-1"></i>Milik Anda</span>
                    <?php else: ?>
                      <span class="badge bg-light text-muted border" style="font-size:10px;"><i class="fas fa-lock me-1"></i>Hanya Lihat</span>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
                <h6 class="fw-bold mb-0 text-dark" style="line-height:1.3;"><?= e($t->nama) ?></h6>
              </div>
            </div>

            <div class="small text-muted mb-3" style="line-height:1.55;">
              <div><i class="fas fa-map-marker-alt text-danger me-2" style="width:12px;"></i><?= e($t->tempat ?: 'Lokasi belum diisi') ?></div>
              <div><i class="far fa-calendar-alt text-primary me-2" style="width:12px;"></i><?= tgl_indo($t->tanggal_mulai) ?> &ndash; <?= tgl_indo($t->tanggal_selesai) ?></div>
              <?php if (!empty($t->technical_delegate) || !empty($t->ketua_panitia)): ?>
                <div class="text-truncate"><i class="fas fa-user-tie text-secondary me-2" style="width:12px;"></i>TD: <?= e($t->technical_delegate ?: '-') ?> &middot; Ketua: <?= e($t->ketua_panitia ?: '-') ?></div>
              <?php endif; ?>
            </div>

            <div class="ev-stat-strip mb-3 mt-auto">
              <div>
                <div class="ev-stat-val"><?= (int)$st['kontingen'] ?></div>
                <div class="ev-stat-lbl">Kontingen</div>
              </div>
              <div style="border-left:1px solid #e2e8f0;border-right:1px solid #e2e8f0;">
                <div class="ev-stat-val text-danger"><?= (int)$st['peserta'] ?></div>
                <div class="ev-stat-lbl">Peserta</div>
              </div>
              <div>
                <div class="ev-stat-val text-primary"><?= (int)$st['partai'] ?></div>
                <div class="ev-stat-lbl">Partai</div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
              <?php if ($canOpen): ?>
                <div class="d-flex gap-1 flex-grow-1">
                  <?php if (!$isCur): ?>
                    <a href="<?= site_url('turnamen/switch_to/' . $t->id) ?>" class="btn btn-sm btn-danger fw-semibold flex-grow-1">
                      <i class="fas fa-exchange-alt me-1"></i>Beralih Sesi
                    </a>
                  <?php else: ?>
                    <a href="#cardEditIdentitas" class="btn btn-sm btn-outline-dark fw-semibold flex-grow-1">
                      <i class="fas fa-sliders-h me-1"></i>Edit Identitas
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($is_superadmin) && !$t->is_active): ?>
                    <a href="<?= site_url('turnamen/set_default/' . $t->id) ?>" class="btn btn-sm btn-light border" title="Jadikan Event Default">
                      <i class="far fa-star text-warning"></i>
                    </a>
                  <?php endif; ?>
                </div>
                <form method="post" action="<?= site_url('turnamen/delete/' . $t->id) ?>" class="d-inline"
                      onsubmit="return openResetSecurityModal(this, 'PERINGATAN: Hapus total event <?= e($t->nama) ?> beserta SELURUH data peserta, undian, dan jadwalnya? Masukkan password akun login Anda untuk melanjutkan.', {
                        headerClass: 'bg-danger text-white',
                        title: 'Konfirmasi Hapus Event',
                        label: 'Password Akun',
                        btnClass: 'btn-danger',
                        btnIcon: 'fas fa-trash-alt',
                        btnText: 'Verifikasi & Hapus Event'
                      })">
                  <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Event">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                </form>
              <?php else: ?>
                <button type="button" class="btn btn-sm btn-light border text-muted w-100" disabled title="Anda hanya dapat membuka turnamen yang Anda buat sendiri">
                  <i class="fas fa-lock me-1"></i>Tidak Dapat Dibuka (Bukan Milik Anda)
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- VIEW 2: TABEL RINGKAS (OPSI ALTERNATIF) -->
  <div id="eventTableView" class="card border-0 shadow-sm" style="display:none;">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr class="small">
            <th class="text-center" style="width:42px;">#</th>
            <th>Nama Event</th>
            <th class="text-center" style="width:70px;">Tahun</th>
            <th>Tempat &amp; Jadwal</th>
            <th class="text-center" style="width:150px;">Statistik</th>
            <th class="text-center" style="width:90px;">Status</th>
            <th class="text-end" style="width:210px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; foreach ($all_turnamen as $t):
            $isCur   = ((int)$t->id === (int)$turnamen_id);
            $canOpen = !empty($is_superadmin) || in_array((int)$t->id, $accIds, TRUE);
            $st      = isset($tStats[(int)$t->id]) ? $tStats[(int)$t->id] : array('kontingen'=>0,'peserta'=>0,'partai'=>0);
            $searchHay = strtolower(trim($t->nama . ' ' . $t->tempat . ' ' . $t->tahun . ' ' . $t->technical_delegate));
          ?>
            <tr class="event-search-item <?= $isCur ? 'table-warning bg-opacity-25' : '' ?>" data-search="<?= e($searchHay) ?>">
              <td class="text-center fw-semibold"><?= $no++ ?></td>
              <td>
                <div class="fw-bold"><?= e($t->nama) ?></div>
                <?php if ($isCur): ?><span class="badge bg-danger" style="font-size:10px;">Sesi Aktif</span><?php endif; ?>
              </td>
              <td class="text-center"><?= e($t->tahun) ?></td>
              <td class="small">
                <div class="fw-semibold"><?= e($t->tempat ?: '-') ?></div>
                <div class="text-muted"><?= tgl_indo($t->tanggal_mulai) ?> &ndash; <?= tgl_indo($t->tanggal_selesai) ?></div>
              </td>
              <td class="text-center small">
                <span class="badge bg-light text-dark border"><?= (int)$st['kontingen'] ?> Kt</span>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle"><?= (int)$st['peserta'] ?> Pes</span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><?= (int)$st['partai'] ?> Pt</span>
              </td>
              <td class="text-center">
                <?= $t->is_active ? '<span class="badge bg-success">Default</span>' : '<span class="badge bg-light text-dark border">Arsip</span>' ?>
              </td>
              <td class="text-end">
                <?php if ($canOpen): ?>
                  <?php if (!$isCur): ?>
                    <a href="<?= site_url('turnamen/switch_to/' . $t->id) ?>" class="btn btn-sm btn-outline-danger">Beralih</a>
                  <?php endif; ?>
                  <?php if (!empty($is_superadmin)): ?>
                    <a href="<?= site_url('turnamen/set_default/' . $t->id) ?>" class="btn btn-sm btn-light border">Default</a>
                  <?php endif; ?>
                  <form method="post" action="<?= site_url('turnamen/delete/' . $t->id) ?>" class="d-inline"
                        onsubmit="return openResetSecurityModal(this, 'PERINGATAN: Hapus total event <?= e($t->nama) ?> beserta SELURUH data peserta, undian, dan jadwalnya? Masukkan password akun login Anda untuk melanjutkan.', {
                          headerClass: 'bg-danger text-white',
                          title: 'Konfirmasi Hapus Event',
                          label: 'Password Akun',
                          btnClass: 'btn-danger',
                          btnIcon: 'fas fa-trash',
                          btnText: 'Verifikasi & Hapus Event'
                        })">
                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Event"><i class="fas fa-trash"></i></button>
                  </form>
                <?php else: ?>
                  <span class="badge bg-light text-muted border"><i class="fas fa-lock me-1"></i>Bukan Milik Anda</span>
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

<!-- FORM EDIT IDENTITAS EVENT AKTIF -->
<?php if ($active_turnamen): ?>
<div class="card border-0 shadow-sm mb-4" id="cardEditIdentitas">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <div>
      <h6 class="fw-bold mb-0"><i class="fas fa-id-card me-2 text-danger"></i>Pengaturan Identitas &amp; Logo Event Aktif</h6>
      <div class="small text-muted">Perubahan nama, tempat, tanggal, dan logo otomatis berlaku pada seluruh Kop Jadwal, PDF, Excel, Report, dan Blanko Keabsahan.</div>
    </div>
    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-3 py-2">Event #<?= (int)$active_turnamen->id ?></span>
  </div>
  <form method="post" action="<?= site_url('turnamen/save') ?>" enctype="multipart/form-data" class="card-body p-4">
    <input type="hidden" name="id" value="<?= (int)$active_turnamen->id ?>">

    <?php
      $kopCatalog   = function_exists('kop_templates_catalog') ? kop_templates_catalog() : array();
      $activeKopKey = function_exists('get_kop_template_key') ? get_kop_template_key($active_turnamen) : 'classic_ipsi';
      $activeKopCfg = isset($kopCatalog[$activeKopKey]) ? $kopCatalog[$activeKopKey] : reset($kopCatalog);
    ?>
    <input type="hidden" name="kop_template" id="inpKopTemplate" value="<?= e($activeKopKey) ?>">

    <!-- Live Preview Kop Resmi -->
    <?php
      $wrapExtraBorder = '';
      if (!empty($activeKopCfg['border_left']))  $wrapExtraBorder .= 'border-left:' . e($activeKopCfg['border_left']) . ';';
      if (!empty($activeKopCfg['border_right'])) $wrapExtraBorder .= 'border-right:' . e($activeKopCfg['border_right']) . ';';
      $eyebrowStyle = 'font-size:9px;font-weight:800;letter-spacing:1.4px;color:' . e($activeKopCfg['eyebrow_color']) . ';';
      if ($activeKopCfg['eyebrow_bg'] !== 'transparent') {
        $eyebrowStyle .= 'display:inline-block;background:' . e($activeKopCfg['eyebrow_bg']) . ';padding:' . e($activeKopCfg['eyebrow_pad']) . ';border-radius:999px;margin-bottom:3px;';
      }
      $kopCatCounts = array('all' => count($kopCatalog), 'resmi' => 0, 'silat' => 0, 'gelap' => 0, 'modern' => 0);
      foreach ($kopCatalog as $kc) {
        $catKey = isset($kc['category']) ? $kc['category'] : 'resmi';
        if (isset($kopCatCounts[$catKey])) $kopCatCounts[$catKey]++;
      }
    ?>
    <div id="kopLiveWrap" class="ev-kop-preview" style="border:<?= e($activeKopCfg['border']) ?>;<?= $wrapExtraBorder ?>border-radius:<?= e($activeKopCfg['radius']) ?>;background:<?= e($activeKopCfg['body_bg']) ?>;box-shadow:<?= e($activeKopCfg['box_shadow']) ?>;font-family:<?= e($activeKopCfg['font_family']) ?>;">
      <div id="kopLiveAccent" class="ev-kop-preview-accent" style="height:<?= e($activeKopCfg['accent_height']) ?>;background:<?= e($activeKopCfg['accent_bg']) ?>;"></div>
      <div id="kopLiveBody" class="ev-kop-preview-body" style="background:<?= e($activeKopCfg['body_bg']) ?>;<?= $activeKopCfg['bottom_bar'] !== 'none' ? 'border-bottom:' . e($activeKopCfg['bottom_bar']) . ';' : '' ?>">
        <div id="kopLiveLogoBox1" class="ev-kop-preview-logo" style="background:<?= e($activeKopCfg['logo_bg']) ?>;padding:<?= e($activeKopCfg['logo_pad']) ?>;border-radius:<?= e($activeKopCfg['logo_radius']) ?>;">
          <?php if (!empty($active_turnamen->logo_1)): ?>
            <img id="kopLiveLogo1" src="<?= base_url($active_turnamen->logo_1) . '?v=' . time() ?>" alt="Logo 1">
          <?php else: ?>
            <img id="kopLiveLogo1" src="" alt="" style="display:none;">
          <?php endif; ?>
        </div>
        <div id="kopLiveTextBox" class="flex-grow-1" style="text-align:<?= e($activeKopCfg['text_align']) ?>;<?= $activeKopCfg['text_align'] === 'left' ? 'padding-left:6px;' : '' ?>">
          <div id="kopLiveEyebrow" style="<?= $eyebrowStyle ?>">PRATINJAU KOP RESMI TURNAMEN</div>
          <div id="kopLiveNama" class="fw-bold text-uppercase" style="font-size:15px;color:<?= e($activeKopCfg['title_color']) ?>;letter-spacing:<?= e($activeKopCfg['title_tracking']) ?>;"><?= e($active_turnamen->nama) ?></div>
          <div id="kopLiveNama2" class="fw-bold text-uppercase" style="font-size:14px;color:<?= e($activeKopCfg['title_color']) ?>;letter-spacing:<?= e($activeKopCfg['title_tracking']) ?>;<?= empty($active_turnamen->nama_baris_2) ? 'display:none;' : '' ?>"><?= e($active_turnamen->nama_baris_2 ?? '') ?></div>
          <div id="kopLiveSub" class="small fw-semibold text-uppercase" style="color:<?= e($activeKopCfg['sub_color']) ?>;"><?= e($active_turnamen->tempat ?: '-') ?> &middot; <?= tgl_indo($active_turnamen->tanggal_mulai) ?></div>
        </div>
        <div id="kopLiveLogoBox2" class="ev-kop-preview-logo" style="background:<?= e($activeKopCfg['logo_bg']) ?>;padding:<?= e($activeKopCfg['logo_pad']) ?>;border-radius:<?= e($activeKopCfg['logo_radius']) ?>;">
          <?php
            $kopRightSrc = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) . '?v=' . time() : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) . '?v=' . time() : '');
          ?>
          <img id="kopLiveLogo2" src="<?= $kopRightSrc ?>" alt="Logo 2" style="<?= $kopRightSrc === '' ? 'display:none;' : '' ?>">
        </div>
      </div>
    </div>

    <!-- Pilihan Template Kop / Header Resmi -->
    <div class="kop-tpl-picker-wrap">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div>
          <div class="fw-bold text-dark" style="font-size:12.5px;">
            <i class="fas fa-palette text-danger me-1"></i>Pilih Template Header / Kop Resmi
            <span class="badge bg-danger ms-1" style="font-size:10px;"><?= count($kopCatalog) ?> Pilihan</span>
          </div>
          <div class="text-muted" style="font-size:11px;">Klik salah satu template untuk pratinjau langsung di atas, lalu klik <strong>Simpan Perubahan</strong> agar berlaku di seluruh Kop PDF, Jadwal, Report, &amp; Blanko Keabsahan.</div>
        </div>
        <span id="kopSelectedBadge" class="badge bg-dark px-2 py-1" style="font-size:11px;">
          Aktif: <?= e($activeKopCfg['name']) ?>
        </span>
      </div>

      <div class="kop-cat-tabs">
        <button type="button" class="kop-cat-btn is-active" data-kop-cat="all" onclick="filterKopCategory('all', this)">Semua (<?= $kopCatCounts['all'] ?>)</button>
        <button type="button" class="kop-cat-btn" data-kop-cat="resmi" onclick="filterKopCategory('resmi', this)">Klasik &amp; Resmi (<?= $kopCatCounts['resmi'] ?>)</button>
        <button type="button" class="kop-cat-btn" data-kop-cat="silat" onclick="filterKopCategory('silat', this)">Pencak Silat &amp; Arena (<?= $kopCatCounts['silat'] ?>)</button>
        <button type="button" class="kop-cat-btn" data-kop-cat="gelap" onclick="filterKopCategory('gelap', this)">Gelap &amp; Elegan (<?= $kopCatCounts['gelap'] ?>)</button>
        <button type="button" class="kop-cat-btn" data-kop-cat="modern" onclick="filterKopCategory('modern', this)">Modern &amp; Cerah (<?= $kopCatCounts['modern'] ?>)</button>
      </div>

      <div class="kop-tpl-grid">
        <?php foreach ($kopCatalog as $tKey => $tCfg):
          $isSel = ($tKey === $activeKopKey);
          $miniExtraBorder = '';
          if (!empty($tCfg['border_left']))  $miniExtraBorder .= 'border-left:' . e($tCfg['border_left']) . ';';
          if (!empty($tCfg['border_right'])) $miniExtraBorder .= 'border-right:' . e($tCfg['border_right']) . ';';
          $miniEyeStyle = 'font-size:6px;font-weight:800;letter-spacing:0.5px;color:' . e($tCfg['eyebrow_color']) . ';';
          if ($tCfg['eyebrow_bg'] !== 'transparent') {
            $miniEyeStyle .= 'display:inline-block;background:' . e($tCfg['eyebrow_bg']) . ';padding:1px 6px;border-radius:999px;margin-bottom:1px;';
          }
        ?>
          <button type="button"
                  class="kop-tpl-card <?= $isSel ? 'is-selected' : '' ?>"
                  data-kop-key="<?= e($tKey) ?>"
                  data-kop-cat="<?= e($tCfg['category']) ?>"
                  onclick="selectKopTemplate('<?= e($tKey) ?>')">
            <span class="kop-tpl-check"><i class="fas fa-check"></i></span>
            <div class="kop-tpl-mini" style="border:<?= e($tCfg['border']) ?>;<?= $miniExtraBorder ?>border-radius:<?= e($tCfg['radius']) ?>;background:<?= e($tCfg['body_bg']) ?>;font-family:<?= e($tCfg['font_family']) ?>;">
              <div style="height:<?= e($tCfg['accent_height']) ?>;background:<?= e($tCfg['accent_bg']) ?>;"></div>
              <div class="kop-tpl-mini-body" style="background:<?= e($tCfg['body_bg']) ?>;<?= $tCfg['bottom_bar'] !== 'none' ? 'border-bottom:' . e($tCfg['bottom_bar']) . ';' : '' ?>">
                <span class="kop-tpl-mini-dot" style="background:<?= $tCfg['is_dark'] ? 'rgba(255,255,255,0.9)' : '#cbd5e1' ?>;border:1px solid <?= e($tCfg['eyebrow_color']) ?>;"></span>
                <div class="kop-tpl-mini-lines" style="text-align:<?= e($tCfg['text_align']) ?>;">
                  <div style="<?= $miniEyeStyle ?>">KOP TURNAMEN</div>
                  <div style="font-size:8.5px;font-weight:900;color:<?= e($tCfg['title_color']) ?>;line-height:1.15;">PENCAK SILAT</div>
                  <div style="font-size:6.5px;font-weight:600;color:<?= e($tCfg['sub_color']) ?>;">VENUE &middot; 2026</div>
                </div>
                <span class="kop-tpl-mini-dot" style="background:<?= $tCfg['is_dark'] ? 'rgba(255,255,255,0.9)' : '#cbd5e1' ?>;border:1px solid <?= e($tCfg['eyebrow_color']) ?>;"></span>
              </div>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-1">
              <div class="kop-tpl-name"><?= e($tCfg['name']) ?></div>
              <span class="badge bg-light text-dark border" style="font-size:9px;"><?= e($tCfg['tag']) ?></span>
            </div>
            <div class="kop-tpl-desc"><?= e($tCfg['desc']) ?></div>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="ev-section-title">1. Informasi Utama &amp; Jadwal</div>
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Nama Event / Turnamen (Baris 1) *</label>
        <input type="text" name="nama" id="inpEditNama" value="<?= e($active_turnamen->nama) ?>" class="form-control" required oninput="syncLiveKop()">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Nama Event / Turnamen (Baris 2)</label>
        <input type="text" name="nama_baris_2" id="inpEditNama2" value="<?= e($active_turnamen->nama_baris_2 ?? '') ?>" class="form-control" placeholder="Opsional (ditampilkan di baris ke-2 pada kop)" oninput="syncLiveKop()">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Tahun</label>
        <input type="number" name="tahun" value="<?= e($active_turnamen->tahun) ?>" class="form-control">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Tempat / Venue</label>
        <input type="text" name="tempat" id="inpEditTempat" value="<?= e($active_turnamen->tempat) ?>" class="form-control" oninput="syncLiveKop()">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Tanggal Mulai</label>
        <input type="date" name="tanggal_mulai" value="<?= e($active_turnamen->tanggal_mulai) ?>" class="form-control">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Tanggal Selesai</label>
        <input type="date" name="tanggal_selesai" value="<?= e($active_turnamen->tanggal_selesai) ?>" class="form-control">
      </div>
      <div class="col-md-12">
        <div class="form-check form-switch p-2 px-3 bg-light border rounded-3 w-100 d-flex align-items-center justify-content-between">
          <label class="form-check-label small fw-semibold mb-0" for="swDaftar">Status Pendaftaran Event Terbuka</label>
          <input class="form-check-input m-0" type="checkbox" name="pendaftaran_terbuka" value="1" id="swDaftar" <?= $active_turnamen->pendaftaran_terbuka ? 'checked' : '' ?>>
        </div>
      </div>
    </div>

    <div class="ev-section-title">2. Struktur Panitia &amp; Kontak</div>
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Technical Delegate (TD)</label>
        <input type="text" name="technical_delegate" value="<?= e($active_turnamen->technical_delegate) ?>" class="form-control" placeholder="Nama lengkap TD">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Ketua Panitia Pelaksana</label>
        <input type="text" name="ketua_panitia" value="<?= e($active_turnamen->ketua_panitia) ?>" class="form-control" placeholder="Nama Ketua Panitia">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">No. WhatsApp Panitia</label>
        <input type="text" name="wa_panitia" value="<?= e($active_turnamen->wa_panitia) ?>" class="form-control" placeholder="Contoh: 0812xxxxxxxx">
      </div>
    </div>

    <div class="ev-section-title">3. Logo Turnamen (Custom 1&ndash;3 Logo)</div>
    <div class="text-muted small mb-3">Format PNG/JPG/WEBP transparan disarankan (maks. 3 MB per logo). Logo 1 tampil di sisi kiri Kop, Logo 2 di sisi kanan Kop.</div>
    <div class="row g-3 mb-4">
      <?php
      $logoSlots = array(
          1 => array('title' => 'Logo 1 (Utama / Kiri)', 'field' => 'logo_1'),
          2 => array('title' => 'Logo 2 (Event / Kanan)', 'field' => 'logo_2'),
          3 => array('title' => 'Logo 3 (Tambahan / Sponsor)', 'field' => 'logo_3'),
      );
      foreach ($logoSlots as $sNum => $sInfo):
          $fName = $sInfo['field'];
          $currLogo = !empty($active_turnamen->$fName) ? $active_turnamen->$fName : '';
      ?>
        <div class="col-md-4">
          <div class="ev-logo-drop">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small fw-bold text-dark"><?= $sInfo['title'] ?></span>
              <?php if ($currLogo !== ''): ?>
                <a href="<?= site_url('turnamen/delete_logo/' . $active_turnamen->id . '/' . $sNum) ?>"
                   class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:11px;"
                   onclick="return confirm('Hapus Logo <?= $sNum ?>?')">
                  <i class="fas fa-trash-alt me-1"></i>Hapus
                </a>
              <?php endif; ?>
            </div>
            <div class="ev-logo-stage">
              <?php if ($currLogo !== ''): ?>
                <img id="previewLogo<?= $sNum ?>" src="<?= base_url($currLogo) . '?v=' . time() ?>" alt="Logo <?= $sNum ?>">
              <?php else: ?>
                <img id="previewLogo<?= $sNum ?>" src="" alt="Preview Logo <?= $sNum ?>" style="display:none;">
                <span id="placeholderLogo<?= $sNum ?>" class="text-muted small text-center"><i class="fas fa-cloud-upload-alt fa-lg d-block mb-1 opacity-50"></i>Pilih file logo</span>
              <?php endif; ?>
            </div>
            <input type="file" name="logo_<?= $sNum ?>" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp,.gif" onchange="previewEventLogo(this, <?= $sNum ?>)">
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-end pt-3 border-top">
      <button type="submit" class="btn btn-danger fw-bold px-4">
        <i class="fas fa-save me-1"></i> Simpan Perubahan Identitas
      </button>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- MODAL BUAT TURNAMEN BARU (UPGRADED MODAL-LG DENGAN UPLOAD LOGO LANGSUNG) -->
<?php if ($is_global_user): ?>
<div class="modal fade" id="modalTurnamenBaru" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" action="<?= site_url('turnamen/save') ?>" enctype="multipart/form-data" class="modal-content border-0 shadow-lg overflow-hidden">
      <div class="modal-header text-white border-0" style="background:linear-gradient(125deg,#0f172a 0%,#991b1b 100%);">
        <div>
          <h5 class="modal-title fw-bold mb-0"><i class="fas fa-trophy text-warning me-2"></i>Buat Turnamen / Event Baru</h5>
          <div class="small text-white-50">Event baru otomatis terisolasi (data kontingen, peserta, undian &amp; jadwal terpisah) dan langsung diaktifkan.</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" name="id" value="0">

        <div class="ev-section-title">1. Informasi Utama Turnamen</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Event / Turnamen (Baris 1) *</label>
            <input type="text" name="nama" class="form-control" placeholder="Contoh: KEJUARAAN PENCAK SILAT" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Event / Turnamen (Baris 2)</label>
            <input type="text" name="nama_baris_2" class="form-control" placeholder="Contoh: PIALA GUBERNUR 2026 (Opsional)">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tahun Pelaksanaan</label>
            <input type="number" name="tahun" value="<?= date('Y') ?>" class="form-control">
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-semibold">Tempat / Venue</label>
            <input type="text" name="tempat" class="form-control" placeholder="Contoh: GOR Sritex Arena Surakarta">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" class="form-control">
          </div>
        </div>

        <div class="ev-section-title mt-3">2. Struktur Panitia &amp; Kontak</div>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Technical Delegate (TD)</label>
            <input type="text" name="technical_delegate" class="form-control" placeholder="Nama TD">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Ketua Panitia</label>
            <input type="text" name="ketua_panitia" class="form-control" placeholder="Nama Ketua Panitia">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">WhatsApp Panitia</label>
            <input type="text" name="wa_panitia" class="form-control" placeholder="08xxxxxxxxxx">
          </div>
        </div>

        <div class="ev-section-title mt-3">3. Upload Logo Turnamen (Opsional)</div>
        <div class="row g-2 mb-3">
          <?php
            $newLogoSlots = array(
              1 => 'Logo 1 (Kiri)',
              2 => 'Logo 2 (Event / Kanan)',
              3 => 'Logo 3 (Sponsor)',
            );
            foreach ($newLogoSlots as $ns => $nlbl):
          ?>
            <div class="col-md-4">
              <div class="ev-logo-drop p-2">
                <div class="small fw-bold text-dark mb-1"><?= $nlbl ?></div>
                <div class="ev-logo-stage" style="height:68px;margin-bottom:6px;">
                  <img id="newPreviewLogo<?= $ns ?>" src="" alt="" style="max-height:58px;display:none;">
                  <span id="newPhLogo<?= $ns ?>" class="text-muted" style="font-size:11px;"><i class="fas fa-image me-1"></i>Belum dipilih</span>
                </div>
                <input type="file" name="logo_<?= $ns ?>" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp,.gif" onchange="previewNewLogo(this, <?= $ns ?>)">
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="form-check form-switch p-2 px-3 bg-light border rounded-3 d-flex align-items-center justify-content-between">
          <label class="form-check-label small fw-semibold mb-0" for="swNewDaftar">Buka Pendaftaran Peserta Segera</label>
          <input class="form-check-input m-0" type="checkbox" name="pendaftaran_terbuka" value="1" id="swNewDaftar" checked>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger fw-bold px-4"><i class="fas fa-plus-circle me-1"></i>Buat &amp; Aktifkan Event</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
var KOP_TEMPLATES_DATA = <?= json_encode(function_exists('kop_templates_catalog') ? kop_templates_catalog() : array()) ?>;

function filterKopCategory(cat, btn) {
  var btns = document.querySelectorAll('.kop-cat-btn');
  for (var i = 0; i < btns.length; i++) btns[i].classList.remove('is-active');
  if (btn) btn.classList.add('is-active');

  var cards = document.querySelectorAll('.kop-tpl-card');
  for (var j = 0; j < cards.length; j++) {
    var c = cards[j].getAttribute('data-kop-cat') || '';
    cards[j].style.display = (cat === 'all' || c === cat) ? '' : 'none';
  }
}

function selectKopTemplate(key) {
  var cfg = KOP_TEMPLATES_DATA[key];
  if (!cfg) return;

  var inp = document.getElementById('inpKopTemplate');
  if (inp) inp.value = key;

  var wrap    = document.getElementById('kopLiveWrap');
  var accent  = document.getElementById('kopLiveAccent');
  var body    = document.getElementById('kopLiveBody');
  var textBox = document.getElementById('kopLiveTextBox');
  var eyebrow = document.getElementById('kopLiveEyebrow');
  var nama    = document.getElementById('kopLiveNama');
  var nama2   = document.getElementById('kopLiveNama2');
  var sub     = document.getElementById('kopLiveSub');
  var box1    = document.getElementById('kopLiveLogoBox1');
  var box2    = document.getElementById('kopLiveLogoBox2');
  var badge   = document.getElementById('kopSelectedBadge');

  if (wrap) {
    wrap.style.border       = cfg.border;
    wrap.style.borderLeft   = cfg.border_left  ? cfg.border_left  : '';
    wrap.style.borderRight  = cfg.border_right ? cfg.border_right : '';
    wrap.style.borderRadius = cfg.radius;
    wrap.style.background   = cfg.body_bg;
    wrap.style.boxShadow    = cfg.box_shadow;
    wrap.style.fontFamily   = cfg.font_family;
  }
  if (accent) {
    accent.style.height     = cfg.accent_height;
    accent.style.background = cfg.accent_bg;
  }
  if (body) {
    body.style.background   = cfg.body_bg;
    body.style.borderBottom = (cfg.bottom_bar && cfg.bottom_bar !== 'none') ? cfg.bottom_bar : 'none';
  }
  if (textBox) {
    textBox.style.textAlign   = cfg.text_align || 'center';
    textBox.style.paddingLeft = (cfg.text_align === 'left') ? '6px' : '0';
  }
  if (eyebrow) {
    eyebrow.style.color        = cfg.eyebrow_color;
    eyebrow.style.background   = cfg.eyebrow_bg || 'transparent';
    eyebrow.style.padding      = (cfg.eyebrow_bg && cfg.eyebrow_bg !== 'transparent') ? cfg.eyebrow_pad : '0';
    eyebrow.style.display      = (cfg.eyebrow_bg && cfg.eyebrow_bg !== 'transparent') ? 'inline-block' : 'block';
    eyebrow.style.borderRadius = (cfg.eyebrow_bg && cfg.eyebrow_bg !== 'transparent') ? '999px' : '0';
    eyebrow.style.marginBottom = (cfg.eyebrow_bg && cfg.eyebrow_bg !== 'transparent') ? '3px' : '0';
  }
  if (nama)  { nama.style.color  = cfg.title_color; nama.style.letterSpacing  = cfg.title_tracking || '0.3px'; }
  if (nama2) { nama2.style.color = cfg.title_color; nama2.style.letterSpacing = cfg.title_tracking || '0.3px'; }
  if (sub)   sub.style.color = cfg.sub_color;
  if (box1) { box1.style.background = cfg.logo_bg; box1.style.padding = cfg.logo_pad; box1.style.borderRadius = cfg.logo_radius || '7px'; }
  if (box2) { box2.style.background = cfg.logo_bg; box2.style.padding = cfg.logo_pad; box2.style.borderRadius = cfg.logo_radius || '7px'; }
  if (badge) badge.textContent = 'Aktif: ' + cfg.name;

  var cards = document.querySelectorAll('.kop-tpl-card');
  for (var i = 0; i < cards.length; i++) {
    if (cards[i].getAttribute('data-kop-key') === key) {
      cards[i].classList.add('is-selected');
    } else {
      cards[i].classList.remove('is-selected');
    }
  }
}

function previewEventLogo(input, slot) {
  var img = document.getElementById('previewLogo' + slot);
  var ph  = document.getElementById('placeholderLogo' + slot);
  if (!input.files || !input.files[0]) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    if (img) { img.src = e.target.result; img.style.display = 'inline-block'; }
    if (ph) ph.style.display = 'none';
    if (slot === 1 || slot === 2) {
      var kopImg = document.getElementById('kopLiveLogo' + slot);
      if (kopImg) { kopImg.src = e.target.result; kopImg.style.display = 'inline-block'; }
    }
  };
  reader.readAsDataURL(input.files[0]);
}

function previewNewLogo(input, slot) {
  var img = document.getElementById('newPreviewLogo' + slot);
  var ph  = document.getElementById('newPhLogo' + slot);
  if (!input.files || !input.files[0]) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    if (img) { img.src = e.target.result; img.style.display = 'inline-block'; }
    if (ph) ph.style.display = 'none';
  };
  reader.readAsDataURL(input.files[0]);
}

function syncLiveKop() {
  var namaEl   = document.getElementById('inpEditNama');
  var nama2El  = document.getElementById('inpEditNama2');
  var tempatEl = document.getElementById('inpEditTempat');
  var kopNama  = document.getElementById('kopLiveNama');
  var kopNama2 = document.getElementById('kopLiveNama2');
  var kopSub   = document.getElementById('kopLiveSub');
  if (namaEl && kopNama) kopNama.textContent = namaEl.value || 'NAMA TURNAMEN';
  if (nama2El && kopNama2) {
    var v2 = (nama2El.value || '').trim();
    kopNama2.textContent = v2;
    kopNama2.style.display = v2 !== '' ? '' : 'none';
  }
  if (tempatEl && kopSub) kopSub.textContent = (tempatEl.value || '-');
}

function switchEventView(mode) {
  var gView = document.getElementById('eventGridView');
  var tView = document.getElementById('eventTableView');
  var bGrid = document.getElementById('btnViewGrid');
  var bTbl  = document.getElementById('btnViewTable');
  if (!gView || !tView) return;
  if (mode === 'table') {
    gView.style.display = 'none';
    tView.style.display = 'block';
    bGrid.className = 'btn btn-outline-dark';
    bTbl.className  = 'btn btn-dark active';
  } else {
    gView.style.display = 'flex';
    tView.style.display = 'none';
    bGrid.className = 'btn btn-dark active';
    bTbl.className  = 'btn btn-outline-dark';
  }
}

function filterEventCards() {
  var q = (document.getElementById('searchEventInput').value || '').toLowerCase().trim();
  var items = document.querySelectorAll('.event-search-item');
  for (var i = 0; i < items.length; i++) {
    var hay = items[i].getAttribute('data-search') || '';
    items[i].style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
  }
}
</script>
