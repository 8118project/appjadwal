<header class="app-topbar">
  <div class="d-flex align-items-center gap-2 flex-grow-1">
    <button type="button" class="btn btn-sm btn-light border" id="sidebarToggle" title="Tampilkan / Sembunyikan Sidebar">
      <i class="fas fa-bars"></i>
    </button>
    <?php
      $accIds = isset($accessible_turnamen_ids) ? $accessible_turnamen_ids : array();
      $canSwitchAny = (!empty($is_superadmin) || !empty($is_admin) || !empty($is_global_user));
    ?>
    <form action="<?= site_url('switch-turnamen') ?>" method="post" class="d-flex align-items-center gap-2 mb-0" style="max-width: 460px; width: 100%;">
      <i class="fas fa-trophy text-primary d-none d-sm-inline"></i>
      <select name="turnamen_id" class="form-select form-select-sm fw-medium" <?= !$canSwitchAny ? 'disabled title="Akun ini khusus untuk event ini"' : 'onchange="this.form.submit()"' ?>>
        <?php if (empty($active_turnamen)): ?>
          <option value="" selected disabled>-- Belum ada turnamen milik Anda --</option>
        <?php endif; ?>
        <?php foreach ($all_turnamen as $t):
          $canOpenT = !empty($is_superadmin) || in_array((int)$t->id, $accIds, TRUE);
        ?>
          <option value="<?= $t->id ?>" <?= ($t->id == $turnamen_id) ? 'selected' : '' ?> <?= !$canOpenT ? 'disabled' : '' ?>>
            <?= e($t->nama) ?> (<?= e($t->tahun) ?>)<?= !$canOpenT ? ' [Bukan Milik Anda]' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($is_admin)): ?>
        <span class="badge bg-light text-muted border small text-nowrap"><i class="fas fa-user-shield me-1"></i>Admin Event</span>
      <?php elseif (!$is_global_user): ?>
        <span class="badge bg-light text-muted border small text-nowrap"><i class="fas fa-lock me-1"></i>Event Khusus</span>
      <?php endif; ?>
    </form>
  </div>

  <div class="d-flex align-items-center gap-2">
    <?php if (!empty($active_turnamen)): ?>
      <form method="post" action="<?= site_url('turnamen/toggle_lock') ?>" class="mb-0 no-print"
            onsubmit="return openResetSecurityModal(this, '<?= !empty($is_turnamen_locked)
              ? 'Buka kunci turnamen ' . e($active_turnamen->nama) . '? Setelah dibuka, jadwal, undian, pool, dan data peserta dapat diubah kembali.'
              : 'Kunci turnamen ' . e($active_turnamen->nama) . '? Setelah dikunci, semua aksi ubah/reset undian, pool, jadwal, dan peserta akan diblokir (lihat/cetak/export tetap normal).' ?>', {
              headerClass: '<?= !empty($is_turnamen_locked) ? 'bg-warning text-dark' : 'bg-danger text-white' ?>',
              title: '<?= !empty($is_turnamen_locked) ? 'Buka Kunci Turnamen' : 'Kunci Turnamen & Jadwal' ?>',
              label: 'Password Akun',
              btnClass: '<?= !empty($is_turnamen_locked) ? 'btn-warning text-dark' : 'btn-danger' ?>',
              btnIcon: '<?= !empty($is_turnamen_locked) ? 'fas fa-unlock' : 'fas fa-lock' ?>',
              btnText: '<?= !empty($is_turnamen_locked) ? 'Verifikasi & Buka Kunci' : 'Verifikasi & Kunci' ?>'
            })">
        <?php if (!empty($is_turnamen_locked)): ?>
          <button type="submit" class="btn btn-sm btn-danger fw-semibold d-flex align-items-center gap-1"
                  title="Turnamen terkunci — klik untuk membuka kunci dengan password login">
            <i class="fas fa-lock"></i>
            <span class="d-none d-md-inline">Terkunci</span>
          </button>
        <?php else: ?>
          <button type="submit" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1"
                  title="Kunci jadwal & data turnamen agar tidak berubah tidak sengaja">
            <i class="fas fa-unlock"></i>
            <span class="d-none d-md-inline">Kunci Jadwal</span>
          </button>
        <?php endif; ?>
      </form>
    <?php endif; ?>

    <div class="dropdown">
      <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
        <span class="badge bg-primary-soft"><?= e(role_label($current_user->role)) ?></span>
        <span class="fw-medium d-none d-sm-inline"><?= e($current_user->nama_lengkap) ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li class="dropdown-header small text-muted">Login sebagai <strong><?= e($current_user->username) ?></strong></li>
        <?php if (!empty($is_superadmin)): ?>
          <li><a class="dropdown-item" href="<?= site_url('users') ?>"><i class="fas fa-user-cog me-2 text-muted"></i>Kelola User</a></li>
        <?php endif; ?>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</header>

<main class="app-content">
  <?php if (!empty($is_turnamen_locked) && !empty($active_turnamen)): ?>
    <div class="alert alert-danger py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print" role="alert">
      <div>
        <i class="fas fa-lock me-1"></i>
        <strong>Mode Terkunci Aktif:</strong> Semua perubahan undian, aturan pool, skema/pembagian jadwal, dan data peserta sedang diblokir. Fitur lihat, cetak, Export PDF/Excel, Konfig External &amp; Rekap tetap normal.
      </div>
    </div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
      <i class="fas fa-check-circle me-1"></i> <?= e($this->session->flashdata('success')) ?>
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
      <i class="fas fa-exclamation-triangle me-1"></i> <?= e($this->session->flashdata('error')) ?>
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
