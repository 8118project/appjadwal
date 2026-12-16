<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
(function($){
  if ($ && !$.fn.modal) {
    $.fn.modal = function(action) {
      return this.each(function() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Modal) return;
        var inst = bootstrap.Modal.getOrCreateInstance(this);
        if (action === 'hide') inst.hide();
        else if (action === 'toggle') inst.toggle();
        else inst.show();
      });
    };
  }
})(window.jQuery);
</script>
<?php
defined('BASEPATH') or exit('No direct script access allowed');

$versi = isset($versi) ? strtolower($versi) : 'prestasi';
if (!in_array($versi, ['prestasi', 'pemasalan'])) {
    $versi = 'prestasi';
}
$pemasalan = isset($pemasalan) ? $pemasalan : ['juara_1' => [], 'juara_2' => [], 'juara_3' => [], 'all' => [], 'total_juara' => 0];
?>

<div class="rekap-juara-wrap">
    <!-- Top Header Banner -->
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px;">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge <?= ($versi === 'pemasalan') ? 'bg-success text-white' : 'bg-warning text-dark' ?> px-2 py-1" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">
                            <i class="fa fa-trophy"></i> REKAP JUARA <?= ($versi === 'pemasalan') ? 'PEMASALAN' : 'PRESTASI' ?>
                        </span>
                        <span class="text-muted" style="font-size: 13px;">
                            <?= htmlspecialchars($event['title'] ?? 'Tournament Pencak Silat') ?>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark" style="font-weight: 800; font-size: 24px; letter-spacing: -0.5px;">
                        <?= ($versi === 'pemasalan') ? 'Rekapitulasi Juara (Versi Pemasalan - Global Keseluruhan)' : 'Rekapitulasi Juara (Versi Prestasi - Per Kategori & Kelas)' ?>
                    </h3>
                    <p class="text-secondary mb-3" style="font-size: 13.5px;">
                        <?= ($versi === 'pemasalan') 
                            ? 'Daftar rekapitulasi juara secara global langsung keseluruhan berdasarkan kategori, kelas, dan gender (Daftar Juara 1, Juara 2, dan Juara 3).'
                            : 'Daftar klasifikasi pemenang <strong>Juara 1 (Emas)</strong>, <strong>Juara 2 (Perak)</strong>, dan <strong>Juara 3 Bersama (Perunggu)</strong> seluruh nomor pertandingan.' ?>
                    </p>

                    <!-- Navigasi Pemilih Versi 1 vs Versi 2 -->
                    <div class="d-inline-flex p-1 bg-light border rounded-3 gap-1 shadow-sm">
                        <a id="btn-versi-prestasi"
                           href="<?= site_url('rekap/juara?versi=prestasi&' . $kategori_query . '&gender=' . urlencode($selected_gender)) ?>" 
                           class="btn btn-sm <?= ($versi === 'prestasi') ? 'btn-primary text-white shadow-sm fw-bold' : 'btn-light text-dark fw-semibold' ?> px-3 py-1" 
                           style="border-radius: 6px;" title="Versi 1: Prestasi (Model per bagan & kelas seperti sekarang)">
                            <i class="fa fa-th-large me-1"></i> Versi 1: Prestasi 
                            <span class="badge <?= ($versi === 'prestasi') ? 'bg-white text-primary' : 'bg-secondary text-white' ?> ms-1" style="font-size: 10px;">Per Bagan</span>
                        </a>
                        <a id="btn-versi-pemasalan"
                           href="<?= site_url('rekap/juara?versi=pemasalan&' . $kategori_query . '&gender=' . urlencode($selected_gender)) ?>" 
                           class="btn btn-sm <?= ($versi === 'pemasalan') ? 'btn-success text-white shadow-sm fw-bold' : 'btn-light text-dark fw-semibold' ?> px-3 py-1" 
                           style="border-radius: 6px;" title="Versi 2: Pemasalan (Rekapitulasi global keseluruhan langsung Juara 1, 2, 3)">
                            <i class="fa fa-list-ol me-1"></i> Versi 2: Pemasalan 
                            <span class="badge <?= ($versi === 'pemasalan') ? 'bg-white text-success' : 'bg-secondary text-white' ?> ms-1" style="font-size: 10px;">Global 1, 2, 3</span>
                        </a>
                    </div>
                </div>

                <!-- Action Buttons: Cetak All & Export Excel -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a id="btn-export-pdf"
                       href="<?= site_url('rekap/export_pdf_rekap_juara?versi=' . $versi . '&' . $kategori_query . '&gender=' . urlencode($selected_gender)) ?>" 
                       target="_blank" 
                       class="btn btn-danger d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold export-rekap-btn"
                       style="border-radius: 8px; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);"
                       title="Cetak Seluruh Rekap Juara <?= ucfirst($versi) ?> ke PDF / Print">
                        <i class="fa fa-print"></i>
                        <span>Cetak All (PDF)</span>
                    </a>

                    <a id="btn-export-excel"
                       href="<?= site_url('rekap/export_excel_rekap_juara?versi=' . $versi . '&' . $kategori_query . '&gender=' . urlencode($selected_gender)) ?>" 
                       class="btn btn-success d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold export-rekap-btn"
                       style="border-radius: 8px; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);"
                       title="Download Rekap Juara <?= ucfirst($versi) ?> ke file Excel">
                        <i class="fa fa-file-excel-o"></i>
                        <span>Export Excel</span>
                    </a>

                    <a href="<?= site_url('rekap/skor') ?>" 
                       class="btn btn-outline-secondary d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold"
                       style="border-radius: 8px;"
                       title="Ke Klasemen Medali Kontingen">
                        <i class="fa fa-bar-chart"></i>
                        <span>Klasemen Medali</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <?php if ($versi === 'pemasalan'): ?>
            <!-- KPI KHUSUS VERSI 2: PEMASALAN -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #10b981 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Total Juara</div>
                        <div class="fs-4 fw-bold text-success mt-1">🏆 <?= number_format($pemasalan['total_juara'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Medali Dibagikan</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #eab308 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 1 (Emas)</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥇 <?= number_format(count($pemasalan['juara_1'] ?? [])) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Atlet Terpilih</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #94a3b8 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 2 (Perak)</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥈 <?= number_format(count($pemasalan['juara_2'] ?? [])) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Runner Up</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #b45309 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 3 Bersama</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥉 <?= number_format(count($pemasalan['juara_3'] ?? [])) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Semifinalis</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #3b82f6 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Total Kategori</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= count($categories) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Kategori Terdaftar</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #6366f1 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Total Kelas</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= number_format($summary['total_classes'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Nomor Pertandingan</small>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- KPI VERSI 1: PRESTASI -->
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #3b82f6 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Total Kelas</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= number_format($summary['total_classes'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Nomor Pertandingan</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #10b981 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Kelas Selesai</div>
                        <div class="fs-4 fw-bold text-success mt-1"><?= number_format($summary['completed_classes'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Final Terlaksana</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #f59e0b !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Sedang Berjalan</div>
                        <div class="fs-4 fw-bold text-warning mt-1"><?= number_format($summary['in_progress'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Menuju Final</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #eab308 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 1 (Emas)</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥇 <?= number_format($summary['total_juara_1'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Atlet Terpilih</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #94a3b8 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 2 (Perak)</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥈 <?= number_format($summary['total_juara_2'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Runner Up</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border-0 shadow-sm h-100 bg-white" style="border-radius: 10px; border-left: 4px solid #b45309 !important;">
                    <div class="card-body p-3">
                        <div class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase;">Juara 3 Bersama</div>
                        <div class="fs-4 fw-bold text-dark mt-1">🥉 <?= number_format($summary['total_juara_3'] ?? 0) ?></div>
                        <small class="text-secondary" style="font-size: 11px;">Semifinalis</small>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="card border-0 shadow-sm mb-4 bg-white" style="border-radius: 10px; position: relative; z-index: 1050; overflow: visible !important;">
        <div class="card-body p-3">
            <form id="rekapFilterForm" method="GET" action="<?= site_url('rekap/juara') ?>" class="row g-2 align-items-center">
                <input type="hidden" name="versi" value="<?= htmlspecialchars($versi) ?>">

                <!-- Filter Kategori (Checklist Dropdown Tanpa Reload/Kedip) -->
                <?php
                    $selected_kategoris_lower = is_array($selected_kategoris)
                        ? array_map('strtolower', $selected_kategoris)
                        : null;
                    $total_all_cls_count = isset($total_all_classes) ? (int)$total_all_classes : count($all_classes);
                ?>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label text-muted fw-bold mb-1" style="font-size: 11.5px;">KATEGORI</label>
                    <div class="position-relative" id="kategoriChecklistWrapper">
                        <button type="button" id="kategoriDropdownBtn"
                                class="form-select form-select-sm text-start d-flex align-items-center justify-content-between"
                                style="border-radius: 6px; font-weight: 600; cursor: pointer; background-color: #fff; height: 31px;">
                            <span id="kategoriDropdownLabel" class="text-truncate">
                                <?php if ($selected_kategoris === null): ?>
                                    Semua Kategori (<?= $total_all_cls_count ?>)
                                <?php elseif (empty($selected_kategoris)): ?>
                                    Tidak Ada Kategori Dipilih (0)
                                <?php elseif (count($selected_kategoris) === 1): ?>
                                    <?= htmlspecialchars($selected_kategoris[0]) ?>
                                <?php else: ?>
                                    <?= count($selected_kategoris) ?> Kategori Dipilih
                                <?php endif; ?>
                            </span>
                        </button>

                        <div id="kategoriDropdownMenu" class="shadow-lg border"
                             style="display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 9999; margin-top: 4px; border-radius: 8px; min-width: 300px; background-color: #ffffff !important; opacity: 1 !important;">
                            <div class="p-2 border-bottom" style="border-radius: 8px 8px 0 0; background-color: #f8fafc !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-check mb-0 d-flex align-items-center gap-2" style="cursor: pointer;">
                                        <input type="checkbox" class="form-check-input mt-0" id="checkAllKategori">
                                        <span class="fw-bold text-dark" style="font-size: 12px;">Pilih Semua (<?= count($categories) ?>)</span>
                                    </label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger fw-semibold" id="btnUncheckAllKategori" style="font-size: 11.5px;">
                                        Hapus Semua
                                    </button>
                                </div>
                                <input type="text" id="searchKategoriChecklist" class="form-control form-control-sm" placeholder="Cari kategori..." style="font-size: 12px;">
                            </div>

                            <div class="p-2" style="max-height: 270px; overflow-y: auto; background-color: #ffffff !important;" id="kategoriChecklistItems">
                                <?php if (empty($categories)): ?>
                                    <div class="text-muted text-center py-2" style="font-size: 12px;">Tidak ada kategori</div>
                                <?php else: ?>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php
                                            $is_checked = ($selected_kategoris_lower === null) || in_array(strtolower(trim($cat)), $selected_kategoris_lower, true);
                                            $cat_cls_count = $all_category_counts[$cat] ?? 0;
                                        ?>
                                        <label class="form-check d-flex align-items-center justify-content-between py-1 px-2 rounded kategori-check-item"
                                               data-cat-name="<?= htmlspecialchars(strtolower($cat)) ?>"
                                               style="cursor: pointer; margin-bottom: 2px;">
                                            <span class="d-flex align-items-center gap-2 text-truncate">
                                                <input type="checkbox" class="form-check-input mt-0 kategori-checkbox"
                                                       value="<?= htmlspecialchars($cat) ?>"
                                                       <?= $is_checked ? 'checked' : '' ?>>
                                                <span class="text-dark text-truncate" style="font-size: 12.5px;" title="<?= htmlspecialchars($cat) ?>">
                                                    <?= htmlspecialchars($cat) ?>
                                                </span>
                                            </span>
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 10.5px;"><?= $cat_cls_count ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="p-2 border-top d-flex align-items-center justify-content-between gap-2" style="border-radius: 0 0 8px 8px; background-color: #f8fafc !important;">
                                <small class="text-muted fw-semibold" id="kategoriSelectedCounter" style="font-size: 11px;"></small>
                                <button type="button" id="closeKategoriDropdown" class="btn btn-primary btn-sm fw-bold px-3" style="border-radius: 6px; font-size: 12px;">
                                    Selesai
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="kategoriHiddenInputs"></div>
                </div>

                <!-- Filter Gender -->
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label text-muted fw-bold mb-1" style="font-size: 11.5px;">GENDER / JENIS KELAMIN</label>
                    <select name="gender" id="genderFilterSelect" class="form-select form-select-sm" onchange="submitRekapFilter();" style="border-radius: 6px; font-weight: 600;">
                        <option value="ALL" <?= $selected_gender === 'ALL' ? 'selected' : '' ?>>Semua Gender (Putra & Putri)</option>
                        <option value="PUTRA" <?= $selected_gender === 'PUTRA' ? 'selected' : '' ?>>PUTRA</option>
                        <option value="PUTRI" <?= $selected_gender === 'PUTRI' ? 'selected' : '' ?>>PUTRI</option>
                    </select>
                </div>

                <!-- Search Input Live Filter -->
                <div class="col-12 col-md-5">
                    <label class="form-label text-muted fw-bold mb-1" style="font-size: 11.5px;">CARI NAMA ATLET / KONTINGEN / KELAS</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0" style="border-radius: 6px 0 0 6px;">
                            <i class="fa fa-search text-muted"></i>
                        </span>
                        <input type="text" id="liveSearchInput" class="form-control border-start-0" placeholder="Ketik nama juara, kontingen, atau kelas..." style="border-radius: 0 6px 6px 0;">
                        <?php if ($selected_gender !== 'ALL'): ?>
                            <a href="<?= site_url('rekap/juara?versi=' . $versi) ?>" class="btn btn-sm btn-outline-secondary" title="Reset filter">
                                <i class="fa fa-times"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Notice jika semua kategori di-uncheck -->
    <div id="emptyChecklistNotice" class="card border-0 shadow-sm p-4 text-center bg-white mb-4" style="display: none; border-radius: 12px;">
        <div class="mb-2">
            <i class="fa fa-check-square-o text-muted" style="font-size: 38px; opacity: 0.45;"></i>
        </div>
        <h6 class="fw-bold text-dark mb-1">Belum Ada Kategori yang Dicentang</h6>
        <p class="text-secondary mb-3" style="font-size: 13px;">Silakan centang minimal satu kategori pada dropdown Kategori untuk menampilkan dan meng-export data juara.</p>
        <div>
            <button type="button" class="btn btn-sm btn-primary fw-semibold" id="btnSelectAllFromEmpty">
                <i class="fa fa-check-square-o me-1"></i> Pilih Semua Kategori
            </button>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- MAIN CONTENT: BERDASARKAN VERSI (PEMASALAN VS PRESTASI) -->
    <!-- ======================================================= -->

    <?php if ($versi === 'pemasalan'): ?>
        <!-- ========================================== -->
        <!-- VERSI 2: PEMASALAN (GLOBAL KESELURUHAN)     -->
        <!-- ========================================== -->

        <!-- Sub Toolbar Tab Filter Pemasalan -->
        <div class="card border-0 shadow-sm mb-4 bg-white" style="border-radius: 10px;">
            <div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="btn-group gap-1 flex-wrap" role="group">
                    <button type="button" class="btn btn-sm btn-primary active fw-bold px-3 py-2 pemasalan-tab-btn" id="tab-btn-all" onclick="showPemasalanTab('all')" data-active-class="btn-primary text-white" style="border-radius: 6px;">
                        <i class="fa fa-list-ul me-1"></i> Semua Juara (3 Daftar)
                    </button>
                    <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-3 py-2 pemasalan-tab-btn" id="tab-btn-j1" onclick="showPemasalanTab('j1')" data-active-class="btn-warning text-dark" style="border-radius: 6px;">
                        🥇 Juara 1 (Emas) <span class="badge bg-warning text-dark border ms-1"><?= count($pemasalan['juara_1']) ?></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-3 py-2 pemasalan-tab-btn" id="tab-btn-j2" onclick="showPemasalanTab('j2')" data-active-class="btn-secondary text-white" style="border-radius: 6px;">
                        🥈 Juara 2 (Perak) <span class="badge bg-secondary text-white border ms-1"><?= count($pemasalan['juara_2']) ?></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-3 py-2 pemasalan-tab-btn" id="tab-btn-j3" onclick="showPemasalanTab('j3')" data-active-class="btn-danger text-white" style="border-radius: 6px;">
                        🥉 Juara 3 (Perunggu) <span class="badge bg-light text-danger border ms-1"><?= count($pemasalan['juara_3']) ?></span>
                    </button>
                    <button type="button" class="btn btn-sm btn-light text-dark fw-bold px-3 py-2 pemasalan-tab-btn" id="tab-btn-flat" onclick="showPemasalanTab('flat')" data-active-class="btn-info text-white" style="border-radius: 6px;">
                        <i class="fa fa-table me-1"></i> Rekap Flat Baris Per Kelas <span class="badge bg-light text-primary border ms-1"><?= count($all_classes) ?></span>
                    </button>
                </div>
                <div class="text-muted small px-2">
                    <i class="fa fa-info-circle text-primary"></i> Diurutkan langsung: <strong>Kategori &bull; Gender (Putra/Putri) &bull; Kelas</strong>
                </div>
            </div>
        </div>

        <?php if (empty($pemasalan['all'])): ?>
            <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 12px;">
                <div class="mb-3">
                    <i class="fa fa-trophy text-muted" style="font-size: 48px; opacity: 0.35;"></i>
                </div>
                <h5 class="fw-bold text-dark">Belum Ada Data Juara Pemasalan</h5>
                <p class="text-secondary mb-3" style="max-width: 500px; margin: 0 auto; font-size: 13.5px;">
                    Belum ada atlet yang tercatat meraih Juara 1, 2, atau 3 pada kriteria filter ini. Silakan selesaikan pertandingan atau pilih filter lain.
                </p>
                <div>
                    <a href="<?= site_url('rekap/juara?versi=pemasalan') ?>" class="btn btn-sm btn-primary">Tampilkan Semua Data</a>
                </div>
            </div>
        <?php else: ?>

            <!-- SEKSI 1: DAFTAR JUARA 1 (MEDALI EMAS) -->
            <div class="card border-0 shadow-sm mb-4 bg-white pemasalan-section" id="section-j1" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-left: 6px solid #eab308 !important; background: linear-gradient(135deg, #fefce8 0%, #ffffff 100%) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 26px; line-height: 1;">🥇</span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" style="color: #854d0e !important; letter-spacing: -0.3px;">
                                DAFTAR JUARA 1 (MEDALI EMAS)
                            </h5>
                            <small class="text-muted">Daftar atlet peraih peringkat pertama seluruh nomor pertandingan</small>
                        </div>
                    </div>
                    <span class="badge bg-warning text-dark px-3 py-2 fw-bold" style="font-size: 12.5px; border: 1px solid #facc15;">
                        Total: <?= count($pemasalan['juara_1']) ?> Atlet
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-pemasalan-j1">
                        <thead class="table-light">
                            <tr style="font-size: 11.5px; text-transform: uppercase; color: #475569;">
                                <th style="width: 5%; text-align: center;">NO</th>
                                <th style="width: 22%;">KATEGORI</th>
                                <th style="width: 18%;">KELAS / NOMOR</th>
                                <th style="width: 10%; text-align: center;">GENDER</th>
                                <th style="width: 25%;">NAMA ATLET / JUARA 1</th>
                                <th style="width: 15%;">KONTINGEN</th>
                                <th style="width: 5%; text-align: center;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pemasalan['juara_1'])): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted fst-italic">Belum ada atlet Juara 1</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($pemasalan['juara_1'] as $j1): ?>
                                    <?php 
                                    $search_corpus = strtolower($j1['kategori'] . ' ' . $j1['kelas'] . ' ' . $j1['class_label'] . ' ' . $j1['gender'] . ' ' . $j1['name'] . ' ' . $j1['kontingen']);
                                    ?>
                                    <tr class="pemasalan-row" data-category="<?= htmlspecialchars(strtolower(trim($j1['kategori']))) ?>" data-search="<?= htmlspecialchars($search_corpus) ?>">
                                        <td class="text-center fw-bold text-muted" style="font-size: 12px;"><?= $no++ ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px; font-weight: 700;">
                                                <?= htmlspecialchars($j1['kategori']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j1['kelas']) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= ($j1['gender'] === 'PUTRI') ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-info-subtle text-info border border-info-subtle' ?> px-2 py-1" style="font-size: 10.5px; font-weight: 700;">
                                                <?= htmlspecialchars($j1['gender']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-warning fs-6">🥇</span>
                                                <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j1['name']) ?></strong>
                                            </div>
                                            <?php if (!empty($j1['score'])): ?>
                                                <small class="text-muted ms-4">Skor: <?= htmlspecialchars($j1['score']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-secondary" style="font-size: 12.5px;">
                                                <i class="fa fa-map-marker text-danger me-1"></i><?= htmlspecialchars($j1['kontingen']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($j1['bracket_id'])): ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket/' . $j1['bracket_id']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket?kategori=' . urlencode($j1['kategori']) . '&kelas=' . urlencode($j1['kelas']) . '&gender=' . urlencode($j1['gender'])) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SEKSI 2: DAFTAR JUARA 2 (MEDALI PERAK) -->
            <div class="card border-0 shadow-sm mb-4 bg-white pemasalan-section" id="section-j2" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-left: 6px solid #94a3b8 !important; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 26px; line-height: 1;">🥈</span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" style="color: #334155 !important; letter-spacing: -0.3px;">
                                DAFTAR JUARA 2 (MEDALI PERAK)
                            </h5>
                            <small class="text-muted">Daftar atlet peraih peringkat kedua (runner-up) seluruh nomor pertandingan</small>
                        </div>
                    </div>
                    <span class="badge bg-secondary text-white px-3 py-2 fw-bold" style="font-size: 12.5px;">
                        Total: <?= count($pemasalan['juara_2']) ?> Atlet
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-pemasalan-j2">
                        <thead class="table-light">
                            <tr style="font-size: 11.5px; text-transform: uppercase; color: #475569;">
                                <th style="width: 5%; text-align: center;">NO</th>
                                <th style="width: 22%;">KATEGORI</th>
                                <th style="width: 18%;">KELAS / NOMOR</th>
                                <th style="width: 10%; text-align: center;">GENDER</th>
                                <th style="width: 25%;">NAMA ATLET / JUARA 2</th>
                                <th style="width: 15%;">KONTINGEN</th>
                                <th style="width: 5%; text-align: center;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pemasalan['juara_2'])): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted fst-italic">Belum ada atlet Juara 2</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($pemasalan['juara_2'] as $j2): ?>
                                    <?php 
                                    $search_corpus = strtolower($j2['kategori'] . ' ' . $j2['kelas'] . ' ' . $j2['class_label'] . ' ' . $j2['gender'] . ' ' . $j2['name'] . ' ' . $j2['kontingen']);
                                    ?>
                                    <tr class="pemasalan-row" data-category="<?= htmlspecialchars(strtolower(trim($j2['kategori']))) ?>" data-search="<?= htmlspecialchars($search_corpus) ?>">
                                        <td class="text-center fw-bold text-muted" style="font-size: 12px;"><?= $no++ ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px; font-weight: 700;">
                                                <?= htmlspecialchars($j2['kategori']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j2['kelas']) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= ($j2['gender'] === 'PUTRI') ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-info-subtle text-info border border-info-subtle' ?> px-2 py-1" style="font-size: 10.5px; font-weight: 700;">
                                                <?= htmlspecialchars($j2['gender']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-secondary fs-6">🥈</span>
                                                <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j2['name']) ?></strong>
                                            </div>
                                            <?php if (!empty($j2['score'])): ?>
                                                <small class="text-muted ms-4">Skor: <?= htmlspecialchars($j2['score']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-secondary" style="font-size: 12.5px;">
                                                <i class="fa fa-map-marker text-danger me-1"></i><?= htmlspecialchars($j2['kontingen']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($j2['bracket_id'])): ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket/' . $j2['bracket_id']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket?kategori=' . urlencode($j2['kategori']) . '&kelas=' . urlencode($j2['kelas']) . '&gender=' . urlencode($j2['gender'])) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SEKSI 3: DAFTAR JUARA 3 BERSAMA (MEDALI PERUNGGU) -->
            <div class="card border-0 shadow-sm mb-4 bg-white pemasalan-section" id="section-j3" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-left: 6px solid #b45309 !important; background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 26px; line-height: 1;">🥉</span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" style="color: #9a3412 !important; letter-spacing: -0.3px;">
                                DAFTAR JUARA 3 BERSAMA (MEDALI PERUNGGU)
                            </h5>
                            <small class="text-muted">Daftar atlet peraih peringkat ketiga bersama (semifinalis) seluruh nomor pertandingan</small>
                        </div>
                    </div>
                    <span class="badge px-3 py-2 fw-bold" style="background: #fed7aa; color: #9a3412; font-size: 12.5px; border: 1px solid #fb923c;">
                        Total: <?= count($pemasalan['juara_3']) ?> Atlet
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-pemasalan-j3">
                        <thead class="table-light">
                            <tr style="font-size: 11.5px; text-transform: uppercase; color: #475569;">
                                <th style="width: 5%; text-align: center;">NO</th>
                                <th style="width: 22%;">KATEGORI</th>
                                <th style="width: 18%;">KELAS / NOMOR</th>
                                <th style="width: 10%; text-align: center;">GENDER</th>
                                <th style="width: 25%;">NAMA ATLET / JUARA 3</th>
                                <th style="width: 15%;">KONTINGEN</th>
                                <th style="width: 5%; text-align: center;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pemasalan['juara_3'])): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted fst-italic">Belum ada atlet Juara 3</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($pemasalan['juara_3'] as $j3): ?>
                                    <?php 
                                    $search_corpus = strtolower($j3['kategori'] . ' ' . $j3['kelas'] . ' ' . $j3['class_label'] . ' ' . $j3['gender'] . ' ' . $j3['name'] . ' ' . $j3['kontingen']);
                                    ?>
                                    <tr class="pemasalan-row" data-category="<?= htmlspecialchars(strtolower(trim($j3['kategori']))) ?>" data-search="<?= htmlspecialchars($search_corpus) ?>">
                                        <td class="text-center fw-bold text-muted" style="font-size: 12px;"><?= $no++ ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px; font-weight: 700;">
                                                <?= htmlspecialchars($j3['kategori']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j3['kelas']) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= ($j3['gender'] === 'PUTRI') ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-info-subtle text-info border border-info-subtle' ?> px-2 py-1" style="font-size: 10.5px; font-weight: 700;">
                                                <?= htmlspecialchars($j3['gender']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-danger-emphasis fs-6">🥉</span>
                                                <strong class="text-dark" style="font-size: 13.5px;"><?= htmlspecialchars($j3['name']) ?></strong>
                                            </div>
                                            <?php if (!empty($j3['score'])): ?>
                                                <small class="text-muted ms-4">Skor: <?= htmlspecialchars($j3['score']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-secondary" style="font-size: 12.5px;">
                                                <i class="fa fa-map-marker text-danger me-1"></i><?= htmlspecialchars($j3['kontingen']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($j3['bracket_id'])): ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket/' . $j3['bracket_id']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket?kategori=' . urlencode($j3['kategori']) . '&kelas=' . urlencode($j3['kelas']) . '&gender=' . urlencode($j3['gender'])) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-xs btn-outline-danger" 
                                                   title="Cetak Juara Kelas Ini"
                                                   style="font-size: 11px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SEKSI 4: TABEL FLAT REKAP BARIS PER KELAS -->
            <div class="card border-0 shadow-sm mb-4 bg-white pemasalan-section" id="section-flat" style="display: none; border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white p-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-left: 6px solid #2563eb !important; background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa fa-table text-primary fs-4"></i>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" style="color: #1e40af !important;">
                                REKAPITULASI FLAT JUARA PER NOMOR PERTANDINGAN
                            </h5>
                            <small class="text-muted">Tabel gabungan seluruh nomor pertandingan beserta daftar Juara 1, Juara 2, dan Juara 3</small>
                        </div>
                    </div>
                    <span class="badge bg-primary text-white px-3 py-2 fw-bold" style="font-size: 12.5px;">
                        Total: <?= count($all_classes) ?> Kelas
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="table-pemasalan-flat">
                        <thead class="table-light">
                            <tr style="font-size: 11.5px; text-transform: uppercase; color: #475569;">
                                <th style="width: 4%; text-align: center;">NO</th>
                                <th style="width: 16%;">KATEGORI</th>
                                <th style="width: 14%;">KELAS / NOMOR</th>
                                <th style="width: 8%; text-align: center;">GENDER</th>
                                <th style="width: 19%;">JUARA 1 (EMAS 🥇)</th>
                                <th style="width: 19%;">JUARA 2 (PERAK 🥈)</th>
                                <th style="width: 20%;">JUARA 3 BERSAMA (PERUNGGU 🥉)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($all_classes as $cls): ?>
                                <?php 
                                $j1_name = $cls['juara_1']['name'] ?? '';
                                $j1_kont = $cls['juara_1']['kontingen'] ?? '';
                                $j2_name = $cls['juara_2']['name'] ?? '';
                                $j2_kont = $cls['juara_2']['kontingen'] ?? '';
                                $j3_text = '';
                                if (!empty($cls['juara_3'])) {
                                    foreach ($cls['juara_3'] as $j3) {
                                        $j3_text .= ' ' . ($j3['name'] ?? '') . ' ' . ($j3['kontingen'] ?? '');
                                    }
                                }
                                $search_corpus = strtolower($cls['kategori'] . ' ' . $cls['kelas'] . ' ' . $cls['class_label'] . ' ' . $cls['gender'] . ' ' . $j1_name . ' ' . $j1_kont . ' ' . $j2_name . ' ' . $j2_kont . ' ' . $j3_text);
                                ?>
                                <tr class="pemasalan-row" data-category="<?= htmlspecialchars(strtolower(trim($cls['kategori']))) ?>" data-search="<?= htmlspecialchars($search_corpus) ?>">
                                    <td class="text-center fw-bold text-muted" style="font-size: 12px;"><?= $no++ ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 11px; font-weight: 700;">
                                            <?= htmlspecialchars($cls['kategori']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-dark" style="font-size: 13px;"><?= htmlspecialchars($cls['class_label']) ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= ($cls['gender'] === 'PUTRI') ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' ?> px-2 py-1" style="font-size: 10.5px; font-weight: 700;">
                                            <?= htmlspecialchars($cls['gender']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_1']['name'])): ?>
                                            <div class="fw-bold text-dark" style="font-size: 13px;">🥇 <?= htmlspecialchars($cls['juara_1']['name']) ?></div>
                                            <div class="text-muted small"><i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($cls['juara_1']['kontingen']) ?></div>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic small">(Belum Selesai)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_2']['name'])): ?>
                                            <div class="fw-bold text-dark" style="font-size: 13px;">🥈 <?= htmlspecialchars($cls['juara_2']['name']) ?></div>
                                            <div class="text-muted small"><i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($cls['juara_2']['kontingen']) ?></div>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic small">(Belum Selesai)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_3'])): ?>
                                            <?php foreach ($cls['juara_3'] as $idx => $j3): ?>
                                                <div class="<?= ($idx > 0) ? 'mt-1 pt-1 border-top' : '' ?>">
                                                    <div class="fw-bold text-dark" style="font-size: 12.5px;">🥉 <?= htmlspecialchars($j3['name']) ?></div>
                                                    <div class="text-muted small" style="font-size: 10.5px;"><i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($j3['kontingen'] ?? '-') ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic small">(Belum Selesai)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>

    <?php else: ?>
        <!-- ========================================== -->
        <!-- VERSI 1: PRESTASI (PER BAGAN & KELAS)       -->
        <!-- ========================================== -->

        <?php if (empty($by_category)): ?>
            <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 12px;">
                <div class="mb-3">
                    <i class="fa fa-trophy text-muted" style="font-size: 48px; opacity: 0.35;"></i>
                </div>
                <h5 class="fw-bold text-dark">Belum Ada Data Juara</h5>
                <p class="text-secondary mb-3" style="max-width: 500px; margin: 0 auto; font-size: 13.5px;">
                    Belum ada data bagan atau rekapan skor yang tersedia untuk kriteria filter ini. Silakan pilih kategori lain atau import file scoring.
                </p>
                <div>
                    <a href="<?= site_url('rekap/juara?versi=prestasi') ?>" class="btn btn-sm btn-primary">Tampilkan Semua Kategori</a>
                </div>
            </div>
        <?php else: ?>

            <?php foreach ($by_category as $cat_name => $cat_data): ?>
                <div class="category-section mb-4" data-category="<?= htmlspecialchars($cat_name) ?>">
                    <!-- Category Banner -->
                    <div class="d-flex align-items-center justify-content-between p-3 mb-3 bg-white shadow-sm border-start border-4 border-primary" style="border-radius: 8px;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa fa-bookmark text-primary fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark" style="letter-spacing: 0.2px;">
                                KATEGORI: <?= htmlspecialchars($cat_name) ?>
                            </h5>
                            <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 11px;">
                                <?= count($cat_data['classes']) ?> Kelas
                            </span>
                            <?php if ($cat_data['completed'] > 0): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 11px;">
                                    <?= $cat_data['completed'] ?> Selesai
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Print Category Button -->
                        <div>
                            <a href="<?= site_url('rekap/export_pdf_rekap_juara?versi=prestasi&kategori=' . urlencode($cat_name) . '&gender=' . urlencode($selected_gender)) ?>" 
                               target="_blank" 
                               class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 fw-semibold"
                               style="border-radius: 6px;"
                               title="Cetak Seluruh Juara Kategori <?= htmlspecialchars($cat_name) ?>">
                                <i class="fa fa-print"></i>
                                <span>Cetak Kategori Ini</span>
                            </a>
                        </div>
                    </div>

                    <!-- Grid of Class Cards -->
                    <div class="row g-3">
                        <?php foreach ($cat_data['classes'] as $cls): ?>
                            <?php
                            $search_corpus = strtolower($cls['kategori'] . ' ' . $cls['class_label'] . ' ' . ($cls['gender'] ?? '') . ' ' .
                                ($cls['juara_1']['name'] ?? '') . ' ' . ($cls['juara_1']['kontingen'] ?? '') . ' ' .
                                ($cls['juara_2']['name'] ?? '') . ' ' . ($cls['juara_2']['kontingen'] ?? '') . ' ' .
                                (isset($cls['juara_3'][0]) ? ($cls['juara_3'][0]['name'] . ' ' . $cls['juara_3'][0]['kontingen']) : '') . ' ' .
                                (isset($cls['juara_3'][1]) ? ($cls['juara_3'][1]['name'] . ' ' . $cls['juara_3'][1]['kontingen']) : ''));
                            
                            $is_completed = ($cls['status'] === 'completed');
                            $is_in_progress = ($cls['status'] === 'in_progress');
                            ?>
                            <div class="col-12 col-md-6 col-xl-4 class-card-wrapper" data-search="<?= htmlspecialchars($search_corpus) ?>">
                                <div class="card h-100 border-0 shadow-sm bg-white position-relative" style="border-radius: 10px; transition: transform 0.15s ease, box-shadow 0.15s ease;">
                                    
                                    <!-- Card Header -->
                                    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="badge <?= ($cls['gender'] === 'PUTRI') ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' ?> px-2 py-0" style="font-size: 10.5px; font-weight: 700;">
                                                    <?= htmlspecialchars($cls['gender']) ?>
                                                </span>
                                                <?php if ($is_completed): ?>
                                                    <span class="badge bg-success text-white px-2 py-0" style="font-size: 10px; font-weight: 600;">
                                                        <i class="fa fa-check-circle"></i> SELESAI
                                                    </span>
                                                <?php elseif ($is_in_progress): ?>
                                                    <span class="badge bg-warning text-dark px-2 py-0" style="font-size: 10px; font-weight: 600;">
                                                        <i class="fa fa-clock-o"></i> MENUNGGU FINAL
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary text-white px-2 py-0" style="font-size: 10px; font-weight: 600;">
                                                        BELUM DIMULAI
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">
                                                <?= htmlspecialchars($cls['class_label']) ?>
                                            </h6>
                                        </div>

                                        <!-- Tombol Cetak Per Kelas -->
                                        <div>
                                            <?php if (!empty($cls['bracket_id'])): ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket/' . $cls['bracket_id']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 px-2 py-1"
                                                   style="font-size: 11.5px; border-radius: 6px;"
                                                   title="Cetak Juara Kelas Ini">
                                                    <i class="fa fa-print"></i>
                                                    <span>Cetak</span>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= site_url('rekap/export_pdf_rekap_juara_bracket?kategori=' . urlencode($cls['kategori']) . '&kelas=' . urlencode($cls['kelas']) . '&gender=' . urlencode($cls['gender'])) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1 px-2 py-1"
                                                   style="font-size: 11.5px; border-radius: 6px;"
                                                   title="Cetak Juara Kelas Ini">
                                                    <i class="fa fa-print"></i>
                                                    <span>Cetak</span>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Card Body: Podium Juara -->
                                    <div class="card-body p-3 d-flex flex-column gap-2">
                                        <!-- JUARA 1 (EMAS) -->
                                        <div class="winner-row p-2 rounded" style="background: linear-gradient(135deg, #fefce8 0%, #fef08a 100%); border-left: 3px solid #eab308;">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="medal-icon fs-5" style="line-height: 1;">🥇</span>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="text-uppercase fw-bold text-warning-emphasis" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                                            JUARA 1 (MEDALI EMAS)
                                                        </span>
                                                        <?php if (!empty($cls['juara_1']['score'])): ?>
                                                            <span class="badge bg-warning text-dark px-1 py-0" style="font-size: 10px;">
                                                                <?= htmlspecialchars($cls['juara_1']['score']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="fw-bold text-dark text-truncate mt-1" style="font-size: 13px;" title="<?= htmlspecialchars($cls['juara_1']['name'] ?? '') ?>">
                                                        <?= !empty($cls['juara_1']['name']) ? htmlspecialchars($cls['juara_1']['name']) : '<span class="text-muted fw-normal fst-italic">(Menunggu Partai Final)</span>' ?>
                                                    </div>
                                                    <div class="text-muted small text-truncate" style="font-size: 11px;">
                                                        <i class="fa fa-map-marker text-danger"></i> <?= !empty($cls['juara_1']['kontingen']) ? htmlspecialchars($cls['juara_1']['kontingen']) : '-' ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- JUARA 2 (PERAK) -->
                                        <div class="winner-row p-2 rounded" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-left: 3px solid #94a3b8;">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="medal-icon fs-5" style="line-height: 1;">🥈</span>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="text-uppercase fw-bold text-secondary" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                                            JUARA 2 (MEDALI PERAK)
                                                        </span>
                                                        <?php if (!empty($cls['juara_2']['score'])): ?>
                                                            <span class="badge bg-secondary text-white px-1 py-0" style="font-size: 10px;">
                                                                <?= htmlspecialchars($cls['juara_2']['score']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="fw-bold text-dark text-truncate mt-1" style="font-size: 13px;" title="<?= htmlspecialchars($cls['juara_2']['name'] ?? '') ?>">
                                                        <?= !empty($cls['juara_2']['name']) ? htmlspecialchars($cls['juara_2']['name']) : '<span class="text-muted fw-normal fst-italic">(Menunggu Partai Final)</span>' ?>
                                                    </div>
                                                    <div class="text-muted small text-truncate" style="font-size: 11px;">
                                                        <i class="fa fa-map-marker text-danger"></i> <?= !empty($cls['juara_2']['kontingen']) ? htmlspecialchars($cls['juara_2']['kontingen']) : '-' ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- JUARA 3 BERSAMA (PERUNGGU) -->
                                        <div class="winner-row p-2 rounded" style="background: linear-gradient(135deg, #fffbeb 0%, #fed7aa 100%); border-left: 3px solid #b45309;">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="medal-icon fs-5" style="line-height: 1;">🥉</span>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                                        <span class="text-uppercase fw-bold text-danger-emphasis" style="font-size: 10.5px; letter-spacing: 0.5px;">
                                                            JUARA 3 BERSAMA (PERUNGGU)
                                                        </span>
                                                        <span class="badge bg-white text-dark border px-1 py-0" style="font-size: 9.5px;">
                                                            2 Atlet
                                                        </span>
                                                    </div>

                                                    <?php if (!empty($cls['juara_3'])): ?>
                                                        <?php foreach ($cls['juara_3'] as $idx => $j3): ?>
                                                            <div class="p-1 mb-1 bg-white rounded border-start border-2 border-warning" style="font-size: 12px;">
                                                                <div class="fw-bold text-dark text-truncate" title="<?= htmlspecialchars($j3['name']) ?>">
                                                                    <span class="text-muted small me-1">#<?= $idx + 1 ?></span> <?= htmlspecialchars($j3['name']) ?>
                                                                </div>
                                                                <div class="text-muted small text-truncate" style="font-size: 10.5px;">
                                                                    <i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($j3['kontingen'] ?? '-') ?>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="text-muted fst-italic small py-1" style="font-size: 11.5px;">
                                                            <?= ($cls['total_rounds'] == 1) ? 'Tidak ada babak semifinal (Bagan 2 peserta)' : '(Menunggu Babak Semi Final Selesai)' ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Card Footer: Quick Info -->
                                    <div class="card-footer bg-light px-3 py-2 text-muted d-flex align-items-center justify-content-between" style="font-size: 11px; border-radius: 0 0 10px 10px;">
                                        <span>
                                            <i class="fa fa-sitemap"></i> <?= !empty($cls['total_rounds']) ? ($cls['total_rounds'] . ' Babak') : 'Rekap Pertandingan' ?>
                                        </span>
                                        <span>
                                            Status: <strong class="text-dark"><?= htmlspecialchars($cls['status_note'] ?? '-') ?></strong>
                                        </span>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>

    <?php endif; ?>

</div>

<style>
.rekap-juara-wrap {
    font-size: 12.5px;
    line-height: 1.4;
}
.rekap-juara-wrap > .card.mb-4,
.rekap-juara-wrap > .row.mb-4,
.rekap-juara-wrap .category-section.mb-4 {
    margin-bottom: 14px !important;
}
.rekap-juara-wrap > .card > .card-body.p-4 {
    padding: 14px 18px !important;
}
.rekap-juara-wrap h3 {
    font-size: 18px !important;
    line-height: 1.3;
}
.rekap-juara-wrap h4,
.rekap-juara-wrap h5 {
    font-size: 14.5px !important;
}
.rekap-juara-wrap h6 {
    font-size: 13px !important;
}
.rekap-juara-wrap p.text-secondary {
    font-size: 12px !important;
    margin-bottom: 10px !important;
}
.rekap-juara-wrap .btn {
    font-size: 12px !important;
    padding: 5px 11px !important;
}
.rekap-juara-wrap .btn.btn-sm {
    font-size: 11.5px !important;
    padding: 4px 9px !important;
}
.rekap-juara-wrap .row.g-3 {
    --bs-gutter-x: 0.75rem;
    --bs-gutter-y: 0.75rem;
}
.rekap-juara-wrap .card-body.p-3 {
    padding: 10px 12px !important;
}
.rekap-juara-wrap .fs-4 {
    font-size: 18px !important;
}
.rekap-juara-wrap .fs-5,
.rekap-juara-wrap .medal-icon.fs-5 {
    font-size: 15px !important;
}
.rekap-juara-wrap .table {
    font-size: 12.5px;
}
.rekap-juara-wrap .table th {
    font-size: 11px !important;
    padding: 8px 10px !important;
}
.rekap-juara-wrap .table td {
    padding: 7px 10px !important;
    font-size: 12px !important;
}
.rekap-juara-wrap .card-header {
    padding: 9px 12px !important;
}
.rekap-juara-wrap .card-footer {
    padding: 6px 12px !important;
    font-size: 11px !important;
}
.rekap-juara-wrap .winner-row {
    padding: 7px 9px !important;
}
.rekap-juara-wrap .form-select,
.rekap-juara-wrap .form-control {
    font-size: 12px !important;
}
.rekap-juara-wrap .nav-pills .nav-link,
.rekap-juara-wrap .nav-tabs .nav-link {
    font-size: 12px !important;
    padding: 6px 12px !important;
}
.kategori-check-item:hover {
    background-color: #f1f5f9;
}
#kategoriDropdownBtn:focus {
    box-shadow: none;
    border-color: #86b7fe;
}
</style>

<!-- Interactive Client-side Script: Filter Tab, Checklist Kategori & Instant Search -->
<script>
function buildKategoriQueryString() {
    var total = $('.kategori-checkbox').length;
    var checked = $('.kategori-checkbox:checked').map(function() { return $(this).val(); }).get();
    if (total > 0 && checked.length === total) {
        return 'kategori=ALL';
    }
    if (checked.length === 0) {
        return 'kategori=NONE';
    }
    return checked.map(function(val) {
        return 'kategori[]=' + encodeURIComponent(val);
    }).join('&');
}

function syncKategoriHiddenInputs() {
    var $container = $('#kategoriHiddenInputs');
    $container.empty();
    var total = $('.kategori-checkbox').length;
    var checked = $('.kategori-checkbox:checked').map(function() { return $(this).val(); }).get();

    if (total > 0 && checked.length === total) {
        $container.append($('<input>', { type: 'hidden', name: 'kategori', value: 'ALL' }));
    } else if (checked.length === 0) {
        $container.append($('<input>', { type: 'hidden', name: 'kategori', value: 'NONE' }));
    } else {
        checked.forEach(function(val) {
            $container.append($('<input>', { type: 'hidden', name: 'kategori[]', value: val }));
        });
    }
}

function submitRekapFilter() {
    syncKategoriHiddenInputs();
    $('#rekapFilterForm').submit();
}

function updateExportAndVersionLinks() {
    var katQuery = buildKategoriQueryString();
    var gender = encodeURIComponent($('#genderFilterSelect').val() || 'ALL');
    var versi = '<?= htmlspecialchars($versi) ?>';

    $('#btn-export-pdf').attr('href', '<?= site_url('rekap/export_pdf_rekap_juara') ?>?versi=' + versi + '&' + katQuery + '&gender=' + gender);
    $('#btn-export-excel').attr('href', '<?= site_url('rekap/export_excel_rekap_juara') ?>?versi=' + versi + '&' + katQuery + '&gender=' + gender);
    $('#btn-versi-prestasi').attr('href', '<?= site_url('rekap/juara') ?>?versi=prestasi&' + katQuery + '&gender=' + gender);
    $('#btn-versi-pemasalan').attr('href', '<?= site_url('rekap/juara') ?>?versi=pemasalan&' + katQuery + '&gender=' + gender);

    if (window.history && window.history.replaceState) {
        var newUrl = '<?= site_url('rekap/juara') ?>?versi=' + versi + '&' + katQuery + '&gender=' + gender;
        window.history.replaceState(null, '', newUrl);
    }
}

function applyChecklistAndSearch() {
    var total = $('.kategori-checkbox').length;
    var checkedBoxes = $('.kategori-checkbox:checked');
    var checkedCount = checkedBoxes.length;
    var selectedSet = {};

    $('.kategori-checkbox').each(function() {
        var $cb = $(this);
        if ($cb.is(':checked')) {
            selectedSet[$cb.val().toLowerCase().trim()] = true;
        }
    });

    $('#checkAllKategori').prop('checked', total > 0 && checkedCount === total);
    $('#checkAllKategori').prop('indeterminate', checkedCount > 0 && checkedCount < total);
    $('#kategoriSelectedCounter').text(checkedCount + ' dari ' + total + ' dipilih');

    if (total > 0 && checkedCount === total) {
        $('#kategoriDropdownLabel').text('Semua Kategori (' + <?= (int)($total_all_classes ?? count($all_classes)) ?> + ')');
    } else if (checkedCount === 0) {
        $('#kategoriDropdownLabel').text('Tidak Ada Kategori Dipilih (0)');
    } else if (checkedCount === 1) {
        $('#kategoriDropdownLabel').text(checkedBoxes.first().val());
    } else {
        $('#kategoriDropdownLabel').text(checkedCount + ' Kategori Dipilih');
    }

    updateExportAndVersionLinks();

    var query = ($('#liveSearchInput').val() || '').toLowerCase().trim();

    if (checkedCount === 0 && total > 0) {
        $('#emptyChecklistNotice').show();
    } else {
        $('#emptyChecklistNotice').hide();
    }

    // 1. Versi 1: Prestasi
    if ($('.category-section').length > 0) {
        $('.category-section').each(function() {
            var $catSec = $(this);
            var catKey = ($catSec.attr('data-category') || '').toLowerCase().trim();
            var isCatAllowed = !!selectedSet[catKey];

            if (!isCatAllowed) {
                $catSec.hide();
                return;
            }

            if (query === '') {
                $catSec.find('.class-card-wrapper').show();
                $catSec.show();
            } else {
                var visibleInCat = 0;
                $catSec.find('.class-card-wrapper').each(function() {
                    var searchData = $(this).attr('data-search') || '';
                    if (searchData.indexOf(query) !== -1) {
                        $(this).show();
                        visibleInCat++;
                    } else {
                        $(this).hide();
                    }
                });
                $catSec.toggle(visibleInCat > 0);
            }
        });
    }

    // 2. Versi 2: Pemasalan
    if ($('.pemasalan-row').length > 0) {
        $('.pemasalan-row').each(function() {
            var $row = $(this);
            var catKey = ($row.attr('data-category') || '').toLowerCase().trim();
            var isCatAllowed = !!selectedSet[catKey];
            var searchData = $row.attr('data-search') || '';
            var matchesSearch = (query === '' || searchData.indexOf(query) !== -1);
            $row.toggle(isCatAllowed && matchesSearch);
        });

        // Re-number visible rows per table
        $('.pemasalan-row').closest('tbody').each(function() {
            var num = 1;
            $(this).find('.pemasalan-row:visible').each(function() {
                $(this).find('td:first').text(num++);
            });
        });
    }
}

function showPemasalanTab(tabName) {
    // Reset all tab buttons
    $('.pemasalan-tab-btn').removeClass('active btn-primary btn-warning btn-secondary btn-danger btn-info text-white').addClass('btn-light text-dark');
    
    // Activate clicked button
    var $btn = $('#tab-btn-' + tabName);
    var activeClass = $btn.data('active-class') || 'btn-primary text-white';
    $btn.removeClass('btn-light text-dark').addClass('active ' + activeClass);

    // Switch section visibility
    if (tabName === 'all') {
        $('#section-j1').show();
        $('#section-j2').show();
        $('#section-j3').show();
        $('#section-flat').hide();
    } else if (tabName === 'flat') {
        $('#section-j1').hide();
        $('#section-j2').hide();
        $('#section-j3').hide();
        $('#section-flat').show();
    } else {
        $('#section-j1').hide();
        $('#section-j2').hide();
        $('#section-j3').hide();
        $('#section-flat').hide();
        $('#section-' + tabName).show();
    }
}

$(document).ready(function() {
    applyChecklistAndSearch();

    $('#kategoriDropdownBtn').on('click', function(e) {
        e.stopPropagation();
        $('#kategoriDropdownMenu').toggle();
    });

    $('#kategoriDropdownMenu').on('click', function(e) {
        e.stopPropagation();
    });

    $(document).on('click', function() {
        $('#kategoriDropdownMenu').hide();
    });

    $('#closeKategoriDropdown').on('click', function() {
        $('#kategoriDropdownMenu').hide();
    });

    $('#checkAllKategori').on('change', function() {
        $('.kategori-checkbox').prop('checked', $(this).is(':checked'));
        applyChecklistAndSearch();
    });

    $('#btnUncheckAllKategori').on('click', function() {
        $('.kategori-checkbox').prop('checked', false);
        applyChecklistAndSearch();
    });

    $('#btnSelectAllFromEmpty').on('click', function() {
        $('.kategori-checkbox').prop('checked', true);
        applyChecklistAndSearch();
    });

    $('#searchKategoriChecklist').on('keyup input', function() {
        var q = $(this).val().toLowerCase().trim();
        $('.kategori-check-item').each(function() {
            var name = $(this).attr('data-cat-name') || '';
            $(this).toggle(q === '' || name.indexOf(q) !== -1);
        });
    });

    $(document).on('change', '.kategori-checkbox', function() {
        applyChecklistAndSearch();
    });

    $('.export-rekap-btn').on('click', function(e) {
        if ($('.kategori-checkbox:checked').length === 0) {
            e.preventDefault();
            if (typeof toastr !== 'undefined') {
                toastr.warning('Pilih minimal satu kategori pada checklist untuk di-export.');
            } else {
                alert('Pilih minimal satu kategori pada checklist untuk di-export.');
            }
        }
    });

    $('#liveSearchInput').on('keyup input', function() {
        applyChecklistAndSearch();
    });
});
</script>
