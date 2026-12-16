<?php
defined('BASEPATH') or exit('No direct script access allowed');
date_default_timezone_set('Asia/Jakarta');

$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$waktu_cetak = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y, H:i') . ' WIB';
$tanggal_ttd = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

// Pengaturan Cetak, TTD & Stamp dari Event
$stamp_text = !empty($event['stamp_text']) ? $event['stamp_text'] : 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
$stamp_pos  = !empty($event['stamp_position']) ? $event['stamp_position'] : 'center';
$stamp_size = !empty($event['stamp_size']) ? $event['stamp_size'] : '8pt';
$stamp_show = !isset($event['stamp_show']) || $event['stamp_show'] == 1;

$ttd_show       = !isset($event['ttd_show']) || $event['ttd_show'] == 1;
$ttd_left_show  = !isset($event['ttd_left_show']) || $event['ttd_left_show'] == 1;
$ttd_right_show = !isset($event['ttd_right_show']) || $event['ttd_right_show'] == 1;
$ttd_left_header = !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,';
$ttd_left_title  = !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana';
$ttd_left_name   = !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( .................................................... )';

$ttd_right_date_prefix = !empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ';
$ttd_right_title       = !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)';
$ttd_right_name        = !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( .................................................... )';

// Helper fungsi untuk me-resolve gambar logo ke Base64 Data URI
$get_logo_data = function($fld_name) use ($event) {
    if (empty($event[$fld_name])) return null;
    $val = $event[$fld_name];
    $paths = [
        FCPATH . ltrim($val, '/'),
        FCPATH . 'assets/img/logos/' . $val,
        FCPATH . 'assets/img/' . $val,
        FCPATH . 'uploads/' . $val,
        FCPATH . 'uploads/logos/' . $val
    ];
    foreach ($paths as $p) {
        if (file_exists($p) && is_file($p)) {
            $type = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $data = @file_get_contents($p);
            if ($data !== false && strlen($data) > 0) {
                return 'data:image/' . ($type === 'svg' ? 'svg+xml' : $type) . ';base64,' . base64_encode($data);
            }
        }
    }
    if (file_exists(FCPATH . 'assets/img/logos/' . $val)) {
        return base_url('assets/img/logos/' . $val);
    }
    return null;
};

// Logo Kiri
$left_logos = [];
$l1 = $get_logo_data('logo_left');
if ($l1) $left_logos[] = $l1;
$l2 = $get_logo_data('logo_left_2');
if ($l2) $left_logos[] = $l2;
if (empty($left_logos)) {
    if (file_exists(FCPATH . 'assets/img/logo.png')) {
        $data = @file_get_contents(FCPATH . 'assets/img/logo.png');
        if ($data) $left_logos[] = 'data:image/png;base64,' . base64_encode($data);
    }
}

// Logo Kanan
$right_logos = [];
$r1 = $get_logo_data('logo_right');
if ($r1) $right_logos[] = $r1;
$r2 = $get_logo_data('logo_right_2');
if ($r2) $right_logos[] = $r2;
if (empty($right_logos)) {
    if (file_exists(FCPATH . 'assets/img/logo2.png')) {
        $data = @file_get_contents(FCPATH . 'assets/img/logo2.png');
        if ($data) $right_logos[] = 'data:image/png;base64,' . base64_encode($data);
    } elseif (file_exists(FCPATH . 'assets/img/logo.png')) {
        $data = @file_get_contents(FCPATH . 'assets/img/logo.png');
        if ($data) $right_logos[] = 'data:image/png;base64,' . base64_encode($data);
    }
}

// Watermark Gambar Latar Belakang PDF
$bg_image    = !empty($event['bg_image']) ? $event['bg_image'] : null;
$bg_opacity  = isset($event['bg_opacity']) && $event['bg_opacity'] !== '' ? $event['bg_opacity'] : '0.12';
$bg_size     = !empty($event['bg_size']) ? $event['bg_size'] : 'contain';
$bg_position = !empty($event['bg_position']) ? $event['bg_position'] : 'center';
$bg_show     = !isset($event['bg_show']) || $event['bg_show'] == 1;

$bg_img_data = $get_logo_data('bg_image');

$bg_size_style = 'max-height: 80%; max-width: 80%; object-fit: contain;';
if ($bg_size === 'cover') {
    $bg_size_style = 'width: 100%; height: 100%; object-fit: cover;';
} elseif ($bg_size === '300px') {
    $bg_size_style = 'width: 300px; height: auto; object-fit: contain;';
} elseif ($bg_size === '450px') {
    $bg_size_style = 'width: 450px; height: auto; object-fit: contain;';
} elseif ($bg_size === '600px') {
    $bg_size_style = 'width: 600px; height: auto; object-fit: contain;';
}

$bg_pos_style = 'align-items: center; justify-content: center;';
if ($bg_position === 'top') {
    $bg_pos_style = 'align-items: flex-start; justify-content: center; padding-top: 80px;';
} elseif ($bg_position === 'bottom') {
    $bg_pos_style = 'align-items: flex-end; justify-content: center; padding-bottom: 80px;';
}

$clean_event_name = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
$clean_event_name = preg_replace('/_+/', '_', trim($clean_event_name, '_'));

if (!empty($is_single)) {
    $clean_cls = !empty($target_class['class_label']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($target_class['class_label'])) : 'Kelas';
    $clean_cls = preg_replace('/_+/', '_', trim($clean_cls, '_'));
    $doc_title = 'Daftar Juara - ' . ($target_class['class_label'] ?? 'Kelas');
    $pdf_download_name = 'Daftar_Juara_' . $clean_cls . '.pdf';
} else {
    $v_name = (isset($versi) && $versi === 'pemasalan') ? 'Pemasalan' : 'Prestasi';
    $kat_title = (!empty($selected_kategori) && $selected_kategori !== 'ALL') ? $selected_kategori . ' - ' : '';
    $kat_file = (!empty($selected_kategori) && $selected_kategori !== 'ALL') ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($selected_kategori)) . '_' : '';
    $doc_title = 'Daftar Juara ' . $v_name . ' - ' . $kat_title . ($event['title'] ?? 'Turnamen');
    $pdf_download_name = 'Daftar_Juara_' . $v_name . '_' . $kat_file . $clean_event_name . '.pdf';
    $pdf_download_name = preg_replace('/_+/', '_', $pdf_download_name);
}
?>
<?php
$default_orient = !empty($is_single) ? 'portrait' : 'landscape';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($doc_title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: 'Segoe UI', Arial, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 20px 0;
            font-size: 9.5pt;
        }

        /* Toolbar Aksi Atas */
        .no-print {
            max-width: <?= !empty($is_single) ? '800px' : '1100px' ?>;
            margin: 0 auto 16px auto;
            background: #1e293b;
            color: #fff;
            padding: 12px 20px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.15);
            transition: max-width 0.25s ease;
        }

        /* Tombol Pilihan Orientasi Kertas */
        .orientation-group {
            display: inline-flex;
            align-items: center;
            background: #0f172a;
            border: 1px solid #475569;
            border-radius: 6px;
            padding: 2px;
            gap: 2px;
        }
        .btn-orient {
            background: transparent;
            color: #94a3b8;
            border: none;
            padding: 5px 11px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-orient:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
        }
        .btn-orient.active {
            background: #0284c7 !important;
            color: #ffffff !important;
            box-shadow: 0 1px 4px rgba(0,0,0,0.3);
        }

        /* Penyesuaian Mode Portrait / Landscape */
        body.orient-portrait .document-page,
        body.orient-portrait .no-print {
            max-width: 820px !important;
        }
        body.orient-portrait .table-rekap {
            font-size: 8pt !important;
        }
        body.orient-portrait .table-rekap th,
        body.orient-portrait .table-rekap td {
            padding: 5px 4px !important;
        }
        body.orient-portrait .kop-title {
            font-size: 13pt !important;
        }
        body.orient-portrait .kop-logo {
            max-height: 60px !important;
        }

        body.orient-landscape .document-page,
        body.orient-landscape .no-print {
            max-width: 1100px !important;
        }

        .no-print .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-print {
            background: #dc2626;
            color: #fff;
        }
        .btn-print:hover {
            background: #b91c1c;
        }

        .btn-back {
            background: #475569;
            color: #fff;
        }
        .btn-back:hover {
            background: #334155;
        }

        /* Lembar Dokumen */
        .document-page {
            max-width: <?= !empty($is_single) ? '800px' : '1100px' ?>;
            margin: 0 auto;
            background: #ffffff;
            padding: 25px 35px;
            border-radius: 6px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: relative;
            z-index: 1;
            min-height: 850px;
        }

        .pdf-watermark-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .document-page > *:not(.pdf-watermark-overlay) {
            position: relative;
            z-index: 1;
        }

        /* Kop Surat Resmi */
        .kop-surat-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .kop-surat-table td {
            vertical-align: middle;
            padding: 0;
        }
        .kop-logo {
            max-height: 70px;
            max-width: 80px;
            object-fit: contain;
        }
        .kop-text-center {
            text-align: center;
            padding: 0 12px;
        }
        .kop-title {
            font-size: 14pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            margin: 2px 0;
            line-height: 1.2;
        }
        .kop-tagline {
            font-size: 10pt;
            font-weight: 800;
            color: #1e40af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .kop-divider {
            border-top: 3px solid #000;
            border-bottom: 1px solid #000;
            height: 3px;
            margin: 8px 0 14px 0;
        }

        /* Header Dokumen */
        .doc-header {
            text-align: center;
            margin-bottom: 16px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 3px 0;
        }
        .doc-subtitle {
            font-size: 10pt;
            font-weight: 700;
            color: #1e40af;
            margin: 0 0 2px 0;
            text-transform: uppercase;
        }
        .doc-date {
            font-size: 8.5pt;
            color: #64748b;
            font-style: italic;
            margin: 0;
        }

        /* Tabel Rekap */
        .table-rekap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 9pt;
        }
        .table-rekap th {
            background: #1e40af;
            color: #ffffff;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
            padding: 7px 6px;
            border: 1px solid #0f172a;
            text-transform: uppercase;
            font-size: 8.5pt;
        }
        .table-rekap td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .table-rekap tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* Banner Kategori Dokumen */
        .cat-heading {
            background: #f1f5f9;
            border-left: 4px solid #1e40af;
            padding: 6px 12px;
            font-size: 10pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            margin: 14px 0 8px 0;
        }

        /* Podium Badges */
        .badge-podium {
            display: inline-block;
            font-weight: 800;
            font-size: 8pt;
            padding: 1px 5px;
            border-radius: 4px;
            margin-right: 4px;
        }
        .badge-gold {
            background: #fef08a;
            color: #854d0e;
            border: 1px solid #facc15;
        }
        .badge-silver {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .badge-bronze {
            background: #fed7aa;
            color: #9a3412;
            border: 1px solid #fb923c;
        }

        .athlete-name {
            font-weight: 700;
            color: #0f172a;
        }
        .athlete-kont {
            font-size: 8pt;
            color: #475569;
            display: block;
        }

        /* Single Class Bulletin Card */
        .single-bulletin-box {
            border: 2px solid #1e40af;
            border-radius: 8px;
            padding: 18px 24px;
            margin-bottom: 20px;
            background: #ffffff;
        }
        .bulletin-class-header {
            text-align: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .bulletin-class-title {
            font-size: 16pt;
            font-weight: 900;
            color: #1e40af;
            text-transform: uppercase;
            margin: 0;
        }
        .bulletin-class-meta {
            font-size: 10pt;
            color: #475569;
            font-weight: 600;
            margin-top: 4px;
        }

        .podium-card {
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .podium-card-gold {
            background: #fefce8;
            border: 1.5px solid #facc15;
        }
        .podium-card-silver {
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
        }
        .podium-card-bronze {
            background: #fffbeb;
            border: 1.5px solid #fdba74;
        }
        .podium-rank-icon {
            font-size: 22pt;
            line-height: 1;
        }
        .podium-rank-title {
            font-size: 8.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Blok Tanda Tangan */
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 20px;
        }
        .ttd-role {
            font-weight: 700;
            font-size: 9.5pt;
            color: #0f172a;
            margin-bottom: 55px;
        }
        .ttd-name {
            font-weight: 800;
            font-size: 9.5pt;
            text-decoration: underline;
            color: #0f172a;
            text-transform: uppercase;
        }
        .ttd-nip {
            font-size: 8.5pt;
            color: #475569;
        }

        /* Watermark / System Stamp */
        .system-stamp {
            margin-top: 20px;
            text-align: center;
            font-size: 8pt;
            font-style: italic;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            letter-spacing: 0.3px;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .document-page {
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            .page-break {
                page-break-before: always;
            }
            .pdf-watermark-overlay {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                pointer-events: none !important;
                z-index: 0 !important;
            }
        }
    </style>
    <style id="dynamic_orientation_style">
        @page {
            size: A4 <?= $default_orient ?>;
            margin: 10mm 10mm;
        }
    </style>
<?= function_exists('render_event_header_template_css') ? render_event_header_template_css(isset($event) ? $event : null) : '' ?>
</head>
<body class="orient-<?= $default_orient ?>">

    <!-- TOOLBAR AKSI (LAYAR SAJA) -->
    <div class="no-print">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fa fa-trophy" style="font-size: 1.25rem; color: #f59e0b;"></i>
            <div>
                <strong style="font-size: 0.95rem;"><?= htmlspecialchars($doc_title) ?></strong>
                <div style="font-size: 0.78rem; color: #94a3b8;">
                    Dicetak pada: <?= $waktu_cetak ?>
                </div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <!-- Pilihan Orientasi Kertas (Portrait / Landscape) -->
            <div class="orientation-group" title="Pilih Orientasi Halaman Cetak">
                <button type="button" id="btn_orient_portrait" onclick="setDocumentOrientation('portrait')" class="btn-orient <?= $default_orient === 'portrait' ? 'active' : '' ?>" title="Kertas Tegak (Portrait)">
                    <i class="fa fa-file-text-o"></i> Portrait
                </button>
                <button type="button" id="btn_orient_landscape" onclick="setDocumentOrientation('landscape')" class="btn-orient <?= $default_orient === 'landscape' ? 'active' : '' ?>" title="Kertas Mendatar (Landscape)">
                    <i class="fa fa-file-text-o" style="transform: rotate(90deg); display: inline-block;"></i> Landscape
                </button>
            </div>

            <button type="button" onclick="openPrintSettingsModal()" class="btn" style="background: #2563eb; color: #fff;">
                <i class="fa fa-sliders"></i> Atur TTD &amp; Stamp
            </button>
            <button type="button" id="btnDownloadPdf" onclick="downloadPdfFile()" class="btn" style="background: #e11d48; color: #fff;">
                <i class="fa fa-file-pdf-o"></i> Download PDF
            </button>
            <button onclick="window.print();" class="btn btn-print">
                <i class="fa fa-print"></i> Cetak Dokumen (Print)
            </button>
            <a href="<?= site_url('rekap/juara?versi=' . ($versi ?? 'prestasi')) ?>" class="btn btn-back">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- LEMBAR DOKUMEN UTAMA -->
    <div class="document-page" id="printableJuaraDocument">

        <?php if ($bg_show && !empty($bg_img_data)): ?>
        <!-- WATERMARK BACKGROUND GAMBAR LATAR DOKUMEN -->
        <div class="pdf-watermark-overlay" style="<?= $bg_pos_style ?>">
            <img src="<?= $bg_img_data ?>" alt="Watermark" style="opacity: <?= htmlspecialchars($bg_opacity) ?>; <?= $bg_size_style ?>">
        </div>
        <?php endif; ?>

        <!-- KOP SURAT RESMI -->
        <table class="kop-surat-table">
            <tr>
                <td style="width: 18%; text-align: left;">
                    <?php if (!empty($left_logos)): ?>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <?php foreach ($left_logos as $lg): ?>
                                <img src="<?= $lg ?>" alt="Logo" class="kop-logo">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td class="kop-text-center">
                    <div class="kop-title"><?= strtoupper(htmlspecialchars($event['title'] ?? 'KEJUARAAN PENCAK SILAT')) ?></div>
                    <div class="kop-tagline"><?= strtoupper(htmlspecialchars($event['tagline'] ?? 'IPSI JAWA TENGAH')) ?></div>
                </td>
                <td style="width: 18%; text-align: right;">
                    <?php if (!empty($right_logos)): ?>
                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                            <?php foreach ($right_logos as $rg): ?>
                                <img src="<?= $rg ?>" alt="Logo" class="kop-logo">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        <div class="kop-divider"></div>

        <!-- HEADER DOKUMEN -->
        <div class="doc-header">
            <?php if (!empty($is_single)): ?>
                <div class="doc-title">SURAT KEPUTUSAN HASIL PERTANDINGAN / REKAP JUARA KELAS</div>
                <div class="doc-subtitle"><?= htmlspecialchars($target_class['kategori']) ?> &bull; <?= htmlspecialchars($target_class['class_label']) ?></div>
            <?php elseif (isset($versi) && $versi === 'pemasalan'): ?>
                <div class="doc-title">REKAPITULASI JUARA PEMASALAN (GLOBAL KESELURUHAN)</div>
                <div class="doc-subtitle">
                    DAFTAR PEMENANG JUARA 1, JUARA 2, DAN JUARA 3 BERSAMA
                    <?php if ($selected_kategori !== 'ALL'): ?>
                        &bull; KATEGORI: <?= htmlspecialchars($selected_kategori) ?>
                    <?php endif; ?>
                    <?php if ($selected_gender !== 'ALL'): ?>
                        &bull; GENDER: <?= htmlspecialchars($selected_gender) ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="doc-title">REKAPITULASI JUARA & DAFTAR PEMENANG PER KELAS</div>
                <?php if ($selected_kategori !== 'ALL'): ?>
                    <div class="doc-subtitle">KATEGORI: <?= htmlspecialchars($selected_kategori) ?> <?= ($selected_gender !== 'ALL') ? ('&bull; GENDER: ' . htmlspecialchars($selected_gender)) : '' ?></div>
                <?php else: ?>
                    <div class="doc-subtitle">SELURUH NOMOR PERTANDINGAN <?= ($selected_gender !== 'ALL') ? ('&bull; GENDER: ' . htmlspecialchars($selected_gender)) : '' ?></div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="doc-date">Waktu Cetak: <?= $waktu_cetak ?></div>
        </div>

        <?php if (!empty($is_single)): ?>
            <!-- ========================================== -->
            <!-- TAMPILAN CETAK PER KELAS (SINGLE BULLETIN) -->
            <!-- ========================================== -->
            <div class="single-bulletin-box">
                <div class="bulletin-class-header">
                    <div class="bulletin-class-title"><?= htmlspecialchars($target_class['class_label']) ?></div>
                    <div class="bulletin-class-meta">
                        Kategori: <strong><?= htmlspecialchars($target_class['kategori']) ?></strong> &bull; 
                        Jenis Kelamin: <strong><?= htmlspecialchars($target_class['gender']) ?></strong> &bull; 
                        Status: <strong><?= htmlspecialchars($target_class['status_note'] ?? 'Selesai') ?></strong>
                    </div>
                </div>

                <!-- JUARA 1 -->
                <div class="podium-card podium-card-gold">
                    <div class="podium-rank-icon">🥇</div>
                    <div style="flex-grow: 1;">
                        <div class="podium-rank-title" style="color: #854d0e;">JUARA 1 (MEDALI EMAS)</div>
                        <div class="athlete-name" style="font-size: 12pt;">
                            <?= !empty($target_class['juara_1']['name']) ? htmlspecialchars($target_class['juara_1']['name']) : '<span style="color: #94a3b8; font-style: italic;">(Belum Selesai)</span>' ?>
                        </div>
                        <div class="athlete-kont" style="font-size: 9.5pt;">
                            Kontingen: <strong><?= !empty($target_class['juara_1']['kontingen']) ? htmlspecialchars($target_class['juara_1']['kontingen']) : '-' ?></strong>
                            <?php if (!empty($target_class['juara_1']['score'])): ?>
                                &bull; Skor: <strong><?= htmlspecialchars($target_class['juara_1']['score']) ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- JUARA 2 -->
                <div class="podium-card podium-card-silver">
                    <div class="podium-rank-icon">🥈</div>
                    <div style="flex-grow: 1;">
                        <div class="podium-rank-title" style="color: #475569;">JUARA 2 (MEDALI PERAK)</div>
                        <div class="athlete-name" style="font-size: 12pt;">
                            <?= !empty($target_class['juara_2']['name']) ? htmlspecialchars($target_class['juara_2']['name']) : '<span style="color: #94a3b8; font-style: italic;">(Belum Selesai)</span>' ?>
                        </div>
                        <div class="athlete-kont" style="font-size: 9.5pt;">
                            Kontingen: <strong><?= !empty($target_class['juara_2']['kontingen']) ? htmlspecialchars($target_class['juara_2']['kontingen']) : '-' ?></strong>
                            <?php if (!empty($target_class['juara_2']['score'])): ?>
                                &bull; Skor: <strong><?= htmlspecialchars($target_class['juara_2']['score']) ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- JUARA 3 BERSAMA -->
                <div class="podium-card podium-card-bronze" style="align-items: flex-start;">
                    <div class="podium-rank-icon" style="margin-top: 2px;">🥉</div>
                    <div style="flex-grow: 1;">
                        <div class="podium-rank-title" style="color: #9a3412;">JUARA 3 BERSAMA (MEDALI PERUNGGU)</div>
                        <?php if (!empty($target_class['juara_3'])): ?>
                            <?php foreach ($target_class['juara_3'] as $idx => $j3): ?>
                                <div style="margin-top: 6px; padding: 4px 8px; background: #ffffff; border-radius: 4px; border-left: 3px solid #fb923c;">
                                    <div class="athlete-name" style="font-size: 11pt;">
                                        <?= ($idx + 1) ?>. <?= htmlspecialchars($j3['name']) ?>
                                    </div>
                                    <div class="athlete-kont" style="font-size: 9pt;">
                                        Kontingen: <strong><?= htmlspecialchars($j3['kontingen'] ?? '-') ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="font-style: italic; color: #64748b; font-size: 9pt; margin-top: 4px;">
                                (Tidak ada babak semifinal atau belum selesai)
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        <?php else: ?>
            <!-- ========================================== -->
            <!-- TAMPILAN CETAK ALL (SELURUH KATEGORI/KELAS) -->
            <!-- ========================================== -->
            <?php if (isset($versi) && $versi === 'pemasalan'): ?>
                <!-- ========================================== -->
                <!-- CETAK VERSI 2: PEMASALAN (GLOBAL JUARA 1, 2, 3) -->
                <!-- ========================================== -->
                
                <!-- BAGIAN 1: DAFTAR JUARA 1 (MEDALI EMAS) -->
                <div style="background: #fef08a; color: #854d0e; border-left: 5px solid #eab308; padding: 7px 12px; font-weight: 900; font-size: 10.5pt; text-transform: uppercase; margin: 12px 0 8px 0; display: flex; justify-content: space-between; align-items: center;">
                    <span>🥇 DAFTAR JUARA 1 (MEDALI EMAS)</span>
                    <span style="font-size: 8.5pt; font-weight: 700; background: #ffffff; padding: 2px 8px; border-radius: 4px; border: 1px solid #facc15;">
                        Total: <?= count($pemasalan['juara_1'] ?? []) ?> Atlet
                    </span>
                </div>
                <table class="table-rekap" style="margin-bottom: 22px;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">NO</th>
                            <th style="width: 22%;">KATEGORI</th>
                            <th style="width: 20%;">KELAS / NOMOR</th>
                            <th style="width: 10%;">GENDER</th>
                            <th style="width: 23%;">NAMA ATLET / JUARA 1</th>
                            <th style="width: 20%;">KONTINGEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pemasalan['juara_1'])): ?>
                            <tr><td colspan="6" style="text-align: center; color: #94a3b8; font-style: italic; padding: 12px;">Belum ada data Juara 1</td></tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($pemasalan['juara_1'] as $j1): ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($j1['kategori']) ?></td>
                                    <td><strong><?= htmlspecialchars($j1['kelas']) ?></strong></td>
                                    <td style="text-align: center; font-weight: 700; font-size: 8pt;"><?= htmlspecialchars($j1['gender']) ?></td>
                                    <td>
                                        <div class="athlete-name"><?= htmlspecialchars($j1['name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="athlete-kont"><?= htmlspecialchars($j1['kontingen']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- BAGIAN 2: DAFTAR JUARA 2 (MEDALI PERAK) -->
                <div style="background: #f1f5f9; color: #334155; border-left: 5px solid #64748b; padding: 7px 12px; font-weight: 900; font-size: 10.5pt; text-transform: uppercase; margin: 12px 0 8px 0; display: flex; justify-content: space-between; align-items: center;">
                    <span>🥈 DAFTAR JUARA 2 (MEDALI PERAK)</span>
                    <span style="font-size: 8.5pt; font-weight: 700; background: #ffffff; padding: 2px 8px; border-radius: 4px; border: 1px solid #cbd5e1;">
                        Total: <?= count($pemasalan['juara_2'] ?? []) ?> Atlet
                    </span>
                </div>
                <table class="table-rekap" style="margin-bottom: 22px;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">NO</th>
                            <th style="width: 22%;">KATEGORI</th>
                            <th style="width: 20%;">KELAS / NOMOR</th>
                            <th style="width: 10%;">GENDER</th>
                            <th style="width: 23%;">NAMA ATLET / JUARA 2</th>
                            <th style="width: 20%;">KONTINGEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pemasalan['juara_2'])): ?>
                            <tr><td colspan="6" style="text-align: center; color: #94a3b8; font-style: italic; padding: 12px;">Belum ada data Juara 2</td></tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($pemasalan['juara_2'] as $j2): ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($j2['kategori']) ?></td>
                                    <td><strong><?= htmlspecialchars($j2['kelas']) ?></strong></td>
                                    <td style="text-align: center; font-weight: 700; font-size: 8pt;"><?= htmlspecialchars($j2['gender']) ?></td>
                                    <td>
                                        <div class="athlete-name"><?= htmlspecialchars($j2['name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="athlete-kont"><?= htmlspecialchars($j2['kontingen']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- BAGIAN 3: DAFTAR JUARA 3 BERSAMA (MEDALI PERUNGGU) -->
                <div style="background: #fed7aa; color: #9a3412; border-left: 5px solid #b45309; padding: 7px 12px; font-weight: 900; font-size: 10.5pt; text-transform: uppercase; margin: 12px 0 8px 0; display: flex; justify-content: space-between; align-items: center;">
                    <span>🥉 DAFTAR JUARA 3 BERSAMA (MEDALI PERUNGGU)</span>
                    <span style="font-size: 8.5pt; font-weight: 700; background: #ffffff; padding: 2px 8px; border-radius: 4px; border: 1px solid #fdba74;">
                        Total: <?= count($pemasalan['juara_3'] ?? []) ?> Atlet
                    </span>
                </div>
                <table class="table-rekap" style="margin-bottom: 22px;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">NO</th>
                            <th style="width: 22%;">KATEGORI</th>
                            <th style="width: 20%;">KELAS / NOMOR</th>
                            <th style="width: 10%;">GENDER</th>
                            <th style="width: 23%;">NAMA ATLET / JUARA 3</th>
                            <th style="width: 20%;">KONTINGEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pemasalan['juara_3'])): ?>
                            <tr><td colspan="6" style="text-align: center; color: #94a3b8; font-style: italic; padding: 12px;">Belum ada data Juara 3</td></tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($pemasalan['juara_3'] as $j3): ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($j3['kategori']) ?></td>
                                    <td><strong><?= htmlspecialchars($j3['kelas']) ?></strong></td>
                                    <td style="text-align: center; font-weight: 700; font-size: 8pt;"><?= htmlspecialchars($j3['gender']) ?></td>
                                    <td>
                                        <div class="athlete-name"><?= htmlspecialchars($j3['name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="athlete-kont"><?= htmlspecialchars($j3['kontingen']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <!-- ========================================== -->
                <!-- CETAK VERSI 1: PRESTASI (PER KATEGORI/BAGAN) -->
                <!-- ========================================== -->
                <?php foreach ($by_category as $cat_name => $cat_data): ?>
                    <div class="cat-heading">
                        KATEGORI: <?= htmlspecialchars($cat_name) ?> (<?= count($cat_data['classes']) ?> KELAS)
                    </div>

                    <table class="table-rekap">
                        <thead>
                            <tr>
                                <th style="width: 4%;">NO</th>
                                <th style="width: 17%;">KELAS / NOMOR</th>
                                <th style="width: 25%;">JUARA 1 (EMAS 🥇)</th>
                                <th style="width: 25%;">JUARA 2 (PERAK 🥈)</th>
                                <th style="width: 29%;">JUARA 3 BERSAMA (PERUNGGU 🥉)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($cat_data['classes'] as $cls): ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($cls['class_label']) ?></strong>
                                        <div style="font-size: 7.5pt; color: #64748b;">
                                            <?= htmlspecialchars($cls['gender']) ?> &bull; <?= htmlspecialchars($cls['status_note'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_1']['name'])): ?>
                                            <div class="athlete-name"><?= htmlspecialchars($cls['juara_1']['name']) ?></div>
                                            <span class="athlete-kont"><?= htmlspecialchars($cls['juara_1']['kontingen']) ?></span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-style: italic;">(Menunggu Final)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_2']['name'])): ?>
                                            <div class="athlete-name"><?= htmlspecialchars($cls['juara_2']['name']) ?></div>
                                            <span class="athlete-kont"><?= htmlspecialchars($cls['juara_2']['kontingen']) ?></span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-style: italic;">(Menunggu Final)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($cls['juara_3'])): ?>
                                            <?php foreach ($cls['juara_3'] as $idx => $j3): ?>
                                                <div style="<?= $idx > 0 ? 'margin-top: 4px; padding-top: 4px; border-top: 1px dashed #cbd5e1;' : '' ?>">
                                                    <div class="athlete-name" style="font-size: 8.5pt;">
                                                        <span class="badge-podium badge-bronze">3</span> <?= htmlspecialchars($j3['name']) ?>
                                                    </div>
                                                    <span class="athlete-kont"><?= htmlspecialchars($j3['kontingen'] ?? '-') ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-style: italic;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php endif; ?>

        <?php if ($ttd_show && ($ttd_left_show || $ttd_right_show)): ?>
        <!-- TANDA TANGAN RESMI -->
        <table class="ttd-table">
            <tr>
                <?php if ($ttd_left_show && $ttd_right_show): ?>
                    <td>
                        <div class="ttd-role">
                            <?= htmlspecialchars($ttd_left_header) ?><br>
                            <strong><?= htmlspecialchars($ttd_left_title) ?></strong>
                        </div>
                        <div class="ttd-name" style="margin-top: 50px;">
                            <strong><?= htmlspecialchars($ttd_left_name) ?></strong>
                        </div>
                    </td>
                    <td>
                        <div class="ttd-role">
                            <?= htmlspecialchars($ttd_right_date_prefix) ?><?= $tanggal_ttd ?><br>
                            <strong><?= htmlspecialchars($ttd_right_title) ?></strong>
                        </div>
                        <div class="ttd-name" style="margin-top: 50px;">
                            <strong><?= htmlspecialchars($ttd_right_name) ?></strong>
                        </div>
                    </td>
                <?php elseif ($ttd_left_show): ?>
                    <td style="width: 50%;"></td>
                    <td>
                        <div class="ttd-role">
                            <?= htmlspecialchars($ttd_left_header) ?><br>
                            <strong><?= htmlspecialchars($ttd_left_title) ?></strong>
                        </div>
                        <div class="ttd-name" style="margin-top: 50px;">
                            <strong><?= htmlspecialchars($ttd_left_name) ?></strong>
                        </div>
                    </td>
                <?php elseif ($ttd_right_show): ?>
                    <td style="width: 50%;"></td>
                    <td>
                        <div class="ttd-role">
                            <?= htmlspecialchars($ttd_right_date_prefix) ?><?= $tanggal_ttd ?><br>
                            <strong><?= htmlspecialchars($ttd_right_title) ?></strong>
                        </div>
                        <div class="ttd-name" style="margin-top: 50px;">
                            <strong><?= htmlspecialchars($ttd_right_name) ?></strong>
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
        </table>
        <?php endif; ?>

        <?php if ($stamp_show): ?>
        <!-- STAMP KECIL RESMI DI BAGIAN BAWAH DOKUMEN -->
        <div class="system-stamp" style="text-align: <?= htmlspecialchars($stamp_pos) ?>; font-size: <?= htmlspecialchars($stamp_size) ?>;">
            <?= htmlspecialchars($stamp_text) ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- MODAL EDIT PENGATURAN TTD & STAMP -->
    <?php $this->load->view('admin/modal_print_settings', ['event' => $event]); ?>

    <script src="<?= base_url('assets/js/html2pdf.bundle.min.js') ?>"></script>
    <script>
        var currentPdfOrientation = '<?= $default_orient ?>';

        function setDocumentOrientation(orient) {
            currentPdfOrientation = orient;
            var styleEl = document.getElementById('dynamic_orientation_style');
            var btnP = document.getElementById('btn_orient_portrait');
            var btnL = document.getElementById('btn_orient_landscape');

            if (orient === 'portrait') {
                if (styleEl) {
                    styleEl.innerHTML = '@page { size: A4 portrait; margin: 10mm 10mm; }';
                }
                document.body.classList.remove('orient-landscape');
                document.body.classList.add('orient-portrait');
                if (btnP) btnP.classList.add('active');
                if (btnL) btnL.classList.remove('active');
            } else {
                if (styleEl) {
                    styleEl.innerHTML = '@page { size: A4 landscape; margin: 10mm 10mm; }';
                }
                document.body.classList.remove('orient-portrait');
                document.body.classList.add('orient-landscape');
                if (btnP) btnP.classList.remove('active');
                if (btnL) btnL.classList.add('active');
            }
        }

        function downloadPdfFile() {
            var btn = document.getElementById('btnDownloadPdf');
            var originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses PDF...';
            btn.disabled = true;

            var element = document.getElementById('printableJuaraDocument');
            var opt = {
                margin:       [8, 8, 8, 8],
                filename:     '<?= $pdf_download_name ?>',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: currentPdfOrientation }
            };

            if (typeof html2pdf !== 'undefined') {
                html2pdf().set(opt).from(element).save().then(function() {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }).catch(function(err) {
                    console.error(err);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    window.print();
                });
            } else {
                btn.innerHTML = originalText;
                btn.disabled = false;
                window.print();
            }
        }
    </script>
</body>
</html>
