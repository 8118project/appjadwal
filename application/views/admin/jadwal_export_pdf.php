<?php
$bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
$tglRange = '';
if (!empty($active_turnamen->tanggal_mulai)) {
    $ts1 = strtotime($active_turnamen->tanggal_mulai);
    $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
    if ($ts1 && $ts2) {
        if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
            $d1 = (int)date('j', $ts1); $d2 = (int)date('j', $ts2);
            $tglRange = ($d1 === $d2) ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2)) : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
        } else {
            $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
        }
    }
}
$eventNama     = event_nama_text($active_turnamen);
$eventNamaHtml = event_nama_html($active_turnamen);
$eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
$eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' ' : '') . $tglRange);
$kopEyebrow  = 'JADWAL PERTANDINGAN';
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($file_slug, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 portrait; margin: 10mm; }
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
    margin: 0;
    padding: 16px;
    background: #eef2f7;
    color: #111111;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .pdf-toolbar {
    position: relative;
    z-index: 20;
    max-width: 210mm;
    margin: 0 auto 12px;
    padding: 10px 14px;
    background: #0f172a;
    color: #ffffff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
  }
  .pdf-btn {
    border: none;
    border-radius: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
  }
  .pdf-btn-primary { background: #dc2626; color: #ffffff; }
  .pdf-btn-light { background: #334155; color: #ffffff; }
  .pdf-page {
    position: relative;
    max-width: 210mm;
    margin: 0 auto;
    background: #ffffff;
    padding: 14mm 12mm;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    border-radius: 6px;
    overflow: hidden;
  }
  .rpt-wm-panel {
    position: relative;
    z-index: 20;
    max-width: 210mm;
    margin: 0 auto 12px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    font-size: 12px;
  }
  .rpt-tabs-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 12px;
    gap: 8px;
  }
  .rpt-tabs-nav {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
  }
  .rpt-tab-btn {
    border: none;
    background: transparent;
    padding: 10px 14px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2.5px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.15s, border-color 0.15s;
  }
  .rpt-tab-btn:hover { color: #0f172a; }
  .rpt-tab-btn.is-active {
    color: #b91c1c;
    border-bottom-color: #b91c1c;
    background: #ffffff;
  }
  .rpt-tab-pill {
    font-size: 9.5px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 999px;
    text-transform: uppercase;
  }
  .rpt-tab-pill.is-on { background: #dcfce7; color: #166534; }
  .rpt-tab-pill.is-off { background: #e2e8f0; color: #64748b; }
  .rpt-collapse-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
  }
  .rpt-collapse-btn:hover { background: #f1f5f9; }
  .rpt-tab-body { padding: 12px 14px; }
  .rpt-tab-pane { display: none; }
  .rpt-tab-pane.is-active { display: block; }
  .rpt-form-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px 12px;
    align-items: end;
  }
  .rpt-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
  }
  .rpt-field.is-span2 { grid-column: span 2; }
  .rpt-field-label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
  }
  .rpt-field input[type="text"],
  .rpt-field input[type="number"],
  .rpt-field select {
    width: 100%;
    height: 32px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 4px 8px;
    font-size: 12px;
    background: #ffffff;
    color: #0f172a;
  }
  .rpt-field input[type="color"] {
    width: 100%;
    height: 32px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 2px 4px;
    background: #ffffff;
    cursor: pointer;
  }
  .rpt-style-group {
    display: flex;
    gap: 4px;
    height: 32px;
  }
  .rpt-style-btn {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #f8fafc;
    color: #334155;
    font-size: 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.12s;
  }
  .rpt-style-btn:hover { background: #e2e8f0; }
  .rpt-style-btn.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
  }
  .rpt-field input[type="file"] {
    width: 100%;
    font-size: 11px;
    padding: 4px 0;
  }
  .rpt-switch-box {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 32px;
    padding: 0 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #f8fafc;
    font-weight: 700;
    color: #0f172a;
    cursor: pointer;
  }
  .rpt-range-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 32px;
  }
  .rpt-range-wrap input[type="range"] { flex: 1; }
  .rpt-range-val { font-weight: 700; color: #0f172a; min-width: 34px; text-align: right; }
  .rpt-custom-header {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    margin-bottom: 8px;
    border-bottom: 1.5px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
    color: #1e293b;
  }
  .rpt-custom-header img, .rpt-custom-footer img {
    object-fit: contain;
    max-width: 100%;
    display: block;
  }
  .rpt-custom-footer {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    margin-top: 10px;
    border-top: 1.5px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 600;
    color: #475569;
  }
  .rpt-hf-align-left { justify-content: flex-start; text-align: left; }
  .rpt-hf-align-center { justify-content: center; text-align: center; }
  .rpt-hf-align-right { justify-content: flex-end; text-align: right; }
  .rpt-watermark-layer {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-28deg);
    pointer-events: none;
    z-index: 5;
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    opacity: 0.10;
    user-select: none;
  }
  .rpt-watermark-layer img {
    max-width: 240px;
    max-height: 240px;
    object-fit: contain;
    margin-bottom: 8px;
  }
  .rpt-watermark-text {
    font-size: 34px;
    font-weight: 900;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: #0f172a;
    line-height: 1.15;
    max-width: 520px;
  }
  .jadwal-kop {
    border: 2px solid #0f172a;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 16px;
    background: #ffffff;
  }
  .jadwal-kop-accent {
    height: 6px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  }
  .jadwal-kop-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 18px 10px;
  }
  .jadwal-kop-logo {
    width: 78px;
    min-width: 78px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .jadwal-kop-logo img { max-height: 68px; max-width: 74px; object-fit: contain; }
  .jadwal-kop-center { flex: 1; text-align: center; line-height: 1.25; }
  .jadwal-kop-eyebrow { font-size: 9.5px; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; color: #b91c1c; margin-bottom: 2px; }
  .jadwal-kop-title { font-size: 16.5px; font-weight: 900; letter-spacing: 0.5px; text-transform: uppercase; color: #0f172a; }
  .jadwal-kop-divider { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 6px auto 5px; max-width: 340px; }
  .jadwal-kop-divider::before, .jadwal-kop-divider::after { content: ""; flex: 1; height: 1.5px; background: #0f172a; }
  .jadwal-kop-diamond { width: 7px; height: 7px; background: #d97706; transform: rotate(45deg); }
  .jadwal-kop-meta { font-size: 11px; font-weight: 700; letter-spacing: 0.7px; text-transform: uppercase; color: #334155; }
  .jadwal-kop-footer {
    display: flex; align-items: center; justify-content: center;
    padding: 5px 16px; background: #0f172a; color: #ffffff; border-top: 2px solid #d97706;
  }
  .jadwal-kop-arena-badge {
    padding: 2px 14px; border-radius: 4px; background: #b91c1c; color: #ffffff;
    font-size: 11.5px; font-weight: 900; letter-spacing: 1px; text-transform: uppercase;
  }
  .pool-block-wrap { margin-bottom: 14px; break-inside: avoid; }
  .pool-block-title { text-align: center; font-size: 11.5px; font-weight: 800; text-transform: uppercase; padding: 5px 6px 3px; }
  .tbl-jurus-pool { width: 100%; border-collapse: collapse; font-size: 11px; }
  .tbl-jurus-pool th, .tbl-jurus-pool td { border: 1.2px solid #000000; padding: 4px 6px; text-align: center; vertical-align: middle; }
  .tbl-jurus-pool thead th { background: #b4c6e7; font-weight: 800; text-transform: uppercase; }
  .tbl-jurus-pool tbody td { font-weight: 600; }
  .tbl-battle-jadwal { width: 100%; border-collapse: collapse; font-size: 10.5px; table-layout: fixed; }
  .tbl-battle-jadwal th, .tbl-battle-jadwal td { border-left: 1.2px solid #000000; border-right: 1.2px solid #000000; padding: 3.5px 5px; text-align: center; vertical-align: middle; word-wrap: break-word; }
  .tbl-battle-jadwal thead th { border-top: 1.2px solid #000000; border-bottom: 1.2px solid #000000; font-weight: 900; text-transform: uppercase; padding: 5px 4px; }
  .tbl-battle-jadwal thead th.th-biru { background: #0070c0; color: #000000; }
  .tbl-battle-jadwal thead th.th-merah { background: #ff0000; color: #000000; }
  .tbl-battle-jadwal thead th.th-nb { background: #6fa8dc; color: #000000; }
  .tbl-battle-jadwal thead th.th-nm { background: #e06666; color: #000000; }
  .tbl-battle-jadwal tbody tr.battle-row-top td { border-top: 1.2px solid #000000; border-bottom: 1px solid #d0d7de; font-weight: 500; }
  .tbl-battle-jadwal tbody tr.battle-row-bot td { border-top: 1px solid #d0d7de; border-bottom: 1.2px solid #000000; font-weight: 900; font-size: 10px; }
  .tbl-battle-jadwal tbody tr.battle-row-top td.col-kat-top { font-weight: 800; font-size: 8.5px; line-height: 1.15; }
  .print-doc-table { position: relative; z-index: 2; width: 100%; border-collapse: collapse; border: none; }
  .print-doc-table > thead > tr > td,
  .print-doc-table > tbody > tr > td,
  .print-doc-table > tfoot > tr > td { border: none; padding: 0; }
  .print-doc-table > thead { display: table-header-group; }
  .print-doc-table > tfoot { display: table-footer-group; }
  .print-footer-space { display: none; height: 0; }
  .section-page-break { margin-top: 22px; }
  @media print {
    body { background: #ffffff; padding: 0; }
    .pdf-toolbar, .rpt-wm-panel { display: none !important; }
    .pdf-page { position: static; box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; overflow: visible; }
    .print-footer-space { display: block; }
    .rpt-custom-footer {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      width: 100%;
      margin-top: 0;
      z-index: 10;
      border-radius: 0;
    }
    .section-page-break { margin-top: 0; page-break-before: always; break-before: page; }
    .tbl-battle-jadwal thead { display: table-header-group; }
    .tbl-jurus-pool thead { display: table-header-group; }
    .tbl-battle-jadwal tbody tr.battle-row-top,
    .tbl-battle-jadwal tbody tr.battle-row-bot { break-inside: avoid; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="pdf-toolbar">
  <div><strong>Export PDF Jadwal</strong> &mdash; Pilih tujuan <em>Save as PDF</em> pada dialog cetak.</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="pdf-btn pdf-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="pdf-btn pdf-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php
$renderFontFields = function($prefix, $defSize, $defColor, $defBold, $defUpper, $cb) {
?>
        <div class="rpt-field">
          <span class="rpt-field-label">Jenis Font</span>
          <select id="<?= $prefix ?>FontFamily" onchange="<?= $cb ?>()">
            <option value="'Segoe UI', Arial, sans-serif" selected>Segoe UI (Default)</option>
            <option value="Arial, Helvetica, sans-serif">Arial</option>
            <option value="'Times New Roman', Times, serif">Times New Roman</option>
            <option value="Georgia, serif">Georgia</option>
            <option value="Verdana, Geneva, sans-serif">Verdana</option>
            <option value="'Courier New', Courier, monospace">Courier New</option>
            <option value="Impact, 'Arial Black', sans-serif">Impact</option>
          </select>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Ukuran Font (px)</span>
          <input type="number" id="<?= $prefix ?>FontSize" min="8" max="90" value="<?= (int)$defSize ?>" oninput="<?= $cb ?>()">
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Warna Teks</span>
          <input type="color" id="<?= $prefix ?>FontColor" value="<?= $defColor ?>" oninput="<?= $cb ?>()">
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Gaya Teks</span>
          <div class="rpt-style-group">
            <button type="button" class="rpt-style-btn <?= $defBold ? 'is-active' : '' ?>" id="<?= $prefix ?>StyleBold" title="Tebal (Bold)" onclick="toggleFontStyle('<?= $prefix ?>', 'bold', '<?= $cb ?>')"><strong>B</strong></button>
            <button type="button" class="rpt-style-btn" id="<?= $prefix ?>StyleItalic" title="Miring (Italic)" onclick="toggleFontStyle('<?= $prefix ?>', 'italic', '<?= $cb ?>')"><em>I</em></button>
            <button type="button" class="rpt-style-btn" id="<?= $prefix ?>StyleUnderline" title="Garis Bawah (Underline)" onclick="toggleFontStyle('<?= $prefix ?>', 'underline', '<?= $cb ?>')"><u>U</u></button>
            <button type="button" class="rpt-style-btn <?= $defUpper ? 'is-active' : '' ?>" id="<?= $prefix ?>StyleUpper" title="Huruf Kapital (UPPERCASE)" onclick="toggleFontStyle('<?= $prefix ?>', 'upper', '<?= $cb ?>')">AA</button>
          </div>
        </div>
<?php
};
?>

<!-- Pengaturan Stamp/Watermark, Header & Footer (Navigasi Tab) -->
<div class="rpt-wm-panel">
  <div class="rpt-tabs-bar">
    <div class="rpt-tabs-nav" role="tablist">
      <button type="button" class="rpt-tab-btn" id="tabBtnWm" onclick="switchSettingTab('wm')">
        Stamp / Watermark <span class="rpt-tab-pill is-off" id="pillWm">OFF</span>
      </button>
      <button type="button" class="rpt-tab-btn" id="tabBtnHdr" onclick="switchSettingTab('hdr')">
        Custom Header <span class="rpt-tab-pill is-off" id="pillHdr">OFF</span>
      </button>
      <button type="button" class="rpt-tab-btn is-active" id="tabBtnFtr" onclick="switchSettingTab('ftr')">
        Custom Footer <span class="rpt-tab-pill is-on" id="pillFtr">ON</span>
      </button>
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
      <button type="button" class="rpt-collapse-btn" id="btnResetSettings" onclick="resetReportSettings()" title="Kembalikan pengaturan Header, Footer &amp; Watermark ke bawaan">Reset Default</button>
      <button type="button" class="rpt-collapse-btn" id="btnToggleSettings" onclick="toggleSettingsBody()">Tampilkan</button>
    </div>
  </div>

  <div class="rpt-tab-body" id="rptSettingsBody" style="display:none;">
    <!-- Tab 1: Stamp / Watermark -->
    <div class="rpt-tab-pane" id="tabPaneWm">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="wmEnable" onchange="updateWatermark()">
            Aktifkan Watermark
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="wmImgSource" onchange="updateWatermark()">
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>" selected>Logo Event (Kanan)</option><?php endif; ?>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>" <?= ($logoRight === '') ? 'selected' : '' ?>>Logo Utama (Kiri)</option><?php endif; ?>
            <option value="">Tanpa Gambar</option>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Watermark</span>
          <input type="text" id="wmTextInput" value="<?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?>" oninput="updateWatermark()" placeholder="Kosongkan jika tanpa teks">
        </div>
        <div class="rpt-field is-span2" id="wmUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Watermark <small id="wmSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="wmCustomFile" accept="image/*" onchange="loadCustomImage(this, 'wm')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Transparansi (Opasitas)</span>
          <div class="rpt-range-wrap">
            <input type="range" id="wmOpacity" min="3" max="35" value="10" oninput="updateWatermark()">
            <span class="rpt-range-val" id="wmOpacityLbl">10%</span>
          </div>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Sudut Kemiringan</span>
          <select id="wmAngle" onchange="updateWatermark()">
            <option value="-28" selected>Miring (-28°)</option>
            <option value="0">Lurus (0°)</option>
            <option value="-45">Diagonal (-45°)</option>
          </select>
        </div>
        <?php $renderFontFields('wm', 34, '#0f172a', true, true, 'updateWatermark'); ?>
      </div>
    </div>

    <!-- Tab 2: Custom Header -->
    <div class="rpt-tab-pane" id="tabPaneHdr">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="hdrEnable" onchange="updateHeaderFooter()">
            Aktifkan Header
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="hdrImgSource" onchange="updateHeaderFooter()">
            <option value="" selected>Tanpa Gambar</option>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>">Logo Utama (Kiri)</option><?php endif; ?>
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>">Logo Event (Kanan)</option><?php endif; ?>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Header</span>
          <input type="text" id="hdrTextInput" value="" oninput="updateHeaderFooter()" placeholder="Teks header di atas setiap halaman">
        </div>
        <div class="rpt-field is-span2" id="hdrUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Header <small id="hdrSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="hdrCustomFile" accept="image/*" onchange="loadCustomImage(this, 'hdr')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Posisi / Perataan</span>
          <select id="hdrAlign" onchange="updateHeaderFooter()">
            <option value="left">Rata Kiri</option>
            <option value="center" selected>Rata Tengah</option>
            <option value="right">Rata Kanan</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tinggi Gambar</span>
          <select id="hdrImgHeight" onchange="updateHeaderFooter()">
            <option value="24">Kecil (24px)</option>
            <option value="36" selected>Sedang (36px)</option>
            <option value="54">Besar (54px)</option>
          </select>
        </div>
        <?php $renderFontFields('hdr', 11, '#1e293b', true, false, 'updateHeaderFooter'); ?>
      </div>
    </div>

    <!-- Tab 3: Custom Footer -->
    <div class="rpt-tab-pane is-active" id="tabPaneFtr">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="ftrEnable" checked onchange="updateHeaderFooter()">
            Aktifkan Footer
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="ftrImgSource" onchange="updateHeaderFooter()">
            <option value="" selected>Tanpa Gambar</option>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>">Logo Utama (Kiri)</option><?php endif; ?>
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>">Logo Event (Kanan)</option><?php endif; ?>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Footer</span>
          <input type="text" id="ftrTextInput" value="<?= htmlspecialchars($eventNama . ($eventSub !== '' ? ' · ' . $eventSub : ''), ENT_QUOTES, 'UTF-8') ?>" oninput="updateHeaderFooter()" placeholder="Teks footer di bawah setiap halaman">
        </div>
        <div class="rpt-field is-span2" id="ftrUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Footer <small id="ftrSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="ftrCustomFile" accept="image/*" onchange="loadCustomImage(this, 'ftr')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Posisi / Perataan</span>
          <select id="ftrAlign" onchange="updateHeaderFooter()">
            <option value="left">Rata Kiri</option>
            <option value="center" selected>Rata Tengah</option>
            <option value="right">Rata Kanan</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tinggi Gambar</span>
          <select id="ftrImgHeight" onchange="updateHeaderFooter()">
            <option value="20">Kecil (20px)</option>
            <option value="30" selected>Sedang (30px)</option>
            <option value="46">Besar (46px)</option>
          </select>
        </div>
        <?php $renderFontFields('ftr', 10, '#475569', false, false, 'updateHeaderFooter'); ?>
      </div>
    </div>
  </div>
</div>

<!-- Overlay Watermark (muncul di layar & di setiap lembar halaman cetak/PDF) -->
<div class="rpt-watermark-layer" id="rptWatermarkLayer">
  <img id="wmPreviewImg" src="<?= $logoRight !== '' ? $logoRight : $logoLeft ?>" alt="" style="<?= ($logoRight === '' && $logoLeft === '') ? 'display:none;' : '' ?>">
  <div class="rpt-watermark-text" id="wmPreviewText"><?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></div>
</div>

<?php
$renderKop = function() use ($logoLeft, $logoRight, $kopEyebrow, $eventNamaHtml, $eventSub, $arena_label) {
?>
  <div class="rpt-custom-header rpt-hf-align-center js-custom-header">
    <img class="js-hdr-img" src="" alt="" style="display:none;max-height:36px;">
    <span class="js-hdr-text"></span>
  </div>
  <div class="jadwal-kop">
    <div class="jadwal-kop-accent"></div>
    <div class="jadwal-kop-body">
      <div class="jadwal-kop-logo">
        <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
      </div>
      <div class="jadwal-kop-center">
        <div class="jadwal-kop-eyebrow"><?= htmlspecialchars($kopEyebrow, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="jadwal-kop-title"><?= $eventNamaHtml ?></div>
        <div class="jadwal-kop-divider"><span class="jadwal-kop-diamond"></span></div>
        <?php if ($eventSub !== ''): ?><div class="jadwal-kop-meta"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      </div>
      <div class="jadwal-kop-logo">
        <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
      </div>
    </div>
    <?php if ($arena_label !== ''): ?>
      <div class="jadwal-kop-footer">
        <div class="jadwal-kop-arena-badge"><?= htmlspecialchars($arena_label, ENT_QUOTES, 'UTF-8') ?></div>
      </div>
    <?php endif; ?>
  </div>
<?php
};
?>

<div class="pdf-page">
  <?php if (!empty($seni_pool_blocks)): ?>
    <table class="print-doc-table">
      <thead>
        <tr><td><?php $renderKop(); ?></td></tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <?php foreach ($seni_pool_blocks as $blk): ?>
              <div class="pool-block-wrap">
                <div class="pool-block-title"><?= htmlspecialchars($blk['title'], ENT_QUOTES, 'UTF-8') ?></div>
                <table class="tbl-jurus-pool">
                  <thead>
                    <tr>
                      <th style="width:7%;">PARTAI</th>
                      <th style="width:31%;">NAMA</th>
                      <th style="width:31%;">KONTINGEN</th>
                      <th style="width:10.5%;">WAKTU</th>
                      <th style="width:10.5%;">NILAI</th>
                      <th style="width:10%;">KET</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($blk['items'] as $row):
                      $rawLabel = trim((string)$row->sudut_biru_label);
                      $namaAtlet = $rawLabel;
                      $kontingen = !empty($row->biru_kontingen_nama) ? trim((string)$row->biru_kontingen_nama) : '';
                      $stripped = FALSE;
                      foreach (array($row->biru_kontingen_singkatan, $row->biru_kontingen_nama) as $kCand) {
                          $kCand = trim((string)$kCand);
                          if ($kCand !== '' && substr($rawLabel, -strlen(' (' . $kCand . ')')) === ' (' . $kCand . ')') {
                              $namaAtlet = trim(substr($rawLabel, 0, -strlen(' (' . $kCand . ')')));
                              $stripped = TRUE;
                              break;
                          }
                      }
                      if (!$stripped && preg_match('/^(.*)\s+\(([^()]+)\)$/', $rawLabel, $m)) {
                          $namaAtlet = trim($m[1]);
                          if ($kontingen === '') $kontingen = trim($m[2]);
                      }
                      $memberNames = array_filter(array_map('trim', explode(' / ', $namaAtlet)), function($v){ return $v !== ''; });
                      $namaHtml = (count($memberNames) > 1)
                          ? implode('<br>', array_map(function($nm){ return htmlspecialchars(strtoupper($nm), ENT_QUOTES, 'UTF-8'); }, $memberNames))
                          : htmlspecialchars(strtoupper($namaAtlet), ENT_QUOTES, 'UTF-8');
                    ?>
                      <tr>
                        <td style="font-weight:700;"><?= (int)$row->_exp_no ?></td>
                        <td style="line-height:1.4;"><?= $namaHtml ?></td>
                        <td><?= htmlspecialchars(strtoupper($kontingen), ENT_QUOTES, 'UTF-8') ?></td>
                        <td></td>
                        <td></td>
                        <td></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endforeach; ?>
          </td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td>
            <div class="print-footer-space js-print-footer-space"></div>
          </td>
        </tr>
      </tfoot>
    </table>
  <?php endif; ?>

  <?php if (!empty($battle_rows)): ?>
    <table class="print-doc-table <?= !empty($seni_pool_blocks) ? 'section-page-break' : '' ?>">
      <thead>
        <tr><td><?php $renderKop(); ?></td></tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <table class="tbl-battle-jadwal">
              <thead>
                <tr>
                  <th style="width:6%;">PARTAI</th>
                  <th style="width:10%;">BABAK</th>
                  <th class="th-biru" style="width:27%;">BIRU</th>
                  <th style="width:18%;">KATEGORI / KELAS</th>
                  <th class="th-merah" style="width:27%;">MERAH</th>
                  <th class="th-nb" style="width:6%;">NILAI</th>
                  <th class="th-nm" style="width:6%;">NILAI</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($battle_rows as $row):
                  $babakClean = preg_replace('/\s+Pool\s+\d+$/i', '', trim((string)$row->babak));
                  $babakUpper = strtoupper($babakClean);
                  if (strpos($babakUpper, 'PERTIGAPULUHDUA') !== FALSE) $babakDisplay = '1/32 Final';
                  elseif (strpos($babakUpper, 'PERENAMBELAS') !== FALSE) $babakDisplay = '1/16 Final';
                  elseif (strpos($babakUpper, 'PERDELAPAN') !== FALSE) $babakDisplay = '1/8 Final';
                  elseif (strpos($babakUpper, 'PEREMPAT') !== FALSE) $babakDisplay = '1/4 Final';
                  elseif (strpos($babakUpper, 'SEMI FINAL') !== FALSE) $babakDisplay = 'Semi Final';
                  elseif ($babakUpper === 'FINAL') $babakDisplay = 'Final';
                  else $babakDisplay = ucwords(strtolower($babakClean));

                  $parseCorner = function($side, $pid, $rawLabel, $kontDb) use ($row, $feeder_no_map) {
                      $raw = trim((string)$rawLabel);
                      if (empty($pid) && stripos($raw, 'Pemenang') !== FALSE) {
                          $prevOrder = max(1, (int)$row->babak_order) - 1;
                          $bpos = (int)$row->bracket_pos;
                          $fPos = ($side === 'biru') ? ($bpos * 2 - 1) : ($bpos * 2);
                          $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . $prevOrder . '_' . $fPos;
                          if ($prevOrder >= 1 && $bpos > 0 && isset($feeder_no_map[$fKey])) {
                              return array('top' => 'PEMENANG PARTAI', 'bot' => (string)$feeder_no_map[$fKey]);
                          }
                          return array('top' => 'PEMENANG PARTAI', 'bot' => '-');
                      }
                      if (empty($pid) && stripos($raw, 'BYE') !== FALSE) return array('top' => 'BYE', 'bot' => 'BYE');
                      $clean = preg_replace('/^\d+\.\s*/', '', $raw);
                      $nama = $clean; $kont = !empty($kontDb) ? trim((string)$kontDb) : '';
                      if (preg_match('/^(.*)\s+\(([^()]+)\)$/', $clean, $m)) {
                          $nama = trim($m[1]);
                          if ($kont === '') $kont = trim($m[2]);
                      }
                      return array('top' => strtoupper($nama), 'bot' => strtoupper($kont));
                  };
                  $biru  = $parseCorner('biru', $row->sudut_biru_id, $row->sudut_biru_label, $row->biru_kontingen_nama);
                  $merah = $parseCorner('merah', $row->sudut_merah_id, $row->sudut_merah_label, $row->merah_kontingen_nama);
                  $fmtTeam = function($txt) {
                      $p = array_filter(array_map('trim', explode(' / ', (string)$txt)), function($v){ return $v !== ''; });
                      return (count($p) > 1) ? implode('<br>', array_map(function($nm){ return htmlspecialchars($nm, ENT_QUOTES, 'UTF-8'); }, $p)) : htmlspecialchars($txt, ENT_QUOTES, 'UTF-8');
                  };

                  $totalPoolsKat = isset($kat_pool_set[(int)$row->kategori_id]) ? count($kat_pool_set[(int)$row->kategori_id]) : 1;
                  $kParts = array();
                  if (!empty($row->kategori_jenjang)) $kParts[] = '(' . strtoupper(trim((string)$row->kategori_jenjang)) . ')';
                  $kNamaTxt = trim((string)$row->kategori_nama);
                  $kParts[] = strtoupper($kNamaTxt);
                  if (!empty($row->kategori_gender) && stripos($kNamaTxt, $row->kategori_gender) === FALSE) $kParts[] = strtoupper(trim((string)$row->kategori_gender));
                  if ($totalPoolsKat > 1) $kParts[] = 'POOL ' . max(1, (int)$row->pool_no);
                  $katTop = implode(' ', $kParts);

                  $isPrestasiRow = ($row->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$row->kategori_sub) === 'PRESTASI');
                  $katBot = ($row->kategori_jenis === 'SENI') ? (!empty($row->kategori_sub) ? strtoupper(trim((string)$row->kategori_sub)) : 'JURUS BATTLE') : ($isPrestasiRow ? 'PRESTASI' : 'PEMASALAN');
                ?>
                  <tr class="battle-row-top">
                    <td style="font-weight:700;"><?= (int)$row->_exp_no ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($babakDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="line-height:1.35;"><?= $fmtTeam($biru['top']) ?></td>
                    <td class="col-kat-top"><?= htmlspecialchars($katTop, ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="line-height:1.35;"><?= $fmtTeam($merah['top']) ?></td>
                    <td></td>
                    <td></td>
                  </tr>
                  <tr class="battle-row-bot">
                    <td></td>
                    <td></td>
                    <td><?= htmlspecialchars($biru['bot'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($katBot, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($merah['bot'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td></td>
                    <td></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <td>
            <div class="print-footer-space js-print-footer-space"></div>
          </td>
        </tr>
      </tfoot>
    </table>
  <?php endif; ?>

  <div class="rpt-custom-footer rpt-hf-align-center" id="rptCustomFooter">
    <img id="ftrPreviewImg" src="" alt="" style="display:none;max-height:30px;">
    <span id="ftrPreviewText"></span>
  </div>
</div>

<script>
var RPT_STORAGE_KEY = 'ps_jadwal_pdf_cfg_v1_t<?= !empty($active_turnamen->id) ? (int)$active_turnamen->id : 0 ?>';
var RPT_FALLBACK_KEY = 'ps_dashboard_report_cfg_v1_t<?= !empty($active_turnamen->id) ? (int)$active_turnamen->id : 0 ?>';
var isRestoringSettings = false;
var customImages = { wm: '', hdr: '', ftr: '' };
var customImageNames = { wm: '', hdr: '', ftr: '' };
var fontStyles = {
  wm:  { bold: true,  italic: false, underline: false, upper: true  },
  hdr: { bold: true,  italic: false, underline: false, upper: false },
  ftr: { bold: false, italic: false, underline: false, upper: false }
};

function updateSavedFileLabel(prefix) {
  var info = document.getElementById(prefix + 'SavedFileInfo');
  if (!info) return;
  if (customImages[prefix]) {
    info.textContent = '(Tersimpan: ' + (customImageNames[prefix] || 'gambar custom') + ')';
  } else {
    info.textContent = '';
  }
}

function setSelectIfValid(el, val) {
  if (!el || typeof val === 'undefined' || val === null) return;
  for (var i = 0; i < el.options.length; i++) {
    if (el.options[i].value === String(val)) {
      el.value = String(val);
      return;
    }
  }
}

function collectSectionConfig(prefix) {
  var cfg = {
    enable:     !!document.getElementById(prefix + 'Enable').checked,
    imgSource:  document.getElementById(prefix + 'ImgSource').value,
    text:       document.getElementById(prefix + 'TextInput').value,
    fontFamily: document.getElementById(prefix + 'FontFamily').value,
    fontSize:   document.getElementById(prefix + 'FontSize').value,
    fontColor:  document.getElementById(prefix + 'FontColor').value,
    styles:     Object.assign({}, fontStyles[prefix] || {}),
    customImg:  customImages[prefix] || '',
    customName: customImageNames[prefix] || ''
  };
  if (prefix === 'wm') {
    cfg.opacity = document.getElementById('wmOpacity').value;
    cfg.angle   = document.getElementById('wmAngle').value;
  } else {
    cfg.align     = document.getElementById(prefix + 'Align').value;
    cfg.imgHeight = document.getElementById(prefix + 'ImgHeight').value;
  }
  return cfg;
}

function saveReportSettings() {
  if (isRestoringSettings) return;
  try {
    var payload = {
      wm:  collectSectionConfig('wm'),
      hdr: collectSectionConfig('hdr'),
      ftr: collectSectionConfig('ftr')
    };
    localStorage.setItem(RPT_STORAGE_KEY, JSON.stringify(payload));
  } catch (err) {
    try {
      var lite = {
        wm:  collectSectionConfig('wm'),
        hdr: collectSectionConfig('hdr'),
        ftr: collectSectionConfig('ftr')
      };
      lite.wm.customImg = '';
      lite.hdr.customImg = '';
      lite.ftr.customImg = '';
      localStorage.setItem(RPT_STORAGE_KEY, JSON.stringify(lite));
    } catch (e2) {}
  }
}

function restoreSectionConfig(prefix, cfg) {
  if (!cfg || typeof cfg !== 'object') return;
  if (typeof cfg.enable === 'boolean') document.getElementById(prefix + 'Enable').checked = cfg.enable;
  setSelectIfValid(document.getElementById(prefix + 'ImgSource'), cfg.imgSource);
  if (typeof cfg.text === 'string') document.getElementById(prefix + 'TextInput').value = cfg.text;
  setSelectIfValid(document.getElementById(prefix + 'FontFamily'), cfg.fontFamily);
  if (cfg.fontSize) document.getElementById(prefix + 'FontSize').value = cfg.fontSize;
  if (cfg.fontColor) document.getElementById(prefix + 'FontColor').value = cfg.fontColor;

  if (cfg.styles && typeof cfg.styles === 'object') {
    fontStyles[prefix] = Object.assign({}, fontStyles[prefix], cfg.styles);
    var idMap = { bold: 'StyleBold', italic: 'StyleItalic', underline: 'StyleUnderline', upper: 'StyleUpper' };
    Object.keys(idMap).forEach(function(prop) {
      var btn = document.getElementById(prefix + idMap[prop]);
      if (btn) btn.classList.toggle('is-active', !!fontStyles[prefix][prop]);
    });
  }

  if (typeof cfg.customImg === 'string' && cfg.customImg) {
    customImages[prefix] = cfg.customImg;
    customImageNames[prefix] = cfg.customName || 'gambar tersimpan';
  }
  updateSavedFileLabel(prefix);

  if (prefix === 'wm') {
    if (cfg.opacity) document.getElementById('wmOpacity').value = cfg.opacity;
    setSelectIfValid(document.getElementById('wmAngle'), cfg.angle);
  } else {
    setSelectIfValid(document.getElementById(prefix + 'Align'), cfg.align);
    setSelectIfValid(document.getElementById(prefix + 'ImgHeight'), cfg.imgHeight);
  }
}

function loadReportSettings() {
  try {
    var raw = localStorage.getItem(RPT_STORAGE_KEY);
    var fromFallback = false;
    if (!raw) {
      raw = localStorage.getItem(RPT_FALLBACK_KEY);
      fromFallback = !!raw;
    }
    if (!raw) return;
    var parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') return;
    isRestoringSettings = true;
    if (!fromFallback) {
      restoreSectionConfig('wm', parsed.wm);
    }
    restoreSectionConfig('hdr', parsed.hdr);
    restoreSectionConfig('ftr', parsed.ftr);
    isRestoringSettings = false;
  } catch (err) {
    isRestoringSettings = false;
  }
}

function resetReportSettings() {
  if (!confirm('Reset semua pengaturan Watermark, Custom Header, dan Custom Footer ke bawaan?')) return;
  try { localStorage.removeItem(RPT_STORAGE_KEY); } catch (err) {}
  window.location.reload();
}

function toggleFontStyle(prefix, prop, cbName) {
  if (!fontStyles[prefix]) return;
  fontStyles[prefix][prop] = !fontStyles[prefix][prop];
  var idMap = { bold: 'StyleBold', italic: 'StyleItalic', underline: 'StyleUnderline', upper: 'StyleUpper' };
  var btn = document.getElementById(prefix + idMap[prop]);
  if (btn) btn.classList.toggle('is-active', !!fontStyles[prefix][prop]);
  if (typeof window[cbName] === 'function') window[cbName]();
}

function applyFontStyles(prefix, el) {
  if (!el) return;
  var fam = document.getElementById(prefix + 'FontFamily');
  var sz  = document.getElementById(prefix + 'FontSize');
  var col = document.getElementById(prefix + 'FontColor');
  var st  = fontStyles[prefix] || {};

  if (fam) el.style.fontFamily = fam.value;
  if (sz && sz.value) el.style.fontSize = Math.max(8, Math.min(90, parseInt(sz.value, 10) || 12)) + 'px';
  if (col) el.style.color = col.value;
  el.style.fontWeight     = st.bold ? '800' : '400';
  el.style.fontStyle      = st.italic ? 'italic' : 'normal';
  el.style.textDecoration = st.underline ? 'underline' : 'none';
  el.style.textTransform  = st.upper ? 'uppercase' : 'none';
}

function switchSettingTab(key) {
  var map = {
    wm:  { btn: 'tabBtnWm',  pane: 'tabPaneWm'  },
    hdr: { btn: 'tabBtnHdr', pane: 'tabPaneHdr' },
    ftr: { btn: 'tabBtnFtr', pane: 'tabPaneFtr' }
  };
  Object.keys(map).forEach(function(k) {
    document.getElementById(map[k].btn).classList.toggle('is-active', k === key);
    document.getElementById(map[k].pane).classList.toggle('is-active', k === key);
  });
  var body = document.getElementById('rptSettingsBody');
  if (body.style.display === 'none') {
    body.style.display = 'block';
    document.getElementById('btnToggleSettings').textContent = 'Sembunyikan';
  }
}

function toggleSettingsBody() {
  var body = document.getElementById('rptSettingsBody');
  var btn  = document.getElementById('btnToggleSettings');
  var hidden = (body.style.display === 'none');
  body.style.display = hidden ? 'block' : 'none';
  btn.textContent = hidden ? 'Sembunyikan' : 'Tampilkan';
}

function updatePill(pillId, isOn) {
  var el = document.getElementById(pillId);
  if (!el) return;
  el.textContent = isOn ? 'ON' : 'OFF';
  el.className = 'rpt-tab-pill ' + (isOn ? 'is-on' : 'is-off');
}

function loadCustomImage(input, target) {
  if (input.files && input.files[0]) {
    var fileObj = input.files[0];
    var reader = new FileReader();
    reader.onload = function(e) {
      customImages[target] = e.target.result;
      customImageNames[target] = fileObj.name || 'gambar custom';
      updateSavedFileLabel(target);
      if (target === 'wm') {
        updateWatermark();
      } else {
        updateHeaderFooter();
      }
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function updateWatermark() {
  var enabled  = document.getElementById('wmEnable').checked;
  var layer    = document.getElementById('rptWatermarkLayer');
  var srcSel   = document.getElementById('wmImgSource');
  var fileWrap = document.getElementById('wmUploadWrap');
  var imgEl    = document.getElementById('wmPreviewImg');
  var txtEl    = document.getElementById('wmPreviewText');
  var txtVal   = document.getElementById('wmTextInput').value.trim();
  var opVal    = parseInt(document.getElementById('wmOpacity').value || '10', 10);
  var angle    = document.getElementById('wmAngle').value;

  updatePill('pillWm', enabled);
  document.getElementById('wmOpacityLbl').textContent = opVal + '%';
  fileWrap.style.display = (srcSel.value === 'CUSTOM') ? 'flex' : 'none';

  if (!enabled) {
    layer.style.display = 'none';
    saveReportSettings();
    return;
  }
  layer.style.display = 'flex';
  layer.style.opacity = (opVal / 100).toFixed(2);
  layer.style.transform = 'translate(-50%, -50%) rotate(' + angle + 'deg)';

  var imgSrc = (srcSel.value === 'CUSTOM') ? customImages.wm : srcSel.value;
  if (imgSrc) {
    imgEl.src = imgSrc;
    imgEl.style.display = 'block';
  } else {
    imgEl.style.display = 'none';
  }

  txtEl.textContent = txtVal;
  txtEl.style.display = txtVal ? 'block' : 'none';
  applyFontStyles('wm', txtEl);
  saveReportSettings();
}

function applyHeaderBoxes() {
  var enabled  = document.getElementById('hdrEnable').checked;
  var srcSel   = document.getElementById('hdrImgSource');
  var fileWrap = document.getElementById('hdrUploadWrap');
  var txtVal   = document.getElementById('hdrTextInput').value.trim();
  var align    = document.getElementById('hdrAlign').value;
  var imgH     = document.getElementById('hdrImgHeight').value;

  updatePill('pillHdr', enabled);
  fileWrap.style.display = (srcSel.value === 'CUSTOM') ? 'flex' : 'none';

  var imgSrc = (srcSel.value === 'CUSTOM') ? customImages.hdr : srcSel.value;
  var boxes = document.querySelectorAll('.js-custom-header');
  boxes.forEach(function(box) {
    var imgEl = box.querySelector('.js-hdr-img');
    var txtEl = box.querySelector('.js-hdr-text');
    if (!enabled || (!imgSrc && !txtVal)) {
      box.style.display = 'none';
      return;
    }
    box.className = 'rpt-custom-header rpt-hf-align-' + align + ' js-custom-header';
    box.style.display = 'flex';

    if (imgEl) {
      if (imgSrc) {
        imgEl.src = imgSrc;
        imgEl.style.maxHeight = imgH + 'px';
        imgEl.style.display = 'block';
      } else {
        imgEl.style.display = 'none';
      }
    }
    if (txtEl) {
      txtEl.textContent = txtVal;
      txtEl.style.display = txtVal ? 'inline' : 'none';
      applyFontStyles('hdr', txtEl);
    }
  });
}

function applyFooterBox() {
  var enabled  = document.getElementById('ftrEnable').checked;
  var box      = document.getElementById('rptCustomFooter');
  var srcSel   = document.getElementById('ftrImgSource');
  var fileWrap = document.getElementById('ftrUploadWrap');
  var imgEl    = document.getElementById('ftrPreviewImg');
  var txtEl    = document.getElementById('ftrPreviewText');
  var txtVal   = document.getElementById('ftrTextInput').value.trim();
  var align    = document.getElementById('ftrAlign').value;
  var imgH     = document.getElementById('ftrImgHeight').value;

  updatePill('pillFtr', enabled);
  fileWrap.style.display = (srcSel.value === 'CUSTOM') ? 'flex' : 'none';

  var imgSrc = (srcSel.value === 'CUSTOM') ? customImages.ftr : srcSel.value;
  if (!enabled || (!imgSrc && !txtVal)) {
    box.style.display = 'none';
    return;
  }

  box.className = 'rpt-custom-footer rpt-hf-align-' + align;
  box.style.display = 'flex';

  if (imgSrc) {
    imgEl.src = imgSrc;
    imgEl.style.maxHeight = imgH + 'px';
    imgEl.style.display = 'block';
  } else {
    imgEl.style.display = 'none';
  }

  txtEl.textContent = txtVal;
  txtEl.style.display = txtVal ? 'inline' : 'none';
  applyFontStyles('ftr', txtEl);
}

function syncFooterSpace() {
  var ftr = document.getElementById('rptCustomFooter');
  var spaces = document.querySelectorAll('.js-print-footer-space');
  if (!ftr || !spaces.length) return;
  var hVal = '0px';
  if (ftr.style.display !== 'none') {
    var h = Math.ceil(ftr.getBoundingClientRect().height || ftr.offsetHeight || 0);
    hVal = (h > 0 ? (h + 10) : 0) + 'px';
  }
  spaces.forEach(function(sp) { sp.style.height = hVal; });
}

function updateHeaderFooter() {
  applyHeaderBoxes();
  applyFooterBox();
  syncFooterSpace();
  if (typeof requestAnimationFrame === 'function') {
    requestAnimationFrame(syncFooterSpace);
  }
  saveReportSettings();
}

document.addEventListener('DOMContentLoaded', function() {
  var ftrImg = document.getElementById('ftrPreviewImg');
  if (ftrImg) {
    ftrImg.addEventListener('load', syncFooterSpace);
  }
  loadReportSettings();
  updateWatermark();
  updateHeaderFooter();
});

window.addEventListener('beforeprint', syncFooterSpace);
</script>
</body>
</html>
