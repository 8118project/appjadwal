<?php
  $sbEventLogo = '';
  $sbEventName = 'SILAT SCHEDULE';
  $sbEventSub  = 'Undian & Jadwal Pro';
  if (!empty($active_turnamen)) {
      if (!empty($active_turnamen->logo_1)) {
          $sbEventLogo = base_url($active_turnamen->logo_1);
      } elseif (!empty($active_turnamen->logo_2)) {
          $sbEventLogo = base_url($active_turnamen->logo_2);
      }
      if (!empty($active_turnamen->nama)) {
          $sbEventName = $active_turnamen->nama;
      }
      $subParts = array();
      if (!empty($active_turnamen->tahun)) $subParts[] = $active_turnamen->tahun;
      if (!empty($active_turnamen->tempat)) $subParts[] = $active_turnamen->tempat;
      if (!empty($subParts)) {
          $sbEventSub = implode(' · ', $subParts);
      }
  }
?>
<aside class="app-sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon <?= $sbEventLogo !== '' ? 'has-logo' : '' ?>">
      <?php if ($sbEventLogo !== ''): ?>
        <img src="<?= $sbEventLogo ?>" alt="Logo Event">
      <?php else: ?>
        <i class="fas fa-fist-raised"></i>
      <?php endif; ?>
    </div>
    <div class="sidebar-brand-info" title="<?= e($sbEventName) ?>">
      <div class="sidebar-brand-text"><?= e($sbEventName) ?></div>
      <div class="sidebar-brand-sub" title="<?= e($sbEventSub) ?>"><?= e($sbEventSub) ?></div>
    </div>
    <button type="button" class="sidebar-collapse-btn d-none d-lg-inline-flex" id="sidebarCollapseBtn" title="Minimize Sidebar">
      <i class="fas fa-angles-left"></i>
    </button>
  </div>

  <nav class="sidebar-nav">
    <?php
      $seg1              = strtolower((string)$this->uri->segment(1));
      $seg2              = strtolower((string)$this->uri->segment(2));
      $openMasterData    = in_array($seg1, array('kontingen', 'kategori', 'peserta', 'gelanggang'), TRUE);
      $openSistem        = in_array($seg1, array('turnamen', 'users', 'log-aksi', 'log_aksi', 'backup'), TRUE);

      $isRekapPage       = ($seg1 === 'rekap');
      $isRekapJuara      = ($isRekapPage && $seg2 === 'juara');
      $rekapVersi        = $isRekapJuara ? strtolower(trim((string)$this->input->get('versi'))) : '';
      if ($isRekapJuara && $rekapVersi !== 'pemasalan') $rekapVersi = 'prestasi';
      $isRekapSkor       = ($isRekapPage && ($seg2 === '' || $seg2 === 'skor'));

      $isJadwalPage         = ($seg1 === 'jadwal');
      $isKelolaJadwal       = ($isJadwalPage && $seg2 === 'kelola');
      $isJadwalPertandingan = ($isJadwalPage && $seg2 === 'pertandingan');
      $openMasterKelola     = ($isKelolaJadwal || $isJadwalPertandingan);
      $isKeabKontingen      = ($isJadwalPage && $seg2 === 'keabsahan');
      $isKeabTimbang        = ($isJadwalPage && $seg2 === 'keabsahan_timbang');
      $isKeabSenjata        = ($isJadwalPage && $seg2 === 'keabsahan_senjata');
      $isKeabDeskripsi      = ($isJadwalPage && $seg2 === 'keabsahan_deskripsi');
      $isKeabJurus          = ($isKeabSenjata || $isKeabDeskripsi);
      $isBlankoKeabsahan    = ($isKeabKontingen || $isKeabTimbang || $isKeabJurus);
      $isJadwalExternal     = ($isJadwalPage && $seg2 === 'external');
      $isJadwalSpecial      = ($isKelolaJadwal || $isJadwalPertandingan || $isBlankoKeabsahan || $isJadwalExternal);
      $openPertandingan     = in_array($seg1, array('pool', 'lotting'), TRUE) || ($isJadwalPage && !$isJadwalExternal);
      $openKonfigExternal   = ($isJadwalExternal || $isRekapPage);
      $curKat   = ($isJadwalPage && !$isJadwalSpecial) ? strtoupper(trim((string)$this->input->get('kategori'))) : '';
      $curLvl   = ($isJadwalPage && !$isJadwalSpecial) ? strtoupper(trim((string)$this->input->get('level'))) : '';
      $curJenj  = ($isJadwalPage && !$isJadwalSpecial) ? trim((string)$this->input->get('jenjang')) : '';
      $jNav     = isset($sidebar_jadwal_nav) ? $sidebar_jadwal_nav : array(
          'TANDING' => array('PRESTASI' => array(), 'PEMULA' => array()),
          'SENI'    => array('PRESTASI' => array(), 'PEMULA' => array()),
      );
      $openJadwal   = ($isJadwalPage && !$isJadwalExternal);
      $openTanding  = ($isJadwalPage && !$isJadwalExternal && $curKat === 'TANDING');
      $openSeni     = ($isJadwalPage && !$isJadwalExternal && $curKat === 'SENI');
    ?>
    <a href="<?= site_url('dashboard') ?>" class="sidebar-link <?= nav_active(array('', 'dashboard', 'admin')) ?>">
      <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>

    <!-- GRUP 1: MASTER DATA (Minimize Default) -->
    <a href="#secMasterData" data-bs-toggle="collapse" role="button"
       aria-expanded="<?= $openMasterData ? 'true' : 'false' ?>" aria-controls="secMasterData"
       class="sidebar-section-toggle">
      <span><i class="fas fa-database me-2 opacity-75"></i>Master Data</span>
      <i class="fas fa-chevron-right sidebar-chevron"></i>
    </a>
    <div class="collapse <?= $openMasterData ? 'show' : '' ?>" id="secMasterData">
      <div class="pt-1">
        <a href="<?= site_url('kontingen') ?>" class="sidebar-link <?= nav_active('kontingen') ?>">
          <i class="fas fa-flag"></i><span>Kontingen</span>
        </a>
        <a href="<?= site_url('kategori') ?>" class="sidebar-link <?= nav_active('kategori') ?>">
          <i class="fas fa-layer-group"></i><span>Kategori &amp; Kelas</span>
        </a>
        <?php
          $openPeserta   = ($seg1 === 'peserta');
          $isPesertaList = ($seg1 === 'peserta' && ($seg2 === '' || $seg2 === 'index'));
          $isPesertaIdCard = ($seg1 === 'peserta' && ($seg2 === 'id_card' || $seg2 === 'idcard' || $seg2 === 'id_card_print'));
        ?>
        <a href="#submenuPeserta" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $openPeserta ? 'true' : 'false' ?>" aria-controls="submenuPeserta"
           class="sidebar-link sidebar-link-toggle <?= $openPeserta ? 'active' : '' ?>">
          <span class="sidebar-link-main">
            <i class="fas fa-users"></i><span>Data Peserta</span>
          </span>
          <i class="fas fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse <?= $openPeserta ? 'show' : '' ?>" id="submenuPeserta">
          <div class="sidebar-submenu">
            <a href="<?= site_url('peserta') ?>" class="sidebar-sublink <?= $isPesertaList ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-list"></i><span>Daftar Peserta</span></span>
            </a>
            <a href="<?= site_url('peserta/id_card') ?>" class="sidebar-sublink <?= $isPesertaIdCard ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-id-card"></i><span>ID Card</span></span>
            </a>
          </div>
        </div>
        <a href="<?= site_url('gelanggang') ?>" class="sidebar-link <?= nav_active('gelanggang') ?>">
          <i class="fas fa-th-large"></i><span>Gelanggang</span>
        </a>
      </div>
    </div>

    <!-- GRUP 2: PERTANDINGAN (Minimize Default) -->
    <a href="#secPertandingan" data-bs-toggle="collapse" role="button"
       aria-expanded="<?= $openPertandingan ? 'true' : 'false' ?>" aria-controls="secPertandingan"
       class="sidebar-section-toggle">
      <span><i class="fas fa-fist-raised me-2 opacity-75"></i>Pertandingan</span>
      <i class="fas fa-chevron-right sidebar-chevron"></i>
    </a>
    <div class="collapse <?= $openPertandingan ? 'show' : '' ?>" id="secPertandingan">
      <div class="pt-1">
        <a href="<?= site_url('pool') ?>" class="sidebar-link <?= nav_active('pool') ?>">
          <i class="fas fa-sliders-h"></i><span>Aturan Pool</span>
        </a>
        <a href="<?= site_url('lotting') ?>" class="sidebar-link <?= nav_active('lotting') ?>">
          <i class="fas fa-random"></i><span>Undian (Bagan &amp; Pool)</span>
        </a>
    <a href="#submenuJadwal" data-bs-toggle="collapse" role="button"
       aria-expanded="<?= $openJadwal ? 'true' : 'false' ?>" aria-controls="submenuJadwal"
       class="sidebar-link sidebar-link-toggle <?= $openJadwal ? 'active' : '' ?>">
      <span class="sidebar-link-main">
        <i class="fas fa-calendar-alt"></i><span>Generate Jadwal</span>
      </span>
      <i class="fas fa-chevron-right sidebar-chevron"></i>
    </a>

    <div class="collapse <?= $openJadwal ? 'show' : '' ?>" id="submenuJadwal">
      <div class="sidebar-submenu">
        <?php
          $totalSemuaJadwal = array_sum($jNav['TANDING']['PRESTASI'])
              + array_sum($jNav['TANDING']['PEMULA'])
              + array_sum($jNav['SENI']['PRESTASI'])
              + array_sum($jNav['SENI']['PEMULA']);
        ?>
        <a href="<?= site_url('jadwal') ?>" class="sidebar-sublink <?= ($isJadwalPage && !$isJadwalSpecial && $curKat === '' && $curLvl === '' && $curJenj === '') ? 'active' : '' ?>">
          <span class="sidebar-sublink-main"><i class="fas fa-list"></i><span>Semua Jadwal</span></span>
          <?php if ($totalSemuaJadwal > 0): ?><span class="sidebar-count-pill"><?= $totalSemuaJadwal ?></span><?php endif; ?>
        </a>

        <?php
          $groups = array(
              'TANDING' => array(
                  'id'    => 'submenuJadwalTanding',
                  'label' => 'Jadwal Tanding',
                  'icon'  => 'fa-fist-raised',
                  'open'  => $openTanding,
              ),
              'SENI' => array(
                  'id'    => 'submenuJadwalJurus',
                  'label' => 'Jadwal Jurus',
                  'icon'  => 'fa-star',
                  'open'  => $openSeni,
              ),
          );
          foreach ($groups as $gKey => $gMeta):
              $gTotal = array_sum($jNav[$gKey]['PRESTASI']) + array_sum($jNav[$gKey]['PEMULA']);
        ?>
          <div class="d-flex align-items-center">
            <a href="<?= site_url('jadwal?kategori=' . $gKey) ?>"
               class="sidebar-sublink flex-grow-1 <?= ($isJadwalPage && $curKat === $gKey && $curLvl === '' && $curJenj === '') ? 'active' : '' ?>">
              <span class="sidebar-sublink-main">
                <i class="fas <?= $gMeta['icon'] ?>"></i><span><?= $gMeta['label'] ?></span>
              </span>
              <?php if ($gTotal > 0): ?><span class="sidebar-count-pill"><?= $gTotal ?></span><?php endif; ?>
            </a>
            <a href="#<?= $gMeta['id'] ?>" data-bs-toggle="collapse" role="button"
               aria-expanded="<?= $gMeta['open'] ? 'true' : 'false' ?>" aria-controls="<?= $gMeta['id'] ?>"
               class="sidebar-sublink sidebar-sublink-toggle px-2" title="Tampilkan sub-menu">
              <i class="fas fa-chevron-right sidebar-chevron"></i>
            </a>
          </div>

          <div class="collapse <?= $gMeta['open'] ? 'show' : '' ?>" id="<?= $gMeta['id'] ?>">
            <div class="sidebar-submenu-l2">
              <?php
                $levels = array(
                    'PRESTASI' => array('label' => ($gKey === 'SENI' ? 'Jurus Prestasi' : 'Tanding Prestasi'), 'icon' => 'fa-trophy'),
                    'PEMULA'   => array('label' => ($gKey === 'SENI' ? 'Jurus Pemasalan' : 'Tanding Pemasalan'), 'icon' => 'fa-medal'),
                );
                foreach ($levels as $lKey => $lMeta):
                    $jenjMap = isset($jNav[$gKey][$lKey]) ? $jNav[$gKey][$lKey] : array();
                    $lTotal  = array_sum($jenjMap);
                    $lId     = 'subJadwal_' . $gKey . '_' . $lKey;
                    $lOpen   = ($isJadwalPage && $curKat === $gKey && $curLvl === $lKey);
                    $lActive = ($lOpen && $curJenj === '');
              ?>
                <div class="d-flex align-items-center">
                  <a href="<?= site_url('jadwal?kategori=' . $gKey . '&level=' . $lKey) ?>"
                     class="sidebar-sublink flex-grow-1 <?= $lActive ? 'active' : '' ?>">
                    <span class="sidebar-sublink-main">
                      <i class="fas <?= $lMeta['icon'] ?>"></i><span><?= $lMeta['label'] ?></span>
                    </span>
                    <?php if ($lTotal > 0): ?><span class="sidebar-count-pill"><?= $lTotal ?></span><?php endif; ?>
                  </a>
                  <?php if (!empty($jenjMap)): ?>
                    <a href="#<?= $lId ?>" data-bs-toggle="collapse" role="button"
                       aria-expanded="<?= $lOpen ? 'true' : 'false' ?>" aria-controls="<?= $lId ?>"
                       class="sidebar-sublink sidebar-sublink-toggle px-2" title="Lihat Jenjang">
                      <i class="fas fa-chevron-right sidebar-chevron"></i>
                    </a>
                  <?php endif; ?>
                </div>

                <?php if (!empty($jenjMap)): ?>
                  <div class="collapse <?= $lOpen ? 'show' : '' ?>" id="<?= $lId ?>">
                    <div class="sidebar-submenu-l3">
                      <?php foreach ($jenjMap as $jName => $jCount):
                        $jActive = ($lOpen && $curJenj === $jName);
                      ?>
                        <a href="<?= site_url('jadwal?kategori=' . $gKey . '&level=' . $lKey . '&jenjang=' . rawurlencode($jName)) ?>"
                           class="sidebar-jenjang-link <?= $jActive ? 'active' : '' ?>">
                          <span class="text-truncate"><?= e($jName) ?></span>
                          <span class="sidebar-count-pill"><?= (int)$jCount ?></span>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="d-flex align-items-center mt-1">
          <a href="<?= site_url('jadwal/kelola') ?>" class="sidebar-sublink flex-grow-1 <?= $isKelolaJadwal ? 'active' : '' ?>">
            <span class="sidebar-sublink-main"><i class="fas fa-cogs"></i><span>Master Kelola Jadwal</span></span>
          </a>
          <a href="#submenuMasterKelola" data-bs-toggle="collapse" role="button"
             aria-expanded="<?= $openMasterKelola ? 'true' : 'false' ?>" aria-controls="submenuMasterKelola"
             class="sidebar-sublink sidebar-sublink-toggle px-2" title="Tampilkan sub-menu">
            <i class="fas fa-chevron-right sidebar-chevron"></i>
          </a>
        </div>
        <div class="collapse <?= $openMasterKelola ? 'show' : '' ?>" id="submenuMasterKelola">
          <div class="sidebar-submenu-l2">
            <a href="<?= site_url('jadwal/pertandingan') ?>" class="sidebar-sublink <?= $isJadwalPertandingan ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-calendar-check"></i><span>Jadwal Pertandingan</span></span>
            </a>
          </div>
        </div>
        <div class="d-flex align-items-center">
          <a href="#submenuBlankoKeabsahan" data-bs-toggle="collapse" role="button"
             aria-expanded="<?= $isBlankoKeabsahan ? 'true' : 'false' ?>" aria-controls="submenuBlankoKeabsahan"
             class="sidebar-sublink sidebar-sublink-toggle flex-grow-1 <?= $isBlankoKeabsahan ? 'active' : '' ?>">
            <span class="sidebar-sublink-main"><i class="fas fa-clipboard-check"></i><span>Blanko Keabsahan</span></span>
            <i class="fas fa-chevron-right sidebar-chevron"></i>
          </a>
        </div>
        <div class="collapse <?= $isBlankoKeabsahan ? 'show' : '' ?>" id="submenuBlankoKeabsahan">
          <div class="sidebar-submenu-l2">
            <a href="<?= site_url('jadwal/keabsahan') ?>" class="sidebar-sublink <?= $isKeabKontingen ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-users"></i><span>Kontingen &amp; Peserta</span></span>
            </a>
            <a href="<?= site_url('jadwal/keabsahan_timbang') ?>" class="sidebar-sublink <?= $isKeabTimbang ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-weight"></i><span>Timbang Badan</span></span>
            </a>
            <div class="d-flex align-items-center">
              <a href="#submenuKeabsahanJurus" data-bs-toggle="collapse" role="button"
                 aria-expanded="<?= $isKeabJurus ? 'true' : 'false' ?>" aria-controls="submenuKeabsahanJurus"
                 class="sidebar-sublink sidebar-sublink-toggle flex-grow-1 <?= $isKeabJurus ? 'active' : '' ?>">
                <span class="sidebar-sublink-main"><i class="fas fa-star"></i><span>Keabsahan (Jurus)</span></span>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
              </a>
            </div>
            <div class="collapse <?= $isKeabJurus ? 'show' : '' ?>" id="submenuKeabsahanJurus">
              <div class="sidebar-submenu-l3">
                <a href="<?= site_url('jadwal/keabsahan_senjata') ?>" class="sidebar-jenjang-link <?= $isKeabSenjata ? 'active' : '' ?>">
                  <span class="text-truncate">Keabsahan Senjata</span>
                </a>
                <a href="<?= site_url('jadwal/keabsahan_deskripsi') ?>" class="sidebar-jenjang-link <?= $isKeabDeskripsi ? 'active' : '' ?>">
                  <span class="text-truncate">Deskripsi (Ganda)</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
      </div>
    </div>

    <!-- GRUP 3: KONFIG EXTERNAL (Minimize Default) -->
    <a href="#secKonfigExternal" data-bs-toggle="collapse" role="button"
       aria-expanded="<?= $openKonfigExternal ? 'true' : 'false' ?>" aria-controls="secKonfigExternal"
       class="sidebar-section-toggle">
      <span><i class="fas fa-sliders-h me-2 opacity-75"></i>Konfig External</span>
      <i class="fas fa-chevron-right sidebar-chevron"></i>
    </a>
    <div class="collapse <?= $openKonfigExternal ? 'show' : '' ?>" id="secKonfigExternal">
      <div class="pt-1">
        <a href="<?= site_url('jadwal/external') ?>" class="sidebar-link <?= $isJadwalExternal ? 'active' : '' ?>">
          <i class="fas fa-file-import"></i><span>Jadwal External</span>
        </a>

        <a href="#submenuRekapitulasi" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isRekapPage ? 'true' : 'false' ?>" aria-controls="submenuRekapitulasi"
           class="sidebar-link sidebar-link-toggle <?= $isRekapPage ? 'active' : '' ?>">
          <span class="sidebar-link-main">
            <i class="fas fa-trophy"></i><span>Rekapitulasi</span>
          </span>
          <i class="fas fa-chevron-right sidebar-chevron"></i>
        </a>
        <div class="collapse <?= $isRekapPage ? 'show' : '' ?>" id="submenuRekapitulasi">
          <div class="sidebar-submenu">
            <a href="<?= site_url('rekap/juara?versi=prestasi') ?>" class="sidebar-sublink <?= ($isRekapJuara && $rekapVersi === 'prestasi') ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-trophy text-warning"></i><span>Rekap Juara (Versi 1)</span></span>
            </a>
            <a href="<?= site_url('rekap/juara?versi=pemasalan') ?>" class="sidebar-sublink <?= ($isRekapJuara && $rekapVersi === 'pemasalan') ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-list-ol text-success"></i><span>Rekap Juara (Versi 2)</span></span>
            </a>
            <a href="<?= site_url('rekap/skor') ?>" class="sidebar-sublink <?= $isRekapSkor ? 'active' : '' ?>">
              <span class="sidebar-sublink-main"><i class="fas fa-medal text-info"></i><span>Rekap Skor &amp; Medali</span></span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- GRUP 4: SISTEM (Minimize Default) -->
    <a href="#secSistem" data-bs-toggle="collapse" role="button"
       aria-expanded="<?= $openSistem ? 'true' : 'false' ?>" aria-controls="secSistem"
       class="sidebar-section-toggle">
      <span><i class="fas fa-cog me-2 opacity-75"></i>Sistem</span>
      <i class="fas fa-chevron-right sidebar-chevron"></i>
    </a>
    <div class="collapse <?= $openSistem ? 'show' : '' ?>" id="secSistem">
      <div class="pt-1">
        <a href="<?= site_url('turnamen') ?>" class="sidebar-link <?= nav_active('turnamen') ?>">
          <i class="fas fa-award"></i><span>Identitas Turnamen</span>
        </a>
        <?php if (!empty($is_superadmin)): ?>
          <a href="<?= site_url('users') ?>" class="sidebar-link <?= nav_active('users') ?>">
            <i class="fas fa-user-shield"></i><span>Kelola User</span>
          </a>
        <?php endif; ?>
        <a href="<?= site_url('log-aksi') ?>" class="sidebar-link <?= nav_active(array('log-aksi', 'log_aksi')) ?>">
          <i class="fas fa-history"></i><span>Log Aksi</span>
        </a>
        <?php if (!empty($is_superadmin)): ?>
          <a href="<?= site_url('backup') ?>" class="sidebar-link <?= nav_active('backup') ?>">
            <i class="fas fa-database"></i><span>Backup Database</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-footer-inner">
      <div class="sidebar-footer-logo" style="background:transparent;">
        <img src="<?= file_exists(FCPATH . 'assets/img/logo-818project.png') ? base_url('assets/img/logo-818project.png?v=20261219') : 'https://818-project.com/assets/img/logo-818project.png?v=20261219' ?>" alt="818-Project.com">
      </div>
      <div class="sidebar-footer-text">
        <div class="sidebar-footer-brand">818-Project.com</div>
        <div class="sidebar-footer-copy">&copy; <?= date('Y') ?> TheGhondrong818</div>
      </div>
    </div>
  </div>
</aside>
<div class="app-main">
