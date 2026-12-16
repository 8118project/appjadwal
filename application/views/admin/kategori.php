<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-layer-group text-primary me-2"></i>Kategori &amp; Kelas</h1>
    <p class="page-subtitle">Kelola kategori lomba (dinamis), kelas tanding/jurus/lainnya beserta estimasi durasi per partai.</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalKategori" onclick="resetKategoriForm()">
    <i class="fas fa-plus me-1"></i> Tambah Kategori
  </button>
</div>

<div class="card">
  <div class="card-header">
    <span>Daftar Kategori <span class="badge bg-primary-soft badge-pill ms-1"><?= count($rows) ?></span></span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width:55px">#</th>
          <th>Nama Kelas / Kategori</th>
          <th>Kategori Lomba</th>
          <th>Jenis</th>
          <th>Jenjang</th>
          <th>Gender</th>
          <th class="text-center">Pool / Durasi</th>
          <th class="text-center">Peserta</th>
          <th class="text-center">Partai</th>
          <th class="text-end" style="width:120px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="10" class="text-center text-muted py-5">
              <i class="fas fa-layer-group fa-2x mb-2 opacity-25 d-block"></i>
              Belum ada kategori. Klik <strong>Tambah Kategori</strong> atau impor langsung via CSV di menu Data Peserta.
            </td>
          </tr>
        <?php else: $no = 1; foreach ($rows as $r):
          $lombaLabel = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', $r->jenis);
          $lombaBadge = kategori_lomba_badge_class($lombaLabel);
          $badgeJenis = 'bg-primary-soft';
          $labelJenis = 'Tanding Prestasi';
          if ($r->jenis === 'TANDING_PEMASALAN') {
              $badgeJenis = 'bg-emerald-soft';
              $labelJenis = 'Tanding Pemasalan';
          } elseif ($r->jenis === 'SENI') {
              $isJurusPrestasi = (strtoupper(trim((string)$r->sub_kategori)) === 'PRESTASI');
              $badgeJenis = $isJurusPrestasi ? 'bg-primary-soft' : 'bg-gold-soft';
              $labelJenis = $isJurusPrestasi ? 'Non-Tanding Prestasi' : 'Non-Tanding Pemasalan';
          }
        ?>
          <tr>
            <td class="text-muted"><?= $no++ ?></td>
            <td>
              <div class="fw-semibold"><?= e($r->nama) ?></div>
              <?php if ($r->sub_kategori): ?><div class="small text-muted"><?= e($r->sub_kategori) ?></div><?php endif; ?>
            </td>
            <td><span class="badge <?= $lombaBadge ?> badge-pill"><?= e($lombaLabel) ?></span></td>
            <td><span class="badge <?= $badgeJenis ?> badge-pill"><?= $labelJenis ?></span></td>
            <td><?= e($r->jenjang) ?></td>
            <td>
              <span class="badge <?= $r->gender === 'Putri' ? 'bg-primary-soft' : 'bg-blue-soft' ?> badge-pill">
                <i class="fas <?= $r->gender === 'Putri' ? 'fa-venus' : 'fa-mars' ?> me-1"></i><?= e($r->gender) ?>
              </span>
            </td>
            <td class="text-center small text-muted">
              <?= strtoupper((string)($r->model_bagan ?: 'POOL')) === 'BATTLE' ? '<span class="badge bg-primary-soft badge-pill me-1">Battle</span>' : '<span class="badge bg-gold-soft badge-pill me-1">Pool</span>' ?>
              Max <?= (int)$r->pool_size === 0 ? 'Penuh' : (int)$r->pool_size ?> &middot; <?= (int)$r->durasi_menit ?> mnt
            </td>
            <td class="text-center"><span class="fw-semibold"><?= (int)$r->total_peserta ?></span></td>
            <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$r->total_partai ?></span></td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-light border me-1" onclick='editKategori(<?= json_encode($r) ?>)' title="Edit">
                <i class="fas fa-pen text-primary"></i>
              </button>
              <a href="<?= site_url('kategori/delete/' . $r->id) ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus kategori ini beserta peserta & partainya?')" title="Hapus">
                <i class="fas fa-trash text-danger"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Kategori -->
<div class="modal fade" id="modalKategori" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('kategori/save') ?>">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalKatTitle">Tambah Kategori / Kelas</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="kat_id">
        <div class="mb-3">
          <label class="form-label fw-medium">Nama Kelas / Kategori <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="kat_nama" class="form-control" placeholder="Contoh: Kelas A (39-43 kg) / Tunggal Baku" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Kategori Lomba <span class="text-danger">*</span></label>
          <input type="text" name="kategori_lomba" id="kat_lomba" list="listKategoriLomba" class="form-control text-uppercase" placeholder="Contoh: TANDING, JURUS, SOLO KREATIF, GETARAN, POWER, dll." required>
          <datalist id="listKategoriLomba">
            <?php
              $lombaSuggestions = isset($kategori_lomba_list) ? $kategori_lomba_list : array();
              foreach (array('TANDING', 'JURUS', 'SOLO KREATIF', 'TUNGGAL', 'GANDA', 'REGU', 'FESTIVAL') as $defLomba) {
                  if (!in_array($defLomba, $lombaSuggestions, TRUE)) {
                      $lombaSuggestions[] = $defLomba;
                  }
              }
              foreach ($lombaSuggestions as $ls):
            ?>
              <option value="<?= e($ls) ?>">
            <?php endforeach; ?>
          </datalist>
          <div class="form-text">Pilih dari daftar atau ketik kategori lomba baru secara bebas.</div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Jenis Pertandingan (Sistem)</label>
            <select name="jenis" id="kat_jenis" class="form-select">
              <option value="TANDING_PRESTASI">Tanding Prestasi (Gugur)</option>
              <option value="TANDING_PEMASALAN">Tanding Pemasalan (Pool)</option>
              <option value="SENI">Seni / Jurus / Non-Tanding</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Gender</label>
            <select name="gender" id="kat_gender" class="form-select">
              <option value="Putra">Putra</option>
              <option value="Putri">Putri</option>
            </select>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Jenjang Usia</label>
            <select name="jenjang" id="kat_jenjang" class="form-select">
              <option value="USIA DINI">Usia Dini (SD)</option>
              <option value="PRA REMAJA">Pra Remaja (SMP)</option>
              <option value="REMAJA" selected>Remaja (SMA)</option>
              <option value="DEWASA">Dewasa / Mahasiswa</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Sub Kategori (Opsional)</label>
            <input type="text" name="sub_kategori" id="kat_sub" class="form-control" placeholder="Misal: Tunggal / Ganda / Regu">
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Model Bagan (Khusus Jurus)</label>
            <select name="model_bagan" id="kat_model_bagan" class="form-select">
              <option value="POOL">Bagan Pool (Urut 1, 2, 3, 4, 5...)</option>
              <option value="BATTLE">Bagan Battle (A vs B)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Maks. Peserta / Pool (0 = Penuh)</label>
            <input type="number" name="pool_size" id="kat_pool" class="form-control" value="0" min="0" max="64">
          </div>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Estimasi Durasi (Menit/Partai)</label>
            <input type="number" name="durasi_menit" id="kat_durasi" class="form-control" value="5" min="1" max="30">
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetKategoriForm() {
  document.getElementById('modalKatTitle').textContent = 'Tambah Kategori / Kelas';
  document.getElementById('kat_id').value = '';
  document.getElementById('kat_nama').value = '';
  document.getElementById('kat_lomba').value = 'TANDING';
  document.getElementById('kat_jenis').value = 'TANDING_PRESTASI';
  document.getElementById('kat_gender').value = 'Putra';
  document.getElementById('kat_jenjang').value = 'REMAJA';
  document.getElementById('kat_sub').value = '';
  document.getElementById('kat_model_bagan').value = 'BATTLE';
  document.getElementById('kat_pool').value = 0;
  document.getElementById('kat_durasi').value = 5;
}
function editKategori(r) {
  document.getElementById('modalKatTitle').textContent = 'Edit Kategori / Kelas';
  document.getElementById('kat_id').value = r.id;
  document.getElementById('kat_nama').value = r.nama || '';
  document.getElementById('kat_lomba').value = (r.kategori_lomba && r.kategori_lomba.trim() !== '')
    ? r.kategori_lomba.trim().toUpperCase()
    : (r.jenis === 'SENI' ? 'JURUS' : 'TANDING');
  document.getElementById('kat_jenis').value = r.jenis || 'TANDING_PRESTASI';
  document.getElementById('kat_gender').value = r.gender || 'Putra';
  var jenjangSel = document.getElementById('kat_jenjang');
  var jenjangVal = (r.jenjang && r.jenjang.trim() !== '') ? r.jenjang.trim().replace(/\s+/g, ' ').toUpperCase() : 'REMAJA';
  var hasOpt = false;
  for (var i = 0; i < jenjangSel.options.length; i++) {
    if (jenjangSel.options[i].value.toUpperCase() === jenjangVal) {
      jenjangSel.selectedIndex = i;
      hasOpt = true;
      break;
    }
  }
  if (!hasOpt) {
    var opt = document.createElement('option');
    opt.value = jenjangVal;
    opt.text = jenjangVal;
    jenjangSel.appendChild(opt);
    jenjangSel.value = jenjangVal;
  }
  document.getElementById('kat_sub').value = r.sub_kategori || '';
  document.getElementById('kat_model_bagan').value = r.model_bagan || (r.jenis === 'SENI' ? 'POOL' : 'BATTLE');
  document.getElementById('kat_pool').value = r.pool_size !== undefined ? r.pool_size : 0;
  document.getElementById('kat_durasi').value = r.durasi_menit || 5;
  new bootstrap.Modal(document.getElementById('modalKategori')).show();
}
</script>
