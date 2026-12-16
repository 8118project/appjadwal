<?php
  $tplImage = !empty($idcard_config['template_image']) ? $idcard_config['template_image'] : '';
  $layout   = $idcard_config['layout'];

  $exportParams = array_filter(array(
      'q'              => isset($filter['q']) ? $filter['q'] : '',
      'kategori_lomba' => isset($filter['kategori_lomba']) ? $filter['kategori_lomba'] : '',
      'kategori_id'    => isset($filter['kategori_id']) ? $filter['kategori_id'] : '',
      'kontingen_id'   => isset($filter['kontingen_id']) ? $filter['kontingen_id'] : '',
  ), function($v) { return $v !== null && $v !== ''; });
  if (!empty($jenjang_applied) && isset($filter['jenjang']) && is_array($filter['jenjang'])) {
      $exportParams['jenjang_applied'] = '1';
      if (!empty($filter['jenjang'])) {
          $exportParams['jenjang'] = $filter['jenjang'];
      }
  }
  $printQs = !empty($exportParams) ? ('?' . http_build_query($exportParams)) : '';

  $photoMap   = isset($photo_map) && is_array($photo_map) ? $photo_map : array();
  $photoCount = isset($photo_count) ? (int)$photo_count : 0;
  $findPhoto  = function($nama) use ($photoMap) {
      $key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', (string)$nama));
      if ($key !== '' && isset($photoMap[$key])) {
          return $photoMap[$key];
      }
      return '';
  };

  $sampleData = array(
      'nama'      => 'Ahmad Fauzi',
      'kontingen' => 'IPS Cabang Kota',
      'detail'    => 'TANDING • REMAJA • Kelas B • Putra',
      'photo_url' => '',
  );
  if (!empty($rows)) {
      $first = $rows[0];
      $lombaFirst = kategori_lomba_label(isset($first->kategori_lomba) ? $first->kategori_lomba : '', $first->kategori_jenis);
      $detailParts = array_filter(array(
          $lombaFirst,
          trim((string)$first->kategori_jenjang),
          trim((string)$first->kategori_nama),
          trim((string)$first->gender),
      ), function($v) { return $v !== ''; });
      $sampleData = array(
          'nama'      => $first->nama ?: '-',
          'kontingen' => $first->kontingen_nama ?: '-',
          'detail'    => !empty($detailParts) ? implode(' • ', $detailParts) : '-',
          'photo_url' => $findPhoto($first->nama),
      );
  }
?>

<style>
  .idcard-stage-wrap {
    display: flex;
    justify-content: center;
    align-items: center;
    background: #f1f5f9;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    padding: 20px;
    min-height: 360px;
  }
  .idcard-canvas {
    position: relative;
    width: 320px;
    background: #ffffff;
    border-radius: 8px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
    overflow: hidden;
    user-select: none;
    border: 1px solid #e2e8f0;
  }
  .idcard-canvas img.idcard-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    pointer-events: none;
  }
  .idcard-placeholder {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    font-size: 13px;
    text-align: center;
    padding: 24px;
    pointer-events: none;
    background: linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
  }
  .idcard-field-item {
    position: absolute;
    cursor: move;
    padding: 2px 6px;
    border: 1px dashed transparent;
    border-radius: 4px;
    line-height: 1.25;
    word-wrap: break-word;
    z-index: 4;
    transition: border-color 0.15s, background-color 0.15s;
  }
  .idcard-field-item.is-custom-text {
    z-index: 2;
  }
  .idcard-field-item:hover,
  .idcard-field-item.is-selected {
    border-color: #2563eb;
    background-color: rgba(37, 99, 235, 0.08);
  }
  .idcard-field-item.is-hidden,
  .idcard-photo-item.is-hidden {
    display: none;
  }
  .idcard-photo-item {
    position: absolute;
    cursor: move;
    transform: translate(-50%, -50%);
    z-index: 3;
    overflow: hidden;
    border: 1px dashed rgba(37, 99, 235, 0.5);
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .idcard-photo-item.is-selected {
    border: 2px solid #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
  }
  .idcard-photo-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    pointer-events: none;
  }
  .idcard-photo-empty {
    font-size: 10px;
    color: #64748b;
    text-align: center;
    padding: 4px;
    line-height: 1.2;
    pointer-events: none;
  }
  .field-pill-btn {
    font-size: 12px;
    padding: 4px 10px;
    border-radius: 999px;
  }
</style>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-id-card text-primary me-2"></i>ID Card Peserta</h1>
    <p class="page-subtitle">Upload master gambar ID Card dan atur posisi otomatis Nama, Kontingen, serta Kategori, Jenjang, Kelas &amp; Gender.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('peserta') ?>" class="btn btn-light border">
      <i class="fas fa-arrow-left me-1"></i> Daftar Peserta
    </a>
    <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalKolektifKontingen" <?= empty($kontingen) ? 'disabled' : '' ?>>
      <i class="fas fa-flag me-1"></i> Kolektif Kontingen
    </button>
    <button type="button" class="btn btn-outline-primary" id="btnPrintSelected" <?= empty($rows) ? 'disabled' : '' ?>>
      <i class="fas fa-check-square me-1"></i> Cetak Terpilih (<span id="selectedCount">0</span>)
    </button>
    <button type="button" class="btn btn-primary" id="btnPrintAll" <?= empty($rows) ? 'disabled' : '' ?>>
      <i class="fas fa-print me-1"></i> Cetak Semua (<?= count($rows) ?>)
    </button>
  </div>
</div>

<div class="row g-3 mb-3">
  <!-- KOLOM KIRI: UPLOAD MASTER & PENGATURAN POSISI -->
  <div class="col-lg-5">
    <!-- Upload Master Gambar -->
    <div class="card mb-3">
      <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-image text-primary me-2"></i>1. Upload Master Gambar ID Card</span>
        <?php if ($tplImage !== ''): ?>
          <span class="badge bg-success-subtle text-success">Template Aktif</span>
        <?php else: ?>
          <span class="badge bg-warning-subtle text-warning">Belum Ada Template</span>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= site_url('peserta/id_card_upload') ?>" enctype="multipart/form-data">
          <div class="mb-2">
            <label class="form-label small text-muted mb-1">Pilih Gambar Master (PNG / JPG / WEBP, maks. 5 MB)</label>
            <input type="file" name="master_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary">
              <i class="fas fa-upload me-1"></i> Upload Master ID Card
            </button>
            <?php if ($tplImage !== ''): ?>
              <a href="<?= site_url('peserta/id_card_delete_image') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus gambar master ID Card ini?')">
                <i class="fas fa-trash me-1"></i> Hapus
              </a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- Upload Folder Foto Peserta -->
    <div class="card mb-3">
      <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-user-circle text-primary me-2"></i>Foto Peserta (Otomatis Cocok Nama)</span>
        <span class="badge <?= $photoCount > 0 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>" id="photoCountBadge">
          <?= $photoCount ?> foto
        </span>
      </div>
      <div class="card-body">
        <p class="small text-muted mb-2">
          Pilih folder berisi foto peserta (nama file sesuai nama peserta, misal: <code>Ahmad Fauzi.jpg</code>). Sistem otomatis mencocokkan dengan nama peserta.
        </p>
        <input type="file" id="inputFolderPhotos" class="d-none" webkitdirectory directory multiple accept="image/png,image/jpeg,image/webp">
        <input type="file" id="inputMultiPhotos" class="d-none" multiple accept="image/png,image/jpeg,image/webp">
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-sm btn-outline-primary" id="btnPickPhotoFolder">
            <i class="fas fa-folder-open me-1"></i> Pilih Folder Foto
          </button>
          <button type="button" class="btn btn-sm btn-light border" id="btnPickMultiPhotos">
            <i class="fas fa-images me-1"></i> Pilih File Foto
          </button>
          <?php if ($photoCount > 0): ?>
            <a href="<?= site_url('peserta/id_card_clear_photos') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus semua foto peserta yang sudah diupload?')">
              <i class="fas fa-trash me-1"></i> Kosongkan
            </a>
          <?php endif; ?>
        </div>
        <div class="mt-2 d-none" id="photoUploadProgressWrap">
          <div class="progress" style="height:6px">
            <div class="progress-bar progress-bar-striped progress-bar-animated" id="photoUploadProgressBar" style="width:0%"></div>
          </div>
          <div class="small text-muted mt-1" id="photoUploadStatus">Mengupload...</div>
        </div>
      </div>
    </div>

    <!-- Pengaturan Posisi & Ukuran -->
    <div class="card">
      <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-sliders-h text-primary me-2"></i>2. Posisi &amp; Tampilan Teks</span>
        <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 small" id="btnResetLayout">Reset Default</button>
      </div>
      <div class="card-body">
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small text-muted mb-1">Lebar Kartu (mm)</label>
            <input type="number" id="cardWidthMm" class="form-control form-control-sm" min="40" max="210" step="0.5" value="<?= e($layout['card_width_mm']) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small text-muted mb-1">Tinggi Kartu (mm)</label>
            <input type="number" id="cardHeightMm" class="form-control form-control-sm" min="40" max="297" step="0.5" value="<?= e($layout['card_height_mm']) ?>">
          </div>
          <div class="col-12 d-flex flex-wrap gap-1">
            <button type="button" class="btn btn-light border btn-sm py-0 px-2 small preset-size" data-w="85" data-h="110">B3 (85×110 mm)</button>
            <button type="button" class="btn btn-light border btn-sm py-0 px-2 small preset-size" data-w="90" data-h="125">Portrait 90×125</button>
            <button type="button" class="btn btn-light border btn-sm py-0 px-2 small preset-size" data-w="100" data-h="140">Lanyard 100×140</button>
            <button type="button" class="btn btn-light border btn-sm py-0 px-2 small preset-size" data-w="85.6" data-h="54">Landscape 85.6×54</button>
          </div>
        </div>

        <hr class="my-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label class="form-label small text-muted mb-0">Pilih Elemen yang Diatur:</label>
          <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:11px" id="btnAddCustomText">
            <i class="fas fa-plus me-1"></i>Tambah Tulisan Custom
          </button>
        </div>
        <div class="d-flex flex-wrap gap-1 mb-3" id="fieldSelectorBtns">
          <button type="button" class="btn btn-sm field-pill-btn btn-outline-secondary" data-field="photo">
            <i class="fas fa-user-circle me-1"></i>Foto Peserta
          </button>
          <?php $firstKey = true; foreach ($layout['fields'] as $fKey => $fCfg): ?>
            <button type="button"
                    class="btn btn-sm field-pill-btn <?= $firstKey ? 'btn-primary' : 'btn-outline-secondary' ?>"
                    data-field="<?= e($fKey) ?>">
              <?= e($fCfg['label']) ?>
            </button>
          <?php $firstKey = false; endforeach; ?>
          <?php if (!empty($layout['custom_texts'])): foreach ($layout['custom_texts'] as $ct): ?>
            <button type="button"
                    class="btn btn-sm field-pill-btn btn-outline-secondary"
                    data-field="<?= e($ct['id']) ?>">
              <?= e($ct['text'] !== '' ? $ct['text'] : 'Custom') ?>
            </button>
          <?php endforeach; endif; ?>
        </div>

        <div id="fieldControlPanel" class="p-2.5 bg-light rounded border">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small" id="ctrlFieldLabel">Nama Peserta</strong>
            <div class="d-flex align-items-center gap-2">
              <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 d-none" style="font-size:11px" id="btnDeleteCustomText">
                <i class="fas fa-trash me-1"></i>Hapus
              </button>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlVisible">
                <label class="form-check-label small" for="ctrlVisible">Tampilkan</label>
              </div>
            </div>
          </div>
          <div class="mb-2 d-none" id="customTextRow">
            <label class="form-label small text-muted mb-0">Isi Tulisan Custom</label>
            <input type="text" id="ctrlCustomText" class="form-control form-control-sm" placeholder="Contoh: PESERTA / OFFICIAL / PANITIA">
          </div>
          <div class="row g-2 d-none mb-2" id="photoControlsRow">
            <div class="col-4">
              <label class="form-label small text-muted mb-0">Lebar Foto (%)</label>
              <input type="number" id="ctrlPhotoW" class="form-control form-control-sm" min="5" max="90" step="0.5">
            </div>
            <div class="col-4">
              <label class="form-label small text-muted mb-0">Tinggi Foto (%)</label>
              <input type="number" id="ctrlPhotoH" class="form-control form-control-sm" min="5" max="90" step="0.5">
            </div>
            <div class="col-4">
              <label class="form-label small text-muted mb-0">Sudut (px)</label>
              <input type="number" id="ctrlPhotoR" class="form-control form-control-sm" min="0" max="50" step="1">
            </div>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label small text-muted mb-0">Posisi X (%)</label>
                <button type="button" class="btn btn-link p-0 text-decoration-none" style="font-size:11px" id="btnCenterX">Tengah 50%</button>
              </div>
              <div class="d-flex align-items-center gap-1">
                <input type="range" id="rngX" class="form-range flex-grow-1" min="0" max="100" step="0.5">
                <input type="number" id="ctrlX" class="form-control form-control-sm" style="width:62px" min="0" max="100" step="0.5">
              </div>
            </div>
            <div class="col-6">
              <label class="form-label small text-muted mb-0">Posisi Y (%)</label>
              <div class="d-flex align-items-center gap-1">
                <input type="range" id="rngY" class="form-range flex-grow-1" min="0" max="100" step="0.5">
                <input type="number" id="ctrlY" class="form-control form-control-sm" style="width:62px" min="0" max="100" step="0.5">
              </div>
            </div>
            <div class="col-6 text-only-ctrl">
              <label class="form-label small text-muted mb-0">Lebar Kotak (%)</label>
              <div class="d-flex align-items-center gap-1">
                <input type="range" id="rngMaxW" class="form-range flex-grow-1" min="20" max="100" step="1">
                <input type="number" id="ctrlMaxW" class="form-control form-control-sm" style="width:62px" min="20" max="100" step="1">
              </div>
            </div>
            <div class="col-6 text-only-ctrl">
              <label class="form-label small text-muted mb-0">Font Maks (px)</label>
              <div class="d-flex align-items-center gap-1">
                <input type="range" id="rngSize" class="form-range flex-grow-1" min="6" max="36" step="0.5">
                <input type="number" id="ctrlSize" class="form-control form-control-sm" style="width:62px" min="6" max="48" step="0.5">
              </div>
            </div>
            <div class="col-6 text-only-ctrl">
              <label class="form-label small text-muted mb-0">Warna</label>
              <input type="color" id="ctrlColor" class="form-control form-control-sm form-control-color w-100">
            </div>
            <div class="col-6 text-only-ctrl">
              <label class="form-label small text-muted mb-0">Perataan</label>
              <select id="ctrlAlign" class="form-select form-select-sm">
                <option value="left">Kiri</option>
                <option value="center">Tengah</option>
                <option value="right">Kanan</option>
              </select>
            </div>
            <div class="col-12 d-flex flex-wrap gap-3 pt-1 text-only-ctrl">
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlSingleLine">
                <label class="form-check-label small" for="ctrlSingleLine">1 Baris Otomatis (Auto-fit)</label>
              </div>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlBold">
                <label class="form-check-label small" for="ctrlBold">Tebal (Bold)</label>
              </div>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="ctrlUppercase">
                <label class="form-check-label small" for="ctrlUppercase">HURUF BESAR</label>
              </div>
            </div>
          </div>
          <div class="mt-2 pt-2 border-top text-muted" style="font-size:11px">
            <i class="fas fa-arrows-alt me-1"></i> Tip: Gunakan slider, drag teks di preview, atau tombol panah keyboard (<code>↑ ↓ ← →</code>) untuk menggeser posisi dengan presisi.
          </div>
        </div>

        <form method="post" action="<?= site_url('peserta/id_card_save_layout') ?>" id="formSaveLayout" class="mt-3 d-flex align-items-center gap-2">
          <input type="hidden" name="layout_json" id="inputLayoutJson">
          <button type="submit" class="btn btn-sm btn-success" id="btnSaveLayout">
            <i class="fas fa-save me-1"></i> Simpan Posisi &amp; Tampilan
          </button>
          <span class="small text-success d-none" id="saveLayoutStatus"><i class="fas fa-check-circle me-1"></i>Tersimpan!</span>
        </form>
      </div>
    </div>

    <!-- Upload Folder Foto Peserta -->
    <div class="card mb-3">
      <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-user-circle text-primary me-2"></i>Foto Peserta (Otomatis Cocok Nama)</span>
        <span class="badge <?= $photoCount > 0 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>" id="photoCountBadge">
          <?= $photoCount ?> foto
        </span>
      </div>
      <div class="card-body">
        <p class="small text-muted mb-2">
          Pilih folder berisi foto peserta (nama file sesuai nama peserta, misal: <code>Ahmad Fauzi.jpg</code>). Sistem otomatis mencocokkan dengan nama peserta.
        </p>
        <input type="file" id="inputFolderPhotos" class="d-none" webkitdirectory directory multiple accept="image/png,image/jpeg,image/webp">
        <input type="file" id="inputMultiPhotos" class="d-none" multiple accept="image/png,image/jpeg,image/webp">
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-sm btn-outline-primary" id="btnPickPhotoFolder">
            <i class="fas fa-folder-open me-1"></i> Pilih Folder Foto
          </button>
          <button type="button" class="btn btn-sm btn-light border" id="btnPickMultiPhotos">
            <i class="fas fa-images me-1"></i> Pilih File Foto
          </button>
          <?php if ($photoCount > 0): ?>
            <a href="<?= site_url('peserta/id_card_clear_photos') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus semua foto peserta yang sudah diupload?')">
              <i class="fas fa-trash me-1"></i> Kosongkan
            </a>
          <?php endif; ?>
        </div>
        <div class="mt-2 d-none" id="photoUploadProgressWrap">
          <div class="progress" style="height:6px">
            <div class="progress-bar progress-bar-striped progress-bar-animated" id="photoUploadProgressBar" style="width:0%"></div>
          </div>
          <div class="small text-muted mt-1" id="photoUploadStatus">Mengupload...</div>
        </div>
      </div>
    </div>
  </div>

  <!-- KOLOM KANAN: LIVE PREVIEW -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white py-2.5 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold"><i class="fas fa-eye text-primary me-2"></i>Preview Master ID Card</span>
        <span class="small text-muted">Klik &amp; geser teks di kartu untuk menyesuaikan posisi</span>
      </div>
      <div class="card-body d-flex flex-column justify-content-center">
        <div class="idcard-stage-wrap">
          <div class="idcard-canvas" id="idcardCanvas">
            <?php if ($tplImage !== ''): ?>
              <img src="<?= base_url($tplImage) ?>?v=<?= time() ?>" alt="Master ID Card" class="idcard-bg">
            <?php else: ?>
              <div class="idcard-placeholder">
                <i class="fas fa-id-card fa-3x mb-2 opacity-50"></i>
                <div class="fw-semibold">Belum Ada Master Gambar ID Card</div>
                <div class="small">Upload gambar template di panel kiri agar otomatis tampil sebagai latar ID Card.</div>
              </div>
            <?php endif; ?>

            <div class="idcard-photo-item" data-field="photo" id="previewPhotoBox">
              <?php if ($sampleData['photo_url'] !== ''): ?>
                <img src="<?= base_url($sampleData['photo_url']) ?>" alt="Foto Peserta" id="previewPhotoImg">
                <div class="idcard-photo-empty d-none" id="previewPhotoEmpty"><i class="fas fa-user fa-lg mb-1 d-block"></i>Foto</div>
              <?php else: ?>
                <img src="" alt="Foto Peserta" id="previewPhotoImg" class="d-none">
                <div class="idcard-photo-empty" id="previewPhotoEmpty"><i class="fas fa-user fa-lg mb-1 d-block"></i>Foto</div>
              <?php endif; ?>
            </div>

            <?php foreach ($layout['fields'] as $fKey => $fCfg): ?>
              <div class="idcard-field-item <?= $fKey === 'nama' ? 'is-selected' : '' ?>"
                   data-field="<?= e($fKey) ?>"
                   id="previewField_<?= e($fKey) ?>">
                <?= e($sampleData[$fKey]) ?>
              </div>
            <?php endforeach; ?>
            <?php if (!empty($layout['custom_texts'])): foreach ($layout['custom_texts'] as $ct): ?>
              <div class="idcard-field-item is-custom-text"
                   data-field="<?= e($ct['id']) ?>"
                   id="previewField_<?= e($ct['id']) ?>">
                <?= e($ct['text']) ?>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
        <div class="mt-2 text-center small text-muted">
          Data contoh: <strong id="previewSampleLabel"><?= e($sampleData['nama']) ?></strong> — klik tombol <em>Preview</em> di tabel peserta bawah untuk mencoba data peserta lain.
        </div>
      </div>
    </div>
  </div>
</div>

<!-- SETINGAN LEMBARAN & URUTAN CETAK -->
<div class="card mb-3">
  <div class="card-body py-2.5">
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1"><i class="fas fa-sort-alpha-down me-1"></i>Urutan Kartu di Lembaran</label>
        <select id="printSort" class="form-select form-select-sm">
          <option value="kontingen_nama">Per Kontingen → Nama Peserta</option>
          <option value="kontingen_kelas">Per Kontingen → Kelas → Nama</option>
          <option value="kelas_nama" selected>Per Kelas → Nama Peserta</option>
          <option value="jenjang_kelas">Per Jenjang → Kelas → Nama</option>
          <option value="nama">Per Nama Peserta (A–Z)</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1"><i class="fas fa-file me-1"></i>Ukuran Kertas</label>
        <select id="printPaper" class="form-select form-select-sm">
          <option value="a4_portrait" selected>A4 Portrait</option>
          <option value="a4_landscape">A4 Landscape</option>
          <option value="f4_portrait">F4 / Folio Portrait</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Jarak Kartu (mm)</label>
        <input type="number" id="printGap" class="form-control form-control-sm" min="0" max="20" step="0.5" value="4">
      </div>
      <div class="col-md-5 d-flex flex-wrap gap-3 pb-1">
        <div class="form-check mb-0">
          <input class="form-check-input" type="checkbox" id="printGroupKontingen">
          <label class="form-check-label small" for="printGroupKontingen">Kelompokkan per Kontingen</label>
        </div>
        <div class="form-check mb-0">
          <input class="form-check-input" type="checkbox" id="printBreakKontingen">
          <label class="form-check-label small" for="printBreakKontingen">Pisah Halaman per Kontingen</label>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- FILTER & DAFTAR PESERTA -->
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('peserta/id_card') ?>" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Cari Nama / Kontingen</label>
        <input type="text" name="q" value="<?= e($filter['q']) ?>" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kategori Lomba</label>
        <select name="kategori_lomba" class="form-select form-select-sm">
          <option value="">-- Semua --</option>
          <?php foreach ($kategori_lomba_list as $kl): ?>
            <option value="<?= e($kl) ?>" <?= strtoupper((string)$filter['kategori_lomba']) === $kl ? 'selected' : '' ?>><?= e($kl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kategori / Kelas</label>
        <select name="kategori_id" class="form-select form-select-sm">
          <option value="">-- Semua Kelas --</option>
          <?php foreach ($kategori as $k): ?>
            <option value="<?= (int)$k->id ?>" <?= (int)$filter['kategori_id'] === (int)$k->id ? 'selected' : '' ?>>
              <?= e($k->nama . ' (' . $k->jenjang . ' - ' . $k->gender . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Kontingen</label>
        <select name="kontingen_id" class="form-select form-select-sm">
          <option value="">-- Semua Kontingen --</option>
          <?php foreach ($kontingen as $c): ?>
            <option value="<?= (int)$c->id ?>" <?= (int)$filter['kontingen_id'] === (int)$c->id ? 'selected' : '' ?>><?= e($c->nama) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
        <a href="<?= site_url('peserta/id_card') ?>" class="btn btn-sm btn-light border" title="Reset"><i class="fas fa-undo"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:40px" class="text-center">
            <input type="checkbox" class="form-check-input" id="checkAllPeserta" title="Pilih Semua">
          </th>
          <th style="width:50px">#</th>
          <th style="width:56px">Foto</th>
          <th>Nama</th>
          <th>Kontingen</th>
          <th>Kategori</th>
          <th>Jenjang</th>
          <th>Kelas</th>
          <th>Gender</th>
          <th class="text-end" style="width:170px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="10" class="text-center text-muted py-5">
              <i class="fas fa-id-card fa-2x mb-2 opacity-25 d-block"></i>
              Tidak ada data peserta yang sesuai filter.
            </td>
          </tr>
        <?php else: $no = 1; foreach ($rows as $r):
          $lombaRow = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', $r->kategori_jenis);
          $detailParts = array_filter(array(
              $lombaRow,
              trim((string)$r->kategori_jenjang),
              trim((string)$r->kategori_nama),
              trim((string)$r->gender),
          ), function($v) { return $v !== ''; });
          $matchedPhoto = $findPhoto($r->nama);
          $previewPayload = array(
              'nama'      => $r->nama ?: '-',
              'kontingen' => $r->kontingen_nama ?: '-',
              'detail'    => !empty($detailParts) ? implode(' • ', $detailParts) : '-',
              'photo_url' => $matchedPhoto !== '' ? base_url($matchedPhoto) : '',
          );
        ?>
          <tr>
            <td class="text-center">
              <input type="checkbox" class="form-check-input chk-peserta" value="<?= (int)$r->id ?>">
            </td>
            <td class="text-muted"><?= $no++ ?></td>
            <td>
              <?php if ($matchedPhoto !== ''): ?>
                <img src="<?= base_url($matchedPhoto) ?>" alt="" style="width:32px;height:38px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;" title="Foto cocok">
              <?php else: ?>
                <span class="badge bg-light text-muted border" title="Belum ada foto cocok">-</span>
              <?php endif; ?>
            </td>
            <td class="fw-semibold"><?= e($r->nama) ?></td>
            <td><?= e($r->kontingen_nama ?: '-') ?></td>
            <td><span class="badge <?= kategori_lomba_badge_class($lombaRow) ?> badge-pill"><?= e($lombaRow) ?></span></td>
            <td><?= e($r->kategori_jenjang ?: '-') ?></td>
            <td><?= e($r->kategori_nama ?: '-') ?></td>
            <td><span class="badge <?= $r->gender === 'Putri' ? 'bg-primary-soft' : 'bg-blue-soft' ?> badge-pill"><?= e($r->gender ?: '-') ?></span></td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-light border me-1"
                      onclick="loadPreviewSample(<?= htmlspecialchars(json_encode($previewPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>)"
                      title="Lihat di Preview">
                <i class="fas fa-eye text-primary"></i>
              </button>
              <a href="<?= site_url('peserta/id_card_print?ids=' . (int)$r->id) ?>" target="_blank"
                 class="btn btn-sm btn-outline-primary" title="Cetak ID Card Peserta Ini">
                <i class="fas fa-print me-1"></i> Cetak
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Kolektif per Kontingen -->
<div class="modal fade" id="modalKolektifKontingen" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h6 class="modal-title fw-bold"><i class="fas fa-flag me-2"></i>Cetak Kolektif ID Card per Kontingen</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Cari Kontingen</label>
            <input type="text" id="searchKontingenModal" class="form-control form-control-sm" placeholder="Ketik nama kontingen...">
          </div>
          <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Urutan Peserta di Dalam Kontingen</label>
            <select id="kolektifSort" class="form-select form-select-sm">
              <option value="kontingen_nama">Kontingen → Nama Peserta (A–Z)</option>
              <option value="kontingen_kelas">Kontingen → Kelas → Nama</option>
            </select>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-light border" id="btnCheckAllKontingen">Pilih Semua</button>
            <button type="button" class="btn btn-sm btn-light border" id="btnUncheckAllKontingen">Batal Pilih</button>
          </div>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="kolektifBreak" checked>
            <label class="form-check-label small fw-medium" for="kolektifBreak">Pisah halaman baru tiap kontingen</label>
          </div>
        </div>
        <div class="border rounded p-2" style="max-height:300px; overflow-y:auto;">
          <?php if (empty($kontingen)): ?>
            <div class="text-center text-muted py-4">Belum ada data kontingen.</div>
          <?php else: foreach ($kontingen as $c):
            $jml = isset($kontingen_counts[(int)$c->id]) ? $kontingen_counts[(int)$c->id] : 0;
          ?>
            <label class="d-flex align-items-center justify-content-between p-2 border-bottom kontingen-modal-item mb-0" style="cursor:pointer" data-name="<?= e(strtolower($c->nama)) ?>">
              <span class="d-flex align-items-center gap-2">
                <input type="checkbox" class="form-check-input chk-kontingen-modal mt-0" value="<?= (int)$c->id ?>">
                <span class="fw-medium"><?= e($c->nama) ?></span>
              </span>
              <span class="badge bg-light text-dark border"><?= $jml ?> peserta</span>
            </label>
          <?php endforeach; endif; ?>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-success" id="btnPrintKolektifKontingen" disabled>
          <i class="fas fa-print me-1"></i> Cetak Kolektif (<span id="kolektifKontingenCount">0</span> Kontingen)
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  var defaultLayout = <?= json_encode($layout) ?>;
  var layout = JSON.parse(JSON.stringify(defaultLayout));
  if (!Array.isArray(layout.custom_texts)) layout.custom_texts = [];
  var activeField = 'nama';

  var canvas = document.getElementById('idcardCanvas');
  var cardWidthEl = document.getElementById('cardWidthMm');
  var cardHeightEl = document.getElementById('cardHeightMm');

  function getActiveConfig(key) {
    var k = key || activeField;
    if (k === 'photo') {
      if (!layout.photo) layout.photo = { visible: true, x: 50, y: 44, width: 28, height: 24, radius: 4 };
      return { type: 'photo', cfg: layout.photo };
    }
    if (layout.fields[k]) return { type: 'field', cfg: layout.fields[k] };
    for (var i = 0; i < layout.custom_texts.length; i++) {
      if (layout.custom_texts[i].id === k) {
        return { type: 'custom', index: i, cfg: layout.custom_texts[i] };
      }
    }
    return null;
  }

  function renderFieldItem(key, cfg) {
    var el = document.getElementById('previewField_' + key);
    if (!el) return;
    var isSingle = (cfg.single_line !== false);
    el.classList.toggle('is-hidden', !cfg.visible);
    el.classList.toggle('is-selected', key === activeField);
    el.style.left = cfg.x + '%';
    el.style.top = cfg.y + '%';
    el.style.width = cfg.max_width + '%';
    el.style.maxWidth = cfg.max_width + '%';
    el.style.whiteSpace = isSingle ? 'nowrap' : 'normal';
    el.style.overflow = isSingle ? 'hidden' : 'visible';
    el.style.color = cfg.color;
    el.style.fontWeight = cfg.bold ? '700' : '400';
    el.style.textTransform = cfg.uppercase ? 'uppercase' : 'none';
    el.style.textAlign = cfg.align;

    if (cfg.align === 'center') {
      el.style.transform = 'translate(-50%, -50%)';
    } else if (cfg.align === 'right') {
      el.style.transform = 'translate(-100%, -50%)';
    } else {
      el.style.transform = 'translate(0, -50%)';
    }

    var curSize = parseFloat(cfg.size) || 12;
    el.style.fontSize = curSize + 'px';
    if (isSingle && cfg.visible) {
      while (el.scrollWidth > el.clientWidth && curSize > 5.5) {
        curSize -= 0.5;
        el.style.fontSize = curSize + 'px';
      }
    }
  }

  function applyLayoutToCanvas() {
    var wMm = parseFloat(cardWidthEl.value) || 85;
    var hMm = parseFloat(cardHeightEl.value) || 110;
    layout.card_width_mm = wMm;
    layout.card_height_mm = hMm;

    var pxWidth = 380;
    var pxHeight = Math.round(pxWidth * (hMm / wMm));
    canvas.style.width = pxWidth + 'px';
    canvas.style.height = pxHeight + 'px';

    Object.keys(layout.fields).forEach(function(key) {
      renderFieldItem(key, layout.fields[key]);
    });
    layout.custom_texts.forEach(function(ct) {
      var el = document.getElementById('previewField_' + ct.id);
      if (el) el.textContent = ct.text || '';
      renderFieldItem(ct.id, ct);
    });

    var pBox = document.getElementById('previewPhotoBox');
    if (pBox && layout.photo) {
      var pc = layout.photo;
      pBox.classList.toggle('is-hidden', !pc.visible);
      pBox.classList.toggle('is-selected', activeField === 'photo');
      pBox.style.left = pc.x + '%';
      pBox.style.top = pc.y + '%';
      pBox.style.width = pc.width + '%';
      pBox.style.height = pc.height + '%';
      pBox.style.borderRadius = pc.radius + 'px';
    }

    document.getElementById('inputLayoutJson').value = JSON.stringify(layout);
  }

  function loadFieldControls(key) {
    var found = getActiveConfig(key);
    if (!found) return;
    activeField = key;
    var cfg = found.cfg;

    document.querySelectorAll('#fieldSelectorBtns .field-pill-btn').forEach(function(btn) {
      var isAct = btn.getAttribute('data-field') === key;
      btn.classList.toggle('btn-primary', isAct);
      btn.classList.toggle('btn-outline-secondary', !isAct);
    });

    var customRow = document.getElementById('customTextRow');
    var delBtn = document.getElementById('btnDeleteCustomText');
    var photoRow = document.getElementById('photoControlsRow');
    var textOnlyEls = document.querySelectorAll('#fieldControlPanel .text-only-ctrl');

    if (found.type === 'photo') {
      document.getElementById('ctrlFieldLabel').textContent = 'Foto Peserta';
      customRow.classList.add('d-none');
      delBtn.classList.add('d-none');
      photoRow.classList.remove('d-none');
      textOnlyEls.forEach(function(el) { el.classList.add('d-none'); });
      document.getElementById('ctrlPhotoW').value = cfg.width;
      document.getElementById('ctrlPhotoH').value = cfg.height;
      document.getElementById('ctrlPhotoR').value = cfg.radius;
    } else if (found.type === 'custom') {
      document.getElementById('ctrlFieldLabel').textContent = 'Tulisan Custom';
      customRow.classList.remove('d-none');
      delBtn.classList.remove('d-none');
      photoRow.classList.add('d-none');
      textOnlyEls.forEach(function(el) { el.classList.remove('d-none'); });
      document.getElementById('ctrlCustomText').value = cfg.text || '';
    } else {
      document.getElementById('ctrlFieldLabel').textContent = cfg.label;
      customRow.classList.add('d-none');
      delBtn.classList.add('d-none');
      photoRow.classList.add('d-none');
      textOnlyEls.forEach(function(el) { el.classList.remove('d-none'); });
    }

    document.getElementById('ctrlVisible').checked = !!cfg.visible;
    document.getElementById('ctrlX').value = cfg.x;
    document.getElementById('rngX').value = cfg.x;
    document.getElementById('ctrlY').value = cfg.y;
    document.getElementById('rngY').value = cfg.y;
    if (found.type !== 'photo') {
      document.getElementById('ctrlMaxW').value = cfg.max_width;
      document.getElementById('rngMaxW').value = cfg.max_width;
      document.getElementById('ctrlSize').value = cfg.size;
      document.getElementById('rngSize').value = cfg.size;
      document.getElementById('ctrlColor').value = cfg.color;
      document.getElementById('ctrlAlign').value = cfg.align;
      document.getElementById('ctrlSingleLine').checked = (cfg.single_line !== false);
      document.getElementById('ctrlBold').checked = !!cfg.bold;
      document.getElementById('ctrlUppercase').checked = !!cfg.uppercase;
    }

    applyLayoutToCanvas();
  }

  function bindPillClick(btn) {
    btn.addEventListener('click', function() {
      loadFieldControls(this.getAttribute('data-field'));
    });
  }
  function bindCanvasDrag(item) {
    item.addEventListener('mousedown', function(e) {
      e.preventDefault();
      var key = this.getAttribute('data-field');
      loadFieldControls(key);
      var found = getActiveConfig(key);
      if (!found) return;
      var rect = canvas.getBoundingClientRect();
      dragState = {
        key: key,
        startX: e.clientX,
        startY: e.clientY,
        origX: found.cfg.x,
        origY: found.cfg.y,
        rectW: rect.width,
        rectH: rect.height
      };
    });
  }

  document.querySelectorAll('#fieldSelectorBtns .field-pill-btn').forEach(bindPillClick);

  document.getElementById('ctrlCustomText').addEventListener('input', function() {
    var found = getActiveConfig();
    if (!found || found.type !== 'custom') return;
    found.cfg.text = this.value;
    var pill = document.querySelector('#fieldSelectorBtns .field-pill-btn[data-field="' + activeField + '"]');
    if (pill) pill.textContent = this.value.trim() !== '' ? this.value.trim() : 'Custom';
    applyLayoutToCanvas();
  });

  document.getElementById('btnAddCustomText').addEventListener('click', function() {
    var newId = 'custom_' + Date.now();
    var newCfg = {
      id: newId,
      text: 'PESERTA',
      visible: true,
      x: 50,
      y: 90,
      size: 14,
      color: '#ffffff',
      bold: true,
      uppercase: true,
      align: 'center',
      max_width: 80,
      single_line: true
    };
    layout.custom_texts.push(newCfg);

    var pill = document.createElement('button');
    pill.type = 'button';
    pill.className = 'btn btn-sm field-pill-btn btn-outline-secondary';
    pill.setAttribute('data-field', newId);
    pill.textContent = newCfg.text;
    bindPillClick(pill);
    document.getElementById('fieldSelectorBtns').appendChild(pill);

    var item = document.createElement('div');
    item.className = 'idcard-field-item is-custom-text';
    item.setAttribute('data-field', newId);
    item.id = 'previewField_' + newId;
    item.textContent = newCfg.text;
    bindCanvasDrag(item);
    canvas.appendChild(item);

    loadFieldControls(newId);
  });

  document.getElementById('btnDeleteCustomText').addEventListener('click', function() {
    var found = getActiveConfig();
    if (!found || found.type !== 'custom') return;
    layout.custom_texts.splice(found.index, 1);
    var pill = document.querySelector('#fieldSelectorBtns .field-pill-btn[data-field="' + activeField + '"]');
    if (pill) pill.remove();
    var item = document.getElementById('previewField_' + activeField);
    if (item) item.remove();
    loadFieldControls('nama');
  });

  function syncPair(rngId, numId, prop) {
    var rng = document.getElementById(rngId);
    var num = document.getElementById(numId);
    rng.addEventListener('input', function() {
      num.value = this.value;
      var found = getActiveConfig();
      if (found) found.cfg[prop] = parseFloat(this.value) || 0;
      applyLayoutToCanvas();
    });
    num.addEventListener('input', function() {
      rng.value = this.value;
      var found = getActiveConfig();
      if (found) found.cfg[prop] = parseFloat(this.value) || 0;
      applyLayoutToCanvas();
    });
  }
  syncPair('rngX', 'ctrlX', 'x');
  syncPair('rngY', 'ctrlY', 'y');
  syncPair('rngMaxW', 'ctrlMaxW', 'max_width');
  syncPair('rngSize', 'ctrlSize', 'size');

  document.getElementById('btnCenterX').addEventListener('click', function() {
    var found = getActiveConfig();
    if (!found) return;
    found.cfg.x = 50;
    document.getElementById('ctrlX').value = 50;
    document.getElementById('rngX').value = 50;
    applyLayoutToCanvas();
  });

  ['ctrlPhotoW', 'ctrlPhotoH', 'ctrlPhotoR'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', function() {
      if (!layout.photo) return;
      layout.photo.width = parseFloat(document.getElementById('ctrlPhotoW').value) || 28;
      layout.photo.height = parseFloat(document.getElementById('ctrlPhotoH').value) || 24;
      layout.photo.radius = parseFloat(document.getElementById('ctrlPhotoR').value) || 0;
      applyLayoutToCanvas();
    });
  });

  ['ctrlVisible', 'ctrlColor', 'ctrlAlign', 'ctrlSingleLine', 'ctrlBold', 'ctrlUppercase'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', function() {
      var found = getActiveConfig();
      if (!found) return;
      var cfg = found.cfg;
      cfg.visible = document.getElementById('ctrlVisible').checked;
      if (found.type !== 'photo') {
        cfg.color = document.getElementById('ctrlColor').value || '#111827';
        cfg.align = document.getElementById('ctrlAlign').value || 'center';
        cfg.single_line = document.getElementById('ctrlSingleLine').checked;
        cfg.bold = document.getElementById('ctrlBold').checked;
        cfg.uppercase = document.getElementById('ctrlUppercase').checked;
      }
      applyLayoutToCanvas();
    });
  });

  document.addEventListener('keydown', function(e) {
    var tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
    if (tag === 'INPUT' || tag === 'SELECT' || tag === 'TEXTAREA') return;
    if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    e.preventDefault();
    var step = e.shiftKey ? 2 : 0.5;
    var found = getActiveConfig();
    if (!found) return;
    var cfg = found.cfg;
    if (e.key === 'ArrowLeft')  cfg.x = Math.max(0, Math.round((cfg.x - step) * 2) / 2);
    if (e.key === 'ArrowRight') cfg.x = Math.min(100, Math.round((cfg.x + step) * 2) / 2);
    if (e.key === 'ArrowUp')    cfg.y = Math.max(0, Math.round((cfg.y - step) * 2) / 2);
    if (e.key === 'ArrowDown')  cfg.y = Math.min(100, Math.round((cfg.y + step) * 2) / 2);
    document.getElementById('ctrlX').value = cfg.x;
    document.getElementById('rngX').value = cfg.x;
    document.getElementById('ctrlY').value = cfg.y;
    document.getElementById('rngY').value = cfg.y;
    applyLayoutToCanvas();
  });

  [cardWidthEl, cardHeightEl].forEach(function(el) {
    el.addEventListener('input', applyLayoutToCanvas);
  });

  document.querySelectorAll('.preset-size').forEach(function(btn) {
    btn.addEventListener('click', function() {
      cardWidthEl.value = this.getAttribute('data-w');
      cardHeightEl.value = this.getAttribute('data-h');
      applyLayoutToCanvas();
    });
  });

  document.getElementById('btnResetLayout').addEventListener('click', function() {
    layout = {
      card_width_mm: 85,
      card_height_mm: 110,
      fields: {
        nama:      { label: 'Nama Peserta', visible: true, x: 50, y: 61.5, size: 13, color: '#111827', bold: true, uppercase: true, align: 'center', max_width: 80, single_line: true },
        kontingen: { label: 'Kontingen', visible: true, x: 50, y: 68, size: 11, color: '#1f2937', bold: true, uppercase: true, align: 'center', max_width: 80, single_line: true },
        detail:    { label: 'Kategori, Jenjang, Kelas, Gender', visible: true, x: 50, y: 74.5, size: 10, color: '#b91c1c', bold: true, uppercase: true, align: 'center', max_width: 80, single_line: true }
      },
      custom_texts: []
    };
    document.querySelectorAll('#fieldSelectorBtns .field-pill-btn').forEach(function(btn) {
      var df = btn.getAttribute('data-field');
      if (!layout.fields[df]) btn.remove();
    });
    document.querySelectorAll('#idcardCanvas .idcard-field-item').forEach(function(item) {
      var df = item.getAttribute('data-field');
      if (!layout.fields[df]) item.remove();
    });
    cardWidthEl.value = layout.card_width_mm;
    cardHeightEl.value = layout.card_height_mm;
    loadFieldControls('nama');
  });

  // Drag & drop langsung di preview
  var dragState = null;
  document.querySelectorAll('.idcard-field-item, #previewPhotoBox').forEach(bindCanvasDrag);

  document.addEventListener('mousemove', function(e) {
    if (!dragState) return;
    var found = getActiveConfig(dragState.key);
    if (!found) return;
    var dxPct = ((e.clientX - dragState.startX) / dragState.rectW) * 100;
    var dyPct = ((e.clientY - dragState.startY) / dragState.rectH) * 100;
    var nx = Math.max(0, Math.min(100, Math.round((dragState.origX + dxPct) * 2) / 2));
    var ny = Math.max(0, Math.min(100, Math.round((dragState.origY + dyPct) * 2) / 2));
    found.cfg.x = nx;
    found.cfg.y = ny;
    document.getElementById('ctrlX').value = nx;
    document.getElementById('rngX').value = nx;
    document.getElementById('ctrlY').value = ny;
    document.getElementById('rngY').value = ny;
    applyLayoutToCanvas();
  });

  document.addEventListener('mouseup', function() {
    dragState = null;
  });

  // AJAX save layout
  document.getElementById('formSaveLayout').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    document.getElementById('inputLayoutJson').value = JSON.stringify(layout);
    var fd = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    }).then(function(r) { return r.json(); })
      .then(function(res) {
        if (res && res.ok) {
          var st = document.getElementById('saveLayoutStatus');
          st.classList.remove('d-none');
          setTimeout(function() { st.classList.add('d-none'); }, 2500);
        }
      })
      .catch(function() {
        form.submit();
      });
  });

  // Preview sample switcher
  window.loadPreviewSample = function(data) {
    Object.keys(data).forEach(function(k) {
      var el = document.getElementById('previewField_' + k);
      if (el) el.textContent = data[k];
    });
    var pImg = document.getElementById('previewPhotoImg');
    var pEmp = document.getElementById('previewPhotoEmpty');
    if (pImg && pEmp) {
      if (data.photo_url) {
        pImg.src = data.photo_url;
        pImg.classList.remove('d-none');
        pEmp.classList.add('d-none');
      } else {
        pImg.src = '';
        pImg.classList.add('d-none');
        pEmp.classList.remove('d-none');
      }
    }
    document.getElementById('previewSampleLabel').textContent = data.nama || '-';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  // Batch upload folder / banyak foto peserta
  function uploadPhotoBatches(fileList) {
    var files = Array.from(fileList || []).filter(function(f) {
      return /\.(jpe?g|png|webp)$/i.test(f.name);
    });
    if (files.length === 0) {
      alert('Tidak ada file gambar (JPG/PNG/WEBP) yang ditemukan di folder tersebut.');
      return;
    }
    var wrap = document.getElementById('photoUploadProgressWrap');
    var bar = document.getElementById('photoUploadProgressBar');
    var status = document.getElementById('photoUploadStatus');
    wrap.classList.remove('d-none');
    bar.style.width = '0%';

    var batchSize = 10;
    var uploaded = 0;
    var savedTotal = 0;
    var index = 0;

    function nextBatch() {
      if (index >= files.length) {
        bar.style.width = '100%';
        status.textContent = 'Selesai! ' + savedTotal + ' foto berhasil diupload. Memuat ulang...';
        setTimeout(function() { window.location.reload(); }, 700);
        return;
      }
      var slice = files.slice(index, index + batchSize);
      index += slice.length;
      var fd = new FormData();
      slice.forEach(function(f) { fd.append('photos[]', f, f.name); });

      fetch('<?= site_url('peserta/id_card_upload_photos') ?>', {
        method: 'POST',
        body: fd
      }).then(function(r) { return r.json(); })
        .then(function(res) {
          uploaded += slice.length;
          if (res && res.saved) savedTotal += res.saved;
          var pct = Math.round((uploaded / files.length) * 100);
          bar.style.width = pct + '%';
          status.textContent = 'Mengupload ' + uploaded + ' / ' + files.length + ' foto...';
          nextBatch();
        })
        .catch(function() {
          uploaded += slice.length;
          nextBatch();
        });
    }
    nextBatch();
  }

  var btnFolder = document.getElementById('btnPickPhotoFolder');
  var btnMulti = document.getElementById('btnPickMultiPhotos');
  var inpFolder = document.getElementById('inputFolderPhotos');
  var inpMulti = document.getElementById('inputMultiPhotos');
  if (btnFolder && inpFolder) {
    btnFolder.addEventListener('click', function() { inpFolder.click(); });
    inpFolder.addEventListener('change', function() { uploadPhotoBatches(this.files); });
  }
  if (btnMulti && inpMulti) {
    btnMulti.addEventListener('click', function() { inpMulti.click(); });
    inpMulti.addEventListener('change', function() { uploadPhotoBatches(this.files); });
  }

  // Checkbox selection for print
  var checkAll = document.getElementById('checkAllPeserta');
  var btnPrintSel = document.getElementById('btnPrintSelected');
  var selCountEl = document.getElementById('selectedCount');

  function updateSelectedCount() {
    var checked = document.querySelectorAll('.chk-peserta:checked');
    selCountEl.textContent = checked.length;
    btnPrintSel.disabled = (checked.length === 0);
  }

  if (checkAll) {
    checkAll.addEventListener('change', function() {
      var on = this.checked;
      document.querySelectorAll('.chk-peserta').forEach(function(cb) { cb.checked = on; });
      updateSelectedCount();
    });
  }
  document.querySelectorAll('.chk-peserta').forEach(function(cb) {
    cb.addEventListener('change', updateSelectedCount);
  });

  if (btnPrintSel) {
    btnPrintSel.addEventListener('click', function() {
      var ids = [];
      document.querySelectorAll('.chk-peserta:checked').forEach(function(cb) { ids.push(cb.value); });
      if (ids.length === 0) return;
      openPrintUrl({ ids: ids.join(',') });
    });
  }

  function buildPrintOpts() {
    var grp = document.getElementById('printGroupKontingen');
    var brk = document.getElementById('printBreakKontingen');
    return {
      sort: document.getElementById('printSort').value,
      paper: document.getElementById('printPaper').value,
      gap_mm: document.getElementById('printGap').value,
      group_kontingen: (grp && grp.checked) ? '1' : '0',
      page_break_kontingen: (brk && brk.checked) ? '1' : '0'
    };
  }

  function openPrintUrl(extraParams) {
    var base = <?= json_encode(site_url('peserta/id_card_print') . $printQs) ?>;
    var sep = base.indexOf('?') !== -1 ? '&' : '?';
    var opts = Object.assign(buildPrintOpts(), extraParams || {});
    var qs = Object.keys(opts).map(function(k) {
      return encodeURIComponent(k) + '=' + encodeURIComponent(opts[k]);
    }).join('&');
    window.open(base + sep + qs, '_blank');
  }

  var btnPrintAll = document.getElementById('btnPrintAll');
  if (btnPrintAll) {
    btnPrintAll.addEventListener('click', function() {
      openPrintUrl({});
    });
  }

  var brkChk = document.getElementById('printBreakKontingen');
  var grpChk = document.getElementById('printGroupKontingen');
  if (brkChk && grpChk) {
    brkChk.addEventListener('change', function() {
      if (this.checked) grpChk.checked = true;
    });
  }

  // Modal Kolektif Kontingen
  var searchKonEl = document.getElementById('searchKontingenModal');
  if (searchKonEl) {
    searchKonEl.addEventListener('input', function() {
      var q = this.value.trim().toLowerCase();
      document.querySelectorAll('.kontingen-modal-item').forEach(function(row) {
        var name = row.getAttribute('data-name') || '';
        row.style.display = (q === '' || name.indexOf(q) !== -1) ? '' : 'none';
      });
    });
  }
  var btnCheckAllKon = document.getElementById('btnCheckAllKontingen');
  var btnUncheckAllKon = document.getElementById('btnUncheckAllKontingen');
  function updateKonCount() {
    var cnt = document.querySelectorAll('.chk-kontingen-modal:checked').length;
    var el = document.getElementById('kolektifKontingenCount');
    var btn = document.getElementById('btnPrintKolektifKontingen');
    if (el) el.textContent = cnt;
    if (btn) btn.disabled = (cnt === 0);
  }
  if (btnCheckAllKon) {
    btnCheckAllKon.addEventListener('click', function() {
      document.querySelectorAll('.kontingen-modal-item').forEach(function(row) {
        if (row.style.display !== 'none') {
          var cb = row.querySelector('.chk-kontingen-modal');
          if (cb) cb.checked = true;
        }
      });
      updateKonCount();
    });
  }
  if (btnUncheckAllKon) {
    btnUncheckAllKon.addEventListener('click', function() {
      document.querySelectorAll('.chk-kontingen-modal').forEach(function(cb) { cb.checked = false; });
      updateKonCount();
    });
  }
  document.querySelectorAll('.chk-kontingen-modal').forEach(function(cb) {
    cb.addEventListener('change', updateKonCount);
  });
  var btnPrintKolektif = document.getElementById('btnPrintKolektifKontingen');
  if (btnPrintKolektif) {
    btnPrintKolektif.addEventListener('click', function() {
      var kids = [];
      document.querySelectorAll('.chk-kontingen-modal:checked').forEach(function(cb) { kids.push(cb.value); });
      if (kids.length === 0) return;
      var kSort = document.getElementById('kolektifSort').value;
      var kBreak = document.getElementById('kolektifBreak').checked ? '1' : '0';
      var base = <?= json_encode(site_url('peserta/id_card_print')) ?>;
      var opts = {
        kontingen_ids: kids.join(','),
        sort: kSort,
        group_kontingen: '1',
        page_break_kontingen: kBreak,
        paper: document.getElementById('printPaper').value,
        gap_mm: document.getElementById('printGap').value
      };
      var qs = Object.keys(opts).map(function(k) {
        return encodeURIComponent(k) + '=' + encodeURIComponent(opts[k]);
      }).join('&');
      window.open(base + '?' + qs, '_blank');
    });
  }

  loadFieldControls('nama');
})();
</script>
