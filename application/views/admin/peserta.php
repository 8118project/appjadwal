<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-users text-primary me-2"></i>Data Peserta</h1>
    <p class="page-subtitle">Input manual atau impor massal peserta via CSV untuk undian dan penjadwalan.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php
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
      $exportQs = !empty($exportParams) ? ('?' . http_build_query($exportParams)) : '';
      $isFiltered = !empty($is_filtered);
      $rowCount   = count($rows);
    ?>
    <a href="<?= site_url('peserta/export_excel') . $exportQs ?>" class="btn btn-outline-success">
      <i class="fas fa-file-excel me-1"></i> Export Excel
    </a>
    <a href="<?= site_url('peserta/export_pdf') . $exportQs ?>" target="_blank" class="btn btn-outline-danger">
      <i class="fas fa-file-pdf me-1"></i> Export PDF
    </a>
    <a href="<?= site_url('peserta/template_csv') ?>" class="btn btn-light border">
      <i class="fas fa-download me-1 text-success"></i> Template CSV
    </a>
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalImportCsv">
      <i class="fas fa-file-excel me-1"></i> Upload CSV / Excel
    </button>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPeserta" onclick="resetPesertaForm()">
      <i class="fas fa-plus me-1"></i> Tambah Peserta
    </button>
    <?php if (!empty($rows)): ?>
    <?php
      $clearMsg = $isFiltered
          ? ('PERINGATAN: Hapus ' . $rowCount . ' data peserta yang sesuai filter (' . (isset($filter_summary) ? $filter_summary : '') . ')? Masukkan password akun login Anda untuk melanjutkan.')
          : 'PERINGATAN: Kosongkan SEMUA peserta, kontingen, kategori, dan hasil undian/jadwal untuk turnamen ini? Masukkan password akun login Anda untuk melanjutkan.';
      $clearTitle = $isFiltered ? 'Konfirmasi Kosongkan Sesuai Filter' : 'Konfirmasi Kosongkan Semua Data';
      $clearBtnText = $isFiltered ? 'Verifikasi & Hapus Filter' : 'Verifikasi & Kosongkan';
    ?>
    <form method="post" action="<?= site_url('peserta/clear_all') ?>" class="d-inline"
          onsubmit='return openResetSecurityModal(this, <?= json_encode($clearMsg) ?>, {
            headerClass: "bg-danger text-white",
            title: <?= json_encode($clearTitle) ?>,
            label: "Password Akun",
            btnClass: "btn-danger",
            btnIcon: "fas fa-trash-alt",
            btnText: <?= json_encode($clearBtnText) ?>
          })'>
      <?php if ($isFiltered): ?>
        <input type="hidden" name="q" value="<?= e($filter['q']) ?>">
        <input type="hidden" name="kategori_lomba" value="<?= e($filter['kategori_lomba']) ?>">
        <input type="hidden" name="kategori_id" value="<?= e($filter['kategori_id']) ?>">
        <input type="hidden" name="kontingen_id" value="<?= e($filter['kontingen_id']) ?>">
        <?php if (!empty($jenjang_applied) && isset($filter['jenjang']) && is_array($filter['jenjang'])): ?>
          <input type="hidden" name="jenjang_applied" value="1">
          <?php foreach ($filter['jenjang'] as $jnVal): ?>
            <input type="hidden" name="jenjang[]" value="<?= e($jnVal) ?>">
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>
      <button type="submit" class="btn btn-outline-danger" title="<?= $isFiltered ? 'Hapus data peserta sesuai filter aktif' : 'Kosongkan semua data peserta' ?>">
        <i class="fas fa-trash-alt me-1"></i> <?= $isFiltered ? ('Kosongkan Filter (' . $rowCount . ')') : 'Kosongkan' ?>
      </button>
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- Filter Bar -->
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="get" action="<?= site_url('peserta') ?>" id="formFilterPeserta" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Cari Nama / Kontingen</label>
        <input type="text" name="q" value="<?= e($filter['q']) ?>" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kategori Lomba</label>
        <?php
          $klList = isset($kategori_lomba_list) ? $kategori_lomba_list : array();
          $klFlt  = strtoupper(trim((string)$filter['kategori_lomba']));
          if ($klFlt !== '' && !in_array($klFlt, $klList, TRUE)) {
              $klList[] = $klFlt;
          }
          $jnList = isset($jenjang_list) ? $jenjang_list : array();
          $selJn  = isset($selected_jenjang) ? $selected_jenjang : $jnList;
        ?>
        <select name="kategori_lomba" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Lomba</option>
          <?php foreach ($klList as $klItem): ?>
            <option value="<?= e($klItem) ?>" <?= ($klFlt === $klItem) ? 'selected' : '' ?>><?= e($klItem) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Kategori / Kelas</label>
        <select name="kategori_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategori as $k):
            $kLomba = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            if ($klFlt !== '' && $kLomba !== $klFlt) continue;
            if (!empty($jnList) && !in_array(trim((string)$k->jenjang), $selJn, TRUE)) continue;
          ?>
            <option value="<?= $k->id ?>" <?= ($filter['kategori_id'] == $k->id) ? 'selected' : '' ?>>
              [<?= e($kLomba) ?>] <?= e($k->nama) ?> (<?= e($k->jenjang) ?> - <?= e($k->gender) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Kontingen</label>
        <select name="kontingen_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Kontingen</option>
          <?php foreach ($kontingen as $k): ?>
            <option value="<?= $k->id ?>" <?= ($filter['kontingen_id'] == $k->id) ? 'selected' : '' ?>><?= e($k->nama) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
        <a href="<?= site_url('peserta') ?>" class="btn btn-light border btn-sm" title="Reset"><i class="fas fa-undo"></i></a>
      </div>

      <?php if (!empty($jnList)): ?>
      <div class="col-12 pt-2 mt-2 border-top">
        <input type="hidden" name="jenjang_applied" value="1">
        <div class="d-flex flex-wrap align-items-center gap-3">
          <div class="d-flex align-items-center gap-2">
            <span class="small text-muted fw-semibold">Jenjang:</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" onclick="toggleAllJenjangFilter(true)">Pilih Semua</button>
            <span class="text-muted small">&middot;</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small text-danger" onclick="toggleAllJenjangFilter(false)">Hapus Semua</button>
          </div>
          <div class="d-flex flex-wrap gap-3">
            <?php foreach ($jnList as $jnIdx => $jnItem):
              $isChecked = in_array($jnItem, $selJn, TRUE);
            ?>
              <div class="form-check form-check-inline mb-0">
                <input class="form-check-input jenjang-filter-chk" type="checkbox" name="jenjang[]" value="<?= e($jnItem) ?>" id="chkFilterJenjang_<?= $jnIdx ?>" <?= $isChecked ? 'checked' : '' ?>>
                <label class="form-check-label small" for="chkFilterJenjang_<?= $jnIdx ?>"><?= e($jnItem) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php
  $totalAll   = isset($total_all_peserta) ? (int)$total_all_peserta : $rowCount;
  $putraCount = 0;
  $putriCount = 0;
  foreach ($rows as $rStat) {
      if (isset($rStat->gender) && $rStat->gender === 'Putri') {
          $putriCount++;
      } else {
          $putraCount++;
      }
  }
?>
<div class="card">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span>Daftar Peserta</span>
      <span class="badge bg-primary-soft badge-pill"><?= number_format($rowCount, 0, ',', '.') ?></span>
      <?php if ($isFiltered): ?>
        <span class="small text-muted">
          Menampilkan <strong><?= number_format($rowCount, 0, ',', '.') ?></strong> dari <strong><?= number_format($totalAll, 0, ',', '.') ?></strong> peserta berdasarkan filter
        </span>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 small">
      <span class="badge bg-blue-soft badge-pill">Putra: <?= number_format($putraCount, 0, ',', '.') ?></span>
      <span class="badge bg-primary-soft badge-pill">Putri: <?= number_format($putriCount, 0, ',', '.') ?></span>
      <?php if ($isFiltered && !empty($filter_summary)): ?>
        <span class="text-muted d-none d-md-inline" title="<?= e($filter_summary) ?>">
          <i class="fas fa-filter me-1"></i><?= e(mb_strimwidth($filter_summary, 0, 70, '...')) ?>
        </span>
      <?php endif; ?>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width:55px">#</th>
          <th>Nama Peserta / Tim</th>
          <th>Kontingen</th>
          <th>Kategori Lomba</th>
          <th>Kategori / Kelas</th>
          <th>Gender</th>
          <th>Prestasi / Pemula</th>
          <th class="text-end" style="width:120px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-5">
              <i class="fas fa-users fa-2x mb-2 opacity-25 d-block"></i>
              Belum ada peserta. Tambahkan manual atau gunakan fitur <strong>Import CSV</strong>.
            </td>
          </tr>
        <?php else: $no = 1; foreach ($rows as $r):
          $lombaRow = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', $r->kategori_jenis);
          $lombaBadge = kategori_lomba_badge_class($lombaRow);
          $subKatUpper = strtoupper(trim(isset($r->kategori_sub_kategori) ? (string)$r->kategori_sub_kategori : ''));
          $isPrestasi = ($r->kategori_jenis === 'TANDING_PRESTASI')
              || ($subKatUpper === 'PRESTASI')
              || (stripos((string)$r->catatan, 'PRESTASI') !== FALSE);
          $levelLabel = $isPrestasi ? 'PRESTASI' : 'PEMULA';
          $levelBadge = $isPrestasi ? 'bg-primary-soft' : 'bg-emerald-soft';
        ?>
          <tr>
            <td class="text-muted"><?= $no++ ?></td>
            <td>
              <div class="fw-semibold"><?= e($r->nama) ?></div>
              <?php if ($r->catatan): ?><div class="small text-muted"><?= e($r->catatan) ?></div><?php endif; ?>
            </td>
            <td><?= e($r->kontingen_nama ?: '-') ?></td>
            <td>
              <span class="badge <?= $lombaBadge ?> badge-pill">
                <?= e($lombaRow) ?>
              </span>
            </td>
            <td>
              <div class="fw-medium"><?= e($r->kategori_nama ?: '-') ?></div>
              <div class="small text-muted"><?= e($r->kategori_jenjang) ?> &middot; <?= str_replace('_', ' ', e($r->kategori_jenis)) ?></div>
            </td>
            <td>
              <span class="badge <?= $r->gender === 'Putri' ? 'bg-primary-soft' : 'bg-blue-soft' ?> badge-pill"><?= e($r->gender) ?></span>
            </td>
            <td>
              <span class="badge <?= $levelBadge ?> badge-pill"><?= $levelLabel ?></span>
            </td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-light border me-1" onclick="editPeserta(<?= htmlspecialchars(json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>)" title="Edit">
                <i class="fas fa-pen text-primary"></i>
              </button>
              <a href="<?= site_url('peserta/delete/' . $r->id) ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus peserta ini?')" title="Hapus">
                <i class="fas fa-trash text-danger"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Peserta -->
<div class="modal fade" id="modalPeserta" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('peserta/save') ?>">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalPesertaTitle">Tambah Peserta</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="p_id">
        <div class="mb-3">
          <label class="form-label fw-medium">Nama Lengkap Peserta / Tim <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="p_nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kontingen <span class="text-danger">*</span></label>
          <select name="kontingen_id" id="p_kontingen" class="form-select" required>
            <option value="">-- Pilih Kontingen --</option>
            <?php foreach ($kontingen as $k): ?>
              <option value="<?= $k->id ?>"><?= e($k->nama) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kategori Lomba</label>
          <select id="p_kategori_lomba" class="form-select" onchange="filterModalKategoriOptions(this.value, true)">
            <option value="">-- Semua Kategori Lomba --</option>
            <?php foreach ($klList as $klItem): ?>
              <option value="<?= e($klItem) ?>"><?= e($klItem) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kategori / Kelas <span class="text-danger">*</span></label>
          <select name="kategori_id" id="p_kategori" class="form-select" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($kategori as $k):
              $kLomba = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            ?>
              <option value="<?= $k->id ?>" data-lomba="<?= e($kLomba) ?>">[<?= e($kLomba) ?>] <?= e($k->nama) ?> (<?= e($k->jenjang) ?> - <?= e($k->gender) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Gender</label>
            <select name="gender" id="p_gender" class="form-select">
              <option value="Putra">Putra</option>
              <option value="Putri">Putri</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Berat Badan (Opsional)</label>
            <input type="text" name="berat_badan" id="p_berat" class="form-control" placeholder="Contoh: 45 kg">
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label fw-medium">Catatan (Opsional)</label>
          <input type="text" name="catatan" id="p_catatan" class="form-control" placeholder="Misal: Unggulan / Seeded">
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import CSV / Excel -->
<div class="modal fade" id="modalImportCsv" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('peserta/import_csv') ?>" enctype="multipart/form-data">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="fas fa-file-excel text-success me-2"></i>Upload Data Peserta (CSV / Excel .xlsx)</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-2">
          Mendukung format 8 kolom: <strong>NO, Nama Kontingen, Nama Peserta, Jenis Kelamin, Tingkat Pendidikan, Kategori Lomba (dinamis: TANDING, JURUS, SOLO KREATIF, dll.), Kategori Kelas, Pemula/Prestasi</strong>.
        </p>
        <p class="small text-muted mb-3">
          Spasi ganda &amp; typo ringan akan dibersihkan otomatis; Kontingen dan Kategori dibuat otomatis.
        </p>
        <input type="file" name="csv_file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="form-control mb-3" required>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="replace_all" value="1" id="chkReplaceAll">
          <label class="form-check-label small fw-medium text-danger" for="chkReplaceAll">
            Kosongkan data peserta lama sebelum upload
          </label>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Mulai Upload</button>
      </div>
    </form>
  </div>
</div>

<?php $importReport = $this->session->flashdata('import_report'); ?>
<?php if (!empty($importReport) && is_array($importReport)): ?>
<!-- Modal Laporan Hasil Upload -->
<div class="modal fade" id="modalImportReport" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h6 class="modal-title fw-bold">
          <i class="fas fa-check-circle me-2"></i>Laporan Hasil Upload Peserta
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="text-center py-2 mb-3 bg-success bg-opacity-10 rounded-3 border border-success border-opacity-25">
          <div class="small text-muted mb-1">Jumlah Peserta Sukses Diupload</div>
          <div class="display-6 fw-bold text-success">
            <?= number_format((int)$importReport['imported_count'], 0, ',', '.') ?>
            <span class="fs-6 fw-semibold">Peserta</span>
          </div>
        </div>
        <ul class="list-group list-group-flush small">
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Nama File</span>
            <span class="fw-semibold text-end text-break ms-2"><?= e($importReport['file_name']) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Total Kontingen</span>
            <span class="fw-semibold"><?= number_format((int)$importReport['kontingen_count'], 0, ',', '.') ?> Kontingen</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Total Kategori / Kelas</span>
            <span class="fw-semibold"><?= number_format((int)$importReport['kategori_count'], 0, ',', '.') ?> Kategori</span>
          </li>
          <?php if (!empty($importReport['skipped_count'])): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Baris Dilewati (Nama Kosong)</span>
            <span class="badge bg-warning text-dark"><?= number_format((int)$importReport['skipped_count'], 0, ',', '.') ?> Baris</span>
          </li>
          <?php endif; ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span class="text-muted">Mode Upload</span>
            <span class="fw-medium"><?= !empty($importReport['replace_all']) ? 'Ganti semua data lama' : 'Tambahkan ke data yang ada' ?></span>
          </li>
        </ul>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">OK, Mengerti</button>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var reportModalEl = document.getElementById('modalImportReport');
  if (reportModalEl && typeof bootstrap !== 'undefined') {
    bootstrap.Modal.getOrCreateInstance(reportModalEl).show();
  }
});
</script>
<?php endif; ?>

<script>
function toggleAllJenjangFilter(checked) {
  var chks = document.querySelectorAll('.jenjang-filter-chk');
  for (var i = 0; i < chks.length; i++) {
    chks[i].checked = !!checked;
  }
}
function filterModalKategoriOptions(lomba, clearIfMismatch) {
  var sel = document.getElementById('p_kategori');
  var opts = sel.options;
  var curVal = sel.value;
  var curValid = false;
  for (var i = 0; i < opts.length; i++) {
    var opt = opts[i];
    var ol = opt.getAttribute('data-lomba');
    if (!ol) {
      opt.hidden = false;
      opt.disabled = false;
      continue;
    }
    var match = (!lomba || ol === lomba);
    opt.hidden = !match;
    opt.disabled = !match;
    if (match && opt.value === curVal) curValid = true;
  }
  if (clearIfMismatch && curVal && !curValid) {
    sel.value = '';
  }
}
function resetPesertaForm() {
  document.getElementById('modalPesertaTitle').textContent = 'Tambah Peserta';
  ['p_id', 'p_nama', 'p_kontingen', 'p_kategori', 'p_berat', 'p_catatan'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('p_gender').value = 'Putra';
  var klSel = document.getElementById('p_kategori_lomba');
  klSel.value = '';
  filterModalKategoriOptions('', false);
}
function editPeserta(r) {
  document.getElementById('modalPesertaTitle').textContent = 'Edit Peserta';
  document.getElementById('p_id').value = r.id;
  document.getElementById('p_nama').value = r.nama || '';
  document.getElementById('p_kontingen').value = r.kontingen_id || '';
  var lomba = (r.kategori_lomba && r.kategori_lomba.trim() !== '')
    ? r.kategori_lomba.trim().toUpperCase()
    : ((r.kategori_jenis === 'SENI') ? 'JURUS' : 'TANDING');
  var klSel = document.getElementById('p_kategori_lomba');
  klSel.value = lomba;
  if (klSel.value !== lomba) klSel.value = '';
  filterModalKategoriOptions(klSel.value, false);
  document.getElementById('p_kategori').value = r.kategori_id || '';
  document.getElementById('p_gender').value = r.gender || 'Putra';
  document.getElementById('p_berat').value = r.berat_badan || '';
  document.getElementById('p_catatan').value = r.catatan || '';
  new bootstrap.Modal(document.getElementById('modalPeserta')).show();
}
</script>
