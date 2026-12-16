<?php
$clean_event_name = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
$clean_event_name = preg_replace('/_+/', '_', trim($clean_event_name, '_'));

$selected_jenjang = $selected_jenjang ?? 'ALL';
$selected_jenis   = $selected_jenis ?? 'ALL';
$is_custom_j      = is_array($selected_jenjang);
$jenjang_param    = !empty($jenjang_query_str) ? $jenjang_query_str : ($is_custom_j ? implode(',', $selected_jenjang) : $selected_jenjang);

$j_label = !empty($jenjang_filter_label) ? $jenjang_filter_label : (($selected_jenjang === 'ALL') ? 'Semua Jenjang' : ($is_custom_j ? implode(', ', $selected_jenjang) : ucwords(strtolower($selected_jenjang))));
$doc_file_tag = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)($sheet_title ?? 'All')) . '_';

$page_doc_title    = 'Data Partai & Hasil Pertandingan ' . $j_label . ' - ' . ($event['title'] ?? 'Kejuaraan');
$pdf_download_name = preg_replace('/_+/', '_', 'Data_Partai_Hasil_' . $doc_file_tag . $clean_event_name . '.pdf');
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

        .no-print {
            max-width: 1120px;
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

        body.orient-portrait .document-page,
        body.orient-portrait .no-print {
            max-width: 860px !important;
        }
        body.orient-landscape .document-page,
        body.orient-landscape .no-print {
            max-width: 1120px !important;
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
        .btn-print { background: #dc2626; color: #fff; }
        .btn-print:hover { background: #b91c1c; }
        .btn-excel { background: #16a34a; color: #fff; }
        .btn-excel:hover { background: #15803d; }
        .btn-back { background: #475569; color: #fff; }
        .btn-back:hover { background: #334155; }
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

        .document-page {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 34px;
            border-radius: 4px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: relative;
            z-index: 1;
            min-height: 700px;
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
            max-height: 75px;
            max-width: 85px;
            object-fit: contain;
        }
        .kop-text-center {
            text-align: center;
            padding: 0 14px;
        }
        .kop-title {
            font-size: 14.5pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            margin: 0 0 3px 0;
            line-height: 1.25;
        }
        .kop-tagline {
            font-size: 10.5pt;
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
            margin: 10px 0 16px 0;
        }

        .doc-header {
            text-align: center;
            margin-bottom: 16px;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
        }
        .doc-subtitle {
            font-size: 10pt;
            font-weight: 800;
            color: #1e40af;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }
        .doc-date {
            font-size: 8.5pt;
            color: #64748b;
            font-style: italic;
            margin: 0;
        }

        .table-partai {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 8.5pt;
            border: 1.5px solid #000000;
        }
        .table-partai th {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 8.5pt;
            padding: 8px 6px;
            border: 1.5px solid #000000;
            letter-spacing: 0.3px;
            text-align: center;
        }
        .th-white { background-color: #ffffff !important; color: #000000 !important; }
        .th-biru  { background-color: #0070c0 !important; color: #ffffff !important; }
        .th-merah { background-color: #ff0000 !important; color: #ffffff !important; }
        .th-nilai-biru  { background-color: #8db4e2 !important; color: #000000 !important; }
        .th-nilai-merah { background-color: #e67c73 !important; color: #000000 !important; }

        .table-partai tbody.match-group {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .table-partai td {
            padding: 5px 7px;
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            color: #0f172a;
            vertical-align: middle;
            text-align: center;
        }
        .table-partai tr.row-top td {
            border-top: 1.5px solid #000000;
            border-bottom: 1px solid #cbd5e1;
        }
        .table-partai tr.row-bottom td {
            border-top: 1px solid #cbd5e1;
            border-bottom: 1.5px solid #000000;
        }
        .table-partai tr.row-top td[rowspan="2"] {
            border-bottom: 1.5px solid #000000;
        }

        .cell-win-blue {
            background-color: #dbeafe !important;
            color: #1e3a8a !important;
            font-weight: 800;
        }
        .cell-win-blue-sub {
            background-color: #dbeafe !important;
            color: #1d4ed8 !important;
            font-weight: 700;
            font-size: 7.8pt;
        }
        .cell-win-red {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            font-weight: 800;
        }
        .cell-win-red-sub {
            background-color: #fee2e2 !important;
            color: #b91c1c !important;
            font-weight: 700;
            font-size: 7.8pt;
        }
        .cell-lose {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            text-decoration: line-through;
        }
        .cell-lose-sub {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            font-size: 7.8pt;
        }
        .cell-lose-score {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            font-weight: 400;
        }
        .cell-kontingen {
            font-weight: 700;
            font-size: 7.8pt;
        }
        .cell-medal-gold {
            background-color: #fef08a !important;
            color: #854d0e !important;
            font-weight: 800;
            font-size: 7.5pt;
        }
        .cell-medal-silver {
            background-color: #e2e8f0 !important;
            color: #334155 !important;
            font-weight: 800;
            font-size: 7.5pt;
        }
        .cell-medal-bronze {
            background-color: #fed7aa !important;
            color: #9a3412 !important;
            font-weight: 800;
            font-size: 7.5pt;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9.5pt;
            color: #1e293b;
        }
        .system-stamp {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 8pt;
            color: #64748b;
            text-align: center;
            font-style: italic;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            margin-top: 20px;
            letter-spacing: 0.3px;
            page-break-inside: avoid;
        }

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
                max-width: 100% !important;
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
            size: A4 landscape;
            margin: 10mm 10mm;
        }
    </style>
<?= function_exists('render_event_header_template_css') ? render_event_header_template_css(isset($event) ? $event : null) : '' ?>
</head>
<body class="orient-landscape">

    <!-- Toolbar Aksi Layar -->
    <div class="no-print">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="<?= site_url('rekap/skor?jenjang=' . urlencode($jenjang_param) . '&jenis=' . urlencode($selected_jenis)) ?>" class="btn btn-back">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600;">Jenjang:</span>
                <select class="category-select" onchange="location.href='<?= site_url('rekap/export_pdf_rekap_partai?jenjang=') ?>' + encodeURIComponent(this.value) + '&jenis=<?= urlencode($selected_jenis) ?>&sort=<?= urlencode($selected_sort ?? 'partai_asc') ?>';">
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
                <select class="category-select" onchange="location.href='<?= site_url('rekap/export_pdf_rekap_partai?jenjang=' . urlencode($jenjang_param) . '&sort=' . urlencode($selected_sort ?? 'partai_asc') . '&jenis=') ?>' + encodeURIComponent(this.value);">
                    <option value="ALL" <?= $selected_jenis === 'ALL' ? 'selected' : '' ?>>Semua (Tanding &amp; Jurus)</option>
                    <option value="TANDING" <?= $selected_jenis === 'TANDING' ? 'selected' : '' ?>>Tanding Saja</option>
                    <option value="JURUS" <?= $selected_jenis === 'JURUS' ? 'selected' : '' ?>>Jurus Saja</option>
                </select>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 600;">Urutkan:</span>
                <select class="category-select" onchange="location.href='<?= site_url('rekap/export_pdf_rekap_partai?jenjang=' . urlencode($jenjang_param) . '&jenis=' . urlencode($selected_jenis) . '&sort=') ?>' + encodeURIComponent(this.value);">
                    <option value="partai_asc" <?= ($selected_sort ?? 'partai_asc') === 'partai_asc' ? 'selected' : '' ?>>No. Partai (1 &rarr; N)</option>
                    <option value="partai_desc" <?= ($selected_sort ?? 'partai_asc') === 'partai_desc' ? 'selected' : '' ?>>No. Partai (N &rarr; 1)</option>
                    <option value="kelas" <?= ($selected_sort ?? 'partai_asc') === 'kelas' ? 'selected' : '' ?>>Kategori / Kelas</option>
                </select>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <div class="orientation-group" title="Pilih Orientasi Halaman Cetak">
                <button type="button" id="btn_orient_portrait" onclick="setDocumentOrientation('portrait')" class="btn-orient" title="Kertas Tegak (Portrait)">
                    <i class="fa fa-file-text-o"></i> Portrait
                </button>
                <button type="button" id="btn_orient_landscape" onclick="setDocumentOrientation('landscape')" class="btn-orient active" title="Kertas Mendatar (Landscape)">
                    <i class="fa fa-file-text-o" style="transform: rotate(90deg); display: inline-block;"></i> Landscape
                </button>
            </div>

            <button type="button" onclick="openPrintSettingsModal()" class="btn" style="background: #2563eb; color: #fff;">
                <i class="fa fa-sliders"></i> Atur TTD &amp; Stamp
            </button>
            <a href="<?= site_url('rekap/export_rekap_partai?jenjang=' . urlencode($jenjang_param) . '&jenis=' . urlencode($selected_jenis) . '&sort=' . urlencode($selected_sort ?? 'partai_asc')) ?>" class="btn btn-excel">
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
    <div class="document-page" id="printablePartaiDocument">
        <?php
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
        if (empty($left_logos) && file_exists(FCPATH . 'assets/img/logo.png')) {
            $data = @file_get_contents(FCPATH . 'assets/img/logo.png');
            if ($data) $left_logos[] = 'data:image/png;base64,' . base64_encode($data);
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

        $stamp_text = !empty($event['stamp_text']) ? $event['stamp_text'] : 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
        $stamp_pos  = !empty($event['stamp_position']) ? $event['stamp_position'] : 'center';
        $stamp_size = !empty($event['stamp_size']) ? $event['stamp_size'] : '8pt';
        $stamp_show = !isset($event['stamp_show']) || $event['stamp_show'] == 1;

        $ttd_show              = !isset($event['ttd_show']) || $event['ttd_show'] == 1;
        $ttd_left_show         = !isset($event['ttd_left_show']) || $event['ttd_left_show'] == 1;
        $ttd_right_show        = !isset($event['ttd_right_show']) || $event['ttd_right_show'] == 1;
        $ttd_left_header       = !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,';
        $ttd_left_title        = !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana';
        $ttd_left_name         = !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( .................................................... )';
        $ttd_right_date_prefix = !empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ';
        $ttd_right_title       = !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)';
        $ttd_right_name        = !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( .................................................... )';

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
        ?>

        <?php if ($bg_show && !empty($bg_img_data)): ?>
            <div class="pdf-watermark-overlay" style="<?= $bg_pos_style ?>">
                <img src="<?= $bg_img_data ?>" alt="Watermark" style="opacity: <?= htmlspecialchars($bg_opacity) ?>; <?= $bg_size_style ?>">
            </div>
        <?php endif; ?>

        <!-- KOP SURAT RESMI -->
        <table class="kop-surat-table">
            <tr>
                <td style="width: 22%; text-align: left; vertical-align: middle;">
                    <div style="display: flex; align-items: center; justify-content: flex-start; gap: 8px; flex-wrap: nowrap;">
                        <?php foreach ($left_logos as $l_src): ?>
                            <img src="<?= $l_src ?>" class="kop-logo" alt="Logo Kiri">
                        <?php endforeach; ?>
                    </div>
                </td>
                <td class="kop-text-center" style="width: 56%; vertical-align: middle;">
                    <div class="kop-title"><?= htmlspecialchars($event['title'] ?? 'TURNAMEN PENCAK SILAT') ?></div>
                    <div class="kop-tagline"><?= htmlspecialchars($event['tagline'] ?? '') ?></div>
                </td>
                <td style="width: 22%; text-align: right; vertical-align: middle;">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: nowrap;">
                        <?php foreach ($right_logos as $r_src): ?>
                            <img src="<?= $r_src ?>" class="kop-logo" alt="Logo Kanan">
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
        </table>

        <div class="kop-divider"></div>

        <!-- JUDUL LAPORAN -->
        <div class="doc-header">
            <h2 class="doc-title">DATA PARTAI &amp; HASIL PERTANDINGAN</h2>
            <div class="doc-subtitle"><?= htmlspecialchars($kat_text ?? 'KESELURUHAN (OVERALL)') ?> (<?= count($formatted_rows) ?> Partai)</div>
            <div class="doc-date">Dicetak pada: <?= $waktu_cetak ?> &nbsp;|&nbsp; Keterangan: Highlight &amp; ★ = Menang, Coret &amp; Abu-abu = Kalah</div>
        </div>

        <!-- TABEL DATA PARTAI & HASIL (Format 2 Baris per Partai) -->
        <table class="table-partai">
            <thead>
                <tr>
                    <th class="th-white" style="width: 56px;">PARTAI</th>
                    <th class="th-white" style="width: 92px;">BABAK</th>
                    <th class="th-biru">BIRU</th>
                    <th class="th-white" style="width: 195px;">KATEGORI / KELAS</th>
                    <th class="th-merah">MERAH</th>
                    <th class="th-nilai-biru" style="width: 68px;">NILAI</th>
                    <th class="th-nilai-merah" style="width: 68px;">NILAI</th>
                </tr>
            </thead>
            <?php if (!empty($formatted_rows)): ?>
                <?php
                $medal_class_map = [
                    'EMAS'     => 'cell-medal-gold',
                    'PERAK'    => 'cell-medal-silver',
                    'PERUNGGU' => 'cell-medal-bronze',
                ];
                ?>
                <?php foreach ($formatted_rows as $f): ?>
                    <?php
                    $blue_won  = ($f['winner_side'] === 'BLUE');
                    $red_won   = ($f['winner_side'] === 'RED');
                    $blue_lost = $red_won || $f['blue_struck'];
                    $red_lost  = $blue_won || $f['red_struck'];

                    $blue_top_cls   = $blue_won ? 'cell-win-blue' : ($blue_lost ? 'cell-lose' : '');
                    $blue_bot_cls   = $blue_won ? 'cell-win-blue-sub' : ($blue_lost ? 'cell-lose-sub' : 'cell-kontingen');
                    $blue_score_cls = $blue_won ? 'cell-win-blue' : ($blue_lost ? 'cell-lose-score' : '');

                    $red_top_cls   = $red_won ? 'cell-win-red' : ($red_lost ? 'cell-lose' : '');
                    $red_bot_cls   = $red_won ? 'cell-win-red-sub' : ($red_lost ? 'cell-lose-sub' : 'cell-kontingen');
                    $red_score_cls = $red_won ? 'cell-win-red' : ($red_lost ? 'cell-lose-score' : '');

                    $blue_score_val = ($f['blue_score'] !== null && $f['blue_score'] !== '') ? (string)$f['blue_score'] : '';
                    $red_score_val  = ($f['red_score'] !== null && $f['red_score'] !== '') ? (string)$f['red_score'] : '';
                    $has_extra_note = !empty($f['extra_note']);
                    $has_blue_medal = !empty($f['blue_medal']);
                    $has_red_medal  = !empty($f['red_medal']);
                    ?>
                    <tbody class="match-group">
                        <tr class="row-top">
                            <td rowspan="2" style="font-weight: 800; font-size: 9pt;"><?= htmlspecialchars($f['partai_raw']) ?></td>
                            <?php if ($has_extra_note): ?>
                                <td style="font-weight: 600;"><?= htmlspecialchars($f['babak']) ?></td>
                            <?php else: ?>
                                <td rowspan="2" style="font-weight: 600;"><?= htmlspecialchars($f['babak']) ?></td>
                            <?php endif; ?>
                            <td class="<?= $blue_top_cls ?>">
                                <?= $blue_won ? '★ ' : '' ?><?= htmlspecialchars(strtoupper($f['blue_name'])) ?>
                            </td>
                            <td style="font-size: 7.8pt;">
                                (<?= htmlspecialchars(strtoupper($f['jenjang'])) ?>) <?= htmlspecialchars(strtoupper($f['kelas'])) ?>
                            </td>
                            <td class="<?= $red_top_cls ?>">
                                <?= $red_won ? '★ ' : '' ?><?= htmlspecialchars(strtoupper($f['red_name'])) ?>
                            </td>
                            <td <?= $has_blue_medal ? '' : 'rowspan="2"' ?> class="<?= $blue_score_cls ?>" style="font-size: 9.5pt;">
                                <?= htmlspecialchars($blue_score_val) ?>
                            </td>
                            <td <?= $has_red_medal ? '' : 'rowspan="2"' ?> class="<?= $red_score_cls ?>" style="font-size: 9.5pt;">
                                <?= htmlspecialchars($red_score_val) ?>
                            </td>
                        </tr>
                        <tr class="row-bottom">
                            <?php if ($has_extra_note): ?>
                                <td style="font-size: 7.2pt; font-style: italic; color: #475569;"><?= htmlspecialchars($f['extra_note']) ?></td>
                            <?php endif; ?>
                            <td class="<?= $blue_bot_cls ?>"><?= htmlspecialchars(strtoupper($f['blue_kontingen'])) ?></td>
                            <td style="font-weight: 800; font-size: 8pt;"><?= htmlspecialchars(strtoupper($f['jenis'])) ?></td>
                            <td class="<?= $red_bot_cls ?>"><?= htmlspecialchars(strtoupper($f['red_kontingen'])) ?></td>
                            <?php if ($has_blue_medal): ?>
                                <td class="<?= $medal_class_map[$f['blue_medal']] ?? '' ?>"><?= htmlspecialchars($f['blue_medal']) ?></td>
                            <?php endif; ?>
                            <?php if ($has_red_medal): ?>
                                <td class="<?= $medal_class_map[$f['red_medal']] ?? '' ?>"><?= htmlspecialchars($f['red_medal']) ?></td>
                            <?php endif; ?>
                        </tr>
                    </tbody>
                <?php endforeach; ?>
            <?php else: ?>
                <tbody>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #64748b; border-top: 1px solid #000; border-bottom: 1px solid #000;">
                            <em>Tidak ada data partai &amp; hasil pertandingan untuk klasifikasi ini.</em>
                        </td>
                    </tr>
                </tbody>
            <?php endif; ?>
        </table>

        <?php if ($ttd_show && ($ttd_left_show || $ttd_right_show)): ?>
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
            <div class="system-stamp" style="text-align: <?= htmlspecialchars($stamp_pos) ?>; font-size: <?= htmlspecialchars($stamp_size) ?>;">
                <?= htmlspecialchars($stamp_text) ?>
            </div>
        <?php endif; ?>
    </div>

    <?php $this->load->view('admin/modal_print_settings', ['event' => $event]); ?>

    <script src="<?= base_url('assets/js/html2pdf.bundle.min.js') ?>"></script>
    <script>
        var currentPdfOrientation = 'landscape';

        function setDocumentOrientation(orient) {
            currentPdfOrientation = orient;
            var styleEl = document.getElementById('dynamic_orientation_style');
            var btnP = document.getElementById('btn_orient_portrait');
            var btnL = document.getElementById('btn_orient_landscape');

            if (orient === 'portrait') {
                if (styleEl) {
                    styleEl.innerHTML = '@page { size: A4 portrait; margin: 12mm 12mm; }';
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

            var element = document.getElementById('printablePartaiDocument');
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
