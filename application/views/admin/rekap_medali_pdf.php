<?php
$clean_event_name = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
$clean_event_name = preg_replace('/_+/', '_', trim($clean_event_name, '_'));

$selected_jenjang = $selected_jenjang ?? 'ALL';
$selected_jenis   = $selected_jenis ?? 'ALL';
$is_custom_j      = is_array($selected_jenjang);
$jenjang_param    = !empty($jenjang_query_str) ? $jenjang_query_str : ($is_custom_j ? implode(',', $selected_jenjang) : $selected_jenjang);

$j_label = !empty($jenjang_filter_label) ? $jenjang_filter_label : (($selected_jenjang === 'ALL') ? 'Semua Jenjang' : ($is_custom_j ? implode(', ', $selected_jenjang) : ucwords(strtolower($selected_jenjang))));
if ($selected_jenis === 'ALL') {
    $p_label = 'Tanding & Jurus';
} elseif ($selected_jenis === 'JURUS') {
    $p_label = 'Jurus';
} elseif ($selected_jenis === 'TANDING') {
    $p_label = 'Tanding';
} else {
    $p_label = $custom_categories_map[$selected_jenis]['name'] ?? $selected_jenis;
}

if ($selected_jenjang === 'ALL' && $selected_jenis === 'ALL') {
    $main_sub_title = 'KESELURUHAN (OVERALL) - SEMUA JENJANG & PERTANDINGAN';
    $doc_file_tag = 'Keseluruhan_Overall_';
} elseif ($is_custom_j) {
    $main_sub_title = 'GABUNGAN ' . strtoupper($j_label) . ($selected_jenis !== 'ALL' ? ' - KATEGORI ' . strtoupper($p_label) : ' (SEMUA PERTANDINGAN)');
    $doc_file_tag = 'Gabungan_' . count($selected_jenjang) . '_Jenjang_';
} elseif ($selected_jenjang !== 'ALL' && $selected_jenis === 'ALL') {
    $main_sub_title = 'JENJANG ' . strtoupper($j_label) . ' (SEMUA PERTANDINGAN)';
    $doc_file_tag = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$selected_jenjang) . '_';
} elseif ($selected_jenjang === 'ALL' && $selected_jenis !== 'ALL') {
    $main_sub_title = 'SEMUA JENJANG - KATEGORI ' . strtoupper($p_label);
    $doc_file_tag = 'Semua_Jenjang_' . $selected_jenis . '_';
} else {
    $main_sub_title = 'JENJANG ' . strtoupper($j_label) . ' - KATEGORI ' . strtoupper($p_label);
    $doc_file_tag = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$selected_jenjang) . '_' . $selected_jenis . '_';
}

$page_doc_title = 'Rekap Medali ' . $j_label . ' - ' . ($event['title'] ?? 'Kejuaraan');
$pdf_download_name = 'Rekap_Medali_' . $doc_file_tag . $clean_event_name . '.pdf';
$pdf_download_name = preg_replace('/_+/', '_', $pdf_download_name);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_doc_title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 20px 0;
        }

        /* Toolbar Aksi Atas (Hanya Tampil di Layar, Hilang saat Dicetak) */
        .no-print {
            max-width: 860px;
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
        .btn-excel {
            background: #16a34a;
            color: #fff;
        }
        .btn-excel:hover {
            background: #15803d;
        }
        .btn-back {
            background: #475569;
            color: #fff;
        }
        .btn-back:hover {
            background: #334155;
        }
        .category-select {
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            border: 1px solid #475569;
            background: #0f172a;
            color: #fff;
            outline: none;
        }

        /* Lembar Dokumen A4 */
        .document-page {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            padding: 30px 40px;
            border-radius: 4px;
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

        /* Kop Surat */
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
            max-height: 80px;
            max-width: 90px;
            object-fit: contain;
        }
        .kop-text-center {
            text-align: center;
            padding: 0 14px;
        }
        .kop-title {
            font-size: 15pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            margin: 3px 0;
            line-height: 1.25;
        }
        .kop-tagline {
            font-size: 11pt;
            font-weight: 800;
            color: #1e40af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        /* Garis Ganda Pembatas Kop Surat */
        .kop-divider {
            border-top: 3px solid #000;
            border-bottom: 1px solid #000;
            height: 3px;
            margin: 10px 0 20px 0;
        }

        /* Judul Dokumen */
        .doc-header {
            text-align: center;
            margin-bottom: 22px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
        }
        .doc-subtitle {
            font-size: 10.5pt;
            font-weight: 800;
            color: #1e40af;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }
        .doc-date {
            font-size: 9pt;
            color: #64748b;
            font-style: italic;
            margin: 0;
        }

        /* Tabel Medali */
        .table-medali {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 10pt;
        }
        .table-medali th {
            background-color: #1e3a8a !important;
            color: #ffffff !important;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 9pt;
            padding: 10px 8px;
            border: 1px solid #0f172a;
            letter-spacing: 0.5px;
        }
        .table-medali td {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            color: #1e293b;
        }
        .table-medali tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .table-medali tfoot th {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
            font-weight: 800;
            border: 1.5px solid #64748b;
            padding: 10px 8px;
        }

        .badge-rank-1 {
            background: #f59e0b;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 800;
        }
        .badge-rank-2 {
            background: #94a3b8;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 800;
        }
        .badge-rank-3 {
            background: #d97706;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 800;
        }

        .badge-gold-box {
            background: #fef3c7;
            color: #92400e;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #fde68a;
        }
        .badge-silver-box {
            background: #f1f5f9;
            color: #334155;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
        }
        .badge-bronze-box {
            background: #ffedd5;
            color: #9a3412;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #fed7aa;
        }

        /* Lembar Tanda Tangan */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 35px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 10pt;
            color: #1e293b;
        }

        /* Stamp System Footer */
        .system-stamp {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 8pt;
            color: #64748b;
            text-align: center;
            font-style: italic;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            margin-top: 25px;
            letter-spacing: 0.3px;
            page-break-inside: avoid;
        }

        /* Page Break untuk Rekap Kategori Tambahan */
        .page-break {
            page-break-before: always;
            margin-top: 35px;
            padding-top: 10px;
        }

        /* Pengaturan Khusus Print A4 */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .document-page {
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
            .page-break {
                page-break-before: always;
                margin-top: 0;
                padding-top: 0;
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
            size: A4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }
    </style>
<?= function_exists('render_event_header_template_css') ? render_event_header_template_css(isset($event) ? $event : null) : '' ?>
</head>
<body class="orient-portrait">

    <!-- Toolbar Aksi Layar (Hidden Saat Print / PDF) -->
    <div class="no-print">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($jenjang_param) . '&jenis=' . urlencode($selected_jenis)) ?>" class="btn btn-back">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600;">Jenjang:</span>
                <select class="category-select" onchange="location.href='<?= site_url('rekap/export_pdf_rekap_medali?jenjang=') ?>' + encodeURIComponent(this.value) + '&jenis=<?= urlencode($selected_jenis) ?>';">
                    <?php if ($is_custom_j): ?>
                        <option value="<?= htmlspecialchars($jenjang_param) ?>" selected>✓ <?= htmlspecialchars($j_label) ?></option>
                    <?php endif; ?>
                    <option value="ALL" <?= $selected_jenjang === 'ALL' ? 'selected' : '' ?>>Semua Jenjang (Overall)</option>
                    <?php if (!empty($jenjang_list)): ?>
                        <?php foreach ($jenjang_list as $jenj): ?>
                            <option value="<?= htmlspecialchars($jenj) ?>" <?= (!$is_custom_j && $selected_jenjang === $jenj) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(ucwords(strtolower($jenj))) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600;">Kategori:</span>
                <select class="category-select" onchange="location.href='<?= site_url('rekap/export_pdf_rekap_medali?jenjang=' . urlencode($jenjang_param) . '&jenis=') ?>' + encodeURIComponent(this.value);">
                    <option value="ALL" <?= $selected_jenis === 'ALL' ? 'selected' : '' ?>>Semua (Tanding & Jurus)</option>
                    <option value="TANDING" <?= $selected_jenis === 'TANDING' ? 'selected' : '' ?>>Tanding Saja</option>
                    <option value="JURUS" <?= $selected_jenis === 'JURUS' ? 'selected' : '' ?>>Jurus Saja</option>
                </select>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <!-- Pilihan Orientasi Kertas (Portrait / Landscape) -->
            <div class="orientation-group" title="Pilih Orientasi Halaman Cetak">
                <button type="button" id="btn_orient_portrait" onclick="setDocumentOrientation('portrait')" class="btn-orient active" title="Kertas Tegak (Portrait)">
                    <i class="fa fa-file-text-o"></i> Portrait
                </button>
                <button type="button" id="btn_orient_landscape" onclick="setDocumentOrientation('landscape')" class="btn-orient" title="Kertas Mendatar (Landscape)">
                    <i class="fa fa-file-text-o" style="transform: rotate(90deg); display: inline-block;"></i> Landscape
                </button>
            </div>

            <button type="button" onclick="openPrintSettingsModal()" class="btn" style="background: #2563eb; color: #fff;">
                <i class="fa fa-sliders"></i> Atur TTD &amp; Stamp
            </button>
            <a href="<?= site_url('rekap/export_rekap_medali?jenjang=' . urlencode($jenjang_param) . '&jenis=' . urlencode($selected_jenis)) ?>" class="btn btn-excel">
                <i class="fa fa-file-excel-o"></i> Export Excel
            </a>
            <button type="button" id="btnDownloadPdf" onclick="downloadPdfFile()" class="btn" style="background: #e11d48; color: #fff;">
                <i class="fa fa-file-pdf-o"></i> Download PDF
            </button>
            <button type="button" onclick="window.print()" class="btn btn-print">
                <i class="fa fa-print"></i> Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- Halaman Dokumen Resmi A4 -->
    <div class="document-page" id="printableMedaliDocument">

        <?php
        // Resolve Logo Kiri & Kanan dengan Base64 Support
        $get_logo_data = function($fld_name) use ($event) {
            if (empty($event[$fld_name])) return null;
            $val = $event[$fld_name];
            $paths = [
                FCPATH . ltrim($val, '/'),
        FCPATH . 'assets/img/logos/' . $val,
                FCPATH . 'assets/img/' . $val,
                FCPATH . 'uploads/' . $val,
                FCPATH . 'uploads/logos/' . $val,
                FCPATH . $val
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

        $ttd_show   = !isset($event['ttd_show']) || $event['ttd_show'] == 1;
        $ttd_left_show  = !isset($event['ttd_left_show']) || $event['ttd_left_show'] == 1;
        $ttd_right_show = !isset($event['ttd_right_show']) || $event['ttd_right_show'] == 1;
        $ttd_left_header = !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,';
        $ttd_left_title  = !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana';
        $ttd_left_name   = !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( .................................................... )';

        $ttd_right_date_prefix = !empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ';
        $ttd_right_title       = !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)';
        $ttd_right_name        = !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( .................................................... )';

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

        // Helper untuk me-render satu lembar Klasemen Resmi Perolehan Medali
        $render_medal_page = function($title_sub, $tally, $is_overall = false) use (
            $event, $left_logos, $right_logos, $waktu_cetak, $tanggal_ttd,
            $stamp_text, $stamp_pos, $stamp_size, $stamp_show,
            $ttd_show, $ttd_left_show, $ttd_right_show,
            $ttd_left_header, $ttd_left_title, $ttd_left_name,
            $ttd_right_date_prefix, $ttd_right_title, $ttd_right_name,
            $bg_show, $bg_img_data, $bg_opacity, $bg_size_style, $bg_pos_style
        ) {
            ?>
            <?php if ($bg_show && !empty($bg_img_data)): ?>
            <!-- WATERMARK BACKGROUND GAMBAR LATAR DOKUMEN -->
            <div class="pdf-watermark-overlay" style="<?= $bg_pos_style ?>">
                <img src="<?= $bg_img_data ?>" alt="Watermark" style="opacity: <?= htmlspecialchars($bg_opacity) ?>; <?= $bg_size_style ?>">
            </div>
            <?php endif; ?>

            <!-- KOP SURAT RESMI -->
            <table class="kop-surat-table">
                <tr>
                    <td style="width: 22%; text-align: left; vertical-align: middle;">
                        <div style="display: flex; align-items: center; justify-content: flex-start; gap: 8px; flex-wrap: nowrap;">
                            <?php if (!empty($left_logos)): ?>
                                <?php foreach ($left_logos as $l_src): ?>
                                    <img src="<?= $l_src ?>" class="kop-logo" alt="Logo Kiri" style="max-height: 75px; max-width: 85px; object-fit: contain;">
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="kop-text-center" style="width: 56%; vertical-align: middle;">
                        <div class="kop-title" style="margin-top: 0;"><?= htmlspecialchars($event['title'] ?? 'TURNAMEN PENCAK SILAT') ?></div>
                        <div class="kop-tagline"><?= htmlspecialchars($event['tagline'] ?? '') ?></div>
                    </td>
                    <td style="width: 22%; text-align: right; vertical-align: middle;">
                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: nowrap;">
                            <?php if (!empty($right_logos)): ?>
                                <?php foreach ($right_logos as $r_src): ?>
                                    <img src="<?= $r_src ?>" class="kop-logo" alt="Logo Kanan" style="max-height: 75px; max-width: 85px; object-fit: contain;">
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            </table>

            <!-- GARIS GANDA PEMBATAS KOP SURAT -->
            <div class="kop-divider"></div>

            <!-- JUDUL LAPORAN -->
            <div class="doc-header">
                <h2 class="doc-title">REKAPITULASI PEROLEHAN MEDALI KONTINGEN</h2>
                <div class="doc-subtitle"><?= htmlspecialchars($title_sub) ?></div>
                <div class="doc-date">Dicetak pada: <?= $waktu_cetak ?></div>
            </div>

            <!-- TABEL MEDALI -->
            <table class="table-medali">
                <thead>
                    <tr>
                        <th style="width: 75px; text-align: center;">Peringkat</th>
                        <th>Kontingen / Daerah / Tim</th>
                        <th style="width: 95px; text-align: center;">🥇 Emas</th>
                        <th style="width: 95px; text-align: center;">🥈 Perak</th>
                        <th style="width: 100px; text-align: center;">🥉 Perunggu</th>
                        <th style="width: 110px; text-align: center; background: #0f172a !important;">Total Medali</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($tally)): ?>
                        <?php
                        $tot_gold = 0;
                        $tot_silver = 0;
                        $tot_bronze = 0;
                        $tot_all = 0;
                        ?>
                        <?php foreach ($tally as $item): ?>
                            <?php
                            $tot_gold += $item['gold'];
                            $tot_silver += $item['silver'];
                            $tot_bronze += $item['bronze'];
                            $tot_all += $item['total'];

                            $rank_badge = $item['rank'];
                            if ($item['rank'] == 1) $rank_badge = '<span class="badge-rank-1">🏆 1</span>';
                            elseif ($item['rank'] == 2) $rank_badge = '<span class="badge-rank-2">🥈 2</span>';
                            elseif ($item['rank'] == 3) $rank_badge = '<span class="badge-rank-3">🥉 3</span>';
                            ?>
                            <tr>
                                <td style="text-align: center; font-weight: 700;"><?= $rank_badge ?></td>
                                <td><strong><?= htmlspecialchars($item['kontingen']) ?></strong></td>
                                <td style="text-align: center;">
                                    <span class="badge-gold-box"><?= $item['gold'] ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge-silver-box"><?= $item['silver'] ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge-bronze-box"><?= $item['bronze'] ?></span>
                                </td>
                                <td style="text-align: center; font-weight: 800; font-size: 1.05rem;">
                                    <?= $item['total'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                                <em>Tidak ada data perolehan medali untuk klasifikasi ini.</em>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($tally)): ?>
                    <tfoot>
                        <tr>
                            <th style="text-align: center;">-</th>
                            <th><?= $is_overall ? 'TOTAL KESELURUHAN' : 'TOTAL PEROLEHAN MEDALI' ?></th>
                            <th style="text-align: center;"><?= number_format($tot_gold) ?></th>
                            <th style="text-align: center;"><?= number_format($tot_silver) ?></th>
                            <th style="text-align: center;"><?= number_format($tot_bronze) ?></th>
                            <th style="text-align: center; font-size: 1.1rem; background: #cbd5e1 !important;"><?= number_format($tot_all) ?></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>

            <?php if ($ttd_show && ($ttd_left_show || $ttd_right_show)): ?>
            <!-- LEMBAR PENGESAHAN / TANDA TANGAN -->
            <table class="signature-table">
                <tr>
                    <?php if ($ttd_left_show && $ttd_right_show): ?>
                        <td style="width: 50%;">
                            <?= htmlspecialchars($ttd_left_header) ?><br>
                            <strong><?= htmlspecialchars($ttd_left_title) ?></strong>
                            <br><br><br><br><br>
                            <strong><?= htmlspecialchars($ttd_left_name) ?></strong>
                        </td>
                        <td style="width: 50%;">
                            <?= htmlspecialchars($ttd_right_date_prefix) ?><?= $tanggal_ttd ?><br>
                            <strong><?= htmlspecialchars($ttd_right_title) ?></strong>
                            <br><br><br><br><br>
                            <strong><?= htmlspecialchars($ttd_right_name) ?></strong>
                        </td>
                    <?php elseif ($ttd_left_show): ?>
                        <td style="width: 50%;"></td>
                        <td style="width: 50%;">
                            <?= htmlspecialchars($ttd_left_header) ?><br>
                            <strong><?= htmlspecialchars($ttd_left_title) ?></strong>
                            <br><br><br><br><br>
                            <strong><?= htmlspecialchars($ttd_left_name) ?></strong>
                        </td>
                    <?php elseif ($ttd_right_show): ?>
                        <td style="width: 50%;"></td>
                        <td style="width: 50%;">
                            <?= htmlspecialchars($ttd_right_date_prefix) ?><?= $tanggal_ttd ?><br>
                            <strong><?= htmlspecialchars($ttd_right_title) ?></strong>
                            <br><br><br><br><br>
                            <strong><?= htmlspecialchars($ttd_right_name) ?></strong>
                        </td>
                    <?php endif; ?>
                </tr>
            </table>
            <?php endif; ?>

            <?php if ($stamp_show): ?>
            <!-- STAMP RESMI SISTEM DI BAGIAN BAWAH -->
            <div class="system-stamp" style="text-align: <?= htmlspecialchars($stamp_pos) ?>; font-size: <?= htmlspecialchars($stamp_size) ?>;">
                <?= htmlspecialchars($stamp_text) ?>
            </div>
            <?php endif; ?>
            <?php
        };

        $include_all_pages = (!empty($this->input->get('all_pages')) && $this->input->get('all_pages') === '1');
        if ($include_all_pages && ($selected_jenjang === 'ALL' || is_array($selected_jenjang))) {
            // Halaman 1: Klasemen Gabungan / Keseluruhan
            $render_medal_page($main_sub_title, $medal_tally, true);

            // Halaman berikutnya: Klasemen per Masing-masing Jenjang Resmi Terpilih
            if (!empty($jenjang_tallies)) {
                foreach ($jenjang_tallies as $j_name => $j_tally) {
                    echo '<div class="page-break"></div>';
                    $lbl = ucwords(strtolower($j_name));
                    $sub = 'JENJANG ' . strtoupper($lbl) . ($selected_jenis !== 'ALL' ? ' (' . strtoupper($selected_jenis) . ')' : '');
                    $render_medal_page($sub, $j_tally, false);
                }
            }

            // Jika Jenis Pertandingan juga ALL, lampirkan juga lembar khusus Tanding dan Jurus
            if ($selected_jenis === 'ALL' && !empty($category_tallies)) {
                foreach ($category_tallies as $c_name => $c_tally) {
                    echo '<div class="page-break"></div>';
                    $render_medal_page('SEMUA JENJANG - KATEGORI ' . strtoupper($c_name), $c_tally, false);
                }
            }
        } else {
            // Cetak dokumen resmi sesuai klasifikasi yang dipilih saja
            $render_medal_page($main_sub_title, $medal_tally, ($selected_jenjang === 'ALL' && $selected_jenis === 'ALL'));
        }
        ?>

    </div>

    <!-- MODAL EDIT PENGATURAN TTD & STAMP -->
    <?php $this->load->view('admin/modal_print_settings', ['event' => $event]); ?>

    <script src="<?= base_url('assets/js/html2pdf.bundle.min.js') ?>"></script>
    <script>
        var currentPdfOrientation = 'portrait';

        function setDocumentOrientation(orient) {
            currentPdfOrientation = orient;
            var styleEl = document.getElementById('dynamic_orientation_style');
            var btnP = document.getElementById('btn_orient_portrait');
            var btnL = document.getElementById('btn_orient_landscape');

            if (orient === 'portrait') {
                if (styleEl) {
                    styleEl.innerHTML = '@page { size: A4 portrait; margin: 12mm 15mm 12mm 15mm; }';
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

            var element = document.getElementById('printableMedaliDocument');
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
