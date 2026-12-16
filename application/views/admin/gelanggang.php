<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-th-large text-primary me-2"></i>Pengaturan Gelanggang</h1>
    <p class="page-subtitle">Atur jumlah gelanggang aktif, jam mulai, dan filter kategori yang diizinkan di tiap gelanggang.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form method="post" action="<?= site_url('gelanggang/quick_create') ?>" class="d-inline-flex gap-1 align-items-center">
      <select name="jumlah" class="form-select form-select-sm" style="width:auto">
        <option value="2">+2 Gelanggang</option>
        <option value="3">+3 Gelanggang</option>
        <option value="4" selected>+4 Gelanggang</option>
      </select>
      <button type="submit" class="btn btn-outline-primary btn-sm"><i class="fas fa-bolt me-1"></i> Buat Cepat</button>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalGelanggang" onclick="resetGelForm()">
      <i class="fas fa-plus me-1"></i> Tambah Gelanggang
    </button>
  </div>
</div>

<div class="row g-3">
  <?php if (empty($rows)): ?>
    <div class="col-12">
      <div class="card">
        <div class="card-body text-center text-muted py-5">
          <i class="fas fa-th-large fa-2x mb-2 opacity-25 d-block"></i>
          Belum ada gelanggang. Gunakan tombol <strong>Buat Cepat</strong> atau <strong>Tambah Gelanggang</strong>.
        </div>
      </div>
    </div>
  <?php else: foreach ($rows as $r): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div class="d-flex align-items-center gap-3">
              <div class="partai-no-badge" style="min-width:46px;height:42px;font-size:15px;"><?= e($r->kode) ?></div>
              <div>
                <div class="fw-bold fs-6"><?= e($r->nama) ?></div>
                <div class="small text-muted"><i class="far fa-clock me-1"></i>Mulai <?= e(substr($r->jam_mulai, 0, 5)) ?> WIB</div>
              </div>
            </div>
            <span class="badge <?= $r->aktif ? 'bg-emerald-soft' : 'bg-light text-muted border' ?> badge-pill">
              <?= $r->aktif ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </div>
          <div class="small text-muted mb-3">
            <div class="mb-1"><i class="fas fa-filter me-1 text-primary"></i> Jenis: <strong><?= e($r->jenis_izinkan) ?></strong></div>
            <div><i class="fas fa-graduation-cap me-1 text-primary"></i> Jenjang: <strong><?= e($r->jenjang_izinkan) ?></strong></div>
          </div>
          <div class="d-flex justify-content-end gap-2 pt-2 border-top">
            <button type="button" class="btn btn-sm btn-light border" onclick='editGel(<?= json_encode($r) ?>)'>
              <i class="fas fa-pen text-primary me-1"></i>Edit
            </button>
            <a href="<?= site_url('gelanggang/delete/' . $r->id) ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus gelanggang ini?')">
              <i class="fas fa-trash text-danger"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<!-- Modal Gelanggang -->
<div class="modal fade" id="modalGelanggang" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content border-0 shadow" method="post" action="<?= site_url('gelanggang/save') ?>">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalGelTitle">Tambah Gelanggang</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="g_id">
        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label fw-medium">Nama Gelanggang <span class="text-danger">*</span></label>
            <input type="text" name="nama" id="g_nama" class="form-control" placeholder="Gelanggang 1" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-medium">Kode <span class="text-danger">*</span></label>
            <input type="text" name="kode" id="g_kode" class="form-control" placeholder="GA" required>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-medium">Jam Mulai</label>
            <input type="time" name="jam_mulai" id="g_jam" class="form-control" value="08:00">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-medium">Jenis Diizinkan</label>
            <select name="jenis_izinkan" id="g_jenis" class="form-select">
              <option value="ALL">Semua Jenis (Tanding &amp; Jurus)</option>
              <option value="TANDING_PRESTASI,TANDING_PEMASALAN">Khusus Tanding</option>
              <option value="TANDING_PRESTASI">Khusus Tanding Prestasi</option>
              <option value="TANDING_PEMASALAN">Khusus Tanding Pemasalan</option>
              <option value="SENI">Khusus Jurus</option>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-medium">Jenjang Diizinkan</label>
          <input type="text" name="jenjang_izinkan" id="g_jenjang" class="form-control" value="ALL" placeholder="ALL atau pisahkan koma: Usia Dini,Pra Remaja">
        </div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" name="aktif" id="g_aktif" value="1" checked>
          <label class="form-check-label fw-medium" for="g_aktif">Gelanggang Aktif (ikut penjadwalan otomatis)</label>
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
function resetGelForm() {
  document.getElementById('modalGelTitle').textContent = 'Tambah Gelanggang';
  document.getElementById('g_id').value = '';
  document.getElementById('g_nama').value = '';
  document.getElementById('g_kode').value = '';
  document.getElementById('g_jam').value = '08:00';
  document.getElementById('g_jenis').value = 'ALL';
  document.getElementById('g_jenjang').value = 'ALL';
  document.getElementById('g_aktif').checked = true;
}
function editGel(r) {
  document.getElementById('modalGelTitle').textContent = 'Edit Gelanggang';
  document.getElementById('g_id').value = r.id;
  document.getElementById('g_nama').value = r.nama || '';
  document.getElementById('g_kode').value = r.kode || '';
  document.getElementById('g_jam').value = (r.jam_mulai || '08:00:00').substring(0, 5);
  document.getElementById('g_jenis').value = r.jenis_izinkan || 'ALL';
  document.getElementById('g_jenjang').value = r.jenjang_izinkan || 'ALL';
  document.getElementById('g_aktif').checked = parseInt(r.aktif, 10) === 1;
  new bootstrap.Modal(document.getElementById('modalGelanggang')).show();
}
</script>
