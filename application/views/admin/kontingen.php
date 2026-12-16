<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-flag text-primary me-2"></i>Data Kontingen</h1>
    <p class="page-subtitle">Daftar kontingen, perguruan, sekolah, atau instansi peserta turnamen beserta sebaran jenjang atlet.</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalKontingen" onclick="resetKontingenForm()">
    <i class="fas fa-plus me-1"></i> Tambah Kontingen
  </button>
</div>

<div class="card">
  <div class="card-header">
    <span>Daftar Kontingen <span class="badge bg-primary-soft badge-pill ms-1"><?= count($rows) ?></span></span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width:50px">#</th>
          <th>Nama Kontingen</th>
          <th>Detail Jenjang &amp; Jumlah Atlet</th>
          <th class="text-center" style="width:120px">Total Atlet</th>
          <th class="text-end" style="width:110px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-5">
              <i class="fas fa-flag fa-2x mb-2 opacity-25 d-block"></i>
              Belum ada kontingen terdaftar. Klik <strong>Tambah Kontingen</strong> untuk memulai.
            </td>
          </tr>
        <?php else: $no = 1; foreach ($rows as $r):
          $jItems = isset($jenjang_map[(int)$r->id]) ? $jenjang_map[(int)$r->id] : array();
        ?>
          <tr>
            <td class="text-muted"><?= $no++ ?></td>
            <td class="fw-semibold"><?= e($r->nama) ?></td>
            <td>
              <?php if (empty($jItems)): ?>
                <span class="text-muted small">-</span>
              <?php else: ?>
                <div class="d-flex flex-wrap gap-1">
                  <?php foreach ($jItems as $ji): ?>
                    <span class="badge bg-light text-dark border" style="font-size:11px; font-weight:500;">
                      <?= e($ji['jenjang']) ?>: <strong class="text-primary"><?= (int)$ji['total'] ?></strong>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <button type="button" class="badge bg-blue-soft badge-pill border-0" style="cursor:pointer;"
                      onclick='showKontingenAtlet(<?= (int)$r->id ?>, <?= json_encode($r->nama) ?>)'
                      title="Lihat daftar atlet kontingen ini">
                <?= (int)$r->total_peserta ?> Atlet
              </button>
            </td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-light border me-1" onclick='editKontingen(<?= json_encode($r) ?>)' title="Edit">
                <i class="fas fa-pen text-primary"></i>
              </button>
              <a href="<?= site_url('kontingen/delete/' . $r->id) ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus kontingen ini beserta seluruh pesertanya?')" title="Hapus">
                <i class="fas fa-trash text-danger"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Form Kontingen -->
<div class="modal fade" id="modalKontingen" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('kontingen/save') ?>">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalKontingenTitle">Tambah Kontingen</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="k_id">
        <div>
          <label class="form-label fw-medium">Nama Kontingen <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="k_nama" class="form-control" placeholder="Contoh: PSHT Cabang Pekalongan" required>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Daftar Atlet Kontingen -->
<div class="modal fade" id="modalDaftarAtletKontingen" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <div>
          <h6 class="modal-title fw-bold mb-0" id="kontAtletTitle">Daftar Atlet Kontingen</h6>
          <div class="small text-muted" id="kontAtletSubtitle">-</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="input-group input-group-sm" style="max-width: 300px;">
          <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
          <input type="text" id="kontAtletSearch" class="form-control" placeholder="Cari nama atlet / kelas..." oninput="filterKontingenAtletRows(this.value)">
        </div>
        <div class="d-flex flex-wrap gap-1" id="kontAtletBadges"></div>
      </div>
      <div class="modal-body p-0">
        <div id="kontAtletLoading" class="text-center text-muted py-5">
          <div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat data atlet...
        </div>
        <div class="table-responsive" id="kontAtletTableWrap" style="display:none;">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th style="width:45px">#</th>
                <th>Nama Atlet / Tim</th>
                <th>Kategori Lomba</th>
                <th>Kategori / Kelas</th>
                <th>Jenjang</th>
                <th>Gender</th>
                <th>Berat</th>
                <th class="text-end" style="width:75px">Aksi</th>
              </tr>
            </thead>
            <tbody id="kontAtletTbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer bg-light d-flex flex-wrap justify-content-between gap-2">
        <div class="d-flex flex-wrap gap-2">
          <a href="#" id="kontAtletLinkPeserta" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-external-link-alt me-1"></i> Kelola di Data Peserta
          </a>
          <a href="#" id="kontAtletLinkExcel" class="btn btn-sm btn-outline-success">
            <i class="fas fa-file-excel me-1"></i> Export Excel
          </a>
          <a href="#" id="kontAtletLinkPdf" target="_blank" class="btn btn-sm btn-outline-danger">
            <i class="fas fa-file-pdf me-1"></i> Export PDF
          </a>
        </div>
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Atlet dari Kontingen (dengan Verifikasi Password) -->
<div class="modal fade" id="modalEditAtletKontingen" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('kontingen/save_atlet') ?>"
          onsubmit="return openResetSecurityModal(this, 'Simpan perubahan data atlet ini? Masukkan password akun login Anda untuk melanjutkan.', { headerClass: 'bg-primary text-white', title: 'Verifikasi Simpan Data Atlet', label: 'Password Akun', btnClass: 'btn-primary', btnIcon: 'fas fa-save', btnText: 'Verifikasi & Simpan' })">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Edit Data Atlet</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="ka_id">
        <div class="mb-3">
          <label class="form-label fw-medium">Nama Lengkap Atlet / Tim <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="ka_nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kontingen <span class="text-danger">*</span></label>
          <select name="kontingen_id" id="ka_kontingen" class="form-select" required>
            <option value="">-- Pilih Kontingen --</option>
            <?php foreach ($rows as $kOpt): ?>
              <option value="<?= (int)$kOpt->id ?>"><?= e($kOpt->nama) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kategori Lomba</label>
          <select id="ka_kategori_lomba" class="form-select" onchange="filterKontAtletKatOptions(this.value, true)">
            <option value="">-- Semua Kategori Lomba --</option>
            <?php
              $kaLombaList = isset($kategori_lomba_list) ? $kategori_lomba_list : array();
              foreach ($kaLombaList as $klItem):
            ?>
              <option value="<?= e($klItem) ?>"><?= e($klItem) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kategori / Kelas <span class="text-danger">*</span></label>
          <select name="kategori_id" id="ka_kategori" class="form-select" required>
            <option value="">-- Pilih Kategori --</option>
            <?php
              $kaKatList = isset($kategori) ? $kategori : array();
              foreach ($kaKatList as $k):
                $kLomba = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            ?>
              <option value="<?= (int)$k->id ?>" data-lomba="<?= e($kLomba) ?>">[<?= e($kLomba) ?>] <?= e($k->nama) ?> (<?= e($k->jenjang) ?> - <?= e($k->gender) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Gender</label>
            <select name="gender" id="ka_gender" class="form-select">
              <option value="Putra">Putra</option>
              <option value="Putri">Putri</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Berat Badan (Opsional)</label>
            <input type="text" name="berat_badan" id="ka_berat" class="form-control" placeholder="Contoh: 45 kg">
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label fw-medium">Catatan (Opsional)</label>
          <input type="text" name="catatan" id="ka_catatan" class="form-control" placeholder="Misal: PRESTASI / PEMULA">
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
var kontAtletRowsCache = {};
function escapeHtmlKont(s) {
  return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
function filterKontingenAtletRows(q) {
  var query = (q || '').trim().toLowerCase();
  document.querySelectorAll('#kontAtletTbody tr.kont-atlet-row').forEach(function(tr) {
    var txt = tr.textContent.toLowerCase();
    tr.style.display = (!query || txt.indexOf(query) !== -1) ? '' : 'none';
  });
}
function showKontingenAtlet(kontingenId, kontingenNama) {
  document.getElementById('kontAtletTitle').textContent = 'Daftar Atlet — ' + (kontingenNama || 'Kontingen');
  document.getElementById('kontAtletSubtitle').textContent = 'Memuat daftar atlet...';
  document.getElementById('kontAtletBadges').innerHTML = '';
  document.getElementById('kontAtletSearch').value = '';
  document.getElementById('kontAtletLoading').style.display = 'block';
  document.getElementById('kontAtletLoading').innerHTML = '<div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat data atlet...';
  document.getElementById('kontAtletTableWrap').style.display = 'none';
  document.getElementById('kontAtletLinkPeserta').href = '<?= site_url('peserta') ?>?kontingen_id=' + kontingenId;
  document.getElementById('kontAtletLinkExcel').href   = '<?= site_url('peserta/export_excel') ?>?kontingen_id=' + kontingenId;
  document.getElementById('kontAtletLinkPdf').href     = '<?= site_url('peserta/export_pdf') ?>?kontingen_id=' + kontingenId;

  new bootstrap.Modal(document.getElementById('modalDaftarAtletKontingen')).show();

  fetch('<?= site_url('kontingen/daftar_atlet') ?>/' + kontingenId)
    .then(function(r) { return r.json(); })
    .then(function(res) {
      var rows = (res && res.rows) ? res.rows : [];
      var tbody = document.getElementById('kontAtletTbody');
      var putra = 0, putri = 0;

      if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada atlet pada kontingen ini.</td></tr>';
      } else {
        kontAtletRowsCache = {};
        tbody.innerHTML = rows.map(function(r, idx) {
          kontAtletRowsCache[r.id] = r;
          if (r.gender === 'Putri') putri++; else putra++;
          var lomba = r.kategori_lomba_label || 'TANDING';
          var jenisLbl = String(r.kategori_jenis || '').replace(/_/g, ' ');
          var gBadge = (r.gender === 'Putri')
            ? '<span class="badge bg-primary-soft badge-pill">Putri</span>'
            : '<span class="badge bg-blue-soft badge-pill">Putra</span>';
          var catatanHtml = r.catatan ? '<div class="small text-muted">' + escapeHtmlKont(r.catatan) + '</div>' : '';
          return '<tr class="kont-atlet-row">'
            + '<td class="text-muted">' + (idx + 1) + '</td>'
            + '<td><div class="fw-semibold">' + escapeHtmlKont(r.nama) + '</div>' + catatanHtml + '</td>'
            + '<td><span class="badge bg-light text-dark border">' + escapeHtmlKont(lomba) + '</span></td>'
            + '<td><div class="fw-medium">' + escapeHtmlKont(r.kategori_nama || '-') + '</div><div class="small text-muted">' + escapeHtmlKont(jenisLbl) + '</div></td>'
            + '<td class="small">' + escapeHtmlKont(r.kategori_jenjang || '-') + '</td>'
            + '<td>' + gBadge + '</td>'
            + '<td class="small">' + escapeHtmlKont(r.berat_badan || '-') + '</td>'
            + '<td class="text-end"><button type="button" class="btn btn-sm btn-light border" onclick="openEditAtletFromKontingen(' + r.id + ')" title="Edit Atlet"><i class="fas fa-pen text-primary"></i></button></td>'
            + '</tr>';
        }).join('');
      }

      document.getElementById('kontAtletSubtitle').textContent = 'Total ' + rows.length + ' atlet terdaftar';
      document.getElementById('kontAtletBadges').innerHTML =
        '<span class="badge bg-blue-soft">Putra: ' + putra + '</span>'
        + '<span class="badge bg-primary-soft">Putri: ' + putri + '</span>';
      document.getElementById('kontAtletLoading').style.display = 'none';
      document.getElementById('kontAtletTableWrap').style.display = 'block';
    })
    .catch(function() {
      document.getElementById('kontAtletLoading').innerHTML = '<span class="text-danger">Gagal memuat data atlet kontingen.</span>';
    });
}
function filterKontAtletKatOptions(lomba, clearIfMismatch) {
  var sel = document.getElementById('ka_kategori');
  if (!sel) return;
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
function openEditAtletFromKontingen(atletId) {
  var r = kontAtletRowsCache[atletId];
  if (!r) return;
  document.getElementById('ka_id').value = r.id || '';
  document.getElementById('ka_nama').value = r.nama || '';
  document.getElementById('ka_kontingen').value = r.kontingen_id || '';
  var lomba = (r.kategori_lomba_label || '').toUpperCase();
  var klSel = document.getElementById('ka_kategori_lomba');
  klSel.value = lomba;
  if (klSel.value !== lomba) klSel.value = '';
  filterKontAtletKatOptions(klSel.value, false);
  document.getElementById('ka_kategori').value = r.kategori_id || '';
  document.getElementById('ka_gender').value = r.gender || 'Putra';
  document.getElementById('ka_berat').value = r.berat_badan || '';
  document.getElementById('ka_catatan').value = r.catatan || '';

  var listEl = document.getElementById('modalDaftarAtletKontingen');
  var listModal = bootstrap.Modal.getInstance(listEl);
  if (listModal) listModal.hide();
  new bootstrap.Modal(document.getElementById('modalEditAtletKontingen')).show();
}
function resetKontingenForm() {
  document.getElementById('modalKontingenTitle').textContent = 'Tambah Kontingen';
  document.getElementById('k_id').value = '';
  document.getElementById('k_nama').value = '';
}
function editKontingen(r) {
  document.getElementById('modalKontingenTitle').textContent = 'Edit Kontingen';
  document.getElementById('k_id').value = r.id;
  document.getElementById('k_nama').value = r.nama || '';
  new bootstrap.Modal(document.getElementById('modalKontingen')).show();
}
</script>
