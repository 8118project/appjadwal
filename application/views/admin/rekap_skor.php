<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/datatables.min.css') ?>">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= base_url('assets/js/datatables.min.js') ?>"></script>
<script>
(function($){
  if (!$ || !$().modal) {
    if ($) {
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
  }
})(window.jQuery);
</script>
<?php
// application/views/admin/rekap_skor.php
?>
<style>
    .app-content:has(.rekap-container) { padding: 0; }

    .rekap-container {
        font-size: 13px;
        line-height: 1.45;
    }
    .rekap-container .btn-default {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .rekap-container .btn-default:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .rekap-container .close,
    .modal .close {
        background: transparent;
        border: 0;
        font-size: 20px;
        font-weight: 700;
        line-height: 1;
        opacity: 0.75;
        cursor: pointer;
        margin-left: auto;
        padding: 0 4px;
    }
    .rekap-container .close:hover,
    .modal .close:hover {
        opacity: 1;
    }
    .nav-tabs-custom {
        border-bottom: 1.5px solid #cbd5e1;
        margin: 0 0 18px 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        list-style: none;
    }
    .nav-tabs-custom::before,
    .nav-tabs-custom::after {
        display: none !important;
        content: none !important;
    }
    .nav-tabs-custom .nav-item {
        margin: 0 0 -1.5px 0;
    }
    .nav-tabs-custom .nav-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        color: #475569;
        margin-right: 0 !important;
        border: 1.5px solid #cbd5e1 !important;
        border-bottom: 1.5px solid #cbd5e1 !important;
        padding: 11px 20px;
        font-size: 14px;
        text-decoration: none;
        border-radius: 10px 10px 0 0 !important;
        background: #f1f5f9 !important;
        transition: all 0.16s ease;
    }
    .nav-tabs-custom .nav-link:hover {
        color: #0f172a;
        background: #e2e8f0 !important;
        border-color: #94a3b8 !important;
    }
    .nav-tabs-custom .nav-link.active,
    .nav-tabs-custom .nav-link.active:hover,
    .nav-tabs-custom .nav-link.active:focus {
        color: #1d4ed8 !important;
        background: #ffffff !important;
        border: 1.5px solid #2563eb !important;
        border-top: 3px solid #2563eb !important;
        border-bottom: 2px solid #ffffff !important;
        box-shadow: 0 -2px 6px rgba(37, 99, 235, 0.08);
    }

    .rekap-container {
        padding: 20px 24px 36px;
        background-color: #f8fafc;
        min-height: 100vh;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    /* Header & Action Toolbar */
    .rekap-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    .rekap-title-wrap {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .rekap-title-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
        border: 1px solid #fcd34d;
    }

    .page-title {
        color: #0f172a;
        font-weight: 800;
        font-size: 21px;
        margin: 0;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }

    .page-subtitle {
        color: #64748b;
        font-size: 12.5px;
        font-weight: 500;
        margin: 3px 0 0 0;
        line-height: 1.35;
    }

    .rekap-toolbar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .rekap-toolbar .btn-toolbar-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-weight: 600;
        font-size: 13px;
        padding: 8px 14px;
        border-radius: 9px;
        border: 1px solid transparent;
        transition: all 0.18s ease;
        line-height: 1.25;
        height: 39px;
    }

    .rekap-toolbar .btn-toolbar-item.dropdown-toggle::after {
        display: none;
    }

    .rekap-toolbar .btn-toolbar-item > i {
        font-size: 13.5px;
    }

    .btn-toolbar-primary {
        background: #2563eb;
        border-color: #1d4ed8 !important;
        color: #ffffff !important;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }
    .btn-toolbar-primary:hover,
    .btn-toolbar-primary:focus {
        background: #1d4ed8;
        color: #ffffff !important;
    }

    .btn-toolbar-sync {
        background: #eef2ff;
        border-color: #c7d2fe !important;
        color: #4338ca !important;
    }
    .btn-toolbar-sync:hover,
    .btn-toolbar-sync:focus {
        background: #e0e7ff;
        color: #3730a3 !important;
    }

    .btn-toolbar-neutral {
        background: #ffffff;
        border-color: #cbd5e1 !important;
        color: #334155 !important;
    }
    .btn-toolbar-neutral:hover,
    .btn-toolbar-neutral:focus {
        background: #f8fafc;
        border-color: #94a3b8 !important;
        color: #0f172a !important;
    }

    .rekap-toolbar .dropdown-menu {
        border-radius: 11px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12), 0 4px 10px -2px rgba(15, 23, 42, 0.05);
        padding: 6px;
        min-width: 235px;
        margin-top: 6px;
        z-index: 1050;
    }

    .rekap-toolbar .dropdown-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        transition: background 0.15s ease;
    }

    .rekap-toolbar .dropdown-menu .dropdown-item i {
        width: 16px;
        text-align: center;
        font-size: 13.5px;
    }

    .rekap-toolbar .dropdown-menu .dropdown-item:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .rekap-toolbar .dropdown-menu .dropdown-item.dropdown-item-danger {
        color: #dc2626;
    }
    .rekap-toolbar .dropdown-menu .dropdown-item.dropdown-item-danger:hover {
        background: #fef2f2;
        color: #b91c1c;
    }

    .rekap-toolbar .dropdown-menu .dropdown-divider {
        margin: 6px 4px;
        border-top-color: #e2e8f0;
    }

    .rekap-toolbar .dropdown-header {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
        padding: 6px 12px 4px;
        margin: 0;
    }

    /* Uniform 6-Column KPI Grid */
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    @media (max-width: 1199px) {
        .stat-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .stat-card {
        background: #ffffff;
        padding: 14px 16px;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        border: 1px solid #e2e8f0;
        border-top: 3px solid #cbd5e1;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 98px;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.07);
    }

    .stat-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 6px;
    }

    .stat-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin: 0;
    }

    .stat-icon-pill {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
    }

    .stat-number {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.02em;
    }

    .stat-sub {
        font-size: 11.5px;
        font-weight: 600;
        margin-top: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Filter Card (2-Band Segmented Design) */
    .filter-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 0;
        margin-bottom: 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .filter-row {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        padding: 14px 18px;
        background: #ffffff;
        border-left: 4px solid #2563eb;
    }

    .filter-row-divider {
        border-top: 1.5px solid #cbd5e1;
        background: #f8fafc;
        border-left: 4px solid #0284c7;
    }

    .filter-row-label {
        font-weight: 700;
        color: #0f172a;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 185px;
        flex-shrink: 0;
        padding-right: 12px;
        border-right: 1px solid #e2e8f0;
    }

    .filter-step-num {
        width: 22px;
        height: 22px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        font-weight: 800;
        flex-shrink: 0;
    }

    .filter-step-num-blue {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .filter-step-num-cyan {
        background: #e0f2fe;
        color: #0369a1;
    }

    .filter-pills-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        flex: 1;
        min-width: 0;
    }

    .filter-row-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-left: auto;
        flex-shrink: 0;
    }

    .filter-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        text-decoration: none !important;
        transition: all 0.16s ease;
        line-height: 1.3;
    }

    .filter-pill:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .filter-pill.active {
        background: #2563eb;
        border-color: transparent;
        color: #ffffff;
        box-shadow: 0 2px 5px rgba(37, 99, 235, 0.24);
    }

    .filter-pill .pill-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #e2e8f0;
        color: #334155;
    }

    .filter-pill.active .pill-count {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
    }

    .btn-filter-action {
        border-radius: 999px;
        font-weight: 600;
        font-size: 12px;
        padding: 5px 13px;
        min-width: 146px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: #ffffff;
        border: 1.5px dashed #94a3b8;
        color: #334155;
        transition: all 0.15s ease;
    }

    .btn-filter-action:hover {
        background: #f1f5f9;
        border-color: #64748b;
        color: #0f172a;
    }

    .btn-filter-action-active {
        background: #2563eb;
        border: 1.5px solid #1d4ed8;
        color: #ffffff !important;
    }

    .btn-filter-action-teal {
        background: #f0fdfa;
        border: 1.5px dashed #14b8a6;
        color: #0f766e;
    }
    .btn-filter-action-teal:hover {
        background: #ccfbf1;
        border-color: #0d9488;
        color: #115e59;
    }

    .card-rekap {
        background: white;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        border: 1px solid #e2e8f0;
        margin-bottom: 24px;
        overflow: hidden;
    }

    .card-rekap-header {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #ffffff;
    }

    /* Podium Ranking Medali */
    .medal-rank-1 {
        background: #fefce8 !important;
        font-weight: 700;
    }

    .medal-rank-2 {
        background: #f8fafc !important;
        font-weight: 600;
    }

    .medal-rank-3 {
        background: #fffbeb !important;
        font-weight: 600;
    }

    .badge-gold {
        background-color: #facc15;
        color: #713f12;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 9.8px;
    }

    .badge-silver {
        background-color: #e2e8f0;
        color: #334155;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 9.8px;
    }

    .badge-bronze {
        background-color: #fed7aa;
        color: #7c2d12;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 9.8px;
    }

    .badge-blue-corner {
        background-color: #2563eb;
        color: white;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 8.6px;
    }

    .badge-red-corner {
        background-color: #dc2626;
        color: white;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 8.6px;
    }

    /* Styling Lebih Besar, Jelas & Elegan untuk Data Partai & Scoring */
    #tablePartai {
        font-size: 12.1px;
    }
    #tablePartai th {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        padding: 14px 12px !important;
        background-color: #f1f5f9;
        color: #1e293b;
        vertical-align: middle !important;
        border-bottom: 2px solid #cbd5e1 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    #tablePartai td {
        padding: 14px 12px !important;
        font-size: 12.1px;
        vertical-align: middle !important;
    }
    .badge-partai-no {
        background: #1d4ed8;
        color: #ffffff;
        font-size: 13.6px;
        font-weight: 800;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-block;
        box-shadow: 0 2px 4px rgba(29, 78, 216, 0.25);
    }
    .badge-row-no {
        background: #f8fafc;
        color: #475569;
        font-size: 12.6px;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 6px;
        display: inline-block;
        border: 1px solid #cbd5e1;
    }
    .athlete-name-blue {
        font-size: 13.6px;
        font-weight: 800;
        color: #1e40af;
        line-height: 1.35;
    }
    .athlete-name-red {
        font-size: 13.6px;
        font-weight: 800;
        color: #991b1b;
        line-height: 1.35;
    }
    .athlete-kontingen-text {
        font-size: 10.9px;
        font-weight: 600;
        color: #475569;
        margin-top: 4px;
    }
    .badge-score-pill {
        background: #ffffff;
        color: #0f172a;
        font-size: 13.2px;
        font-weight: 800;
        padding: 8px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        display: inline-block;
        white-space: nowrap;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    /* Pastikan Modal selalu berada di paling atas Backdrop dan Layout */
    .modal {
        z-index: 10050 !important;
    }
    .modal-backdrop {
        z-index: 10040 !important;
    }
</style>

<div class="rekap-container">

    <!-- Flash Message Notification -->
    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade in" role="alert" style="border-radius: 10px;">
            <button type="button" class="close" data-bs-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
            <i class="fa fa-check-circle"></i> <?= $this->session->flashdata('success') ?>
        </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade in" role="alert" style="border-radius: 10px;">
            <button type="button" class="close" data-bs-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
            <i class="fa fa-exclamation-circle"></i> <?= $this->session->flashdata('error') ?>
        </div>
    <?php endif; ?>

    <!-- Title & Grouped Action Toolbar -->
    <div class="rekap-header-card">
        <div class="rekap-title-wrap">
            <div class="rekap-title-icon">
                <i class="fa fa-trophy"></i>
            </div>
            <div>
                <h1 class="page-title">Rekap Scoring &amp; Perolehan Medali</h1>
                <p class="page-subtitle">
                    <?= htmlspecialchars($event['title'] ?? 'Event Aktif') ?><?= !empty($event['tagline']) ? ' &mdash; ' . htmlspecialchars($event['tagline']) : '' ?>
                </p>
            </div>
        </div>

        <div class="rekap-toolbar">
            <!-- 1. Dropdown Upload Rekap -->
            <div class="btn-group">
                <button type="button" class="btn btn-toolbar-item btn-toolbar-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-upload"></i>
                    <span>Upload Rekap</span>
                    <i class="fa fa-caret-down" style="margin-left: 2px; opacity: 0.85;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">Import File Excel</h6></li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="$('#modalUpload').modal('show');">
                            <i class="fa fa-upload text-primary"></i> Upload Rekap Tanding
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="$('#modalUploadSeni').modal('show');">
                            <i class="fa fa-file-excel-o" style="color: #0284c7;"></i> Upload Rekap Seni
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="openUploadCustomModal();">
                            <i class="fa fa-tags" style="color: #0d9488;"></i> Upload Rekap Custom
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 2. Live Sync Web Gelanggang -->
            <button type="button" class="btn btn-toolbar-item btn-toolbar-sync" onclick="openLiveWebModal();">
                <i class="fa fa-wifi"></i>
                <span>Live Sync</span>
                <span id="liveSyncStatusBadge" class="badge" style="background: #6366f1; color: #ffffff; font-size: 10.5px; padding: 2px 8px; border-radius: 999px;">OFF</span>
            </button>

            <!-- 3. Dropdown Export & Cetak -->
            <div class="btn-group">
                <button type="button" class="btn btn-toolbar-item btn-toolbar-neutral dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-download" style="color: #059669;"></i>
                    <span>Export &amp; Cetak</span>
                    <i class="fa fa-caret-down" style="margin-left: 2px; opacity: 0.7;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">Laporan Medali</h6></li>
                    <li>
                        <a class="dropdown-item" href="<?= site_url('rekap/export_rekap_medali?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL')) ?>">
                            <i class="fa fa-file-excel-o" style="color: #16a34a;"></i> Export Medali Excel
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= site_url('rekap/export_pdf_rekap_medali?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL')) ?>" target="_blank">
                            <i class="fa fa-file-pdf-o" style="color: #e11d48;"></i> Export Medali PDF
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="window.print();">
                            <i class="fa fa-print" style="color: #475569;"></i> Cetak Halaman
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 4. Dropdown Utilitas -->
            <div class="btn-group">
                <button type="button" class="btn btn-toolbar-item btn-toolbar-neutral dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-cog" style="color: #64748b;"></i>
                    <span>Utilitas</span>
                    <i class="fa fa-caret-down" style="margin-left: 2px; opacity: 0.7;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">Sinkronisasi &amp; Data</h6></li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="syncAllScoringBracket()" title="Sinkronkan seluruh data kemenangan antara upload excel, live web, dan kelola bagan">
                            <i class="fa fa-refresh" style="color: #059669;"></i> Sinkron Bagan &amp; Rekap
                        </a>
                    </li>
                    <?php if ($stats['total_partai'] > 0): ?>
                        <li>
                            <a class="dropdown-item" href="<?= site_url('rekap/recalculate_medals') ?>" onclick="return confirm('Hitung ulang perolehan medali untuk semua partai berdasarkan aturan babak:\n1. Semi Final: Yang kalah mendapat Perunggu (Juara 3 Bersama)\n2. Final: Yang menang mendapat Emas (Juara 1), Yang kalah mendapat Perak (Juara 2)\n\nLanjutkan?');">
                                <i class="fa fa-calculator" style="color: #d97706;"></i> Hitung Ulang Medali
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a class="dropdown-item" href="<?= site_url('backup') ?>" onclick="return confirm('Cadangkan database sekarang?\n\nFile SQL cadangan akan otomatis terunduh ke komputer Anda dan file database akan diperbarui dengan seluruh data terkini.');">
                            <i class="fa fa-database" style="color: #0284c7;"></i> Backup Database SQL
                        </a>
                    </li>
                    <?php if ($stats['total_partai'] > 0): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item dropdown-item-danger" href="javascript:void(0)" onclick="openResetModal('<?= !empty($selected_kategori) && $selected_kategori !== 'ALL' ? htmlspecialchars(addslashes($jenjang_query_str ?? $selected_kategori)) : 'ALL' ?>')">
                                <i class="fa fa-trash"></i> Reset Data Rekap
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Summary Stats Cards (Uniform 6-Column Grid) -->
    <div class="stat-grid">
        <div class="stat-card" style="border-top-color: #475569;">
            <div class="stat-card-top">
                <div class="stat-label">Total Partai</div>
                <div class="stat-icon-pill" style="background: #f1f5f9; color: #475569;">
                    <i class="fa fa-list-ol"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #0f172a;"><?= number_format($stats['total_partai']) ?></div>
            <?php if (($selected_jenjang ?? 'ALL') !== 'ALL' || ($selected_jenis ?? 'ALL') !== 'ALL'): ?>
                <?php
                $act_j = !empty($jenjang_filter_label) ? $jenjang_filter_label : (($selected_jenjang ?? 'ALL') !== 'ALL' ? (is_array($selected_jenjang) ? implode(', ', $selected_jenjang) : ucwords(strtolower($selected_jenjang))) : 'Semua Jenjang');
                $act_p = $selected_jenis_label ?? (($selected_jenis ?? 'ALL') !== 'ALL' ? $selected_jenis : 'Semua');
                ?>
                <div class="stat-sub" style="color: #2563eb;" title="Filter: <?= htmlspecialchars($act_j . ' • ' . $act_p) ?>">
                    <?= htmlspecialchars($act_j) ?> &bull; <?= htmlspecialchars($act_p) ?> <span style="color: #64748b;">(dari <?= number_format($stats_all['total_partai'] ?? $stats['total_partai']) ?>)</span>
                </div>
            <?php else: ?>
                <div class="stat-sub" style="color: #16a34a;">
                    <i class="fa fa-check-circle"></i> <?= number_format($stats['bracket_updated']) ?> sinkron bagan
                </div>
            <?php endif; ?>
        </div>

        <div class="stat-card" style="border-top-color: #2563eb;">
            <div class="stat-card-top">
                <div class="stat-label">Kontingen</div>
                <div class="stat-icon-pill" style="background: #eff6ff; color: #2563eb;">
                    <i class="fa fa-shield"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #1d4ed8;"><?= number_format($stats['total_kontingen']) ?></div>
            <div class="stat-sub" style="color: #64748b;">Tim peraih medali</div>
        </div>

        <div class="stat-card" style="border-top-color: #f59e0b;">
            <div class="stat-card-top">
                <div class="stat-label">Total Emas</div>
                <div class="stat-icon-pill" style="background: #fef3c7; color: #d97706;">
                    <i class="fa fa-trophy"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #b45309;"><?= number_format($stats['total_gold']) ?></div>
            <div class="stat-sub" style="color: #d97706;">🥇 Medali Emas</div>
        </div>

        <div class="stat-card" style="border-top-color: #94a3b8;">
            <div class="stat-card-top">
                <div class="stat-label">Total Perak</div>
                <div class="stat-icon-pill" style="background: #f1f5f9; color: #64748b;">
                    <i class="fa fa-trophy"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #475569;"><?= number_format($stats['total_silver']) ?></div>
            <div class="stat-sub" style="color: #64748b;">🥈 Medali Perak</div>
        </div>

        <div class="stat-card" style="border-top-color: #d97706;">
            <div class="stat-card-top">
                <div class="stat-label">Total Perunggu</div>
                <div class="stat-icon-pill" style="background: #ffedd5; color: #c2410c;">
                    <i class="fa fa-trophy"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #9a3412;"><?= number_format($stats['total_bronze']) ?></div>
            <div class="stat-sub" style="color: #c2410c;">🥉 Medali Perunggu</div>
        </div>

        <div class="stat-card" style="border-top-color: #7c3aed; background: linear-gradient(180deg, #ffffff 0%, #faf5ff 100%);">
            <div class="stat-card-top">
                <div class="stat-label">Semua Medali</div>
                <div class="stat-icon-pill" style="background: #ede9fe; color: #7c3aed;">
                    <i class="fa fa-star"></i>
                </div>
            </div>
            <div class="stat-number" style="color: #6d28d9;"><?= number_format($stats['total_medali']) ?></div>
            <div class="stat-sub" style="color: #7c3aed;">🏅 Grand Total Medali</div>
        </div>
    </div>

    <!-- FILTER BAR TERPADU (2 TIER: JENJANG & KATEGORI PERTANDINGAN + CHECKLIST CUSTOM) -->
    <div class="filter-card">
        <!-- TIER 1: KLASIFIKASI KATEGORI JENJANG -->
        <div class="filter-row">
            <span class="filter-row-label">
                <span class="filter-step-num filter-step-num-blue">1</span>
                <span>Kategori Jenjang</span>
            </span>
            <div class="filter-pills-group">
                <?php
                $is_jenjang_all = (empty($selected_jenjang) || $selected_jenjang === 'ALL') && empty($is_custom_jenjang);
                $curr_jenis = $selected_jenis ?? 'ALL';
                $curr_jenjang_str = $jenjang_query_str ?? 'ALL';
                ?>
                <a href="<?= site_url('rekap/skor?jenjang=ALL&jenis=' . urlencode($curr_jenis)) ?>" class="filter-pill <?= $is_jenjang_all ? 'active' : '' ?>">
                    Semua Jenjang <span class="pill-count"><?= $jenjang_counts['ALL'] ?? count($rekap_list) ?></span>
                </a>
                <?php if (!empty($jenjang_list)): ?>
                    <?php foreach ($jenjang_list as $jenj): ?>
                        <?php
                        $is_j_active = empty($is_custom_jenjang) && ($selected_jenjang ?? '') === $jenj;
                        $cnt_j = $jenjang_counts[$jenj] ?? 0;
                        $j_title = ucwords(strtolower($jenj));
                        ?>
                        <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($jenj) . '&jenis=' . urlencode($curr_jenis)) ?>" class="filter-pill <?= $is_j_active ? 'active' : '' ?>">
                            <?= htmlspecialchars($j_title) ?> <span class="pill-count"><?= $cnt_j ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="filter-row-actions">
                <button type="button" class="btn btn-sm btn-filter-action <?= !empty($is_custom_jenjang) ? 'btn-filter-action-active' : '' ?>" onclick="toggleCustomJenjangBox()">
                    <i class="fa fa-check-square-o"></i>
                    <span>Checklist Kustom</span>
                    <?php if (!empty($is_custom_jenjang)): ?>
                        <span class="badge" style="background: #ffffff; color: #2563eb; font-size: 10px; padding: 2px 6px;"><?= count($selected_jenjang_array) ?></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <!-- PANEL CHECKLIST KUSTOM JENJANG (MULTI-SELECT) -->
        <div id="customJenjangBox" style="<?= !empty($is_custom_jenjang) ? '' : 'display: none;' ?> padding: 14px 18px; background: #eff6ff; border-top: 1px solid #bfdbfe; border-left: 4px solid #2563eb;">
            <form method="GET" action="<?= site_url('rekap/skor') ?>" id="formCustomJenjang">
                <input type="hidden" name="jenis" value="<?= htmlspecialchars($selected_jenis ?? 'ALL') ?>">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                    <div style="font-weight: 700; color: #1e293b; font-size: 12.5px;">
                        <i class="fa fa-sliders text-primary"></i> Checklist Pilihan Rekapan Medali Jenjang:
                        <span style="font-weight: normal; color: #64748b; font-size: 11.5px; margin-left: 4px;">(Centang satu atau lebih jenjang, misal: Usia Dini + Pra Remaja)</span>
                    </div>
                    <div style="display: flex; gap: 6px;">
                        <button type="button" class="btn btn-xs btn-default" onclick="checkAllJenjang(true)" style="font-weight: 600; border-radius: 6px;">
                            <i class="fa fa-check-square"></i> Pilih Semua
                        </button>
                        <button type="button" class="btn btn-xs btn-default" onclick="checkAllJenjang(false)" style="font-weight: 600; border-radius: 6px;">
                            <i class="fa fa-square-o"></i> Kosongkan
                        </button>
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                    <?php if (!empty($jenjang_list)): ?>
                        <?php foreach ($jenjang_list as $jenj): ?>
                            <?php 
                            $is_chk = in_array($jenj, $selected_jenjang_array ?? []);
                            $cnt_j = $jenjang_counts[$jenj] ?? 0;
                            ?>
                            <label class="jenjang-checkbox-card" style="display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; background: <?= $is_chk ? '#eff6ff' : '#ffffff' ?>; border: 1.5px solid <?= $is_chk ? '#3b82f6' : '#e2e8f0' ?>; border-radius: 9px; cursor: pointer; user-select: none; font-size: 12.5px; font-weight: 600; color: <?= $is_chk ? '#1d4ed8' : '#334155' ?>; transition: all 0.15s ease;">
                                <input type="checkbox" name="jenjang[]" value="<?= htmlspecialchars($jenj) ?>" <?= $is_chk ? 'checked' : '' ?> onchange="onJenjangCheckboxChange(this)" style="width: 16px; height: 16px; cursor: pointer; accent-color: #2563eb; margin: 0;">
                                <span><?= htmlspecialchars(ucwords(strtolower($jenj))) ?></span>
                                <span class="badge" style="background: <?= $is_chk ? '#2563eb' : '#cbd5e1' ?>; color: <?= $is_chk ? '#ffffff' : '#334155' ?>; font-size: 10px;"><?= $cnt_j ?></span>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding-top: 10px; border-top: 1px solid #bfdbfe;">
                    <div style="font-size: 12px; color: #64748b;">
                        <span id="customJenjangSelectedCount" style="font-weight: 800; color: #2563eb;"><?= count($selected_jenjang_array ?? []) ?></span> jenjang dicentang.
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn btn-sm btn-primary" style="font-weight: 700; border-radius: 8px; padding: 6px 16px; background: #2563eb; border-color: #1d4ed8;">
                            <i class="fa fa-calculator"></i> Terapkan Rekapan
                        </button>
                        <?php if (!empty($is_custom_jenjang)): ?>
                            <a href="<?= site_url('rekap/skor?jenjang=ALL&jenis=' . urlencode($curr_jenis)) ?>" class="btn btn-sm btn-default" style="font-weight: 600; border-radius: 8px; padding: 6px 12px;">
                                <i class="fa fa-refresh"></i> Reset
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-default" onclick="$('#customJenjangBox').slideUp();" style="border-radius: 8px;">
                            Tutup
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- TIER 2: KLASIFIKASI KATEGORI PERTANDINGAN (TANDING & JURUS) -->
        <div class="filter-row filter-row-divider">
            <span class="filter-row-label">
                <span class="filter-step-num filter-step-num-cyan">2</span>
                <span>Kategori Pertandingan</span>
            </span>
            <div class="filter-pills-group">
                <?php
                $curr_jenjang_param = $jenjang_query_str ?? 'ALL';
                $is_jenis_all = empty($selected_jenis) || $selected_jenis === 'ALL';
                $is_jenis_tanding = ($selected_jenis ?? '') === 'TANDING';
                $is_jenis_jurus = ($selected_jenis ?? '') === 'JURUS';
                ?>
                <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($curr_jenjang_param) . '&jenis=ALL') ?>" class="filter-pill <?= $is_jenis_all ? 'active' : '' ?>" style="<?= $is_jenis_all ? 'background: #0284c7; color: #ffffff;' : '' ?>">
                    Semua Pertandingan <span class="pill-count"><?= $jenis_counts['ALL'] ?? 0 ?></span>
                </a>
                <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($curr_jenjang_param) . '&jenis=TANDING') ?>" class="filter-pill <?= $is_jenis_tanding ? 'active' : '' ?>" style="<?= $is_jenis_tanding ? 'background: #d97706; color: #ffffff;' : '' ?>">
                    🥊 Tanding <span class="pill-count"><?= $jenis_counts['TANDING'] ?? 0 ?></span>
                </a>
                <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($curr_jenjang_param) . '&jenis=JURUS') ?>" class="filter-pill <?= $is_jenis_jurus ? 'active' : '' ?>" style="<?= $is_jenis_jurus ? 'background: #7c3aed; color: #ffffff;' : '' ?>">
                    🥋 Jurus / Seni <span class="pill-count"><?= $jenis_counts['JURUS'] ?? 0 ?></span>
                </a>
                <?php if (!empty($custom_categories)): ?>
                    <?php foreach ($custom_categories as $cc): ?>
                        <?php
                        $cc_code = strtoupper($cc['code']);
                        $cc_color = !empty($cc['color']) ? $cc['color'] : '#0d9488';
                        $cc_icon  = !empty($cc['icon']) ? $cc['icon'] : 'fa-tag';
                        $is_cc_active = ($selected_jenis ?? '') === $cc_code;
                        $cnt_cc = $jenis_counts[$cc_code] ?? 0;
                        ?>
                        <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($curr_jenjang_param) . '&jenis=' . urlencode($cc_code)) ?>" class="filter-pill <?= $is_cc_active ? 'active' : '' ?>" style="<?= $is_cc_active ? 'background: ' . htmlspecialchars($cc_color) . '; color: #ffffff;' : '' ?>">
                            <i class="fa <?= htmlspecialchars($cc_icon) ?>"></i> <?= htmlspecialchars($cc['name']) ?> <span class="pill-count"><?= $cnt_cc ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="filter-row-actions">
                <button type="button" class="btn btn-sm btn-filter-action btn-filter-action-teal" onclick="openManageCustomCategories();">
                    <i class="fa fa-plus-circle"></i> Kategori Custom
                </button>
                <?php if (($selected_jenjang ?? 'ALL') !== 'ALL' || ($selected_jenis ?? 'ALL') !== 'ALL' || !empty($is_custom_jenjang)): ?>
                    <a href="<?= site_url('rekap/skor?jenjang=ALL&jenis=ALL') ?>" class="btn btn-sm btn-filter-action" style="border-style: solid; border-color: #bfdbfe; color: #1d4ed8; background: #eff6ff;">
                        <i class="fa fa-refresh"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Alert Indikator Custom Checklist Aktif -->
    <?php if (!empty($is_custom_jenjang)): ?>
        <div class="alert alert-info" style="background: #eff6ff; border: 1.5px solid #bfdbfe; color: #1e40af; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.08);">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="background: #2563eb; color: #ffffff; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13.8px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(37,99,235,0.3);">
                        <i class="fa fa-check-square-o"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 11.5px; color: #1e3a8a;">
                            Mode Rekap Kustom Aktif: Menghitung Gabungan <?= count($selected_jenjang_array) ?> Jenjang
                        </div>
                        <div style="font-size: 10.1px; color: #2563eb; margin-top: 2px;">
                            Jenjang Terpilih: <strong><?= htmlspecialchars($jenjang_filter_label) ?></strong> 
                            &bull; Kategori: <strong><?= htmlspecialchars($selected_jenis_label ?? (($selected_jenis ?? 'ALL') === 'ALL' ? 'Semua Pertandingan (Tanding & Jurus)' : ($selected_jenis === 'JURUS' ? 'Jurus' : 'Tanding'))) ?></strong>
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn btn-sm btn-primary" onclick="$('#customJenjangBox').slideDown(); $('html, body').animate({scrollTop: $('#customJenjangBox').offset().top - 100}, 300);" style="font-weight: 700; border-radius: 8px; padding: 6px 14px; background: #2563eb; border-color: #1d4ed8;">
                        <i class="fa fa-sliders"></i> Ubah Pilihan Jenjang
                    </button>
                    <a href="<?= site_url('rekap/skor?jenjang=ALL&jenis=' . urlencode($selected_jenis ?? 'ALL')) ?>" class="btn btn-sm btn-default" style="font-weight: 700; border-radius: 8px; padding: 6px 14px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569;">
                        <i class="fa fa-refresh"></i> Reset ke Overall
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Alert Indikator Kemiripan Kontingen (Typo / Spasi) -->
    <?php if (!empty($similar_warnings)): ?>
        <div class="alert alert-warning" style="background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(245, 158, 11, 0.06);">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; gap: 12px; align-items: center;">
                    <div style="background: #fef3c7; color: #b45309; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; border: 1px solid #fde68a;">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0 0 2px 0; color: #92400e; font-weight: 700; font-size: 13.5px;">
                            Terdeteksi <?= count($similar_warnings) ?> Pasang Kontingen dengan Kemiripan Nama
                        </h4>
                        <p style="margin: 0; color: #78350f; font-size: 12px; line-height: 1.4;">
                            Ada kemungkinan <strong>typo</strong>, <strong>spasi ganda</strong>, atau <strong>singkatan berbeda</strong> di data Excel. Cek ulang atau gabungkan lewat tombol di samping.
                        </p>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-warning" onclick="$('#modalReviewSimilar').modal('show');" style="font-weight: 700; border-radius: 8px; padding: 7px 14px; background: #f59e0b; border-color: #d97706; color: white;">
                        <i class="fa fa-search"></i> Review Kemiripan (<?= count($similar_warnings) ?>)
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php
    $act_j_name = !empty($jenjang_filter_label) ? $jenjang_filter_label : (($selected_jenjang ?? 'ALL') !== 'ALL' ? ucwords(strtolower($selected_jenjang)) : 'Semua Jenjang');
    $act_p_name = $selected_jenis_label ?? (($selected_jenis ?? 'ALL') !== 'ALL' ? ($selected_jenis === 'JURUS' ? 'Jurus' : 'Tanding') : 'Semua Pertandingan');
    if (($selected_jenjang ?? 'ALL') === 'ALL' && ($selected_jenis ?? 'ALL') === 'ALL' && empty($is_custom_jenjang)) {
        $active_header_title = 'Keseluruhan (Overall)';
    } elseif (!empty($is_custom_jenjang)) {
        $active_header_title = 'Gabungan ' . $act_j_name . (($selected_jenis ?? 'ALL') !== 'ALL' ? ' (' . $act_p_name . ')' : '');
    } elseif (($selected_jenjang ?? 'ALL') !== 'ALL' && ($selected_jenis ?? 'ALL') === 'ALL') {
        $active_header_title = 'Jenjang ' . $act_j_name;
    } elseif (($selected_jenjang ?? 'ALL') === 'ALL' && ($selected_jenis ?? 'ALL') !== 'ALL') {
        $active_header_title = 'Semua Jenjang (' . $act_p_name . ')';
    } else {
        $active_header_title = 'Jenjang ' . $act_j_name . ' (' . $act_p_name . ')';
    }
    ?>

    <!-- Main Navigation Tabs -->
    <ul class="nav nav-tabs nav-tabs-custom" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link active" href="#tabKlasemen" aria-controls="tabKlasemen" role="tab" data-bs-toggle="tab">
                <i class="fa fa-trophy text-warning"></i> Klasemen Perolehan Medali (<?= htmlspecialchars($active_header_title) ?>)
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" href="#tabPartai" aria-controls="tabPartai" role="tab" data-bs-toggle="tab">
                <i class="fa fa-table text-primary"></i> Data Partai &amp; Hasil Scoring (<?= count($rekap_list) ?><?= (($selected_jenjang ?? 'ALL') !== 'ALL' || ($selected_jenis ?? 'ALL') !== 'ALL') ? ' Partai ' . htmlspecialchars($active_header_title) . ' / ' . ($jenjang_counts['ALL'] ?? $stats_all['total_partai']) . ' Total' : ' Partai' ?>)
            </a>
        </li>
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content">
        <!-- TAB 1: KLASEMEN MEDALI -->
        <div role="tabpanel" class="tab-pane active" id="tabKlasemen">
            <div class="card-rekap">
                <div class="card-rekap-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h4 style="margin: 0; font-weight: 800; color: #0f172a;">
                            <i class="fa fa-medal"></i> Tabel Peringkat Medali Kontingen
                        </h4>
                    </div>
                    <?php if (!empty($medal_tally)): ?>
                        <?php
                        $tot_gold = array_sum(array_column($medal_tally, 'gold'));
                        $tot_silver = array_sum(array_column($medal_tally, 'silver'));
                        $tot_bronze = array_sum(array_column($medal_tally, 'bronze'));
                        $tot_medals = $tot_gold + $tot_silver + $tot_bronze;
                        ?>
                        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <span class="badge" style="background:#fef3c7; color:#92400e; font-size:12px; font-weight:700; padding:6px 12px; border:1px solid #fde68a; border-radius:20px;">
                                🥇 Emas: <strong><?= number_format($tot_gold) ?></strong>
                            </span>
                            <span class="badge" style="background:#f1f5f9; color:#475569; font-size:12px; font-weight:700; padding:6px 12px; border:1px solid #cbd5e1; border-radius:20px;">
                                🥈 Perak: <strong><?= number_format($tot_silver) ?></strong>
                            </span>
                            <span class="badge" style="background:#ffedd5; color:#9a3412; font-size:12px; font-weight:700; padding:6px 12px; border:1px solid #fed7aa; border-radius:20px;">
                                🥉 Perunggu: <strong><?= number_format($tot_bronze) ?></strong>
                            </span>
                            <span class="badge" style="background:#f5f3ff; color:#6b21a8; font-size:12px; font-weight:700; padding:6px 14px; border:1px solid #ddd6fe; border-radius:20px;">
                                🏅 Total: <strong><?= number_format($tot_medals) ?></strong>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="table-responsive" style="padding: 14px 20px 18px;">
                    <table class="table table-hover" id="tableMedali" style="margin: 0; width: 100%;">
                        <thead>
                            <tr style="background: #f8fafc; color: #475569; font-weight: 800; font-size: 9.8px; text-transform: uppercase;">
                                <th class="text-center" style="width: 80px;">Peringkat</th>
                                <th>Kontingen / Tim</th>
                                <th class="text-center" style="width: 120px;">🥇 Emas</th>
                                <th class="text-center" style="width: 120px;">🥈 Perak</th>
                                <th class="text-center" style="width: 120px;">🥉 Perunggu</th>
                                <th class="text-center" style="width: 140px; background: #f1f5f9;">Total Medali</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($medal_tally)): ?>
                                <?php foreach ($medal_tally as $m): ?>
                                    <?php
                                    $row_class = '';
                                    $rank_badge = '';
                                    if ($m['rank'] == 1) {
                                        $row_class = 'medal-rank-1';
                                        $rank_badge = '<span class="badge" style="background:#f59e0b; color:#fff; font-size:14px; padding:4px 10px;">🏆 1</span>';
                                    } elseif ($m['rank'] == 2) {
                                        $row_class = 'medal-rank-2';
                                        $rank_badge = '<span class="badge" style="background:#94a3b8; color:#fff; font-size:14px; padding:4px 10px;">🥈 2</span>';
                                    } elseif ($m['rank'] == 3) {
                                        $row_class = 'medal-rank-3';
                                        $rank_badge = '<span class="badge" style="background:#d97706; color:#fff; font-size:14px; padding:4px 10px;">🥉 3</span>';
                                    } else {
                                        $rank_badge = '<strong style="color:#64748b; font-size:14px;">' . $m['rank'] . '</strong>';
                                    }

                                    $is_similar_flag = false;
                                    $similar_notes = [];
                                    if (!empty($similar_warnings)) {
                                        foreach ($similar_warnings as $sw) {
                                            if ($sw['name1'] === $m['kontingen']) {
                                                $is_similar_flag = true;
                                                $similar_notes[] = $sw['name2'];
                                            } elseif ($sw['name2'] === $m['kontingen']) {
                                                $is_similar_flag = true;
                                                $similar_notes[] = $sw['name1'];
                                            }
                                        }
                                    }
                                    ?>
                                    <tr class="<?= $row_class ?>">
                                        <td class="text-center" style="vertical-align: middle;"><?= $rank_badge ?></td>
                                        <td style="vertical-align: middle;">
                                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                                <div>
                                                    <a href="javascript:void(0)" onclick="showContingentDetail('<?= htmlspecialchars(addslashes($m['kontingen'])) ?>')" style="font-size: 12.1px; font-weight: 700; color: #1e293b; text-decoration: none;" title="Klik untuk melihat siapa saja atlet peraih medali">
                                                        <i class="fa fa-shield text-primary" style="margin-right: 6px;"></i><?= htmlspecialchars($m['kontingen']) ?>
                                                    </a>
                                                    <?php if ($is_similar_flag): ?>
                                                        <span class="badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a; font-size:10px; font-weight:700; padding:3px 7px; margin-left: 6px; cursor:pointer;" onclick="$('#modalReviewSimilar').modal('show');" title="Terdeteksi mirip dengan: <?= htmlspecialchars(implode(', ', $similar_notes)) ?>">
                                                            <i class="fa fa-exclamation-triangle"></i> Mirip: <?= htmlspecialchars(implode(', ', $similar_notes)) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="showContingentDetail('<?= htmlspecialchars(addslashes($m['kontingen'])) ?>')" style="font-weight: 700; border-radius: 6px; padding: 4px 10px; color: #2563eb; border: 1px solid #bfdbfe; background: #eff6ff; white-space: nowrap;" title="Lihat daftar nama atlet yang meraih medali">
                                                    <i class="fa fa-users"></i> <?= count($m['athletes']) ?> Atlet <i class="fa fa-chevron-right" style="font-size: 9px; margin-left: 2px;"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <span class="badge-gold"><?= $m['gold'] ?></span>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <span class="badge-silver"><?= $m['silver'] ?></span>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <span class="badge-bronze"><?= $m['bronze'] ?></span>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle; background: rgba(241, 245, 249, 0.5);">
                                            <strong style="font-size: 13.2px; color: #0f172a;"><?= $m['total'] ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center" style="padding: 34.5px 11.5px; color: #94a3b8;">
                                        <i class="fa fa-trophy" style="font-size: 34.5px; margin-bottom: 11.5px; opacity: 0.3;"></i>
                                        <h4>Belum Ada Data Perolehan Medali</h4>
                                        <p>Silakan upload file Excel rekapan scoring pertandingan dengan menekan tombol <strong>"Upload Rekap Excel"</strong> di atas.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($medal_tally)): ?>
                            <tfoot>
                                <tr style="background: #f8fafc; font-weight: 800; border-top: 2.5px solid #cbd5e1; border-bottom: 2.5px solid #cbd5e1;">
                                    <th class="text-center" style="vertical-align: middle; color: #64748b; font-size: 12.6px;">-</th>
                                    <th style="vertical-align: middle; font-size: 12.1px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                                        <i class="fa fa-calculator text-primary"></i> TOTAL KESELURUHAN
                                    </th>
                                    <th class="text-center" style="vertical-align: middle;">
                                        <span class="badge-gold" style="font-size: 13.2px; padding: 5px 14px; box-shadow: 0 2px 4px rgba(245, 158, 11, 0.25);"><?= number_format($tot_gold) ?></span>
                                    </th>
                                    <th class="text-center" style="vertical-align: middle;">
                                        <span class="badge-silver" style="font-size: 13.2px; padding: 5px 14px; box-shadow: 0 2px 4px rgba(148, 163, 184, 0.25);"><?= number_format($tot_silver) ?></span>
                                    </th>
                                    <th class="text-center" style="vertical-align: middle;">
                                        <span class="badge-bronze" style="font-size: 13.2px; padding: 5px 14px; box-shadow: 0 2px 4px rgba(217, 119, 6, 0.25);"><?= number_format($tot_bronze) ?></span>
                                    </th>
                                    <th class="text-center" style="vertical-align: middle; background: #f1f5f9;">
                                        <strong style="font-size: 15px; color: #1e293b;"><?= number_format($tot_medals) ?></strong>
                                    </th>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: DATA PARTAI DETAIL -->
        <div role="tabpanel" class="tab-pane" id="tabPartai">
            <?php if (!empty($selected_kategori) && $selected_kategori !== 'ALL'): ?>
                <div class="alert alert-info" style="margin-bottom: 16px; border-radius: 10px; border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <i class="fa fa-info-circle"></i> Saat ini filter aktif untuk Kategori <strong><?= htmlspecialchars($selected_kategori) ?></strong> (menampilkan <strong><?= count($rekap_list) ?> partai</strong>).
                    </div>
                    <a href="<?= site_url('rekap/skor?kategori=ALL') ?>" class="btn btn-xs btn-primary" style="font-weight: 700; border-radius: 6px;">
                        <i class="fa fa-list"></i> Tampilkan Semua Kategori (<?= $category_counts['ALL'] ?? $stats_all['total_partai'] ?> Partai)
                    </a>
                </div>
            <?php endif; ?>
            <div class="card-rekap">
                <div class="card-rekap-header" style="padding: 17.2px; background: #ffffff; border-bottom: 2px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="margin: 0 0 6px 0; font-weight: 800; color: #0f172a; font-size: 15.5px;">
                            <i class="fa fa-list text-primary"></i> Data Partai & Hasil Scoring Pertandingan
                        </h3>
                        <p style="margin: 0; color: #64748b; font-size: 11.5px;">
                            Rincian nomor urut, nomor partai (sesuai data upload), sudut atlet, skor akhir, pemenang, dan medali.
                        </p>
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <a id="btnExportPartaiExcel"
                           data-base-url="<?= site_url('rekap/export_rekap_partai?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL')) ?>"
                           href="<?= site_url('rekap/export_rekap_partai?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL') . '&sort=partai_asc') ?>"
                           class="btn btn-success" style="font-weight: 700; border-radius: 8px; padding: 8px 14px;">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </a>
                        <a id="btnExportPartaiPdf"
                           data-base-url="<?= site_url('rekap/export_pdf_rekap_partai?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL')) ?>"
                           href="<?= site_url('rekap/export_pdf_rekap_partai?jenjang=' . urlencode($jenjang_query_str ?? 'ALL') . '&jenis=' . urlencode($selected_jenis ?? 'ALL') . '&sort=partai_asc') ?>"
                           target="_blank" class="btn btn-danger" style="font-weight: 700; border-radius: 8px; padding: 8px 14px; background: #e11d48; border-color: #be123c; color: white;">
                            <i class="fa fa-file-pdf-o"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="table-responsive" style="padding: 14.4px;">
                    <table class="table table-bordered table-hover" id="tablePartai" style="width: 100%;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 60px;">No</th>
                                <th class="text-center" style="width: 100px;">Partai</th>
                                <th style="width: 160px;">Kategori / Kelas</th>
                                <th class="text-center" style="width: 110px;">Babak</th>
                                <th style="min-width: 230px;">Sudut Biru</th>
                                <th style="min-width: 230px;">Sudut Merah</th>
                                <th class="text-center" style="width: 130px;">Hasil / Skor</th>
                                <th style="min-width: 200px;">Pemenang</th>
                                <th class="text-center" style="width: 130px;">Status Bagan</th>
                                <th class="text-center" style="width: 90px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $row_no = 1; ?>
                            <?php foreach ($rekap_list as $row): ?>
                                <tr>
                                    <!-- No Urut Baris -->
                                    <td class="text-center" style="vertical-align: middle; background: #f8fafc;" data-order="<?= $row_no ?>">
                                        <span class="badge-row-no"><?= $row_no++ ?></span>
                                    </td>

                                    <!-- Nomor Partai Sesuai Data Upload -->
                                    <?php $partai_num_sort = (int)preg_replace('/[^0-9]/', '', (string)$row['competition_no']); ?>
                                    <td class="text-center" style="vertical-align: middle;" data-order="<?= $partai_num_sort ?>">
                                        <span class="badge-partai-no">
                                            #<?= htmlspecialchars($row['competition_no']) ?>
                                        </span>
                                    </td>

                                    <!-- Kategori & Kelas (Terklasifikasi: Jenjang, Jenis Pertandingan, dan Kelas Standar) -->
                                    <?php
                                    $dec = $row['declared_info'] ?? null;
                                    if (!$dec) {
                                        $dec = $this->rekap_mod->format_declared_class($row['kategori'] ?? '', $row['kelas'] ?? '', $row['gender'] ?? '');
                                    }
                                    $jenjang_bg = '#f1f5f9';
                                    $jenjang_color = '#334155';
                                    $jenjang_border = '#cbd5e1';
                                    $j_upper = strtoupper($dec['jenjang'] ?? '');
                                    if (strpos($j_upper, 'USIA DINI') !== false || strpos($j_upper, 'UD') !== false) {
                                        $jenjang_bg = '#e0f2fe';
                                        $jenjang_color = '#0369a1';
                                        $jenjang_border = '#bae6fd';
                                    } elseif (strpos($j_upper, 'PRA REMAJA') !== false) {
                                        $jenjang_bg = '#dcfce7';
                                        $jenjang_color = '#15803d';
                                        $jenjang_border = '#bbf7d0';
                                    } elseif (strpos($j_upper, 'REMAJA') !== false) {
                                        $jenjang_bg = '#f3e8ff';
                                        $jenjang_color = '#7e22ce';
                                        $jenjang_border = '#e9d5ff';
                                    } elseif (strpos($j_upper, 'PRESTASI') !== false) {
                                        $jenjang_bg = '#ede9fe';
                                        $jenjang_color = '#5b21b6';
                                        $jenjang_border = '#ddd6fe';
                                    } elseif (strpos($j_upper, 'PEMASALAN') !== false) {
                                        $jenjang_bg = '#ccfbf1';
                                        $jenjang_color = '#0f766e';
                                        $jenjang_border = '#99f6e4';
                                    } elseif (strpos($j_upper, 'DEWASA') !== false) {
                                        $jenjang_bg = '#dbeafe';
                                        $jenjang_color = '#1d4ed8';
                                        $jenjang_border = '#bfdbfe';
                                    }
                                    ?>
                                    <td style="vertical-align: middle;" data-order="<?= htmlspecialchars($dec['class_label']) ?>">
                                        <div style="display: flex; gap: 5px; flex-wrap: wrap; margin-bottom: 5px;">
                                            <span class="badge" style="background: <?= $jenjang_bg ?>; color: <?= $jenjang_color ?>; border: 1px solid <?= $jenjang_border ?>; font-weight: 800; font-size: 9.4px; padding: 3px 8px; border-radius: 4px;">
                                                <i class="fa fa-graduation-cap"></i> <?= htmlspecialchars($dec['jenjang_label']) ?>
                                            </span>
                                            <?php if ($dec['jenis'] === 'JURUS'): ?>
                                                <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 800; font-size: 9.4px; padding: 3px 8px; border-radius: 4px;">
                                                    🥋 Jurus
                                                </span>
                                            <?php elseif ($dec['jenis'] === 'TANDING'): ?>
                                                <span class="badge" style="background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; font-weight: 800; font-size: 9.4px; padding: 3px 8px; border-radius: 4px;">
                                                    🥊 Tanding
                                                </span>
                                            <?php else: ?>
                                                <span class="badge" style="background: #f0fdfa; color: <?= htmlspecialchars($dec['jenis_color'] ?? '#0f766e') ?>; border: 1px solid #99f6e4; font-weight: 800; font-size: 9.4px; padding: 3px 8px; border-radius: 4px;">
                                                    <i class="fa <?= htmlspecialchars($dec['jenis_icon'] ?? 'fa-tag') ?>"></i> <?= htmlspecialchars($dec['jenis_label'] ?? $dec['jenis']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-weight: 800; color: #0f172a; font-size: 12.9px;">
                                            <?= htmlspecialchars($dec['kelas_label']) ?>
                                        </div>
                                        <div style="color: #64748b; font-weight: 600; font-size: 10.4px; margin-top: 2px;">
                                            <?= htmlspecialchars($dec['gender_label']) ?>
                                            <?php if (!empty($row['pool']) && $row['pool'] !== '-'): ?>
                                                &bull; <span style="color: #0284c7; font-weight: 700;">Pool <?= htmlspecialchars($row['pool']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Babak -->
                                    <?php
                                    $m_type_raw = strtoupper(trim((string)$row['match_type']));
                                    if (strpos($m_type_raw, 'SEMI') !== false) {
                                        $b_style = 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;';
                                        $b_text = 'Semi Final';
                                        $babak_order = 4;
                                    } elseif (strpos($m_type_raw, 'FINAL') !== false && strpos($m_type_raw, 'PEREMPAT') === false && strpos($m_type_raw, 'PERDELAPAN') === false) {
                                        $b_style = 'background: #fef9c3; color: #854d0e; border: 1px solid #fde047; font-weight: 800;';
                                        $b_text = 'Final';
                                        $babak_order = 5;
                                    } elseif (strpos($m_type_raw, 'PEREMPAT') !== false || strpos($m_type_raw, 'QUARTER') !== false) {
                                        $b_style = 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; font-weight: 700;';
                                        $b_text = 'Perempat Final';
                                        $babak_order = 3;
                                    } elseif (strpos($m_type_raw, 'PERDELAPAN') !== false || strpos($m_type_raw, '16') !== false) {
                                        $b_style = 'background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-weight: 700;';
                                        $b_text = 'Perdelapan Final';
                                        $babak_order = 2;
                                    } else {
                                        $b_style = 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;';
                                        $b_text = !empty($row['match_type']) && $row['match_type'] !== '-' ? htmlspecialchars($row['match_type']) : 'Babak Penyisihan';
                                        $babak_order = 1;
                                    }
                                    ?>
                                    <td class="text-center" style="vertical-align: middle;" data-order="<?= $babak_order ?>">
                                        <span class="badge" style="<?= $b_style ?> font-size: 10.6px; font-weight: 700; padding: 6px 12px; border-radius: 6px;">
                                            <?= $b_text ?>
                                        </span>
                                    </td>

                                    <!-- Sudut Biru -->
                                    <td style="vertical-align: middle; padding: 12px;">
                                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 5px; flex-wrap: wrap;">
                                            <span class="badge-blue-corner" style="font-size: 9.2px; padding: 3px 8px;">SUDUT BIRU</span>
                                            <?php if (!empty($row['blue_gold'])): ?><span class="badge-gold" style="font-size: 10.1px; padding: 4px 9px;">🥇 EMAS</span><?php endif; ?>
                                            <?php if (!empty($row['blue_silver'])): ?><span class="badge-silver" style="font-size: 10.1px; padding: 4px 9px;">🥈 PERAK</span><?php endif; ?>
                                            <?php if (!empty($row['blue_bronze'])): ?><span class="badge-bronze" style="font-size: 10.1px; padding: 4px 9px;">🥉 PERUNGGU</span><?php endif; ?>
                                        </div>
                                        <?php if (!empty($row['blue_struck'])): ?>
                                            <del style="color: #94a3b8; text-decoration: line-through; font-weight: 800; font-size: 13.6px;"><?= htmlspecialchars($row['blue_name']) ?></del>
                                            <span class="badge" style="background: #fee2e2; color: #b91c1c; font-size: 11px; margin-left: 4px; font-weight: 700;">DICORET (KALAH)</span>
                                        <?php else: ?>
                                            <div class="athlete-name-blue">
                                                <?= htmlspecialchars($row['blue_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="athlete-kontingen-text">
                                            <i class="fa fa-shield text-primary" style="margin-right: 4px;"></i> <?= htmlspecialchars($row['blue_kontingen']) ?>
                                        </div>
                                    </td>

                                    <!-- Sudut Merah -->
                                    <td style="vertical-align: middle; padding: 12px;">
                                        <?php if (!empty($row['red_name'])): ?>
                                            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 5px; flex-wrap: wrap;">
                                                <span class="badge-red-corner" style="font-size: 9.2px; padding: 3px 8px;">SUDUT MERAH</span>
                                                <?php if (!empty($row['red_gold'])): ?><span class="badge-gold" style="font-size: 10.1px; padding: 4px 9px;">🥇 EMAS</span><?php endif; ?>
                                                <?php if (!empty($row['red_silver'])): ?><span class="badge-silver" style="font-size: 10.1px; padding: 4px 9px;">🥈 PERAK</span><?php endif; ?>
                                                <?php if (!empty($row['red_bronze'])): ?><span class="badge-bronze" style="font-size: 10.1px; padding: 4px 9px;">🥉 PERUNGGU</span><?php endif; ?>
                                            </div>
                                            <?php if (!empty($row['red_struck'])): ?>
                                                <del style="color: #94a3b8; text-decoration: line-through; font-weight: 800; font-size: 13.6px;"><?= htmlspecialchars($row['red_name']) ?></del>
                                                <span class="badge" style="background: #fee2e2; color: #b91c1c; font-size: 11px; margin-left: 4px; font-weight: 700;">DICORET (KALAH)</span>
                                            <?php else: ?>
                                                <div class="athlete-name-red">
                                                    <?= htmlspecialchars($row['red_name']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="athlete-kontingen-text">
                                                <i class="fa fa-shield text-danger" style="margin-right: 4px;"></i> <?= htmlspecialchars($row['red_kontingen']) ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="color: #94a3b8; font-style: italic; font-size: 10.6px; padding: 6px 0;">
                                                <i class="fa fa-user-circle-o" style="margin-right: 4px;"></i> (Penampilan Tunggal / Single Mode)
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Skor / Win By -->
                                    <td class="text-center" style="vertical-align: middle;">
                                        <?php
                                        // Cek apakah ada nilai skor biru dan merah
                                        $has_scores = ($row['blue_score'] !== null && $row['blue_score'] !== '' && $row['red_score'] !== null && $row['red_score'] !== '');
                                        $wb = trim((string)($row['win_by'] ?? ''));

                                        // Coba ekstrak skor dari teks win_by jika skor di kolom masih kosong
                                        $extracted_score = null;
                                        if (!$has_scores && preg_match('/(?:Score|Skor)?\s*(-?\d+(?:\.\d+)?)\s*(?:[-–—:]|\s-\s)\s*(-?\d+(?:\.\d+)?)/iu', $wb, $m_sc)) {
                                            $extracted_score = [
                                                'blue' => $m_sc[1],
                                                'red'  => $m_sc[2]
                                            ];
                                        }

                                        $display_blue = $has_scores ? $row['blue_score'] : ($extracted_score ? $extracted_score['blue'] : null);
                                        $display_red  = $has_scores ? $row['red_score']  : ($extracted_score ? $extracted_score['red']  : null);

                                        // Deteksi keterangan tambahan khusus jika win_by bukan cuma angka skor
                                        $extra_note = '';
                                        if (!empty($wb) && !preg_match('/^(?:Score|Skor)?\s*-?\d+(?:\.\d+)?\s*(?:[-–—:]|\s-\s)\s*-?\d+(?:\.\d+)?$/iu', $wb) && strcasecmp($wb, 'Skor') !== 0 && strcasecmp($wb, '-') !== 0) {
                                            $extra_note = $wb;
                                        }
                                        ?>

                                        <?php if ($display_blue !== null && $display_red !== null): ?>
                                            <div class="badge-score-pill" title="Skor: <?= htmlspecialchars($display_blue) ?> (Biru) vs <?= htmlspecialchars($display_red) ?> (Merah)">
                                                <span style="color: #1d4ed8; font-weight: 800; font-size: 13.6px;"><?= htmlspecialchars($display_blue) ?></span>
                                                <span style="color: #94a3b8; font-weight: 700; margin: 0 4px; font-size: 10.9px;">-</span>
                                                <span style="color: #dc2626; font-weight: 800; font-size: 13.6px;"><?= htmlspecialchars($display_red) ?></span>
                                            </div>
                                            <?php if (!empty($extra_note)): ?>
                                                <div style="margin-top: 4px;">
                                                    <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 10px; font-weight: 700;">
                                                        <?= htmlspecialchars($extra_note) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        <?php elseif ($display_blue !== null && $display_red === null): ?>
                                            <div class="badge-score-pill" title="Skor: <?= htmlspecialchars($display_blue) ?>">
                                                <span style="color: #1d4ed8; font-weight: 800; font-size: 13.6px;"><?= htmlspecialchars($display_blue) ?></span>
                                            </div>
                                        <?php elseif (!empty($wb) && strcasecmp($wb, 'Skor') !== 0 && strcasecmp($wb, '-') !== 0): ?>
                                            <span class="badge-score-pill" style="font-size: 10.9px;">
                                                <?= htmlspecialchars($wb) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-score-pill" style="color: #94a3b8; font-size: 11.5px; border-style: dashed;">
                                                -
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Pemenang -->
                                    <td style="vertical-align: middle; padding: 12px;">
                                        <?php if (!empty($row['winner_name'])): ?>
                                            <div style="font-size: 13.6px; font-weight: 800; color: <?= $row['winner_side'] === 'BLUE' ? '#1d4ed8' : '#b91c1c' ?>; line-height: 1.3;">
                                                <i class="fa fa-trophy" style="color: #f59e0b; margin-right: 4px;"></i> <?= htmlspecialchars($row['winner_name']) ?>
                                            </div>
                                            <div style="color: #475569; font-size: 10.9px; font-weight: 600; margin-top: 3px;">
                                                <?= htmlspecialchars($row['winner_kontingen']) ?> 
                                                <span class="badge" style="background: <?= $row['winner_side'] === 'BLUE' ? '#2563eb' : '#dc2626' ?>; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 7px;">
                                                    <?= $row['winner_side'] ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 12.6px;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status Update Bagan -->
                                    <td class="text-center" style="vertical-align: middle;">
                                        <?php if (!empty($row['bracket_updated'])): ?>
                                            <span class="badge" style="background: #16a34a; color: white; padding: 7px 11px; font-size: 10.6px; font-weight: 700;" title="<?= htmlspecialchars($row['sync_message']) ?>">
                                                <i class="fa fa-check-circle"></i> Bagan Terupdate
                                            </span>
                                        <?php else: ?>
                                            <span class="badge" style="background: #f1f5f9; color: #64748b; padding: 7px 11px; font-size: 10.6px; font-weight: 700; border: 1px solid #cbd5e1;" title="<?= htmlspecialchars($row['sync_message']) ?>">
                                                <i class="fa fa-info-circle"></i> Rekap Medali
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['is_manual_medal'])): ?>
                                            <div style="margin-top: 4px;">
                                                <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10px; border: 1px solid #fde68a;" title="Medali dikunci manual">
                                                    <i class="fa fa-lock"></i> Edit Manual
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Aksi Edit Manual -->
                                    <?php
                                        $blue_medal_val = !empty($row['blue_gold']) ? 'GOLD' : (!empty($row['blue_silver']) ? 'SILVER' : (!empty($row['blue_bronze']) ? 'BRONZE' : 'NONE'));
                                        $red_medal_val  = !empty($row['red_gold']) ? 'GOLD' : (!empty($row['red_silver']) ? 'SILVER' : (!empty($row['red_bronze']) ? 'BRONZE' : 'NONE'));
                                    ?>
                                    <td class="text-center" style="vertical-align: middle;">
                                        <button type="button"
                                            class="btn btn-xs btn-warning btn-edit-rekap"
                                            style="font-weight: 700; padding: 5px 10px; border-radius: 6px;"
                                            title="Edit Kontingen, Pemenang &amp; Medali"
                                            data-id="<?= (int)$row['id'] ?>"
                                            data-partai="<?= htmlspecialchars((string)$row['competition_no'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-kategori="<?= htmlspecialchars(trim(($row['kategori'] ?? '') . ' ' . ($row['kelas'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                            data-babak="<?= htmlspecialchars((string)($row['match_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-blue-name="<?= htmlspecialchars((string)($row['blue_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-blue-kontingen="<?= htmlspecialchars((string)($row['blue_kontingen'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-red-name="<?= htmlspecialchars((string)($row['red_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-red-kontingen="<?= htmlspecialchars((string)($row['red_kontingen'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-winner-side="<?= htmlspecialchars((string)($row['winner_side'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-blue-medal="<?= $blue_medal_val ?>"
                                            data-red-medal="<?= $red_medal_val ?>"
                                            data-is-manual="<?= !empty($row['is_manual_medal']) ? '1' : '0' ?>">
                                            <i class="fa fa-pencil"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Modal Edit Rekap Partai (Kontingen, Pemenang, Medali) -->
<div class="modal fade" id="modalEditRekap" tabindex="-1" role="dialog" aria-labelledby="modalEditRekapLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog modal-lg" role="document">
        <form action="<?= site_url('rekap/update_rekap_skor_row') ?>" method="post" class="modal-content" style="border-radius: 14px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);">
            <input type="hidden" name="id" id="editRekapId">
            <input type="hidden" name="filter_jenjang" value="<?= htmlspecialchars((string)($jenjang_query_str ?? 'ALL'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="filter_jenis" value="<?= htmlspecialchars((string)($selected_jenis ?? 'ALL'), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #fff; padding: 18px 24px; border-bottom: none;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.9; text-shadow: none; font-size: 26px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalEditRekapLabel" style="font-weight: 800; margin: 0;">
                    <i class="fa fa-pencil-square-o"></i> Edit Rekap Partai <span id="editRekapPartaiBadge">#</span>
                </h4>
                <small id="editRekapMeta" style="color: rgba(255,255,255,0.9); display: block; margin-top: 4px;"></small>
            </div>

            <div class="modal-body" style="padding: 22px 24px; background: #f8fafc;">
                <div class="row">
                    <!-- Sudut Biru -->
                    <div class="col-md-6">
                        <div style="background: #fff; border: 1.5px solid #bfdbfe; border-radius: 10px; padding: 15px; margin-bottom: 15px;">
                            <div style="margin-bottom: 10px;">
                                <span class="badge-blue-corner" style="font-size: 9.2px; padding: 3px 8px;">SUDUT BIRU</span>
                            </div>
                            <div class="form-group">
                                <label style="font-weight: 700; font-size: 10.4px;">Nama Atlet (Biru)</label>
                                <input type="text" name="blue_name" id="editBlueName" class="form-control" placeholder="Nama atlet sudut biru" required>
                            </div>
                            <div class="form-group">
                                <label style="font-weight: 700; font-size: 10.4px;">Nama Kontingen (Biru)</label>
                                <input type="text" name="blue_kontingen" id="editBlueKontingen" class="form-control" placeholder="Nama kontingen sudut biru">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-weight: 700; font-size: 10.4px;">Medali Sudut Biru</label>
                                <select name="blue_medal" id="editBlueMedal" class="form-control">
                                    <option value="NONE">-- Tanpa Medali --</option>
                                    <option value="GOLD">🥇 Emas (Gold)</option>
                                    <option value="SILVER">🥈 Perak (Silver)</option>
                                    <option value="BRONZE">🥉 Perunggu (Bronze)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Sudut Merah -->
                    <div class="col-md-6" id="editRedColumn">
                        <div style="background: #fff; border: 1.5px solid #fecaca; border-radius: 10px; padding: 15px; margin-bottom: 15px;">
                            <div style="margin-bottom: 10px;">
                                <span class="badge-red-corner" style="font-size: 9.2px; padding: 3px 8px;">SUDUT MERAH</span>
                            </div>
                            <div class="form-group">
                                <label style="font-weight: 700; font-size: 10.4px;">Nama Atlet (Merah)</label>
                                <input type="text" name="red_name" id="editRedName" class="form-control" placeholder="Nama atlet sudut merah">
                            </div>
                            <div class="form-group">
                                <label style="font-weight: 700; font-size: 10.4px;">Nama Kontingen (Merah)</label>
                                <input type="text" name="red_kontingen" id="editRedKontingen" class="form-control" placeholder="Nama kontingen sudut merah">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label style="font-weight: 700; font-size: 10.4px;">Medali Sudut Merah</label>
                                <select name="red_medal" id="editRedMedal" class="form-control">
                                    <option value="NONE">-- Tanpa Medali --</option>
                                    <option value="GOLD">🥇 Emas (Gold)</option>
                                    <option value="SILVER">🥈 Perak (Silver)</option>
                                    <option value="BRONZE">🥉 Perunggu (Bronze)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pemenang & Opsi -->
                <div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 15px;">
                    <div class="form-group">
                        <label style="font-weight: 800; color: #0f172a;"><i class="fa fa-trophy text-warning"></i> Pemenang Pertandingan</label>
                        <select name="winner_side" id="editWinnerSide" class="form-control" style="font-weight: 700;">
                            <option value="">-- Belum Ada Pemenang --</option>
                            <option value="BLUE">Sudut Biru (BLUE)</option>
                            <option value="RED" id="editWinnerRedOption">Sudut Merah (RED)</option>
                        </select>
                    </div>

                    <div class="checkbox" style="margin-top: 10px;">
                        <label style="font-weight: 600; color: #334155;">
                            <input type="checkbox" name="is_manual_medal" id="editIsManualMedal" value="1" checked>
                            Kunci medali manual (jangan ditimpa hitung otomatis saat halaman dimuat)
                        </label>
                    </div>

                    <div class="checkbox" style="margin-top: 6px; margin-bottom: 0;">
                        <label style="font-weight: 600; color: #334155;">
                            <input type="checkbox" name="sync_kontingen_all" id="editSyncKontingenAll" value="1">
                            Samakan perubahan nama kontingen ini ke semua partai lain yang bernama sama
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-footer" style="padding: 14px 24px; background: #fff; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600;">Batal</button>
                <button type="submit" class="btn btn-warning" style="font-weight: 800;">
                    <i class="fa fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Live Sync Web Scoring (Jalur 3) -->
<div class="modal fade" id="modalLiveWeb" tabindex="-1" role="dialog" aria-labelledby="modalLiveWebLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);">
            <div class="modal-header" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; padding: 18px 24px;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="color: white; opacity: 0.85; font-size: 17.2px;"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalLiveWebLabel" style="font-weight: 800; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-wifi"></i> Live Sync Web Scoring Gelanggang (Jalur 3)
                </h4>
            </div>
            <div class="modal-body" style="padding: 20.1px;">
                <div class="alert alert-info" style="background: #eef2ff; border: 1px solid #c7d2fe; color: #3730a3; border-radius: 10px; font-size: 10.6px; margin-bottom: 20px;">
                    <i class="fa fa-info-circle"></i> <strong>Deteksi Otomatis Coretan (&lt;strike&gt;):</strong> Sistem membaca URL tabel rekap gelanggang secara real-time. Atlet yang memiliki <strong>coretan</strong> otomatis dianggap kalah, pemenang akan dimasukkan ke bagan pertandingan, dan klasemen medali otomatis terakumulasi.
                </div>

                <div class="form-group" style="margin-bottom: 14.4px;">
                    <label style="font-weight: 800; color: #1e293b; display: flex; justify-content: space-between; align-items: center;">
                        <span>Daftar URL Web Scoring Gelanggang:</span>
                        <small class="text-muted" style="font-weight: 400;">(Mendukung multi-gelanggang, 1 baris per URL)</small>
                    </label>
                    <textarea id="live_target_urls" class="form-control" rows="3" style="font-family: monospace; font-size: 10.4px; border-radius: 8px; border: 1.5px solid #cbd5e1; padding: 10px;" placeholder="http://localhost:8080/tanding_2027_1/LiveRekapSync&#10;http://localhost:8080/seni_2027_1/live_rekap_sync"><?= htmlspecialchars($saved_live_urls ?? '') ?></textarea>
                    <small class="text-muted" style="display: block; margin-top: 5px;">
                        Contoh URL Tanding: <code>http://localhost:8080/tanding_2027_1/LiveRekapSync</code> &bull; Contoh URL Seni/Jurus: <code>http://localhost:8080/seni_2027_1/live_rekap_sync</code>
                    </small>
                </div>

                <div class="row" style="margin-bottom: 14.4px;">
                    <div class="col-sm-7">
                        <div class="checkbox" style="margin: 0; padding-top: 5px;">
                            <label style="font-weight: 700; color: #1e293b;">
                                <input type="checkbox" id="live_update_bracket" value="1" checked>
                                <span style="color: #2563eb;">Sinkronisasi & Jalankan Bagan Pertandingan</span>
                            </label>
                            <p class="text-muted" style="font-size: 9.4px; margin: 2px 0 0 20px;">
                                Atlet pemenang otomatis dimajukan ke babak berikutnya di bagan aktif.
                            </p>
                        </div>
                    </div>
                    <div class="col-sm-5 text-right">
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 12px; display: inline-block;">
                            <label style="font-weight: 700; font-size: 9.8px; margin-right: 8px; margin-bottom: 0; color: #475569;">Interval:</label>
                            <select id="auto_sync_interval" class="form-control input-sm" style="display: inline-block; width: auto; height: 28px; padding: 2px 6px; border-radius: 6px;">
                                <option value="3000">3 Detik</option>
                                <option value="5000" selected>5 Detik</option>
                                <option value="10000">10 Detik</option>
                                <option value="15000">15 Detik</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Action Controls -->
                <div style="display: flex; gap: 10px; margin-bottom: 20px; align-items: center; flex-wrap: wrap;">
                    <button type="button" id="btnSyncNow" onclick="runLiveSyncOnce(false)" class="btn btn-primary" style="font-weight: 700; border-radius: 8px; padding: 10px 20px; background: #4f46e5; border-color: #4338ca;">
                        <i class="fa fa-refresh"></i> Tarik Data Sekarang (1x)
                    </button>
                    <button type="button" id="btnToggleAutoSync" onclick="toggleAutoSync()" class="btn btn-default" style="font-weight: 700; border-radius: 8px; padding: 10px 20px; border-color: #cbd5e1;">
                        <i class="fa fa-play text-success"></i> Mulai Auto-Sync Real-time
                    </button>
                    <span id="syncSpinner" style="display: none; align-items: center; gap: 8px; color: #4f46e5; font-weight: 600; font-size: 10.4px; margin-left: 10px;">
                        <i class="fa fa-circle-o-notch fa-spin"></i> Menghubungi web scoring...
                    </span>
                </div>

                <!-- Realtime Log Container -->
                <div style="background: #0f172a; border-radius: 10px; padding: 14px; color: #f8fafc; font-family: monospace; font-size: 9.8px; max-height: 240px; overflow-y: auto;" id="liveSyncLogContainer">
                    <div style="color: #94a3b8; margin-bottom: 6px;">
                        [LOG READY] Siap memonitor hasil scoring gelanggang. Klik "Tarik Data Sekarang" atau "Mulai Auto-Sync".
                    </div>
                    <div id="liveSyncLogEntries"></div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <span class="text-muted" style="font-size: 9.8px;" id="liveSyncLastUpdate">
                    Belum disinkronkan.
                </span>
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px; padding: 8px 18px;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Rekap Excel -->
<div class="modal fade" id="modalUpload" tabindex="-1" role="dialog" aria-labelledby="modalUploadLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog" role="document">
        <form action="<?= site_url('rekap/upload_rekap_skor') ?>" method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalUploadLabel" style="font-weight: 800; color: #0f172a;">
                    <i class="fa fa-upload text-primary"></i> Upload Rekapan Hasil Scoring (Excel)
                </h4>
            </div>
            <div class="modal-body" style="padding: 17.2px;">
                <div class="form-group" style="margin-bottom: 17.2px;">
                    <label style="font-weight: 700; color: #334155;">Pilih File Excel (.xlsx / .xls)</label>
                    <input type="file" name="files[]" class="form-control" accept=".xlsx, .xls" multiple required style="padding: 8px; height: auto; border-radius: 8px;">
                    <small class="text-muted" style="display: block; margin-top: 6px;">
                        <i class="fa fa-info-circle text-primary"></i> <strong>Multi-file didukung:</strong> Anda bisa memilih <strong>lebih dari 1 file sekaligus</strong> (tahan tombol <code>Ctrl</code> saat memilih file) atau mengupload secara <strong>bertahap</strong> di waktu berbeda (misal: per gelanggang / per sesi). Data baru akan otomatis diakumulasikan dan data lama tidak akan terhapus.
                    </small>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14.4px; margin-bottom: 17.2px;">
                    <label style="font-weight: 800; color: #0f172a; margin-bottom: 10px; display: block;">
                        Tindakan Pemrosesan:
                    </label>

                    <div class="checkbox" style="margin-top: 0; margin-bottom: 12px;">
                        <label style="font-weight: 600; color: #334155;">
                            <input type="checkbox" name="calc_medals" value="1" checked disabled>
                            <strong>Hitung & Simpan Perolehan Medali Kontingen</strong>
                            <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">Otomatis merekap medali Emas, Perak, Perunggu per Kontingen dan Kategori.</p>
                        </label>
                    </div>

                    <div class="checkbox" style="margin-top: 10px; margin-bottom: 0;">
                        <label style="font-weight: 600; color: #1d4ed8;">
                            <input type="checkbox" name="update_bracket" value="1" checked>
                            <strong>Sinkronisasi & Jalankan Bagan Pertandingan</strong>
                            <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">
                                Sistem akan mencocokkan nama atlet pemenang ke bagan aktif dan memajukan pemenang ke babak berikutnya. <em>(Nomor partai bagan vs jadwal berbeda tidak masalah).</em>
                            </p>
                        </label>
                    </div>
                </div>

                <div class="alert alert-info" style="font-size: 10.1px; border-radius: 8px; margin-bottom: 0;">
                    <i class="fa fa-info-circle"></i> <strong>Catatan:</strong> Jika Anda hanya ingin menghitung medali tanpa mempengaruhi jalannya bagan, cukup <strong>hilangkan centang</strong> pada opsi "Sinkronisasi & Jalankan Bagan".
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px;">Batal</button>
                <button type="submit" name="upload" class="btn btn-primary" style="font-weight: 700; border-radius: 8px; padding: 8px 20px;">
                    <i class="fa fa-check"></i> Proses Import
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Upload Rekap Seni Excel -->
<div class="modal fade" id="modalUploadSeni" tabindex="-1" role="dialog" aria-labelledby="modalUploadSeniLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog" role="document">
        <form action="<?= site_url('rekap/upload_rekap_seni') ?>" method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border-bottom: 1.5px solid #bae6fd;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalUploadSeniLabel" style="font-weight: 800; color: #0369a1;">
                    <i class="fa fa-file-excel-o text-info"></i> Upload Rekapan Hasil Scoring SENI / JURUS (Excel)
                </h4>
            </div>
            <div class="modal-body" style="padding: 17.2px;">
                <div class="alert alert-info" style="font-size: 10.1px; border-radius: 8px; margin-bottom: 14.4px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af;">
                    <i class="fa fa-info-circle"></i> <strong>Format Seni / Jurus:</strong> Menggunakan format rekapan Excel Seni (1 partai terdiri dari 2 baris: Sudut Biru & Sudut Merah). Sistem membaca skor juri, median, standar deviasi, total skor, dan tanda medali secara otomatis.
                </div>

                <div class="form-group" style="margin-bottom: 17.2px;">
                    <label style="font-weight: 700; color: #334155;">Pilih File Excel Rekap Seni (.xlsx / .xls)</label>
                    <input type="file" name="files[]" class="form-control" accept=".xlsx, .xls" multiple required style="padding: 8px; height: auto; border-radius: 8px;">
                    <small class="text-muted" style="display: block; margin-top: 6px;">
                        <i class="fa fa-info-circle text-info"></i> <strong>Multi-file didukung:</strong> Anda bisa memilih lebih dari 1 file sekaligus (misal Rekap Pool A, Pool B, dsb).
                    </small>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14.4px; margin-bottom: 17.2px;">
                    <label style="font-weight: 800; color: #0f172a; margin-bottom: 10px; display: block;">
                        Tindakan Pemrosesan:
                    </label>

                    <div class="checkbox" style="margin-top: 0; margin-bottom: 12px;">
                        <label style="font-weight: 600; color: #334155;">
                            <input type="checkbox" name="calc_medals" value="1" checked disabled>
                            <strong>Hitung & Simpan Perolehan Medali Kontingen (Seni)</strong>
                            <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">Otomatis merekap medali Emas, Perak, Perunggu dari kolom Medali / Babak Seni.</p>
                        </label>
                    </div>

                    <div class="checkbox" style="margin-top: 10px; margin-bottom: 0;">
                        <label style="font-weight: 600; color: #0284c7;">
                            <input type="checkbox" name="update_bracket" value="1" checked>
                            <strong>Sinkronisasi & Jalankan Bagan Pertandingan Seni</strong>
                            <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">
                                Sistem akan mencocokkan nama atlet/kontingen seni ke bagan kategori Jurus/Seni aktif dan memajukan pemenang babak berikutnya.
                            </p>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px;">Batal</button>
                <button type="submit" name="upload" class="btn btn-info" style="font-weight: 700; border-radius: 8px; padding: 8px 20px; background: #0284c7; border-color: #0369a1; color: white;">
                    <i class="fa fa-check"></i> Proses Import Rekap Seni
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kelola Kategori Manual / Custom -->
<div class="modal fade" id="modalManageCustomCategories" tabindex="-1" role="dialog" aria-labelledby="modalManageCustomLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%); border-bottom: 1.5px solid #99f6e4;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalManageCustomLabel" style="font-weight: 800; color: #0f766e;">
                    <i class="fa fa-tags"></i> Kelola Kategori Manual / Custom
                </h4>
            </div>
            <div class="modal-body" style="padding: 17.2px;">
                <form action="<?= site_url('rekap/save_custom_category') ?>" method="POST" id="formCustomCategory" style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                    <input type="hidden" name="id" id="customCatId" value="">
                    <div style="font-weight: 800; color: #0f172a; margin-bottom: 12px; font-size: 10.9px;">
                        <i class="fa fa-plus-circle text-success"></i> <span id="customCatFormTitle">Tambah Kategori Custom Baru</span>
                    </div>
                    <div class="row">
                        <div class="col-md-5 col-sm-12" style="margin-bottom: 10px;">
                            <label style="font-weight: 700; font-size: 9.8px; color: #334155;">Nama Kategori</label>
                            <input type="text" name="name" id="customCatName" class="form-control" placeholder="Misal: Solo Kreatif, Festival, Tradisi..." required style="border-radius: 8px; height: 38px;">
                        </div>
                        <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                            <label style="font-weight: 700; font-size: 9.8px; color: #334155;">Warna Badge</label>
                            <select name="color" id="customCatColor" class="form-control" style="border-radius: 8px; height: 38px;">
                                <option value="#0d9488">Teal (#0d9488)</option>
                                <option value="#4f46e5">Indigo (#4f46e5)</option>
                                <option value="#db2777">Pink (#db2777)</option>
                                <option value="#059669">Emerald (#059669)</option>
                                <option value="#ea580c">Orange (#ea580c)</option>
                                <option value="#e11d48">Rose (#e11d48)</option>
                                <option value="#0284c7">Sky Blue (#0284c7)</option>
                                <option value="#475569">Slate (#475569)</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                            <label style="font-weight: 700; font-size: 9.8px; color: #334155;">Ikon</label>
                            <select name="icon" id="customCatIcon" class="form-control" style="border-radius: 8px; height: 38px;">
                                <option value="fa-tag">Tag (fa-tag)</option>
                                <option value="fa-star">Bintang (fa-star)</option>
                                <option value="fa-certificate">Sertifikat (fa-certificate)</option>
                                <option value="fa-bolt">Petir (fa-bolt)</option>
                                <option value="fa-shield">Perisai (fa-shield)</option>
                                <option value="fa-fire">Api (fa-fire)</option>
                                <option value="fa-trophy">Piala (fa-trophy)</option>
                                <option value="fa-flag">Bendera (fa-flag)</option>
                            </select>
                        </div>
                    </div>
                    <div style="display: flex; gap: 8px; margin-top: 6px;">
                        <button type="submit" class="btn btn-success" style="font-weight: 700; border-radius: 8px; background: #0d9488; border-color: #0f766e;">
                            <i class="fa fa-save"></i> <span id="customCatSubmitLabel">Simpan Kategori</span>
                        </button>
                        <button type="button" id="btnCancelEditCustomCat" class="btn btn-default" onclick="resetCustomCategoryForm();" style="display: none; font-weight: 600; border-radius: 8px;">
                            Batal Edit
                        </button>
                    </div>
                </form>

                <div style="font-weight: 800; color: #0f172a; margin-bottom: 10px; font-size: 10.9px;">
                    Daftar Kategori Custom Aktif (<?= count($custom_categories ?? []) ?>)
                </div>
                <?php if (!empty($custom_categories)): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" style="margin-bottom: 0; font-size: 10.4px;">
                            <thead style="background: #f1f5f9;">
                                <tr>
                                    <th width="45" class="text-center">No</th>
                                    <th>Nama Kategori</th>
                                    <th width="110" class="text-center">Total Partai</th>
                                    <th width="250" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($custom_categories as $idx => $cc): ?>
                                    <?php
                                    $cc_code = strtoupper($cc['code']);
                                    $cc_cnt  = $jenis_counts[$cc_code] ?? 0;
                                    ?>
                                    <tr>
                                        <td class="text-center" style="vertical-align: middle; font-weight: 700;"><?= $idx + 1 ?></td>
                                        <td style="vertical-align: middle;">
                                            <span class="badge" style="background: <?= htmlspecialchars($cc['color'] ?? '#0d9488') ?>; color: #fff; padding: 5px 12px; border-radius: 14px; font-size: 10.1px; font-weight: 700;">
                                                <i class="fa <?= htmlspecialchars($cc['icon'] ?? 'fa-tag') ?>"></i> <?= htmlspecialchars($cc['name']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle; font-weight: 700; color: #334155;">
                                            <?= $cc_cnt ?> Partai
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <button type="button" class="btn btn-xs btn-info" onclick="openUploadCustomFor('<?= htmlspecialchars($cc_code) ?>');" title="Upload Excel untuk kategori ini" style="font-weight: 700; border-radius: 6px; padding: 4px 9px;">
                                                <i class="fa fa-upload"></i> Upload
                                            </button>
                                            <button type="button" class="btn btn-xs btn-warning" onclick="editCustomCategory(<?= (int)$cc['id'] ?>, '<?= htmlspecialchars(addslashes($cc['name'])) ?>', '<?= htmlspecialchars($cc['color'] ?? '#0d9488') ?>', '<?= htmlspecialchars($cc['icon'] ?? 'fa-tag') ?>');" style="font-weight: 700; border-radius: 6px; padding: 4px 9px;">
                                                <i class="fa fa-pencil"></i> Edit
                                            </button>
                                            <form action="<?= site_url('rekap/delete_custom_category') ?>" method="POST" style="display: inline;" onsubmit="return confirm('Hapus kategori \"<?= htmlspecialchars(addslashes($cc['name'])) ?>\"?\n\nData rekap scoring yang sudah diupload untuk kategori ini juga akan ikut dihapus.');">
                                                <input type="hidden" name="id" value="<?= (int)$cc['id'] ?>">
                                                <input type="hidden" name="delete_rekap" value="1">
                                                <button type="submit" class="btn btn-xs btn-danger" style="font-weight: 700; border-radius: 6px; padding: 4px 9px;">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin-bottom: 0; border-radius: 10px;">
                        <i class="fa fa-info-circle"></i> Belum ada kategori custom yang dibuat. Silakan tambah kategori di form atas (misal: <strong>Solo Kreatif</strong>, <strong>Festival</strong>, <strong>Tradisi</strong>, dll).
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Rekap Kategori Custom (Format Excel sama seperti Rekap Seni) -->
<div class="modal fade" id="modalUploadCustom" tabindex="-1" role="dialog" aria-labelledby="modalUploadCustomLabel" data-backdrop="static" data-keyboard="true">
    <div class="modal-dialog" role="document">
        <form action="<?= site_url('rekap/upload_rekap_custom') ?>" method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%); border-bottom: 1.5px solid #99f6e4;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalUploadCustomLabel" style="font-weight: 800; color: #0f766e;">
                    <i class="fa fa-file-excel-o"></i> Upload Rekap Kategori Custom (Excel)
                </h4>
            </div>
            <div class="modal-body" style="padding: 17.2px;">
                <div class="alert alert-info" style="font-size: 10.1px; border-radius: 8px; margin-bottom: 14.4px; background: #f0fdfa; border: 1px solid #99f6e4; color: #115e59;">
                    <i class="fa fa-info-circle"></i> <strong>Format Excel Sama Seperti Rekap Seni:</strong> Mendukung format 2 baris per partai (Sudut Biru &amp; Merah) maupun 1 baris per peserta (Single/Pool), beserta kolom Skor, Gold, Silver, Bronze.
                </div>

                <div class="form-group" style="margin-bottom: 14.4px;">
                    <label style="font-weight: 700; color: #334155;">Pilih Kategori Custom Tujuan</label>
                    <?php if (!empty($custom_categories)): ?>
                        <select name="custom_category_code" id="selectUploadCustomCategory" class="form-control" required style="border-radius: 8px; height: 42px; font-weight: 700;">
                            <?php foreach ($custom_categories as $cc): ?>
                                <?php $cc_code = strtoupper($cc['code']); ?>
                                <option value="<?= htmlspecialchars($cc_code) ?>" <?= (($selected_jenis ?? '') === $cc_code) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cc['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <div class="alert alert-warning" style="margin-bottom: 0; border-radius: 8px;">
                            Belum ada kategori custom. <a href="javascript:void(0)" onclick="$('#modalUploadCustom').modal('hide'); openManageCustomCategories();" style="font-weight: 800; text-decoration: underline;">Buat Kategori Custom Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($custom_categories)): ?>
                    <div class="form-group" style="margin-bottom: 17.2px;">
                        <label style="font-weight: 700; color: #334155;">Pilih File Excel Rekap (.xlsx / .xls)</label>
                        <input type="file" name="files[]" class="form-control" accept=".xlsx, .xls" multiple required style="padding: 8px; height: auto; border-radius: 8px;">
                        <small class="text-muted" style="display: block; margin-top: 6px;">
                            <i class="fa fa-info-circle text-info"></i> <strong>Multi-file didukung:</strong> Anda bisa memilih lebih dari 1 file sekaligus.
                        </small>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14.4px; margin-bottom: 5.8px;">
                        <label style="font-weight: 800; color: #0f172a; margin-bottom: 10px; display: block;">
                            Tindakan Pemrosesan:
                        </label>
                        <div class="checkbox" style="margin-top: 0; margin-bottom: 10px;">
                            <label style="font-weight: 600; color: #334155;">
                                <input type="checkbox" name="calc_medals" value="1" checked disabled>
                                <strong>Hitung &amp; Simpan Perolehan Medali Kontingen</strong>
                                <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">Otomatis merekap medali Emas, Perak, Perunggu dari kolom Medali / Babak.</p>
                            </label>
                        </div>
                        <div class="checkbox" style="margin-top: 10px; margin-bottom: 0;">
                            <label style="font-weight: 600; color: #0f766e;">
                                <input type="checkbox" name="update_bracket" value="1">
                                <strong>Sinkronisasi Bagan Pertandingan (Opsional)</strong>
                                <p class="text-muted" style="font-size: 9.8px; margin-bottom: 0;">Centang jika kategori ini juga memiliki bagan di Manajemen Bagan.</p>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px;">Batal</button>
                <?php if (!empty($custom_categories)): ?>
                    <button type="submit" name="upload" class="btn btn-success" style="font-weight: 700; border-radius: 8px; padding: 8px 20px; background: #0d9488; border-color: #0f766e; color: white;">
                        <i class="fa fa-check"></i> Proses Import Rekap Kategori
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Rekap Skor -->
<div class="modal fade" id="modalReset" tabindex="-1" role="dialog" aria-labelledby="modalResetLabel" aria-hidden="true">
    <div class="modal-dialog" role="document" style="max-width: 540px;">
        <form action="<?= site_url('rekap/reset_rekap_skor') ?>" method="POST" id="formResetRekap" class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);">
            <div class="modal-header" style="background: #fef2f2; border-bottom: 1px solid #fee2e2; border-top-left-radius: 14px; border-top-right-radius: 14px; padding: 18px 24px;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 17.2px; color: #991b1b;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalResetLabel" style="font-weight: 800; color: #991b1b; display: flex; align-items: center; gap: 10px;">
                    <i class="fa fa-trash"></i> Reset Data Rekap Scoring
                </h4>
            </div>
            <div class="modal-body" style="padding: 24px;">
                <div class="alert alert-warning" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 10px; font-size: 10.4px; margin-bottom: 20px;">
                    <i class="fa fa-info-circle"></i> Tindakan ini akan <strong>menghapus data hasil rekapan scoring dan perhitungan medali</strong>. Data bagan pertandingan tidak akan terhapus.
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="font-weight: 800; color: #1e293b; margin-bottom: 12px; display: block; font-size: 10.9px;">
                        Pilih Lingkup Reset:
                    </label>

                    <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; margin-bottom: 10px; cursor: pointer;" onclick="$('#scope_category').prop('checked', true); toggleResetScope();">
                        <div class="radio" style="margin: 0;">
                            <label style="font-weight: 700; color: #334155; cursor: pointer;">
                                <input type="radio" name="reset_scope" id="scope_category" value="CATEGORY" onchange="toggleResetScope()">
                                <span style="color: #2563eb;">Reset Per Kategori Tertentu</span>
                                <p class="text-muted" style="font-weight: 400; font-size: 9.8px; margin: 4px 0 0 0;">
                                    Hanya menghapus rekapan scoring & medali untuk 1 kategori yang dipilih.
                                </p>
                            </label>
                        </div>
                    </div>

                    <div id="selectCategoryWrapper" style="display: none; margin-bottom: 14px; padding: 14px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px;">
                        <label for="selectKategoriReset" style="font-weight: 700; color: #1e40af; margin-bottom: 8px; display: block;">
                            Pilih Kategori yang Ingin Dihapus:
                        </label>
                        <select name="kategori" id="selectKategoriReset" class="form-control" style="border-radius: 8px; height: 42px; font-weight: 600;">
                            <?php if (!empty($categories_count)): ?>
                                <?php foreach ($categories_count as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['kategori']) ?>" <?= $selected_kategori === $cat['kategori'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['kategori']) ?> (<?= $cat['total_partai'] ?> Partai)
                                    </option>
                                <?php endforeach; ?>
                            <?php elseif (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $selected_kategori === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">-- Belum ada data kategori --</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; cursor: pointer;" onclick="$('#scope_all').prop('checked', true); toggleResetScope();">
                        <div class="radio" style="margin: 0;">
                            <label style="font-weight: 700; color: #334155; cursor: pointer;">
                                <input type="radio" name="reset_scope" id="scope_all" value="ALL" checked onchange="toggleResetScope()">
                                <span style="color: #dc2626;">Reset SEMUA Kategori (Total: <?= number_format($stats['total_partai']) ?> Partai)</span>
                                <p class="text-muted" style="font-weight: 400; font-size: 9.8px; margin: 4px 0 0 0;">
                                    Menghapus seluruh rekapan scoring dan medali di semua kategori untuk event ini.
                                </p>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px; padding: 14px 24px;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px; padding: 8px 18px;">Batal</button>
                <button type="submit" class="btn btn-danger" style="font-weight: 700; border-radius: 8px; padding: 8px 22px; background: #dc2626; border-color: #dc2626;">
                    <i class="fa fa-trash"></i> Ya, Hapus Data Rekap
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail Perolehan Medali Kontingen -->
<div class="modal fade" id="modalDetailMedali" tabindex="-1" role="dialog" aria-labelledby="modalDetailMedaliLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 850px;">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-bottom: 1.5px solid #bfdbfe; border-top-left-radius: 14px; border-top-right-radius: 14px; padding: 18px 24px;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18.4px; color: #1e3a8a; opacity: 0.8;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding-right: 20px;">
                    <div>
                        <h4 class="modal-title" id="modalDetailMedaliLabel" style="font-weight: 800; color: #1e3a8a; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fa fa-shield text-primary"></i> <span id="detailKontingenName">-</span>
                        </h4>
                        <small style="color: #475569; font-weight: 600;">Rincian Lengkap Atlet & Medali yang Diperoleh</small>
                    </div>
                    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        <span class="badge" style="background:#fef3c7; color:#92400e; font-size:12px; font-weight:700; padding:5px 10px; border:1px solid #fde68a;">
                            🥇 <span id="detailGoldCount">0</span> Emas
                        </span>
                        <span class="badge" style="background:#f1f5f9; color:#475569; font-size:12px; font-weight:700; padding:5px 10px; border:1px solid #cbd5e1;">
                            🥈 <span id="detailSilverCount">0</span> Perak
                        </span>
                        <span class="badge" style="background:#ffedd5; color:#9a3412; font-size:12px; font-weight:700; padding:5px 10px; border:1px solid #fed7aa;">
                            🥉 <span id="detailBronzeCount">0</span> Perunggu
                        </span>
                        <span class="badge" style="background:#f5f3ff; color:#6b21a8; font-size:12px; font-weight:700; padding:5px 12px; border:1px solid #ddd6fe;">
                            🏅 Total: <span id="detailTotalCount">0</span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="modal-body" style="padding: 20px 24px;">
                <div style="margin-bottom: 16px; display: flex; gap: 10px; align-items: center; justify-content: space-between;">
                    <div style="position: relative; flex: 1;">
                        <i class="fa fa-search" style="position: absolute; left: 14px; top: 12px; color: #94a3b8;"></i>
                        <input type="text" id="searchAthlete" class="form-control" placeholder="Cari nama atlet, medali, atau kategori..." onkeyup="filterAthleteList()" style="padding-left: 36px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1;">
                    </div>
                    <div>
                        <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 13px; padding: 8px 12px; border-radius: 8px;">
                            Total: <strong id="detailAthletesCount">0</strong> Medalis
                        </span>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 420px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                    <table class="table table-hover table-striped" id="tableDetailMedali" style="margin: 0;">
                        <thead>
                            <tr style="background: #f8fafc; color: #475569; font-weight: 800; font-size: 9.8px; text-transform: uppercase;">
                                <th class="text-center" style="width: 50px;">No</th>
                                <th>Nama Atlet</th>
                                <th class="text-center" style="width: 140px;">Medali</th>
                                <th>Kategori & Kelas</th>
                                <th class="text-center" style="width: 140px;">Partai / Babak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Diisi via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px; padding: 12px 24px;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px; padding: 8px 20px;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Review Kemiripan Kontingen (Typo / Spasi) -->
<div class="modal fade" id="modalReviewSimilar" tabindex="-1" role="dialog" aria-labelledby="modalReviewSimilarLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 860px;">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-bottom: 1.5px solid #fde68a; border-top-left-radius: 14px; border-top-right-radius: 14px; padding: 18px 24px;">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 18.4px; color: #92400e;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalReviewSimilarLabel" style="font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 8px;">
                    <i class="fa fa-exclamation-triangle"></i> Indikator Kemiripan Kontingen (Review Typo / Spasi)
                </h4>
            </div>
            <div class="modal-body" style="padding: 24px;">
                <div class="alert alert-info" style="font-size: 10.4px; border-radius: 10px; margin-bottom: 20px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;">
                    <i class="fa fa-info-circle"></i> <strong>Panduan:</strong> Di bawah ini adalah daftar nama kontingen yang terdeteksi memiliki kemiripan nama sangat tinggi di rekapan ini. Anda dapat <strong>memeriksa kembali file Excel Anda</strong>, atau langsung <strong>menggabungkan datanya</strong> ke nama yang benar dengan satu klik tombol di bawah.
                </div>

                <?php if (!empty($similar_warnings)): ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($similar_warnings as $idx => $sw): ?>
                            <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                                    <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 12px; font-weight: 700; padding: 5px 10px; border: 1px solid #fde68a;">
                                        Kasus #<?= $idx + 1 ?> &bull; Kemiripan: <?= $sw['percent'] ?>%
                                    </span>
                                    <small style="color: #64748b; font-weight: 600;">
                                        <i class="fa fa-tag"></i> <?= htmlspecialchars($sw['reason']) ?>
                                    </small>
                                </div>

                                <div class="row" style="margin-bottom: 10px;">
                                    <!-- Kontingen 1 -->
                                    <div class="col-sm-6" style="margin-bottom: 10px;">
                                        <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; height: 100%; display: flex; flex-direction: column; justify-content: space-between;">
                                            <div>
                                                <div style="font-size: 8.6px; font-weight: 800; color: #64748b; text-transform: uppercase;">Kontingen A</div>
                                                <div style="font-size: 13.2px; font-weight: 800; color: #0f172a; margin: 4px 0;">
                                                    <i class="fa fa-shield text-primary"></i> <?= htmlspecialchars($sw['name1']) ?>
                                                </div>
                                                <div style="font-size: 10.1px; color: #475569; font-weight: 600; margin-bottom: 12px;">
                                                    Medali: <strong><?= $sw['gold1'] ?>E</strong> &bull; <strong><?= $sw['silver1'] ?>P</strong> &bull; <strong><?= $sw['bronze1'] ?>B</strong> (Total: <?= $sw['total1'] ?>)
                                                </div>
                                            </div>
                                            <form action="<?= site_url('rekap/merge_kontingen') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menggabungkan semua medali dari \'<?= htmlspecialchars(addslashes($sw['name2'])) ?>\' ke \'<?= htmlspecialchars(addslashes($sw['name1'])) ?>\'?');">
                                                <input type="hidden" name="from_kontingen" value="<?= htmlspecialchars($sw['name2']) ?>">
                                                <input type="hidden" name="to_kontingen" value="<?= htmlspecialchars($sw['name1']) ?>">
                                                <button type="submit" class="btn btn-sm btn-primary btn-block" style="font-weight: 700; border-radius: 6px; padding: 7px 12px;">
                                                    <i class="fa fa-compress"></i> Satukan ke "<?= htmlspecialchars($sw['name1']) ?>"
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Kontingen 2 -->
                                    <div class="col-sm-6" style="margin-bottom: 10px;">
                                        <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; height: 100%; display: flex; flex-direction: column; justify-content: space-between;">
                                            <div>
                                                <div style="font-size: 8.6px; font-weight: 800; color: #64748b; text-transform: uppercase;">Kontingen B</div>
                                                <div style="font-size: 13.2px; font-weight: 800; color: #0f172a; margin: 4px 0;">
                                                    <i class="fa fa-shield text-danger"></i> <?= htmlspecialchars($sw['name2']) ?>
                                                </div>
                                                <div style="font-size: 10.1px; color: #475569; font-weight: 600; margin-bottom: 12px;">
                                                    Medali: <strong><?= $sw['gold2'] ?>E</strong> &bull; <strong><?= $sw['silver2'] ?>P</strong> &bull; <strong><?= $sw['bronze2'] ?>B</strong> (Total: <?= $sw['total2'] ?>)
                                                </div>
                                            </div>
                                            <form action="<?= site_url('rekap/merge_kontingen') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menggabungkan semua medali dari \'<?= htmlspecialchars(addslashes($sw['name1'])) ?>\' ke \'<?= htmlspecialchars(addslashes($sw['name2'])) ?>\'?');">
                                                <input type="hidden" name="from_kontingen" value="<?= htmlspecialchars($sw['name1']) ?>">
                                                <input type="hidden" name="to_kontingen" value="<?= htmlspecialchars($sw['name2']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-block" style="font-weight: 700; border-radius: 6px; padding: 7px 12px;">
                                                    <i class="fa fa-compress"></i> Satukan ke "<?= htmlspecialchars($sw['name2']) ?>"
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center" style="padding: 28.8px; color: #16a34a;">
                        <i class="fa fa-check-circle fa-3x" style="margin-bottom: 12px;"></i>
                        <h4 style="font-weight: 700;">Tidak Terdeteksi Kontingen yang Mirip</h4>
                        <p class="text-muted">Semua nama kontingen pada data rekapan saat ini memiliki ejaan yang unik dan berbeda.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px; padding: 12px 24px;">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal" style="font-weight: 600; border-radius: 8px; padding: 8px 20px;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.contingentMedalData = <?= json_encode($medal_tally) ?>;

    // Helper Checklist Custom Jenjang
    function toggleCustomJenjangBox() {
        $('#customJenjangBox').slideToggle(200);
    }

    function onJenjangCheckboxChange(el) {
        var $card = $(el).closest('label');
        if (el.checked) {
            $card.css({
                'background': '#eff6ff',
                'border-color': '#3b82f6',
                'color': '#1d4ed8'
            });
            $card.find('.badge').css({
                'background': '#2563eb',
                'color': '#ffffff'
            });
        } else {
            $card.css({
                'background': '#ffffff',
                'border-color': '#e2e8f0',
                'color': '#334155'
            });
            $card.find('.badge').css({
                'background': '#cbd5e1',
                'color': '#334155'
            });
        }
        updateCustomJenjangCount();
    }

    function updateCustomJenjangCount() {
        var total = $('#formCustomJenjang input[type="checkbox"]:checked').length;
        $('#customJenjangSelectedCount').text(total);
    }

    function checkAllJenjang(status) {
        $('#formCustomJenjang input[type="checkbox"]').each(function() {
            this.checked = status;
            onJenjangCheckboxChange(this);
        });
    }

    $(document).ready(function() {
        $('#formCustomJenjang').on('submit', function(e) {
            var checkedCount = $(this).find('input[type="checkbox"]:checked').length;
            if (checkedCount === 0) {
                if (!confirm('Tidak ada jenjang yang dicentang. Tampilkan rekapan semua jenjang (Overall)?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    });

    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function showContingentDetail(kontingenName) {
        var data = window.contingentMedalData || [];
        var tallyItem = null;
        for (var i = 0; i < data.length; i++) {
            if (data[i].kontingen === kontingenName) {
                tallyItem = data[i];
                break;
            }
        }

        if (!tallyItem) {
            alert('Data kontingen ' + kontingenName + ' tidak ditemukan.');
            return;
        }

        $('#detailKontingenName').text(tallyItem.kontingen);
        $('#detailGoldCount').text(tallyItem.gold);
        $('#detailSilverCount').text(tallyItem.silver);
        $('#detailBronzeCount').text(tallyItem.bronze);
        $('#detailTotalCount').text(tallyItem.total);
        $('#detailAthletesCount').text(tallyItem.athletes ? tallyItem.athletes.length : 0);

        var tbody = $('#tableDetailMedali tbody');
        tbody.empty();

        if (!tallyItem.athletes || tallyItem.athletes.length === 0) {
            tbody.append('<tr><td colspan="5" class="text-center text-muted" style="padding: 28.8px;"><i class="fa fa-info-circle fa-2x" style="opacity: 0.3; margin-bottom: 8px;"></i><br>Belum ada rincian atlet peraih medali untuk kontingen ini.</td></tr>');
        } else {
            tallyItem.athletes.forEach(function(ath, idx) {
                var medalBadge = '';
                if (ath.medal === 'GOLD') {
                    medalBadge = '<span class="badge" style="background:#fef3c7; color:#92400e; font-size:12px; font-weight:700; padding:5px 12px; border:1px solid #fde68a; border-radius:20px;">🥇 Emas</span>';
                } else if (ath.medal === 'SILVER') {
                    medalBadge = '<span class="badge" style="background:#f1f5f9; color:#475569; font-size:12px; font-weight:700; padding:5px 12px; border:1px solid #cbd5e1; border-radius:20px;">🥈 Perak</span>';
                } else if (ath.medal === 'BRONZE') {
                    medalBadge = '<span class="badge" style="background:#ffedd5; color:#9a3412; font-size:12px; font-weight:700; padding:5px 12px; border:1px solid #fed7aa; border-radius:20px;">🥉 Perunggu</span>';
                } else {
                    medalBadge = '<span class="badge" style="background:#f1f5f9; color:#64748b;">-</span>';
                }

                var jLabel = ath.jenjang_label || ath.jenjang || 'Umum';
                var pLabel = (ath.jenis === 'JURUS') ? '🥋 Jurus' : ((ath.jenis === 'TANDING') ? '🥊 Tanding' : (ath.jenis_label || ath.jenis || 'Custom'));
                var kLabel = ath.kelas_label || (ath.kelas ? 'Kelas ' + ath.kelas : '-');
                var gLabel = ath.gender_label || ath.gender || '';

                var katHtml = '<div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:3px;">' +
                    '<span class="badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10px; font-weight:700; padding:2px 6px;">' + escapeHtml(jLabel) + '</span>' +
                    '<span class="badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:10px; font-weight:700; padding:2px 6px;">' + escapeHtml(pLabel) + '</span>' +
                    '</div>' +
                    '<strong style="color: #0f172a; font-size:10.9px;">' + escapeHtml(kLabel) + '</strong>' +
                    (gLabel ? ' <span style="color:#64748b; font-size:9.8px;">(' + escapeHtml(gLabel) + ')</span>' : '');

                var partaiInfo = '';
                if (ath.comp_no && ath.comp_no !== '-') partaiInfo += '<strong>#' + ath.comp_no + '</strong> ';
                if (ath.match_type && ath.match_type !== '-') partaiInfo += '<span class="badge" style="background:#e2e8f0; color:#334155; font-size:11px;">' + escapeHtml(ath.match_type) + '</span>';
                if (!partaiInfo) partaiInfo = '<span class="text-muted">-</span>';

                var tr = $('<tr></tr>');
                tr.append('<td class="text-center" style="vertical-align: middle; font-weight: 700; color: #64748b;">' + (idx + 1) + '</td>');
                tr.append('<td style="vertical-align: middle;"><strong style="font-size: 11.5px; color: #0f172a;"><i class="fa fa-user" style="color: #64748b; margin-right: 6px;"></i>' + escapeHtml(ath.name) + '</strong></td>');
                tr.append('<td class="text-center" style="vertical-align: middle;">' + medalBadge + '</td>');
                tr.append('<td style="vertical-align: middle;">' + katHtml + '</td>');
                tr.append('<td class="text-center" style="vertical-align: middle;">' + partaiInfo + '</td>');

                tbody.append(tr);
            });
        }

        $('#searchAthlete').val('');
        $('#modalDetailMedali').modal('show');
    }

    function filterAthleteList() {
        var val = ($('#searchAthlete').val() || '').toLowerCase();
        $('#tableDetailMedali tbody tr').each(function() {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(val) > -1);
        });
    }

    function toggleResetScope() {
        if ($('#scope_category').is(':checked')) {
            $('#selectCategoryWrapper').slideDown(150);
        } else {
            $('#selectCategoryWrapper').slideUp(150);
        }
    }

    function openResetModal(targetKategori) {
        if (targetKategori && targetKategori !== 'ALL') {
            $('#scope_category').prop('checked', true);
            $('#selectKategoriReset').val(targetKategori);
            $('#selectCategoryWrapper').show();
        } else {
            $('#scope_all').prop('checked', true);
            $('#selectCategoryWrapper').hide();
        }
        $('#modalReset').modal('show');
    }

    /* ========================================================
     * JALUR 3: SINKRONISASI REAL-TIME WEB SCORING GELANGGANG
     * ======================================================== */
    var autoSyncTimer = null;
    var isAutoSyncActive = false;
    var hasNewUpdates = false;

    function openLiveWebModal() {
        if (!$('#live_target_urls').val() || $('#live_target_urls').val().trim() === '') {
            $.ajax({
                url: '<?= site_url("rekap/get_live_web_config") ?>',
                type: 'GET',
                dataType: 'json',
                success: function(resp) {
                    if (resp && resp.urls) {
                        $('#live_target_urls').val(resp.urls);
                    }
                }
            });
        }
        $('#modalLiveWeb').modal('show');
    }

    function runLiveSyncOnce(silent) {
        var urls = $('#live_target_urls').val();
        var updateBracket = $('#live_update_bracket').is(':checked') ? 1 : 0;

        if (!urls || urls.trim() === '') {
            if (!silent) alert('Silakan masukkan minimal 1 URL web scoring gelanggang.');
            return;
        }

        if (!silent) {
            $('#syncSpinner').css('display', 'inline-flex');
            $('#btnSyncNow').prop('disabled', true);
        }

        $.ajax({
            url: '<?= site_url("rekap/sync_live_web") ?>',
            type: 'POST',
            data: {
                event_id: '<?= $event_id ?>',
                target_urls: urls,
                update_bracket: updateBracket,
                is_ajax: 1
            },
            dataType: 'json',
            success: function(resp) {
                $('#syncSpinner').hide();
                $('#btnSyncNow').prop('disabled', false);

                var now = new Date();
                var timeStr = now.toLocaleTimeString();
                $('#liveSyncLastUpdate').html('Terakhir sinkron: <strong>' + timeStr + '</strong>');

                var logHtml = '<div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed #334155;">';
                if (resp.success) {
                    logHtml += '<span style="color: #10b981;">[' + timeStr + '] ✓ ' + resp.message + '</span><br>';
                    if (resp.results && resp.results.length > 0) {
                        resp.results.forEach(function(r) {
                            var winnerBadge = r.winner_side 
                                ? '<strong style="color:' + (r.winner_side === 'RED' ? '#f87171' : '#60a5fa') + '">[' + r.winner_side + ' ' + (r.winner_name || '') + ']</strong>' 
                                : '<span style="color:#94a3b8">[SEDANG TANDING]</span>';
                            logHtml += '<span style="color: #cbd5e1;">&nbsp;&nbsp;• Partai ' + (r.comp_no || '-') + ' (' + (r.kelas || '-') + '): ' + winnerBadge + ' | ' + (r.win_by || '-') + ' &rarr; <span style="color: #38bdf8;">' + (r.bracket_sync || '') + '</span></span><br>';
                        });
                    }
                } else {
                    logHtml += '<span style="color: #ef4444;">[' + timeStr + '] ✗ ' + (resp.message || 'Gagal sinkron') + '</span><br>';
                }
                if (resp.errors && resp.errors.length > 0) {
                    resp.errors.forEach(function(err) {
                        logHtml += '<span style="color: #f59e0b;">&nbsp;&nbsp;! ' + err + '</span><br>';
                    });
                }
                logHtml += '</div>';

                $('#liveSyncLogEntries').prepend(logHtml);

                if (resp.success && (resp.total_imported > 0 || resp.bracket_updated_count > 0)) {
                    hasNewUpdates = true;
                    $('#liveSyncStatusBadge').text((isAutoSyncActive ? 'SYNCED ' : 'TERUPDATE ') + timeStr);

                    // Jika Auto-Sync aktif dan modal tidak sedang dibuka, otomatis refresh berkala saat ada data baru
                    if (isAutoSyncActive && !$('#modalLiveWeb').hasClass('in')) {
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    }
                }

                // Jika manual sync 1x dari tombol "Tarik Data Sekarang", reload setelah 1.2 detik agar tabel rekap langsung tampil
                if (!silent && resp.success) {
                    setTimeout(function() {
                        location.reload();
                    }, 1200);
                }
            },
            error: function(xhr, status, error) {
                $('#syncSpinner').hide();
                $('#btnSyncNow').prop('disabled', false);
                var now = new Date();
                var timeStr = now.toLocaleTimeString();
                $('#liveSyncLogEntries').prepend('<div style="color: #ef4444; margin-top: 6px;">[' + timeStr + '] Kesalahan jaringan: ' + (error || 'Server tidak dapat dihubungi') + '</div>');
            }
        });
    }

    function toggleAutoSync() {
        if (isAutoSyncActive) {
            stopAutoSync();
        } else {
            var intervalMs = parseInt($('#auto_sync_interval').val()) || 5000;
            startAutoSync(intervalMs);
        }
    }

    function startAutoSync(intervalMs) {
        if (autoSyncTimer) clearInterval(autoSyncTimer);
        isAutoSyncActive = true;
        localStorage.setItem('drowing_auto_sync_active', '1');
        localStorage.setItem('drowing_auto_sync_interval', intervalMs);
        $('#btnToggleAutoSync').removeClass('btn-default').addClass('btn-danger').html('<i class="fa fa-stop"></i> Hentikan Auto-Sync');
        $('#liveSyncStatusBadge').css('background', '#10b981').text('AUTO-SYNC ON (' + (intervalMs/1000) + 's)').show();

        runLiveSyncOnce(true);
        autoSyncTimer = setInterval(function() {
            runLiveSyncOnce(true);
        }, intervalMs);
    }

    function stopAutoSync() {
        if (autoSyncTimer) clearInterval(autoSyncTimer);
        autoSyncTimer = null;
        isAutoSyncActive = false;
        localStorage.removeItem('drowing_auto_sync_active');
        $('#btnToggleAutoSync').removeClass('btn-danger').addClass('btn-default').html('<i class="fa fa-play text-success"></i> Mulai Auto-Sync Real-time');
        $('#liveSyncStatusBadge').css('background', '#6366f1').text('OFF');
    }

    $(document).ready(function() {
        // Cek apakah Auto-Sync sebelumnya aktif
        var savedAutoSync = localStorage.getItem('drowing_auto_sync_active');
        var savedInterval = localStorage.getItem('drowing_auto_sync_interval') || '5000';
        if (savedInterval) {
            $('#auto_sync_interval').val(savedInterval);
        }
        if (savedAutoSync === '1') {
            startAutoSync(parseInt(savedInterval));
        }

        // Pindahkan modal ke dalam <body> agar terbebas dari overflow/stacking context layout
        $('#modalLiveWeb').appendTo('body');
        $('#modalUpload').appendTo('body');
        $('#modalUploadSeni').appendTo('body');
        $('#modalManageCustomCategories').appendTo('body');
        $('#modalUploadCustom').appendTo('body');
        $('#modalReset').appendTo('body');

        // Reload halaman saat modal live sync ditutup jika ada data baru yang masuk
        $('#modalLiveWeb').on('hidden.bs.modal', function() {
            if (hasNewUpdates) {
                location.reload();
            }
        });
        $('#modalDetailMedali').appendTo('body');
        $('#modalReviewSimilar').appendTo('body');
        $('#modalEditRekap').appendTo('body');

        $(document).on('click', '.btn-edit-rekap', function() {
            var btn = $(this);
            var redName = btn.attr('data-red-name') || '';
            var babak = btn.attr('data-babak') || '';

            $('#editRekapId').val(btn.attr('data-id'));
            $('#editRekapPartaiBadge').text('#' + (btn.attr('data-partai') || ''));
            $('#editRekapMeta').text((btn.attr('data-kategori') || '-') + (babak ? ' • Babak: ' + babak : ''));

            $('#editBlueName').val(btn.attr('data-blue-name') || '');
            $('#editBlueKontingen').val(btn.attr('data-blue-kontingen') || '');
            $('#editBlueMedal').val(btn.attr('data-blue-medal') || 'NONE');

            if (redName !== '') {
                $('#editRedColumn').show();
                $('#editWinnerRedOption').show().prop('disabled', false);
                $('#editRedName').val(redName);
                $('#editRedKontingen').val(btn.attr('data-red-kontingen') || '');
                $('#editRedMedal').val(btn.attr('data-red-medal') || 'NONE');
            } else {
                $('#editRedColumn').hide();
                $('#editWinnerRedOption').hide().prop('disabled', true);
                $('#editRedName').val('');
                $('#editRedKontingen').val('');
                $('#editRedMedal').val('NONE');
            }

            $('#editWinnerSide').val(btn.attr('data-winner-side') || '').data('babak', babak).data('has-red', redName !== '');
            $('#editIsManualMedal').prop('checked', true);
            $('#editSyncKontingenAll').prop('checked', false);

            $('#modalEditRekap').modal('show');
        });

        $('#editWinnerSide').on('change', function() {
            var side = $(this).val();
            var babak = ($(this).data('babak') || '').toUpperCase();
            var hasRed = !!$(this).data('has-red');
            if (!hasRed || !side) return;

            if (babak.indexOf('FINAL') !== -1 && babak.indexOf('SEMI') === -1) {
                $('#editBlueMedal').val(side === 'BLUE' ? 'GOLD' : 'SILVER');
                $('#editRedMedal').val(side === 'RED' ? 'GOLD' : 'SILVER');
            } else if (babak.indexOf('SEMI') !== -1) {
                $('#editBlueMedal').val(side === 'RED' ? 'BRONZE' : 'NONE');
                $('#editRedMedal').val(side === 'BLUE' ? 'BRONZE' : 'NONE');
            } else if (babak.indexOf('JUARA 3') !== -1 || babak.indexOf('JUARA III') !== -1 || babak.indexOf('BRONZE') !== -1) {
                $('#editBlueMedal').val(side === 'BLUE' ? 'BRONZE' : 'NONE');
                $('#editRedMedal').val(side === 'RED' ? 'BRONZE' : 'NONE');
            }
        });

        $('#formResetRekap').on('submit', function(e) {
            var isCat = $('#scope_category').is(':checked');
            var catName = $('#selectKategoriReset').val();
            var msg = isCat
                ? 'Apakah Anda yakin ingin MENGHAPUS data rekap scoring untuk kategori "' + catName + '"?'
                : 'Apakah Anda yakin ingin MENGHAPUS SEMUA data rekap scoring dari semua kategori?';
            if (!confirm(msg)) {
                e.preventDefault();
                return false;
            }
        });

        if ($.fn.DataTable) {
            $('#tableMedali').DataTable({
                "pageLength": 25,
                "ordering": false,
                "language": {
                    "search": "Cari Kontingen:",
                    "lengthMenu": "Tampilkan _MENU_ baris",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ kontingen",
                    "paginate": {
                        "previous": "Sebelumnya",
                        "next": "Berikutnya"
                    }
                }
            });

            var dtPartai = $('#tablePartai').DataTable({
                "pageLength": 50,
                "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "Semua"]],
                "order": [[1, "asc"]],
                "language": {
                    "search": "Cari Partai / Atlet / Kontingen:",
                    "lengthMenu": "Tampilkan _MENU_ partai",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ partai",
                    "paginate": {
                        "previous": "Sebelumnya",
                        "next": "Berikutnya"
                    }
                }
            });

            function syncPartaiExportSort() {
                var ord = dtPartai.order();
                var sortParam = 'partai_asc';
                if (ord && ord.length > 0) {
                    var colIdx = ord[0][0];
                    var dir = ord[0][1];
                    if (colIdx === 1) {
                        sortParam = (dir === 'desc') ? 'partai_desc' : 'partai_asc';
                    } else if (colIdx === 2) {
                        sortParam = 'kelas';
                    }
                }
                $('#btnExportPartaiExcel, #btnExportPartaiPdf').each(function() {
                    var base = $(this).attr('data-base-url');
                    if (base) {
                        $(this).attr('href', base + '&sort=' + encodeURIComponent(sortParam));
                    }
                });
            }
            dtPartai.on('order.dt', syncPartaiExportSort);
            syncPartaiExportSort();
        }
    });

    function openManageCustomCategories() {
        resetCustomCategoryForm();
        $('#modalManageCustomCategories').modal('show');
    }

    function editCustomCategory(id, name, color, icon) {
        $('#customCatId').val(id);
        $('#customCatName').val(name).focus();
        $('#customCatColor').val(color || '#0d9488');
        $('#customCatIcon').val(icon || 'fa-tag');
        $('#customCatFormTitle').text('Edit Kategori Custom: ' + name);
        $('#customCatSubmitLabel').text('Update Kategori');
        $('#btnCancelEditCustomCat').show();
    }

    function resetCustomCategoryForm() {
        $('#customCatId').val('');
        $('#customCatName').val('');
        $('#customCatColor').val('#0d9488');
        $('#customCatIcon').val('fa-tag');
        $('#customCatFormTitle').text('Tambah Kategori Custom Baru');
        $('#customCatSubmitLabel').text('Simpan Kategori');
        $('#btnCancelEditCustomCat').hide();
    }

    function openUploadCustomModal() {
        var hasCustom = <?= !empty($custom_categories) ? 'true' : 'false' ?>;
        if (!hasCustom) {
            openManageCustomCategories();
            return;
        }
        $('#modalUploadCustom').modal('show');
    }

    function openUploadCustomFor(code) {
        $('#modalManageCustomCategories').modal('hide');
        $('#selectUploadCustomCategory').val(code);
        setTimeout(function() {
            $('#modalUploadCustom').modal('show');
        }, 250);
    }

    function syncAllScoringBracket() {
        if (confirm("Jalankan Rekonsiliasi Menyeluruh 3 Jalur Kemenangan?\n\nSemua partai dari Upload Excel, Sync Web, dan Bagan Manual akan diselaraskan dua arah secara otomatis sehingga tidak ada selisih jumlah partai dan perolehan medali.")) {
            $('#loader, #loadingOverlay').fadeIn();
            $.ajax({
                url: '<?= site_url('rekap/sync_all_scoring_bracket') ?>',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    $('#loader, #loadingOverlay').fadeOut();
                    if (res.success) {
                        alert(res.message || 'Sinkronisasi 3 jalur berhasil diselaraskan!');
                        location.reload();
                    } else {
                        alert('Gagal sinkronisasi: ' + (res.message || 'Terjadi kesalahan'));
                    }
                },
                error: function(xhr, status, error) {
                    $('#loader, #loadingOverlay').fadeOut();
                    alert('Error menghubungi server: ' + error);
                }
            });
        }
    }
</script>
